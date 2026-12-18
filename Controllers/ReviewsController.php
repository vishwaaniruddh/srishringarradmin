<?php
namespace Controllers;

use Core\Controller;
use Core\Database;

class ReviewsController extends Controller {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection('con');
        $this->ensureTable();
    }

    private function ensureTable(): void {
        if (!$this->db) return;

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS google_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            external_id VARCHAR(191) DEFAULT NULL,
            author_name VARCHAR(191) NOT NULL,
            profile_photo_url VARCHAR(500) DEFAULT '',
            rating DECIMAL(2,1) NOT NULL DEFAULT 5.0,
            review_text TEXT,
            relative_time VARCHAR(120) DEFAULT '',
            review_time INT UNSIGNED DEFAULT 0,
            photos_json MEDIUMTEXT,
            source VARCHAR(40) NOT NULL DEFAULT 'manual',
            is_approved TINYINT(1) NOT NULL DEFAULT 0,
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_external_id (external_id),
            KEY idx_status_featured (is_approved, is_featured, review_time)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS site_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function clearApiCache(): void {
        $cacheFile = __DIR__ . '/../../API/cache/google_reviews.json';
        if (is_file($cacheFile)) {
            @unlink($cacheFile);
        }
    }

    private function getSettings(): array {
        $out = [];
        if (!$this->db) return $out;
        $res = @mysqli_query($this->db, "SELECT setting_key, setting_value FROM site_settings");
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $out[$row['setting_key']] = (string)$row['setting_value'];
            }
        }
        return $out;
    }

    private function saveSettings(array $pairs): void {
        if (!$this->db) return;
        foreach ($pairs as $k => $v) {
            $stmt = mysqli_prepare($this->db, "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            if ($stmt) {
                $val = (string)$v;
                mysqli_stmt_bind_param($stmt, "ss", $k, $val);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
    }

    private function setFlash(string $msg, string $type = 'ok'): void {
        $_SESSION['reviews_flash'] = ['msg' => $msg, 'type' => $type];
    }

    private function popFlash(): ?array {
        if (!empty($_SESSION['reviews_flash'])) {
            $f = $_SESSION['reviews_flash'];
            unset($_SESSION['reviews_flash']);
            return $f;
        }
        return null;
    }

    public function index() {
        $statusFilter = (string)($_GET['status'] ?? 'all');
        if (!in_array($statusFilter, ['all', 'pending', 'approved', 'hidden'], true)) {
            $statusFilter = 'all';
        }
        $ratingFilter = (int)($_GET['rating'] ?? 0);
        $search = trim((string)($_GET['s'] ?? ''));
        $editId = (int)($_GET['edit'] ?? 0);

        $counts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'hidden' => 0, 'with_photos' => 0];
        if ($this->db) {
            $cntRes = @mysqli_query($this->db, "SELECT
                COUNT(*) AS total_cnt,
                SUM(CASE WHEN is_approved = 0 THEN 1 ELSE 0 END) AS pending_cnt,
                SUM(CASE WHEN is_approved = 1 THEN 1 ELSE 0 END) AS approved_cnt,
                SUM(CASE WHEN is_approved = 2 THEN 1 ELSE 0 END) AS hidden_cnt,
                SUM(CASE WHEN photos_json IS NOT NULL AND photos_json != '' AND photos_json != '[]' THEN 1 ELSE 0 END) AS photos_cnt
                FROM google_reviews");
            if ($cntRes && ($crow = mysqli_fetch_assoc($cntRes))) {
                $counts['all'] = (int)$crow['total_cnt'];
                $counts['pending'] = (int)$crow['pending_cnt'];
                $counts['approved'] = (int)$crow['approved_cnt'];
                $counts['hidden'] = (int)$crow['hidden_cnt'];
                $counts['with_photos'] = (int)$crow['photos_cnt'];
            }
        }

        $where = [];
        $types = '';
        $params = [];

        if ($statusFilter === 'pending') {
            $where[] = "is_approved = 0";
        } elseif ($statusFilter === 'approved') {
            $where[] = "is_approved = 1";
        } elseif ($statusFilter === 'hidden') {
            $where[] = "is_approved = 2";
        }

        if ($ratingFilter >= 1 && $ratingFilter <= 5) {
            $where[] = "ROUND(rating) = ?";
            $types .= 'i';
            $params[] = $ratingFilter;
        }

        if ($search !== '') {
            $where[] = "(author_name LIKE ? OR review_text LIKE ?)";
            $like = '%' . $search . '%';
            $types .= 'ss';
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT * FROM google_reviews";
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY is_approved ASC, is_featured DESC, review_time DESC, id DESC LIMIT 300";

        $reviews = [];
        if ($this->db) {
            $stmt = mysqli_prepare($this->db, $sql);
            if ($stmt) {
                if ($types !== '') {
                    mysqli_stmt_bind_param($stmt, $types, ...$params);
                }
                if (@mysqli_stmt_execute($stmt)) {
                    $res = mysqli_stmt_get_result($stmt);
                    while ($res && ($row = mysqli_fetch_assoc($res))) {
                        $row['photos'] = $this->decodePhotos($row['photos_json'] ?? '');
                        $reviews[] = $row;
                    }
                }
                mysqli_stmt_close($stmt);
            }
        }

        $editReview = null;
        if ($editId > 0 && $this->db) {
            $stmt = mysqli_prepare($this->db, "SELECT * FROM google_reviews WHERE id = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $editId);
                if (@mysqli_stmt_execute($stmt)) {
                    $res = mysqli_stmt_get_result($stmt);
                    $editReview = $res ? mysqli_fetch_assoc($res) : null;
                    if ($editReview) {
                        $editReview['photos'] = $this->decodePhotos($editReview['photos_json'] ?? '');
                    }
                }
                mysqli_stmt_close($stmt);
            }
        }

        $this->view('reviews/index', [
            'pageTitle' => 'Client Reviews Moderation',
            'reviews' => $reviews,
            'editReview' => $editReview,
            'openEditor' => ($editReview !== null || !empty($_GET['new'])),
            'counts' => $counts,
            'statusFilter' => $statusFilter,
            'ratingFilter' => $ratingFilter,
            'search' => $search,
            'settings' => $this->getSettings(),
            'flash' => $this->popFlash(),
        ]);
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->db) {
            $this->redirect('index.php?controller=reviews');
        }

        $id = (int)($_POST['id'] ?? 0);
        $authorName = trim((string)($_POST['author_name'] ?? ''));
        if ($authorName === '') {
            $this->setFlash('Author name is required.', 'error');
            $this->redirect('index.php?controller=reviews&new=1');
        }

        $rating = max(1.0, min(5.0, (float)($_POST['rating'] ?? 5)));
        $reviewText = trim((string)($_POST['review_text'] ?? ''));
        $relativeTime = trim((string)($_POST['relative_time'] ?? ''));
        if ($relativeTime === '') $relativeTime = 'Verified Client';
        $profilePhotoUrl = trim((string)($_POST['profile_photo_url'] ?? ''));
        $source = in_array($_POST['source'] ?? 'manual', ['manual', 'google_places', 'gbp_import'], true)
            ? (string)$_POST['source']
            : 'manual';

        $isApproved = (int)($_POST['is_approved'] ?? 0);
        if (!in_array($isApproved, [0, 1, 2], true)) $isApproved = 0;
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

        $photos = [];
        if (!empty($_POST['existing_photos']) && is_array($_POST['existing_photos'])) {
            foreach ($_POST['existing_photos'] as $ep) {
                $ep = trim((string)$ep);
                if ($ep !== '') $photos[] = $ep;
            }
        }

        $pastedUrls = trim((string)($_POST['photo_urls'] ?? ''));
        if ($pastedUrls !== '') {
            foreach (preg_split('/[\r\n,]+/', $pastedUrls) as $u) {
                $u = trim((string)$u);
                if ($u !== '' && (str_starts_with($u, 'http://') || str_starts_with($u, 'https://') || str_starts_with($u, '/'))) {
                    $photos[] = $u;
                }
            }
        }

        $uploaded = $this->handlePhotoUploads('photo_files');
        foreach ($uploaded as $up) {
            $photos[] = $up;
        }
        $photos = array_values(array_unique($photos));
        $photosJson = json_encode($photos, JSON_UNESCAPED_SLASHES);

        $reviewTime = (int)($_POST['review_time'] ?? 0);
        if ($reviewTime <= 0) $reviewTime = time();

        if ($id > 0) {
            $stmt = mysqli_prepare($this->db, "UPDATE google_reviews SET author_name = ?, profile_photo_url = ?, rating = ?, review_text = ?, relative_time = ?, photos_json = ?, is_approved = ?, is_featured = ? WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssdsssiii", $authorName, $profilePhotoUrl, $rating, $reviewText, $relativeTime, $photosJson, $isApproved, $isFeatured, $id);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $this->clearApiCache();
            $this->setFlash("Updated review #{$id} ({$authorName}) with " . count($photos) . " photo(s).");
        } else {
            $stmt = mysqli_prepare($this->db, "INSERT INTO google_reviews (author_name, profile_photo_url, rating, review_text, relative_time, review_time, photos_json, source, is_approved, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssdssissii", $authorName, $profilePhotoUrl, $rating, $reviewText, $relativeTime, $reviewTime, $photosJson, $source, $isApproved, $isFeatured);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $this->clearApiCache();
            $statusLabel = $isApproved === 1 ? 'Approved & Live' : ($isApproved === 2 ? 'Hidden' : 'Pending Approval');
            $this->setFlash("Added review by {$authorName} ({$statusLabel}) with " . count($photos) . " photo(s).");
        }

        $returnStatus = (string)($_POST['return_status'] ?? 'all');
        $this->redirect('index.php?controller=reviews&status=' . urlencode($returnStatus));
    }

    public function moderate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->db) {
            $this->redirect('index.php?controller=reviews');
        }

        $act = (string)($_POST['act'] ?? '');
        $returnStatus = (string)($_POST['return_status'] ?? 'all');

        if ($act === 'save_settings') {
            $this->saveSettings([
                'google_place_id' => trim((string)($_POST['google_place_id'] ?? '')),
                'google_places_api_key' => trim((string)($_POST['google_places_api_key'] ?? '')),
                'google_rating_override' => trim((string)($_POST['google_rating_override'] ?? '')),
                'google_total_reviews_override' => preg_replace('/[^0-9]/', '', (string)($_POST['google_total_reviews_override'] ?? '')),
                'google_reviews_url' => trim((string)($_POST['google_reviews_url'] ?? '')),
            ]);
            $this->clearApiCache();
            $this->setFlash('Google Business & API settings saved.');
        } elseif ($act === 'approve') {
            $id = (int)($_POST['id'] ?? 0);
            $this->updateApproval($id, 1);
            $this->setFlash("Review #{$id} approved and is now live on Client Diary.");
        } elseif ($act === 'hide') {
            $id = (int)($_POST['id'] ?? 0);
            $this->updateApproval($id, 2);
            $this->setFlash("Review #{$id} hidden from storefront.");
        } elseif ($act === 'pending') {
            $id = (int)($_POST['id'] ?? 0);
            $this->updateApproval($id, 0);
            $this->setFlash("Review #{$id} moved back to Pending.");
        } elseif ($act === 'toggle_featured') {
            $id = (int)($_POST['id'] ?? 0);
            $val = !empty($_POST['featured']) ? 1 : 0;
            $stmt = mysqli_prepare($this->db, "UPDATE google_reviews SET is_featured = ? WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ii", $val, $id);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $this->clearApiCache();
            $this->setFlash($val ? "Review #{$id} pinned as featured." : "Review #{$id} unpinned.");
        } elseif ($act === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($this->db, "DELETE FROM google_reviews WHERE id = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $id);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $this->clearApiCache();
            $this->setFlash("Review #{$id} deleted.");
        } elseif (in_array($act, ['bulk_approve', 'bulk_hide', 'bulk_delete'], true)) {
            $ids = array_values(array_filter(array_map('intval', (array)($_POST['selected_ids'] ?? []))));
            if (empty($ids)) {
                $this->setFlash('Select at least one review first.', 'error');
            } else {
                $idList = implode(',', $ids);
                if ($act === 'bulk_approve') {
                    @mysqli_query($this->db, "UPDATE google_reviews SET is_approved = 1 WHERE id IN ($idList)");
                    $this->setFlash("Approved " . count($ids) . " selected review(s).");
                } elseif ($act === 'bulk_hide') {
                    @mysqli_query($this->db, "UPDATE google_reviews SET is_approved = 2 WHERE id IN ($idList)");
                    $this->setFlash("Hidden " . count($ids) . " selected review(s).");
                } else {
                    @mysqli_query($this->db, "DELETE FROM google_reviews WHERE id IN ($idList)");
                    $this->setFlash("Deleted " . count($ids) . " selected review(s).");
                }
                $this->clearApiCache();
            }
        } elseif ($act === 'import_takeout') {
            $rawJson = '';
            if (!empty($_FILES['takeout_file']['tmp_name']) && is_uploaded_file($_FILES['takeout_file']['tmp_name'])) {
                $rawJson = (string)file_get_contents($_FILES['takeout_file']['tmp_name']);
            } elseif (!empty($_POST['takeout_json'])) {
                $rawJson = trim((string)$_POST['takeout_json']);
            }
            $imported = $this->importFromJson($rawJson);
            if ($imported['error'] !== '') {
                $this->setFlash($imported['error'], 'error');
            } else {
                $this->clearApiCache();
                $this->setFlash("Imported {$imported['inserted']} review(s) into Pending queue ({$imported['skipped']} already existed).");
            }
        }

        $this->redirect('index.php?controller=reviews&status=' . urlencode($returnStatus));
    }

    public function syncGoogle() {
        if (!$this->db) {
            $this->redirect('index.php?controller=reviews');
        }

        $settings = $this->getSettings();
        $placeId = trim((string)($settings['google_place_id'] ?? ''));
        $apiKey = trim((string)($settings['google_places_api_key'] ?? ''));

        if ($placeId === '' || $apiKey === '') {
            $this->setFlash('Please save both Google Place ID and Places API Key before syncing.', 'error');
            $this->redirect('index.php?controller=reviews');
        }

        $result = $this->fetchFromGooglePlaces($placeId, $apiKey);
        if (!$result['ok']) {
            $this->setFlash('Google Places sync error: ' . $result['error'], 'error');
            $this->redirect('index.php?controller=reviews');
        }

        $summaryUpdates = [];
        if ($result['rating'] !== null) {
            $summaryUpdates['google_place_rating'] = (string)$result['rating'];
        }
        if ($result['total_ratings'] !== null) {
            $summaryUpdates['google_place_total_ratings'] = (string)$result['total_ratings'];
        }
        if (!empty($result['url'])) {
            $summaryUpdates['google_place_url'] = (string)$result['url'];
        }
        if (!empty($summaryUpdates)) {
            $this->saveSettings($summaryUpdates);
        }

        $inserted = 0;
        $skipped = 0;
        foreach ($result['reviews'] as $rev) {
            $extId = $rev['external_id'];
            if ($this->insertIfNew($extId, $rev, 'google_places', 0)) {
                $inserted++;
            } else {
                $skipped++;
            }
        }

        $this->clearApiCache();
        $this->setFlash("Synced {$inserted} new review(s) from Google Places into Pending queue ({$skipped} already stored). Note: Places API returns up to 5 text reviews max; use Upload Photos or Takeout Import for older reviews & customer photos.");
        $this->redirect('index.php?controller=reviews&status=pending');
    }

    private function updateApproval(int $id, int $status): void {
        if ($id <= 0 || !$this->db) return;
        $stmt = mysqli_prepare($this->db, "UPDATE google_reviews SET is_approved = ? WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ii", $status, $id);
            @mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        $this->clearApiCache();
    }

    private function insertIfNew(string $externalId, array $rev, string $source, int $isApproved = 0): bool {
        if (!$this->db) return false;
        $author = trim((string)($rev['author_name'] ?? 'Guest Client'));
        if ($author === '') $author = 'Guest Client';
        $avatar = trim((string)($rev['profile_photo_url'] ?? ''));
        $rating = max(1.0, min(5.0, (float)($rev['rating'] ?? 5.0)));
        $text = trim((string)($rev['text'] ?? ''));
        $relTime = trim((string)($rev['relative_time_description'] ?? ''));
        $time = (int)($rev['time'] ?? time());
        $photosJson = json_encode(array_values(array_filter((array)($rev['photos'] ?? []))), JSON_UNESCAPED_SLASHES);

        $stmt = mysqli_prepare($this->db, "INSERT IGNORE INTO google_reviews (external_id, author_name, profile_photo_url, rating, review_text, relative_time, review_time, photos_json, source, is_approved) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "sssdssissi", $externalId, $author, $avatar, $rating, $text, $relTime, $time, $photosJson, $source, $isApproved);
        $ok = @mysqli_stmt_execute($stmt);
        $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0;
        mysqli_stmt_close($stmt);
        return $affected > 0;
    }

    private function importFromJson(string $rawJson): array {
        if ($rawJson === '') {
            return ['inserted' => 0, 'skipped' => 0, 'error' => 'Upload a JSON file or paste JSON content first.'];
        }
        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            return ['inserted' => 0, 'skipped' => 0, 'error' => 'Invalid JSON format.'];
        }

        $items = [];
        if (isset($decoded['reviews']) && is_array($decoded['reviews'])) {
            $items = $decoded['reviews'];
        } elseif (array_is_list($decoded)) {
            $items = $decoded;
        } else {
            return ['inserted' => 0, 'skipped' => 0, 'error' => 'JSON must be a list of reviews or Google Takeout {"reviews": [...]} object.'];
        }

        $starMap = ['ONE' => 1, 'TWO' => 2, 'THREE' => 3, 'FOUR' => 4, 'FIVE' => 5];
        $inserted = 0;
        $skipped = 0;

        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $author = trim((string)($item['author_name'] ?? $item['reviewer']['displayName'] ?? ''));
            if ($author === '') continue;

            $rawStar = $item['rating'] ?? $item['starRating'] ?? 5;
            if (is_string($rawStar) && isset($starMap[strtoupper($rawStar)])) {
                $rating = (float)$starMap[strtoupper($rawStar)];
            } else {
                $rating = (float)$rawStar;
            }

            $text = trim((string)($item['text'] ?? $item['comment'] ?? $item['review_text'] ?? ''));
            $timeStr = (string)($item['createTime'] ?? $item['updateTime'] ?? '');
            $time = !empty($item['time']) ? (int)$item['time'] : ($timeStr !== '' ? (int)(strtotime($timeStr) ?: time()) : time());
            $rel = trim((string)($item['relative_time_description'] ?? ($time > 0 ? date('M Y', $time) : '')));
            $avatar = trim((string)($item['profile_photo_url'] ?? $item['reviewer']['profilePhotoUrl'] ?? ''));

            $photos = [];
            if (!empty($item['photos']) && is_array($item['photos'])) {
                foreach ($item['photos'] as $p) {
                    if (is_string($p) && trim($p) !== '') $photos[] = trim($p);
                }
            }

            $extId = 'imp_' . sha1($author . '|' . $time . '|' . mb_substr($text, 0, 80));
            if ($this->insertIfNew($extId, [
                'author_name' => $author,
                'profile_photo_url' => $avatar,
                'rating' => $rating,
                'text' => $text,
                'relative_time_description' => $rel,
                'time' => $time,
                'photos' => $photos,
            ], 'gbp_import', 0)) {
                $inserted++;
            } else {
                $skipped++;
            }
        }

        return ['inserted' => $inserted, 'skipped' => $skipped, 'error' => ''];
    }

    private function fetchFromGooglePlaces(string $placeId, string $apiKey): array {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'PHP cURL extension is not enabled.'];
        }

        $urlNew = 'https://places.googleapis.com/v1/places/' . rawurlencode($placeId) . '?languageCode=en';
        $ch = curl_init($urlNew);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'X-Goog-Api-Key: ' . $apiKey,
                'X-Goog-FieldMask: id,displayName,rating,userRatingCount,googleMapsUri,reviews',
            ],
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        if (PHP_VERSION_ID < 80000) curl_close($ch);
        unset($ch);

        if ($httpCode === 200 && $resp) {
            $data = json_decode($resp, true);
            if (is_array($data)) {
                $reviews = [];
                foreach ((array)($data['reviews'] ?? []) as $rev) {
                    $author = $rev['authorAttribution']['displayName'] ?? 'Google User';
                    $ts = isset($rev['publishTime']) ? (int)(strtotime($rev['publishTime']) ?: time()) : time();
                    $extId = !empty($rev['name'])
                        ? 'gp_' . sha1((string)$rev['name'])
                        : 'gp_' . sha1($author . '|' . $ts);
                    $reviews[] = [
                        'external_id' => $extId,
                        'author_name' => $author,
                        'profile_photo_url' => $rev['authorAttribution']['photoUri'] ?? '',
                        'rating' => (float)($rev['rating'] ?? 5),
                        'relative_time_description' => $rev['relativePublishTimeDescription'] ?? '',
                        'text' => $rev['text']['text'] ?? ($rev['originalText']['text'] ?? ''),
                        'time' => $ts,
                        'photos' => [],
                    ];
                }
                return [
                    'ok' => true,
                    'rating' => isset($data['rating']) ? (float)$data['rating'] : null,
                    'total_ratings' => isset($data['userRatingCount']) ? (int)$data['userRatingCount'] : null,
                    'url' => $data['googleMapsUri'] ?? '',
                    'reviews' => $reviews,
                ];
            }
        }

        // Fallback Legacy Places Details API
        $urlLegacy = 'https://maps.googleapis.com/maps/api/place/details/json?place_id=' . urlencode($placeId)
            . '&fields=name,rating,user_ratings_total,url,reviews&reviews_sort=newest&key=' . urlencode($apiKey);
        $ch2 = curl_init($urlLegacy);
        curl_setopt_array($ch2, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);
        $resp2 = curl_exec($ch2);
        $httpCode2 = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        if (PHP_VERSION_ID < 80000) curl_close($ch2);
        unset($ch2);

        if ($httpCode2 === 200 && $resp2) {
            $data2 = json_decode($resp2, true);
            if (!empty($data2['status']) && $data2['status'] === 'OK' && !empty($data2['result'])) {
                $r = $data2['result'];
                $reviews = [];
                foreach ((array)($r['reviews'] ?? []) as $rev) {
                    $author = $rev['author_name'] ?? 'Google User';
                    $ts = (int)($rev['time'] ?? time());
                    $reviews[] = [
                        'external_id' => 'gp_' . sha1($author . '|' . $ts),
                        'author_name' => $author,
                        'profile_photo_url' => $rev['profile_photo_url'] ?? '',
                        'rating' => (float)($rev['rating'] ?? 5),
                        'relative_time_description' => $rev['relative_time_description'] ?? '',
                        'text' => $rev['text'] ?? '',
                        'time' => $ts,
                        'photos' => [],
                    ];
                }
                return [
                    'ok' => true,
                    'rating' => isset($r['rating']) ? (float)$r['rating'] : null,
                    'total_ratings' => isset($r['user_ratings_total']) ? (int)$r['user_ratings_total'] : null,
                    'url' => $r['url'] ?? '',
                    'reviews' => $reviews,
                ];
            }
            $legacyErr = $data2['error_message'] ?? $data2['status'] ?? 'Unknown Google Places response';
            return ['ok' => false, 'error' => $legacyErr];
        }

        return ['ok' => false, 'error' => $curlErr ?: "HTTP {$httpCode} from Google Places API"];
    }

    private function handlePhotoUploads(string $field): array {
        if (empty($_FILES[$field]['name'])) return [];
        $uploadDir = dirname(__DIR__, 1) . '/../yn/uploads/reviews/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }
        if (!is_dir($uploadDir)) return [];

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $names = (array)$_FILES[$field]['name'];
        $tmps = (array)$_FILES[$field]['tmp_name'];
        $errors = (array)$_FILES[$field]['error'];
        $sizes = (array)$_FILES[$field]['size'];

        $saved = [];
        foreach ($names as $idx => $origName) {
            if (($errors[$idx] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
            if (($sizes[$idx] ?? 0) > 10 * 1024 * 1024) continue;
            $tmp = $tmps[$idx] ?? '';
            if ($tmp === '' || !is_uploaded_file($tmp)) continue;
            $ext = strtolower(pathinfo((string)$origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) continue;

            $newName = 'rev_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (@move_uploaded_file($tmp, $uploadDir . $newName)) {
                $saved[] = '/yn/uploads/reviews/' . $newName;
            }
        }
        return $saved;
    }

    private function decodePhotos(?string $json): array {
        if (!$json) return [];
        $arr = json_decode($json, true);
        return is_array($arr) ? array_values(array_filter(array_map('strval', $arr))) : [];
    }
}
