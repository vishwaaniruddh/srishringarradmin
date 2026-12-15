<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use Models\SeoAgentModel;

class SystemController extends Controller {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection('con');
    }

    public function index() { $this->cache(); }

    public function cache() {
        $flash = '';
        $cacheDirs = [
            'new_admin/cache' => __DIR__ . '/../cache',
            'API/cache' => __DIR__ . '/../../API/cache',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['act'] ?? '';
            if ($act === 'purge_all') {
                $removed = 0;
                foreach ($cacheDirs as $dir) {
                    if (is_dir($dir)) {
                        foreach (glob($dir . '/*') ?: [] as $file) {
                            if (is_file($file) && @unlink($file)) $removed++;
                        }
                    }
                }
                if (function_exists('opcache_reset')) @opcache_reset();
                $flash = "Purged {$removed} cache file(s) across admin & API.";
            } elseif ($act === 'purge_single') {
                $target = (string)($_POST['file_path'] ?? '');
                $realTarget = realpath($target);
                foreach ($cacheDirs as $dir) {
                    $realDir = realpath($dir);
                    if ($realTarget && $realDir && str_starts_with($realTarget, $realDir) && is_file($realTarget)) {
                        @unlink($realTarget);
                        $flash = 'Cache file deleted: ' . basename($realTarget);
                        break;
                    }
                }
            } elseif ($act === 'warm_sitemap') {
                $seoModel = new SeoAgentModel();
                $xml = $seoModel->buildSitemapXml('https://www.srishringarr.com', 2500);
                $rootPath = realpath(__DIR__ . '/../../') ?: dirname(__DIR__, 2);
                @file_put_contents($rootPath . DIRECTORY_SEPARATOR . 'sitemap.xml', $xml);
                $flash = 'Warmed sitemap.xml (' . number_format(strlen($xml)) . ' bytes).';
            }
        }

        $cacheFiles = [];
        foreach ($cacheDirs as $label => $dir) {
            if (is_dir($dir)) {
                foreach (glob($dir . '/*') ?: [] as $f) {
                    if (is_file($f)) {
                        $cacheFiles[] = [
                            'group' => $label,
                            'name' => basename($f),
                            'path' => $f,
                            'size' => filesize($f),
                            'mtime' => date('Y-m-d H:i:s', filemtime($f)),
                        ];
                    }
                }
            }
        }

        $rootPath = realpath(__DIR__ . '/../../') ?: dirname(__DIR__, 2);
        $sitemapFile = $rootPath . DIRECTORY_SEPARATOR . 'sitemap.xml';
        $sitemapInfo = file_exists($sitemapFile)
            ? ['exists' => true, 'size' => filesize($sitemapFile), 'mtime' => date('Y-m-d H:i:s', filemtime($sitemapFile))]
            : ['exists' => false, 'size' => 0, 'mtime' => '-'];

        $this->view('system/index', [
            'mode' => 'cache',
            'pageTitle' => 'Cache Manager',
            'cacheFiles' => $cacheFiles,
            'sitemapInfo' => $sitemapInfo,
            'flash' => $flash,
        ]);
    }

    public function masters() {
        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS logistics_partners (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            tracking_url_template VARCHAR(255) DEFAULT '',
            support_phone VARCHAR(40) DEFAULT '',
            status ENUM('active','inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $rawTab = trim((string)($_GET['tab'] ?? 'city'));
        $tab = in_array($rawTab, ['city', 'state', 'logistics'], true) ? $rawTab : 'city';
        $search = trim((string)($_GET['s'] ?? ''));
        $flash = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['act'] ?? '';
            if ($tab === 'city') {
                if ($act === 'add') {
                    $name = trim((string)($_POST['name'] ?? ''));
                    $stateId = (int)($_POST['state_id'] ?? 0);
                    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
                    if ($name !== '' && $stateId > 0) {
                        $stmt = mysqli_prepare($this->db, "INSERT INTO cities (name, state_id, country_id, status) VALUES (?, ?, 1, ?)");
                        mysqli_stmt_bind_param($stmt, "sis", $name, $stateId, $status);
                        @mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $flash = "City '{$name}' added.";
                    }
                } elseif ($act === 'toggle') {
                    $id = (int)($_POST['id'] ?? 0);
                    $st = ($_POST['status'] ?? 'active') === 'active' ? 'active' : 'inactive';
                    @mysqli_query($this->db, "UPDATE cities SET status='$st' WHERE id=$id");
                } elseif ($act === 'delete') {
                    $id = (int)($_POST['id'] ?? 0);
                    @mysqli_query($this->db, "DELETE FROM cities WHERE id=$id LIMIT 1");
                }
            } elseif ($tab === 'state') {
                if ($act === 'add') {
                    $name = trim((string)($_POST['name'] ?? ''));
                    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
                    if ($name !== '') {
                        $stmt = mysqli_prepare($this->db, "INSERT INTO states (name, country_id, status) VALUES (?, 1, ?)");
                        mysqli_stmt_bind_param($stmt, "ss", $name, $status);
                        @mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $flash = "State '{$name}' added.";
                    }
                } elseif ($act === 'toggle') {
                    $id = (int)($_POST['id'] ?? 0);
                    $st = ($_POST['status'] ?? 'active') === 'active' ? 'active' : 'inactive';
                    @mysqli_query($this->db, "UPDATE states SET status='$st' WHERE id=$id");
                } elseif ($act === 'delete') {
                    $id = (int)($_POST['id'] ?? 0);
                    @mysqli_query($this->db, "DELETE FROM states WHERE id=$id LIMIT 1");
                }
            } elseif ($tab === 'logistics') {
                if ($act === 'add') {
                    $name = trim((string)($_POST['name'] ?? ''));
                    $tpl = trim((string)($_POST['tracking_url_template'] ?? ''));
                    $phone = trim((string)($_POST['support_phone'] ?? ''));
                    if ($name !== '') {
                        $stmt = mysqli_prepare($this->db, "INSERT INTO logistics_partners (name, tracking_url_template, support_phone, status) VALUES (?, ?, ?, 'active')");
                        mysqli_stmt_bind_param($stmt, "sss", $name, $tpl, $phone);
                        @mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $flash = "Logistics partner '{$name}' added.";
                    }
                } elseif ($act === 'delete') {
                    $id = (int)($_POST['id'] ?? 0);
                    @mysqli_query($this->db, "DELETE FROM logistics_partners WHERE id=$id LIMIT 1");
                }
            }
        }

        $states = [];
        $sr = @mysqli_query($this->db, "SELECT id, name, status FROM states ORDER BY name ASC");
        if ($sr) while ($r = mysqli_fetch_assoc($sr)) $states[] = $r;

        $rows = [];
        if ($tab === 'city') {
            $where = $search !== '' ? ("WHERE c.name LIKE '%" . mysqli_real_escape_string($this->db, $search) . "%' OR IFNULL(s.name,'') LIKE '%" . mysqli_real_escape_string($this->db, $search) . "%'") : '';
            $cr = @mysqli_query($this->db, "SELECT c.id, c.name, c.status, IFNULL(s.name,'-') AS state_name FROM cities c LEFT JOIN states s ON c.state_id = s.id {$where} ORDER BY c.id DESC LIMIT 100");
            if ($cr) while ($r = mysqli_fetch_assoc($cr)) $rows[] = $r;
        } elseif ($tab === 'state') {
            $rows = $search !== '' ? array_values(array_filter($states, fn($s) => stripos($s['name'], $search) !== false)) : $states;
        } else {
            $lr = @mysqli_query($this->db, "SELECT * FROM logistics_partners ORDER BY id DESC");
            if ($lr) while ($r = mysqli_fetch_assoc($lr)) $rows[] = $r;
        }

        $this->view('system/index', [
            'mode' => 'masters',
            'pageTitle' => 'Location & Logistics Masters',
            'tab' => $tab,
            'search' => $search,
            'states' => $states,
            'rows' => $rows,
            'flash' => $flash,
        ]);
    }
}
