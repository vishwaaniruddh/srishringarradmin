<?php
namespace Controllers;

use Core\Controller;
use Models\ProductModel;

class AnalyticsController extends Controller {

    private function resolveDateRange(): array {
        $preset = isset($_GET['preset']) ? trim((string)$_GET['preset']) : (isset($_GET['range']) ? trim((string)$_GET['range']) : '7days');
        $startDate = isset($_GET['start_date']) ? trim((string)$_GET['start_date']) : '';
        $endDate = isset($_GET['end_date']) ? trim((string)$_GET['end_date']) : '';

        if ($preset && $startDate === '' && $endDate === '') {
            $today = date('Y-m-d');
            if ($preset === 'today') {
                $startDate = $today;
                $endDate = $today;
            } elseif ($preset === '7days') {
                $startDate = date('Y-m-d', strtotime('-6 days'));
                $endDate = $today;
            } elseif ($preset === '30days') {
                $startDate = date('Y-m-d', strtotime('-29 days'));
                $endDate = $today;
            } elseif ($preset === '90days') {
                $startDate = date('Y-m-d', strtotime('-89 days'));
                $endDate = $today;
            } elseif ($preset === 'all') {
                $startDate = '';
                $endDate = '';
            }
        }
        if ($startDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) $startDate = '';
        if ($endDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) $endDate = '';

        return ['preset' => $preset ?: '7days', 'start' => $startDate, 'end' => $endDate];
    }

    private function streamCsv(string $filename, array $headers, array $rows): void {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }

    public function products() {
        $db = \Core\Database::getConnection('con');
        $range = $this->resolveDateRange();
        $search = trim((string)($_GET['s'] ?? ''));

        $conds = ["event_type = 'product_view'", "target_id IS NOT NULL"];
        $cartConds = ["event_type = 'cart_add'", "target_id IS NOT NULL"];
        if ($range['start'] !== '') {
            $sEsc = mysqli_real_escape_string($db, $range['start'] . ' 00:00:00');
            $conds[] = "created_at >= '$sEsc'";
            $cartConds[] = "created_at >= '$sEsc'";
        }
        if ($range['end'] !== '') {
            $eEsc = mysqli_real_escape_string($db, $range['end'] . ' 23:59:59');
            $conds[] = "created_at <= '$eEsc'";
            $cartConds[] = "created_at <= '$eEsc'";
        }

        // Map cart adds by target_id + target_type
        $cartMap = [];
        $cartRes = @mysqli_query($db, "SELECT target_id, IFNULL(target_type,'') AS tt, COUNT(*) AS cnt FROM analytics_events WHERE " . implode(' AND ', $cartConds) . " GROUP BY target_id, tt");
        if ($cartRes) {
            while ($cr = mysqli_fetch_assoc($cartRes)) {
                $k = ((int)$cr['target_id']) . ':' . $cr['tt'];
                $cartMap[$k] = (int)$cr['cnt'];
            }
        }

        $sql = "SELECT target_id, IFNULL(target_type,'') AS target_type, MAX(page_path) AS page_path,
                COUNT(*) AS views, COUNT(DISTINCT session_id) AS unique_visitors
                FROM analytics_events WHERE " . implode(' AND ', $conds) . "
                GROUP BY target_id, target_type ORDER BY views DESC LIMIT 150";
        $res = @mysqli_query($db, $sql);
        $items = [];
        $totalViews = 0;
        $totalCartAdds = 0;
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $pid = (int)$row['target_id'];
                $tt = strtolower((string)$row['target_type']);
                $name = '';
                $sku = '';
                $imgPath = '';

                if ($tt === 'garments' || $tt === 'garment') {
                    $pr = @mysqli_query($db, "SELECT gproduct_name, ss_product_name, gproduct_code FROM garment_product WHERE gproduct_id = $pid LIMIT 1");
                    if ($pr && ($p = mysqli_fetch_assoc($pr))) {
                        $name = $p['ss_product_name'] ?: $p['gproduct_name'];
                        $sku = $p['gproduct_code'];
                    }
                    $ir = @mysqli_query($db, "SELECT img_name FROM product_images_new WHERE gproduct_id = $pid ORDER BY rank ASC LIMIT 1");
                } else {
                    $pr = @mysqli_query($db, "SELECT product_name, ss_product_name, product_code FROM product WHERE product_id = $pid LIMIT 1");
                    if ($pr && ($p = mysqli_fetch_assoc($pr))) {
                        $name = $p['ss_product_name'] ?: $p['product_name'];
                        $sku = $p['product_code'];
                    }
                    $ir = @mysqli_query($db, "SELECT img_name FROM product_images_new WHERE product_id = $pid ORDER BY rank ASC LIMIT 1");
                }

                if ($name === '') {
                    $slug = preg_replace('/-\d+$/', '', basename((string)$row['page_path']));
                    $name = ucwords(str_replace('-', ' ', $slug)) ?: "Product #{$pid}";
                }
                if (isset($ir) && $ir && ($img = mysqli_fetch_assoc($ir)) && !empty($img['img_name'])) {
                    $imgPath = 'https://srishringarr.com/yn/uploads/' . ltrim((string)$img['img_name'], '/');
                }

                if ($search !== '' && stripos($name, $search) === false && stripos((string)$sku, $search) === false && (string)$pid !== $search) {
                    continue;
                }

                $views = (int)$row['views'];
                $uv = (int)$row['unique_visitors'];
                $carts = $cartMap[$pid . ':' . $row['target_type']] ?? 0;
                $conv = $uv > 0 ? round(($carts / $uv) * 100, 1) : 0.0;
                $totalViews += $views;
                $totalCartAdds += $carts;

                $items[] = [
                    'id' => $pid,
                    'type' => $tt ?: 'product',
                    'sku' => $sku ?: '-',
                    'name' => $name,
                    'image_url' => $imgPath,
                    'page_url' => 'https://www.srishringarr.com' . ($row['page_path'] ?: "/product/{$pid}"),
                    'views' => $views,
                    'unique_visitors' => $uv,
                    'cart_adds' => $carts,
                    'conversion_rate' => $conv,
                ];
            }
        }

        if (($_GET['export'] ?? '') === 'csv') {
            $csvRows = [];
            foreach ($items as $i => $it) {
                $csvRows[] = [$i + 1, $it['sku'], $it['name'], $it['type'], $it['views'], $it['unique_visitors'], $it['cart_adds'], $it['conversion_rate'] . '%', $it['page_url']];
            }
            $this->streamCsv('product_analytics_' . date('Y-m-d') . '.csv', ['#', 'SKU', 'Product Name', 'Type', 'Views', 'Unique Shoppers', 'Cart Adds', 'Conversion Rate', 'URL'], $csvRows);
        }

        $this->view('analytics/subpages', [
            'mode' => 'products',
            'pageTitle' => 'Product Analytics',
            'range' => $range,
            'search' => $search,
            'items' => $items,
            'totalViews' => $totalViews,
            'totalCartAdds' => $totalCartAdds,
        ]);
    }

    public function categories() {
        $db = \Core\Database::getConnection('con');
        $range = $this->resolveDateRange();
        $conds = ["event_type = 'category_view'"];
        if ($range['start'] !== '') $conds[] = "created_at >= '" . mysqli_real_escape_string($db, $range['start'] . ' 00:00:00') . "'";
        if ($range['end'] !== '') $conds[] = "created_at <= '" . mysqli_real_escape_string($db, $range['end'] . ' 23:59:59') . "'";

        $sql = "SELECT page_path, IFNULL(metadata,'') AS metadata, COUNT(*) AS views, COUNT(DISTINCT session_id) AS unique_visitors
                FROM analytics_events WHERE " . implode(' AND ', $conds) . "
                GROUP BY page_path, metadata ORDER BY views DESC LIMIT 120";
        $res = @mysqli_query($db, $sql);
        $agg = [];
        $totalViews = 0;
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $meta = json_decode((string)$row['metadata'], true);
                $label = trim((string)($meta['categoryLabel'] ?? ''));
                if ($label === '') {
                    $parts = array_values(array_filter(explode('/', trim((string)$row['page_path'], '/'))));
                    if (count($parts) > 1) array_shift($parts);
                    $label = ucwords(str_replace('-', ' ', implode(' / ', $parts))) ?: 'Shop All';
                }
                $key = strtolower($label);
                if (!isset($agg[$key])) {
                    $agg[$key] = ['label' => $label, 'path' => $row['page_path'], 'views' => 0, 'unique_visitors' => 0];
                }
                $agg[$key]['views'] += (int)$row['views'];
                $agg[$key]['unique_visitors'] += (int)$row['unique_visitors'];
                $totalViews += (int)$row['views'];
            }
        }
        $items = array_values($agg);
        usort($items, fn($a, $b) => $b['views'] <=> $a['views']);

        if (($_GET['export'] ?? '') === 'csv') {
            $csvRows = [];
            foreach ($items as $i => $it) {
                $share = $totalViews > 0 ? round(($it['views'] / $totalViews) * 100, 1) . '%' : '0%';
                $csvRows[] = [$i + 1, $it['label'], $it['path'], $it['views'], $it['unique_visitors'], $share];
            }
            $this->streamCsv('category_analytics_' . date('Y-m-d') . '.csv', ['#', 'Category / Collection', 'Path', 'Views', 'Unique Shoppers', 'Traffic Share'], $csvRows);
        }

        $this->view('analytics/subpages', [
            'mode' => 'categories',
            'pageTitle' => 'Category Analytics',
            'range' => $range,
            'items' => $items,
            'totalViews' => $totalViews,
        ]);
    }

    public function pages() {
        $db = \Core\Database::getConnection('con');
        $range = $this->resolveDateRange();
        $tab = trim((string)($_GET['tab'] ?? 'all'));
        $search = trim((string)($_GET['s'] ?? ''));

        $conds = ["1=1"];
        if ($range['start'] !== '') $conds[] = "created_at >= '" . mysqli_real_escape_string($db, $range['start'] . ' 00:00:00') . "'";
        if ($range['end'] !== '') $conds[] = "created_at <= '" . mysqli_real_escape_string($db, $range['end'] . ' 23:59:59') . "'";
        if ($tab === 'products') $conds[] = "page_path LIKE '/product/%'";
        elseif ($tab === 'categories') $conds[] = "(page_path LIKE '/bridal%' OR page_path LIKE '/jewellery%' OR page_path LIKE '/collections%')";
        elseif ($tab === 'blogs') $conds[] = "page_path LIKE '/blogs%'";
        elseif ($tab === 'searches') $conds[] = "(event_type = 'search' OR page_path LIKE '%?q=%')";
        if ($search !== '') $conds[] = "page_path LIKE '%" . mysqli_real_escape_string($db, $search) . "%'";

        $rows = [];
        $totalViews = 0;
        if ($tab === 'searches') {
            $sq = "SELECT page_path, IFNULL(metadata,'') AS metadata, COUNT(*) AS hits, COUNT(DISTINCT session_id) AS sessions, MAX(created_at) AS last_at
                   FROM analytics_events WHERE " . implode(' AND ', $conds) . " GROUP BY page_path, metadata ORDER BY hits DESC LIMIT 120";
            $res = @mysqli_query($db, $sq);
            $qAgg = [];
            if ($res) {
                while ($r = mysqli_fetch_assoc($res)) {
                    $m = json_decode((string)$r['metadata'], true);
                    $q = trim((string)($m['query'] ?? ''));
                    if ($q === '' && str_contains((string)$r['page_path'], '?')) {
                        parse_str(parse_url((string)$r['page_path'], PHP_URL_QUERY) ?? '', $qs);
                        $q = trim((string)($qs['q'] ?? ''));
                    }
                    if ($q === '') continue;
                    $kl = strtolower($q);
                    if (!isset($qAgg[$kl])) {
                        $qAgg[$kl] = ['path' => $q, 'results' => (int)($m['resultsCount'] ?? 0), 'views' => 0, 'sessions' => 0, 'last_at' => $r['last_at']];
                    }
                    $qAgg[$kl]['views'] += (int)$r['hits'];
                    $qAgg[$kl]['sessions'] += (int)$r['sessions'];
                    $totalViews += (int)$r['hits'];
                }
            }
            $rows = array_values($qAgg);
            usort($rows, fn($a, $b) => $b['views'] <=> $a['views']);
        } else {
            $sql = "SELECT page_path AS path, COUNT(*) AS views, COUNT(DISTINCT session_id) AS sessions, MAX(created_at) AS last_at
                    FROM analytics_events WHERE " . implode(' AND ', $conds) . "
                    GROUP BY page_path ORDER BY views DESC LIMIT 150";
            $res = @mysqli_query($db, $sql);
            if ($res) {
                while ($r = mysqli_fetch_assoc($res)) {
                    $r['views'] = (int)$r['views'];
                    $r['sessions'] = (int)$r['sessions'];
                    $totalViews += $r['views'];
                    $rows[] = $r;
                }
            }
        }

        if (($_GET['export'] ?? '') === 'csv') {
            $csvRows = [];
            foreach ($rows as $i => $r) {
                $csvRows[] = [$i + 1, $r['path'], $r['views'], $r['sessions'], $r['last_at'] ?? ''];
            }
            $this->streamCsv('pages_analytics_' . $tab . '_' . date('Y-m-d') . '.csv', ['#', $tab === 'searches' ? 'Search Term' : 'Page Path', 'Hits', 'Unique Sessions', 'Last Seen'], $csvRows);
        }

        $this->view('analytics/subpages', [
            'mode' => 'pages',
            'pageTitle' => 'Pages & Search Analytics',
            'range' => $range,
            'tab' => $tab,
            'search' => $search,
            'items' => $rows,
            'totalViews' => $totalViews,
        ]);
    }

    public function campaigns() {
        $db = \Core\Database::getConnection('con');
        $range = $this->resolveDateRange();
        $conds = ["(page_path LIKE '%utm_%' OR page_path LIKE '%fbclid%' OR page_path LIKE '%gclid%' OR IFNULL(metadata,'') LIKE '%utm%' OR IFNULL(metadata,'') LIKE '%referrer%')"];
        if ($range['start'] !== '') $conds[] = "created_at >= '" . mysqli_real_escape_string($db, $range['start'] . ' 00:00:00') . "'";
        if ($range['end'] !== '') $conds[] = "created_at <= '" . mysqli_real_escape_string($db, $range['end'] . ' 23:59:59') . "'";

        $sql = "SELECT page_path, IFNULL(metadata,'') AS metadata, session_id, event_type, created_at
                FROM analytics_events WHERE " . implode(' AND ', $conds) . " ORDER BY id DESC LIMIT 1500";
        $res = @mysqli_query($db, $sql);
        $agg = [];
        $totalHits = 0;
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $meta = json_decode((string)$r['metadata'], true) ?: [];
                $qs = [];
                if (str_contains((string)$r['page_path'], '?')) {
                    parse_str(parse_url((string)$r['page_path'], PHP_URL_QUERY) ?? '', $qs);
                }
                $src = trim((string)($qs['utm_source'] ?? $meta['utm_source'] ?? (str_contains((string)$r['page_path'], 'fbclid') ? 'facebook' : (str_contains((string)$r['page_path'], 'gclid') ? 'google' : ($meta['referrer'] ?? 'direct')))));
                $med = trim((string)($qs['utm_medium'] ?? $meta['utm_medium'] ?? ($src === 'facebook' ? 'cpc' : '-')));
                $camp = trim((string)($qs['utm_campaign'] ?? $meta['utm_campaign'] ?? '(none)'));
                $key = strtolower($src . '|' . $med . '|' . $camp);
                if (!isset($agg[$key])) {
                    $agg[$key] = ['source' => $src, 'medium' => $med, 'campaign' => $camp, 'hits' => 0, 'sessions' => [], 'landing' => strtok((string)$r['page_path'], '?')];
                }
                $agg[$key]['hits']++;
                $agg[$key]['sessions'][$r['session_id']] = true;
                $totalHits++;
            }
        }
        $items = [];
        foreach ($agg as $a) {
            $a['unique_visitors'] = count($a['sessions']);
            unset($a['sessions']);
            $items[] = $a;
        }
        usort($items, fn($a, $b) => $b['hits'] <=> $a['hits']);

        if (($_GET['export'] ?? '') === 'csv') {
            $csvRows = [];
            foreach ($items as $i => $it) {
                $csvRows[] = [$i + 1, $it['source'], $it['medium'], $it['campaign'], $it['landing'], $it['hits'], $it['unique_visitors']];
            }
            $this->streamCsv('campaign_analytics_' . date('Y-m-d') . '.csv', ['#', 'Source', 'Medium', 'Campaign', 'Landing Page', 'Hits', 'Unique Visitors'], $csvRows);
        }

        $this->view('analytics/subpages', [
            'mode' => 'campaigns',
            'pageTitle' => 'Campaigns & Traffic Sources',
            'range' => $range,
            'items' => $items,
            'totalHits' => $totalHits,
        ]);
    }

    public function checkoutVisitors() {
        $db = \Core\Database::getConnection('con');
        @mysqli_query($db, "CREATE TABLE IF NOT EXISTS checkout_visitors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_token VARCHAR(80) DEFAULT NULL,
            customer_name VARCHAR(150) DEFAULT NULL,
            customer_email VARCHAR(150) DEFAULT NULL,
            customer_phone VARCHAR(40) DEFAULT NULL,
            cart_items_count INT DEFAULT 0,
            cart_total DECIMAL(10,2) DEFAULT 0.00,
            coupon_code VARCHAR(50) DEFAULT NULL,
            shipping_address TEXT DEFAULT NULL,
            status VARCHAR(30) DEFAULT 'visited',
            order_id INT DEFAULT NULL,
            device_type VARCHAR(50) DEFAULT NULL,
            ip_address VARCHAR(60) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action_type'] ?? '') === 'delete_visitor') {
            $delId = (int)($_POST['id'] ?? 0);
            if ($delId > 0) @mysqli_query($db, "DELETE FROM checkout_visitors WHERE id = $delId LIMIT 1");
            header('Location: index.php?controller=analytics&action=checkoutVisitors');
            exit;
        }

        $range = $this->resolveDateRange();
        $statusFilter = trim((string)($_GET['status'] ?? 'all'));
        $search = trim((string)($_GET['s'] ?? ''));

        $items = [];
        // 1. Read direct checkout_visitors rows first
        $cvRes = @mysqli_query($db, "SELECT * FROM checkout_visitors ORDER BY id DESC LIMIT 100");
        $hasDirectRows = ($cvRes && mysqli_num_rows($cvRes) > 0);
        if ($hasDirectRows) {
            while ($r = mysqli_fetch_assoc($cvRes)) {
                $isAbandoned = (in_array($r['status'], ['visited', 'payment_initiated'], true) && empty($r['order_id']) && strtotime((string)$r['updated_at']) <= time() - 1800);
                $items[] = [
                    'source' => 'table',
                    'id' => (int)$r['id'],
                    'session' => $r['session_token'] ?: ('CV-' . $r['id']),
                    'customer' => $r['customer_name'] ?: 'Guest Shopper',
                    'phone' => trim((string)($r['customer_phone'] ?? '')),
                    'contact' => trim(($r['customer_phone'] ?: '') . ' ' . ($r['customer_email'] ?: '')),
                    'items_count' => (int)$r['cart_items_count'],
                    'cart_total' => (float)$r['cart_total'],
                    'coupon' => $r['coupon_code'] ?: '-',
                    'status' => $isAbandoned ? 'abandoned' : ($r['status'] ?: 'visited'),
                    'order_id' => (int)($r['order_id'] ?? 0),
                    'created_at' => $r['created_at'],
                ];
            }
        }

        // 2. Also hydrate from live analytics_events checkout_start & cart_add funnel so real traffic appears automatically!
        $evConds = ["event_type IN ('checkout_start','cart_add')"];
        if ($range['start'] !== '') $evConds[] = "created_at >= '" . mysqli_real_escape_string($db, $range['start'] . ' 00:00:00') . "'";
        if ($range['end'] !== '') $evConds[] = "created_at <= '" . mysqli_real_escape_string($db, $range['end'] . ' 23:59:59') . "'";
        $evSql = "SELECT session_id, MAX(CASE WHEN event_type='checkout_start' THEN 1 ELSE 0 END) AS started_checkout,
                  COUNT(CASE WHEN event_type='cart_add' THEN 1 END) AS cart_items,
                  MAX(created_at) AS last_at,
                  GROUP_CONCAT(metadata SEPARATOR '|||') AS metas
                  FROM analytics_events WHERE " . implode(' AND ', $evConds) . "
                  GROUP BY session_id HAVING started_checkout = 1 OR cart_items > 0 ORDER BY last_at DESC LIMIT 100";
        $evRes = @mysqli_query($db, $evSql);
        if ($evRes) {
            while ($r = mysqli_fetch_assoc($evRes)) {
                $estTotal = 0.0;
                foreach (explode('|||', (string)$r['metas']) as $mj) {
                    $md = json_decode($mj, true);
                    if (is_array($md) && isset($md['price'])) $estTotal += (float)$md['price'];
                }
                $started = ((int)$r['started_checkout'] === 1);
                $isAbandoned = (strtotime((string)$r['last_at']) <= time() - 1800);
                $items[] = [
                    'source' => 'events',
                    'id' => 0,
                    'session' => substr((string)$r['session_id'], 0, 14),
                    'customer' => $started ? 'Checkout Shopper' : 'Cart Shopper',
                    'phone' => '',
                    'contact' => 'Session ' . substr((string)$r['session_id'], 0, 8),
                    'items_count' => max(1, (int)$r['cart_items']),
                    'cart_total' => $estTotal,
                    'coupon' => '-',
                    'status' => $isAbandoned ? 'abandoned' : ($started ? 'payment_initiated' : 'visited'),
                    'order_id' => 0,
                    'created_at' => $r['last_at'],
                ];
            }
        }

        // Apply filters
        $filtered = [];
        $stats = ['total' => 0, 'abandoned' => 0, 'completed' => 0, 'checkout_started' => 0];
        foreach ($items as $it) {
            $stats['total']++;
            if ($it['status'] === 'abandoned') $stats['abandoned']++;
            if ($it['status'] === 'completed') $stats['completed']++;
            if ($it['status'] === 'payment_initiated') $stats['checkout_started']++;
            if ($statusFilter !== 'all' && $it['status'] !== $statusFilter) continue;
            if ($search !== '' && stripos($it['customer'] . ' ' . $it['contact'] . ' ' . $it['session'], $search) === false) continue;
            $filtered[] = $it;
        }

        if (($_GET['export'] ?? '') === 'csv') {
            $csvRows = [];
            foreach ($filtered as $i => $it) {
                $csvRows[] = [$i + 1, $it['created_at'], $it['session'], $it['customer'], $it['contact'], $it['items_count'], $it['cart_total'], $it['coupon'], $it['status'], $it['order_id'] ?: '-'];
            }
            $this->streamCsv('checkout_visitors_' . date('Y-m-d') . '.csv', ['#', 'Timestamp', 'Session', 'Customer', 'Contact', 'Items', 'Est Cart Total', 'Coupon', 'Status', 'Order ID'], $csvRows);
        }

        $this->view('analytics/subpages', [
            'mode' => 'checkout_visitors',
            'pageTitle' => 'Checkout Visitors & Abandoned Carts',
            'range' => $range,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'items' => $filtered,
            'stats' => $stats,
        ]);
    }

    public function index() {
        // Fetch database connections from framework Database helper
        $db = \Core\Database::getConnection('con');  // u464193275_srishrinjewels
        $db3 = \Core\Database::getConnection('con3'); // u464193275_srishringarr
        
        if (!$db) {
            die("Connection failed: database 'con' not available.");
        }

        // Date Filter handling
        $preset = isset($_GET['preset']) ? trim($_GET['preset']) : '';
        $startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
        $endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';

        if ($preset) {
            $today = date('Y-m-d');
            if ($preset === 'today') {
                $startDate = $today;
                $endDate = $today;
            } elseif ($preset === '7days') {
                $startDate = date('Y-m-d', strtotime('-6 days'));
                $endDate = $today;
            } elseif ($preset === '30days') {
                $startDate = date('Y-m-d', strtotime('-29 days'));
                $endDate = $today;
            } elseif ($preset === 'this_month') {
                $startDate = date('Y-m-01');
                $endDate = $today;
            } elseif ($preset === 'all') {
                $startDate = '';
                $endDate = '';
            }
        }

        // Validate date formats (Y-m-d)
        if ($startDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = '';
        }
        if ($endDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = '';
        }

        // Build SQL conditions
        $eventConditions = [];
        $rentConditions = [];

        if ($startDate) {
            $sEsc = mysqli_real_escape_string($db, $startDate . ' 00:00:00');
            $eventConditions[] = "created_at >= '$sEsc'";
            if ($db3) {
                $sEscRent = mysqli_real_escape_string($db3, $startDate . ' 00:00:00');
                $rentConditions[] = "bill_date >= '$sEscRent'";
            }
        }
        if ($endDate) {
            $eEsc = mysqli_real_escape_string($db, $endDate . ' 23:59:59');
            $eventConditions[] = "created_at <= '$eEsc'";
            if ($db3) {
                $eEscRent = mysqli_real_escape_string($db3, $endDate . ' 23:59:59');
                $rentConditions[] = "bill_date <= '$eEscRent'";
            }
        }

        $whereEvents = !empty($eventConditions) ? ' WHERE ' . implode(' AND ', $eventConditions) : '';
        $andEvents = !empty($eventConditions) ? ' AND ' . implode(' AND ', $eventConditions) : '';
        $whereRent = !empty($rentConditions) ? ' WHERE ' . implode(' AND ', $rentConditions) : '';

        // 1. General Metrics
        $sessQ = mysqli_query($db, "SELECT COUNT(DISTINCT session_id) FROM analytics_events{$whereEvents}");
        $totalSessions = $sessQ ? (int)mysqli_fetch_row($sessQ)[0] : 0;

        $pvQ = mysqli_query($db, "SELECT COUNT(*) FROM analytics_events{$whereEvents}");
        $totalPageViews = $pvQ ? (int)mysqli_fetch_row($pvQ)[0] : 0;

        $prodVQ = mysqli_query($db, "SELECT COUNT(*) FROM analytics_events WHERE event_type = 'product_view' AND target_id IS NOT NULL{$andEvents}");
        $totalProductViews = $prodVQ ? (int)mysqli_fetch_row($prodVQ)[0] : 0;

        // 2. Top Trending Products (from analytics_events where product_view has target_id)
        $topProducts = [];
        $topProdQ = mysqli_query($db, "
            SELECT target_id as product_id, target_type as product_type, page_path, COUNT(*) as view_count 
            FROM analytics_events 
            WHERE event_type = 'product_view' AND target_id IS NOT NULL{$andEvents} 
            GROUP BY target_id, target_type, page_path 
            ORDER BY view_count DESC 
            LIMIT 10
        ");
        if ($topProdQ) {
            while ($row = mysqli_fetch_assoc($topProdQ)) {
                $pid = (int)$row['product_id'];
                $type = $row['product_type'];

                // Get product name & SKU from DB
                $dbName = '';
                $dbSku = '';
                if ($type === 'jewellery') {
                    $pInfoQ = mysqli_query($db, "SELECT product_name, product_code FROM product WHERE product_id = $pid LIMIT 1");
                    if ($pInfoQ && $pInfo = mysqli_fetch_assoc($pInfoQ)) {
                        $dbName = $pInfo['product_name'] ?? '';
                        $dbSku = $pInfo['product_code'] ?? '';
                    }
                } else {
                    $pInfoQ = mysqli_query($db, "SELECT gproduct_name, gproduct_code FROM garment_product WHERE gproduct_id = $pid LIMIT 1");
                    if ($pInfoQ && $pInfo = mysqli_fetch_assoc($pInfoQ)) {
                        $dbName = $pInfo['gproduct_name'] ?? '';
                        $dbSku = $pInfo['gproduct_code'] ?? '';
                    }
                }

                // Fallback: extract name from page_path slug
                if (empty($dbName)) {
                    $slug = basename($row['page_path'] ?? '');
                    $slug = preg_replace('/-\d+$/', '', $slug);
                    $dbName = ucwords(str_replace('-', ' ', $slug));
                }

                // Get product image
                $imgField = ($type === 'jewellery') ? 'product_id' : 'gproduct_id';
                $imgQ = mysqli_query($db, "SELECT img_name FROM product_images_new WHERE $imgField = $pid ORDER BY rank ASC LIMIT 1");
                $imgRow = $imgQ ? mysqli_fetch_assoc($imgQ) : null;
                $imgPath = 'https://srishringarr.com/static/images/default.jpg';
                if ($imgRow && !empty($imgRow['img_name'])) {
                    $cleanImg = ltrim(str_replace(['../../yn/uploads', '../yn/uploads', '/yn/uploads'], '', $imgRow['img_name']), '/');
                    $imgPath = "https://srishringarr.com/yn/uploads/" . $cleanImg;
                }

                // Build live website URL from page_path
                $websiteUrl = 'https://srishringarr.com' . ($row['page_path'] ?? '');

                $row['product_name'] = $dbName;
                $row['product_sku'] = $dbSku;
                $row['image_url'] = $imgPath;
                $row['website_url'] = $websiteUrl;
                $topProducts[] = $row;
            }
        }

        // Enrich: per-product cart_add counts + unique visitors for conversion rate
        foreach ($topProducts as &$tp) {
            $tpId = (int)$tp['product_id'];
            $cartQ = mysqli_query($db, "SELECT COUNT(*) FROM analytics_events WHERE event_type = 'cart_add' AND target_id = $tpId{$andEvents}");
            $tp['cart_adds'] = $cartQ ? (int)mysqli_fetch_row($cartQ)[0] : 0;

            $uvQ = mysqli_query($db, "SELECT COUNT(DISTINCT session_id) FROM analytics_events WHERE event_type = 'product_view' AND target_id = $tpId{$andEvents}");
            $tp['unique_visitors'] = $uvQ ? (int)mysqli_fetch_row($uvQ)[0] : 0;
        }
        unset($tp);

        // 3. Top Search Queries — detect from ANY event with ?q= in page_path
        $topSearches = [];
        $topSearchQ = mysqli_query($db, "
            SELECT page_path, COUNT(*) as search_count 
            FROM analytics_events 
            WHERE page_path LIKE '%?q=%'{$andEvents} 
            GROUP BY page_path 
            ORDER BY search_count DESC 
            LIMIT 10
        ");
        if ($topSearchQ) {
            while ($row = mysqli_fetch_assoc($topSearchQ)) {
                $queryStr = '';
                $parsed = parse_url($row['page_path']);
                if (isset($parsed['query'])) {
                    parse_str($parsed['query'], $params);
                    $queryStr = $params['q'] ?? '';
                }
                if (!empty($queryStr)) {
                    $topSearches[] = [
                        'query' => $queryStr,
                        'results_count' => 0,
                        'search_count' => $row['search_count']
                    ];
                }
            }
        }

        // 4. Conversion Funnel Events
        $funnel = [
            'product_views' => $totalProductViews,
            'cart_adds' => 0,
            'checkout_starts' => 0,
            'purchases' => 0
        ];

        // Cart Adds
        $cartAddsQ = mysqli_query($db, "SELECT COUNT(*) FROM analytics_events WHERE event_type = 'cart_add'{$andEvents}");
        if ($cartAddsQ) {
            $funnel['cart_adds'] = (int)mysqli_fetch_row($cartAddsQ)[0];
        }

        // Checkout Starts
        $checkoutQ = mysqli_query($db, "SELECT COUNT(*) FROM analytics_events WHERE event_type = 'checkout_start'{$andEvents}");
        if ($checkoutQ) {
            $funnel['checkout_starts'] = (int)mysqli_fetch_row($checkoutQ)[0];
        }

        // Purchases (we pull from POS database)
        if ($db3) {
            $ordersQ = mysqli_query($db3, "SELECT COUNT(*) FROM phppos_rent{$whereRent}");
            if ($ordersQ) {
                $funnel['purchases'] = (int)mysqli_fetch_row($ordersQ)[0];
            }
        }

        // 5. Popular Categories
        $topCategories = [];
        $catQ = mysqli_query($db, "
            SELECT page_path, COUNT(*) as cat_count 
            FROM analytics_events 
            WHERE event_type = 'category_view'{$andEvents} 
            GROUP BY page_path 
            ORDER BY cat_count DESC 
            LIMIT 5
        ");
        if ($catQ) {
            while ($row = mysqli_fetch_assoc($catQ)) {
                // Extract readable label from path: /jewellery/earrings/antique → Earrings / Antique
                $parts = array_filter(explode('/', trim($row['page_path'], '/')));
                array_shift($parts); // remove "jewellery" or "bridal" prefix
                $label = ucwords(implode(' / ', array_map(function($p) {
                    return str_replace('-', ' ', $p);
                }, $parts)));
                if (empty($label)) {
                    // Root category page like /jewellery or /bridal
                    $root = trim($row['page_path'], '/');
                    $label = ucwords(str_replace('-', ' ', $root));
                }
                $topCategories[] = [
                    'label' => $label,
                    'count' => $row['cat_count'],
                    'website_url' => 'https://srishringarr.com' . $row['page_path']
                ];
            }
        }

        // 6. Session Activity Timeline — all sessions with their journeys
        $sessions = [];
        $sessListQ = mysqli_query($db, "
            SELECT session_id, 
                   MIN(created_at) as first_seen, 
                   MAX(created_at) as last_seen,
                   COUNT(*) as total_events 
            FROM analytics_events{$whereEvents} 
            GROUP BY session_id 
            ORDER BY last_seen DESC 
            LIMIT 20
        ");
        if ($sessListQ) {
            while ($sess = mysqli_fetch_assoc($sessListQ)) {
                $sid = mysqli_real_escape_string($db, $sess['session_id']);
                $eventsQ = mysqli_query($db, "
                    SELECT event_type, page_path, target_id, target_type, created_at 
                    FROM analytics_events 
                    WHERE session_id = '$sid'{$andEvents} 
                    ORDER BY created_at ASC
                ");
                $events = [];
                if ($eventsQ) {
                    while ($ev = mysqli_fetch_assoc($eventsQ)) {
                        // Enrich product_view events with SKU and website URL
                        if ($ev['event_type'] === 'product_view' && $ev['target_id']) {
                            $evPid = (int)$ev['target_id'];
                            $evSku = '';

                            // Try jewellery table first
                            $skuQ = mysqli_query($db, "SELECT product_code FROM product WHERE product_id = $evPid LIMIT 1");
                            if ($skuQ && $skuRow = mysqli_fetch_assoc($skuQ)) {
                                $evSku = $skuRow['product_code'] ?? '';
                            }

                            // Fallback: try garment table
                            if (empty($evSku)) {
                                $skuQ2 = mysqli_query($db, "SELECT gproduct_code FROM garment_product WHERE gproduct_id = $evPid LIMIT 1");
                                if ($skuQ2 && $skuRow2 = mysqli_fetch_assoc($skuQ2)) {
                                    $evSku = $skuRow2['gproduct_code'] ?? '';
                                }
                            }

                            $ev['product_sku'] = $evSku;
                            $ev['website_url'] = 'https://srishringarr.com' . ($ev['page_path'] ?? '');
                        }
                        $events[] = $ev;
                    }
                }
                $sess['events'] = $events;
                $sessions[] = $sess;
            }
        }

        // Render analytics dashboard
        $this->view('analytics/index', [
            'totalSessions' => $totalSessions,
            'totalPageViews' => $totalPageViews,
            'totalProductViews' => $totalProductViews,
            'topProducts' => $topProducts,
            'topSearches' => $topSearches,
            'funnel' => $funnel,
            'topCategories' => $topCategories,
            'sessions' => $sessions,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'preset' => $preset
        ]);
    }
}
