<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use Services\SeoGeminiService;

class CollectionsController extends Controller {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection('con');
        $this->ensureTables();
    }

    private function ensureTables(): void {
        if (!$this->db) return;
        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS studio_lookbooks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            slug VARCHAR(200) NOT NULL,
            occasion VARCHAR(100) DEFAULT 'Bridal',
            description TEXT,
            cover_image VARCHAR(255) DEFAULT '',
            is_published TINYINT(1) DEFAULT 1,
            sort_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS studio_lookbook_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lookbook_id INT NOT NULL,
            product_type ENUM('jewellery','garments') NOT NULL,
            product_id INT NOT NULL,
            sku VARCHAR(80) DEFAULT '',
            product_name VARCHAR(255) DEFAULT '',
            image_url VARCHAR(255) DEFAULT '',
            stylist_note VARCHAR(255) DEFAULT '',
            sort_order INT DEFAULT 0,
            KEY idx_lb (lookbook_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function searchCatalog(string $q = '', string $type = 'all', int $limit = 30): array {
        $esc = mysqli_real_escape_string($this->db, trim($q));
        $queries = [];
        $imgJ = "(SELECT img_name FROM product_images_new pin WHERE pin.product_id = p.product_id AND pin.img_name <> '' ORDER BY pin.rank ASC, pin.id ASC LIMIT 1)";
        $imgG = "(SELECT img_name FROM product_images_new pin WHERE pin.gproduct_id = gp.gproduct_id AND pin.img_name <> '' ORDER BY pin.rank ASC, pin.id ASC LIMIT 1)";

        if ($type === 'all' || $type === 'jewellery') {
            $wj = "TRIM(IFNULL(p.product_name,'')) <> ''";
            if ($esc !== '') $wj .= " AND (p.product_name LIKE '%$esc%' OR p.product_code LIKE '%$esc%')";
            $queries[] = "SELECT CONVERT('jewellery' USING utf8mb4) AS type, p.product_id AS id,
                CONVERT(IFNULL(p.product_code,'') USING utf8mb4) AS sku,
                CONVERT(IFNULL(NULLIF(p.ss_product_name,''), p.product_name) USING utf8mb4) AS name,
                CONVERT(IFNULL(p.rent_price,'0') USING utf8mb4) AS rent_price,
                CONVERT(IFNULL(p.sales_price,'0') USING utf8mb4) AS sales_price,
                CONVERT(IFNULL({$imgJ}, p.product_image) USING utf8mb4) AS img_name
                FROM product p WHERE {$wj}";
        }
        if ($type === 'all' || $type === 'garments') {
            $wg = "TRIM(IFNULL(gp.gproduct_name,'')) <> ''";
            if ($esc !== '') $wg .= " AND (gp.gproduct_name LIKE '%$esc%' OR gp.gproduct_code LIKE '%$esc%')";
            $queries[] = "SELECT CONVERT('garments' USING utf8mb4) AS type, gp.gproduct_id AS id,
                CONVERT(IFNULL(gp.gproduct_code,'') USING utf8mb4) AS sku,
                CONVERT(IFNULL(NULLIF(gp.ss_product_name,''), gp.gproduct_name) USING utf8mb4) AS name,
                CONVERT(IFNULL(gp.rent_price,'0') USING utf8mb4) AS rent_price,
                CONVERT(IFNULL(gp.sales_price,'0') USING utf8mb4) AS sales_price,
                CONVERT(IFNULL({$imgG}, gp.gproduct_image) USING utf8mb4) AS img_name
                FROM garment_product gp WHERE {$wg}";
        }
        if (empty($queries)) return [];
        $sql = implode(' UNION ALL ', $queries) . " ORDER BY id DESC LIMIT " . max(1, min(60, $limit));
        $res = @mysqli_query($this->db, $sql);
        $rows = [];
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $img = ltrim((string)($r['img_name'] ?? ''), '/');
                $r['image_url'] = $img !== '' ? ('https://srishringarr.com/yn/uploads/' . $img) : '';
                $rows[] = $r;
            }
        }
        return $rows;
    }

    public function index() {
        $flash = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['act'] ?? '';
            if ($act === 'save_lookbook') {
                $id = (int)($_POST['id'] ?? 0);
                $title = trim((string)($_POST['title'] ?? ''));
                $occasion = trim((string)($_POST['occasion'] ?? 'Bridal'));
                $desc = trim((string)($_POST['description'] ?? ''));
                $cover = trim((string)($_POST['cover_image'] ?? ''));
                $pub = isset($_POST['is_published']) ? 1 : 0;
                $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $title), '-')) ?: ('lookbook-' . time());

                if ($title !== '') {
                    if ($id > 0) {
                        $stmt = mysqli_prepare($this->db, "UPDATE studio_lookbooks SET title=?, slug=?, occasion=?, description=?, cover_image=?, is_published=? WHERE id=?");
                        mysqli_stmt_bind_param($stmt, "sssssii", $title, $slug, $occasion, $desc, $cover, $pub, $id);
                        @mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    } else {
                        $stmt = mysqli_prepare($this->db, "INSERT INTO studio_lookbooks (title, slug, occasion, description, cover_image, is_published) VALUES (?, ?, ?, ?, ?, ?)");
                        mysqli_stmt_bind_param($stmt, "sssssi", $title, $slug, $occasion, $desc, $cover, $pub);
                        @mysqli_stmt_execute($stmt);
                        $id = (int)mysqli_insert_id($this->db);
                        mysqli_stmt_close($stmt);
                    }

                    // Attach submitted items if any JSON supplied
                    $itemsJson = (string)($_POST['items_json'] ?? '[]');
                    $items = json_decode($itemsJson, true);
                    if (is_array($items) && $id > 0) {
                        @mysqli_query($this->db, "DELETE FROM studio_lookbook_items WHERE lookbook_id = $id");
                        $ins = mysqli_prepare($this->db, "INSERT INTO studio_lookbook_items (lookbook_id, product_type, product_id, sku, product_name, image_url, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        foreach ($items as $idx => $it) {
                            $pt = ($it['type'] ?? '') === 'garments' ? 'garments' : 'jewellery';
                            $pid = (int)($it['id'] ?? 0);
                            $sku = (string)($it['sku'] ?? '');
                            $pn = (string)($it['name'] ?? '');
                            $iu = (string)($it['image_url'] ?? '');
                            if ($pid > 0 && $ins) {
                                mysqli_stmt_bind_param($ins, "isisssi", $id, $pt, $pid, $sku, $pn, $iu, $idx);
                                @mysqli_stmt_execute($ins);
                            }
                        }
                        if ($ins) mysqli_stmt_close($ins);
                    }
                    $flash = "Lookbook '{$title}' saved.";
                }
            } elseif ($act === 'delete_lookbook') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    @mysqli_query($this->db, "DELETE FROM studio_lookbook_items WHERE lookbook_id = $id");
                    @mysqli_query($this->db, "DELETE FROM studio_lookbooks WHERE id = $id LIMIT 1");
                    $flash = "Lookbook #{$id} deleted.";
                }
            }
        }

        $editId = (int)($_GET['edit'] ?? 0);
        $editLookbook = null;
        $editItems = [];
        $lookbooks = [];
        $res = @mysqli_query($this->db, "SELECT l.*, (SELECT COUNT(*) FROM studio_lookbook_items i WHERE i.lookbook_id = l.id) AS items_count FROM studio_lookbooks l ORDER BY l.id DESC");
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $lookbooks[] = $r;
                if ((int)$r['id'] === $editId) $editLookbook = $r;
            }
        }
        if ($editLookbook) {
            $ir = @mysqli_query($this->db, "SELECT product_type AS type, product_id AS id, sku, product_name AS name, image_url FROM studio_lookbook_items WHERE lookbook_id = $editId ORDER BY sort_order ASC");
            if ($ir) {
                while ($row = mysqli_fetch_assoc($ir)) $editItems[] = $row;
            }
        }

        $this->view('collections/index', [
            'mode' => 'lookbooks',
            'pageTitle' => 'Outfit Styles & Lookbooks',
            'lookbooks' => $lookbooks,
            'editLookbook' => $editLookbook,
            'editItems' => $editItems,
            'openEditor' => ($editLookbook !== null || !empty($_GET['new'])),
            'flash' => $flash,
        ]);
    }

    public function searchProducts() {
        $q = trim((string)($_GET['q'] ?? ''));
        $type = trim((string)($_GET['type'] ?? 'all'));
        $this->json(['ok' => true, 'products' => $this->searchCatalog($q, $type, 24)]);
    }

    public function aiSorter() {
        $sampleProducts = $this->searchCatalog('', 'all', 24);
        $this->view('collections/index', [
            'mode' => 'ai_sorter',
            'pageTitle' => 'AI Outfit & Lookbook Sorter',
            'sampleProducts' => $sampleProducts,
        ]);
    }

    public function runAiSort() {
        $raw = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
        $theme = trim((string)($raw['theme'] ?? 'Curated Bridal & Wedding Occasion Lookbooks'));
        $products = $this->searchCatalog((string)($raw['query'] ?? ''), 'all', 30);

        if (empty($products)) {
            $this->json(['ok' => false, 'error' => 'No products found to organize.'], 400);
        }

        $listText = implode("\n", array_map(fn($p) => "- {$p['type']}#{$p['id']} [{$p['sku']}] {$p['name']} (Rent ₹{$p['rent_price']} / Buy ₹{$p['sales_price']})", $products));
        $prompt = "You are a Senior Luxury Indian Bridal Stylist for Sri Shringarr.\n"
            . "Group these live products into 3 cohesive Outfit & Jewellery Lookbooks aligned with theme: '{$theme}'.\n\n"
            . "Catalog Pool:\n{$listText}\n\n"
            . "Return ONLY valid JSON:\n"
            . "{\"lookbooks\": [{\"title\": \"Lookbook Title\", \"occasion\": \"Sangeet | Bridal | Reception | Haldi\", \"description\": \"2-sentence styling story\", \"item_refs\": [\"garments#123\", \"jewellery#456\"]}]}";

        $gem = new SeoGeminiService();
        $res = $gem->generate($prompt, true, 0.45, 60, 'smart');
        if (empty($res['ok'])) {
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gemini error'], 500);
        }

        $byRef = [];
        foreach ($products as $p) {
            $byRef[$p['type'] . '#' . $p['id']] = $p;
        }

        $groups = $res['data']['lookbooks'] ?? [];
        $enriched = [];
        foreach ($groups as $g) {
            $matched = [];
            foreach (($g['item_refs'] ?? []) as $ref) {
                if (isset($byRef[$ref])) $matched[] = $byRef[$ref];
            }
            if (!empty($matched)) {
                $enriched[] = [
                    'title' => (string)($g['title'] ?? 'Lookbook'),
                    'occasion' => (string)($g['occasion'] ?? 'Bridal'),
                    'description' => (string)($g['description'] ?? ''),
                    'cover_image' => $matched[0]['image_url'] ?? '',
                    'items' => $matched,
                ];
            }
        }

        $this->json(['ok' => true, 'lookbooks' => $enriched, 'model' => $res['model'] ?? '']);
    }

    public function saveAiLookbook() {
        $in = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
        $title = trim((string)($in['title'] ?? ''));
        $occasion = trim((string)($in['occasion'] ?? 'Bridal'));
        $desc = trim((string)($in['description'] ?? ''));
        $cover = trim((string)($in['cover_image'] ?? ''));
        $items = is_array($in['items'] ?? null) ? $in['items'] : [];
        if ($title === '') $this->json(['ok' => false, 'error' => 'Title required'], 400);

        $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $title), '-')) ?: ('lookbook-' . time());
        $stmt = mysqli_prepare($this->db, "INSERT INTO studio_lookbooks (title, slug, occasion, description, cover_image, is_published) VALUES (?, ?, ?, ?, ?, 1)");
        mysqli_stmt_bind_param($stmt, "sssss", $title, $slug, $occasion, $desc, $cover);
        $ok = @mysqli_stmt_execute($stmt);
        $id = $ok ? (int)mysqli_insert_id($this->db) : 0;
        mysqli_stmt_close($stmt);

        if ($id > 0 && !empty($items)) {
            $ins = mysqli_prepare($this->db, "INSERT INTO studio_lookbook_items (lookbook_id, product_type, product_id, sku, product_name, image_url, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($items as $idx => $it) {
                $pt = ($it['type'] ?? '') === 'garments' ? 'garments' : 'jewellery';
                $pid = (int)($it['id'] ?? 0);
                $sku = (string)($it['sku'] ?? '');
                $pn = (string)($it['name'] ?? '');
                $iu = (string)($it['image_url'] ?? '');
                if ($pid > 0 && $ins) {
                    mysqli_stmt_bind_param($ins, "isisssi", $id, $pt, $pid, $sku, $pn, $iu, $idx);
                    @mysqli_stmt_execute($ins);
                }
            }
            if ($ins) mysqli_stmt_close($ins);
        }

        $this->json(['ok' => ($id > 0), 'id' => $id]);
    }
}
