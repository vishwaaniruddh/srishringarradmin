<?php
namespace Controllers;

use Core\Controller;
use Core\Database;

class GoogleController extends Controller
{
    private $db;
    private $db3;

    public function __construct()
    {
        $this->db = Database::getConnection('con');
        $this->db3 = Database::getConnection('con3');
        $this->ensureSettingsTable();
    }

    private function ensureSettingsTable(): void
    {
        if (!$this->db) return;
        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS site_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function getSettings(): array
    {
        $defaults = [
            'ga4_measurement_id' => 'G-X8LZBGGKE2',
            'ga4_property_id' => '539543861',
            'ga4_account_id' => '396204523',
            'ga4_stream_id' => '14970768711',
            'gtm_container_id' => '253996536',
            'google_ads_id' => '',
            'meta_pixel_id' => '',
            'gmc_account_id' => '5937271630',
            'gmc_feed_url' => 'https://srishringarr.com/API/v1/google-merchant-feed.php',
            'gmc_handling_days' => '1-2',
            'gmc_transit_days' => '3-7',
            'gmc_return_days' => '7',
            'gsc_property' => 'sc-domain:srishringarr.com',
            'gsc_verification_code' => 'VBlncnaRUjO3vchtWm3WaS5cxePmYIcOqQpoD2lR-1I',
            'gsc_sitemap_url' => 'https://srishringarr.com/sitemap.xml',
            'gmc_last_feed_count' => '',
            'gmc_last_feed_checked_at' => '',
        ];

        if ($this->db) {
            $res = @mysqli_query($this->db, "SELECT setting_key, setting_value FROM site_settings");
            if ($res) {
                while ($row = mysqli_fetch_assoc($res)) {
                    $val = trim((string)$row['setting_value']);
                    if ($val !== '' || !isset($defaults[$row['setting_key']])) {
                        $defaults[$row['setting_key']] = $val;
                    }
                }
            }
        }
        return $defaults;
    }

    private function saveSettings(array $pairs): void
    {
        if (!$this->db) return;
        foreach ($pairs as $k => $v) {
            $stmt = mysqli_prepare($this->db, "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            if ($stmt) {
                $val = trim((string)$v);
                mysqli_stmt_bind_param($stmt, "ss", $k, $val);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
    }

    private function isLocalHost(): bool
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
        return str_contains($host, 'localhost') || str_contains($host, '127.0.0.1');
    }

    private function resolveDateRange(): array
    {
        $preset = trim((string)($_GET['preset'] ?? '30days'));
        $today = date('Y-m-d');
        $start = '';
        $end = $today;

        if ($preset === 'today') {
            $start = $today;
        } elseif ($preset === '7days') {
            $start = date('Y-m-d', strtotime('-6 days'));
        } elseif ($preset === '30days') {
            $start = date('Y-m-d', strtotime('-29 days'));
        } elseif ($preset === '90days') {
            $start = date('Y-m-d', strtotime('-89 days'));
        } else {
            $preset = 'all';
            $start = '';
            $end = '';
        }

        return ['preset' => $preset, 'start' => $start, 'end' => $end];
    }

    private function httpInspect(string $url, bool $headerOnly = false, int $timeout = 12): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'http_code' => 0, 'ttfb_ms' => 0, 'error' => 'cURL unavailable', 'headers' => [], 'body' => ''];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_NOBODY => $headerOnly,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'SriShringarrAdminInspector/1.0 (+https://srishringarr.com)',
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ttfbMs = (int)round((float)curl_getinfo($ch, CURLINFO_STARTTRANSFER_TIME) * 1000);
        $hdrSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        unset($ch);

        $rawHeaders = substr((string)$raw, 0, $hdrSize);
        $body = $headerOnly ? '' : substr((string)$raw, $hdrSize);
        $headers = [];
        foreach (preg_split('/\r?\n/', $rawHeaders) as $line) {
            if (strpos($line, ':') !== false) {
                [$hk, $hv] = explode(':', $line, 2);
                $headers[strtolower(trim($hk))] = trim($hv);
            }
        }

        return [
            'ok' => ($err === '' && $httpCode > 0),
            'http_code' => $httpCode,
            'ttfb_ms' => $ttfbMs,
            'error' => $err,
            'headers' => $headers,
            'body' => $body,
        ];
    }

    public function index(): void
    {
        $this->analytics();
    }

    public function analytics(): void
    {
        $flash = '';
        $tagVerify = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string)($_POST['act'] ?? '');
            if ($act === 'save_analytics') {
                $this->saveSettings([
                    'ga4_measurement_id' => trim((string)($_POST['ga4_measurement_id'] ?? 'G-X8LZBGGKE2')),
                    'ga4_property_id' => preg_replace('/[^0-9]/', '', (string)($_POST['ga4_property_id'] ?? '')),
                    'ga4_account_id' => preg_replace('/[^0-9]/', '', (string)($_POST['ga4_account_id'] ?? '')),
                    'ga4_stream_id' => preg_replace('/[^0-9]/', '', (string)($_POST['ga4_stream_id'] ?? '')),
                    'gtm_container_id' => trim((string)($_POST['gtm_container_id'] ?? '')),
                    'google_ads_id' => trim((string)($_POST['google_ads_id'] ?? '')),
                    'meta_pixel_id' => preg_replace('/[^0-9]/', '', (string)($_POST['meta_pixel_id'] ?? '')),
                ]);
                $flash = 'GA4, Tag Manager, and Ads IDs saved to `site_settings`.';
            } elseif ($act === 'verify_live_tag') {
                $settings = $this->getSettings();
                $targetUrl = trim((string)($_POST['verify_url'] ?? 'https://srishringarr.com/'));
                $res = $this->httpInspect($targetUrl, false, 12);
                $measId = $settings['ga4_measurement_id'] ?? 'G-X8LZBGGKE2';
                $tagVerify = [
                    'url' => $targetUrl,
                    'http_code' => $res['http_code'],
                    'ttfb_ms' => $res['ttfb_ms'],
                    'has_gtag' => $measId !== '' && str_contains($res['body'], $measId),
                    'has_send_page_view_false' => str_contains($res['body'], 'send_page_view: false'),
                    'has_gtm_script' => str_contains($res['body'], 'googletagmanager.com/gtag/js'),
                    'error' => $res['error'],
                ];
            }
        }

        $settings = $this->getSettings();
        $range = $this->resolveDateRange();

        $whereConds = ['1=1'];
        $orderConds = ["LOWER(IFNULL(status, '')) NOT IN ('cancelled','failed','refunded')"];
        if ($range['start'] !== '' && $this->db) {
            $sEsc = mysqli_real_escape_string($this->db, $range['start'] . ' 00:00:00');
            $whereConds[] = "created_at >= '$sEsc'";
            $orderConds[] = "date >= '$sEsc'";
        }
        if ($range['end'] !== '' && $this->db) {
            $eEsc = mysqli_real_escape_string($this->db, $range['end'] . ' 23:59:59');
            $whereConds[] = "created_at <= '$eEsc'";
            $orderConds[] = "date <= '$eEsc'";
        }
        $evWhere = implode(' AND ', $whereConds);
        $ordWhere = implode(' AND ', $orderConds);

        $kpis = [
            'total_events' => 0,
            'unique_sessions' => 0,
            'page_views' => 0,
            'product_views' => 0,
            'cart_adds' => 0,
            'checkout_starts' => 0,
            'searches' => 0,
            'orders_count' => 0,
            'orders_revenue' => 0.0,
            'abandoned_count' => 0,
        ];
        $eventBreakdown = [];
        $topProducts = [];
        $topPages = [];
        $topSources = [];

        if ($this->db) {
            $kr = @mysqli_query($this->db, "SELECT
                COUNT(*) AS total_events,
                COUNT(DISTINCT session_id) AS unique_sessions,
                SUM(CASE WHEN event_type = 'page_view' THEN 1 ELSE 0 END) AS page_views,
                SUM(CASE WHEN event_type = 'product_view' THEN 1 ELSE 0 END) AS product_views,
                SUM(CASE WHEN event_type = 'cart_add' THEN 1 ELSE 0 END) AS cart_adds,
                SUM(CASE WHEN event_type = 'checkout_start' THEN 1 ELSE 0 END) AS checkout_starts,
                SUM(CASE WHEN event_type = 'search' THEN 1 ELSE 0 END) AS searches
                FROM analytics_events WHERE $evWhere");
            if ($kr && ($row = mysqli_fetch_assoc($kr))) {
                foreach (['total_events', 'unique_sessions', 'page_views', 'product_views', 'cart_adds', 'checkout_starts', 'searches'] as $f) {
                    $kpis[$f] = (int)($row[$f] ?? 0);
                }
            }

            $or = @mysqli_query($this->db, "SELECT COUNT(*) AS cnt, IFNULL(SUM(CAST(total_amount AS DECIMAL(12,2))), 0) AS rev FROM Order_ent WHERE $ordWhere");
            if ($or && ($orow = mysqli_fetch_assoc($or))) {
                $kpis['orders_count'] = (int)($orow['cnt'] ?? 0);
                $kpis['orders_revenue'] = (float)($orow['rev'] ?? 0);
            }

            $ab = @mysqli_query($this->db, "SELECT COUNT(*) FROM checkout_visitors WHERE status IN ('visited','payment_initiated') AND (order_id IS NULL OR order_id = 0)");
            if ($ab) $kpis['abandoned_count'] = (int)mysqli_fetch_row($ab)[0];

            $ebRes = @mysqli_query($this->db, "SELECT event_type, COUNT(*) AS cnt, COUNT(DISTINCT session_id) AS sessions FROM analytics_events WHERE $evWhere GROUP BY event_type ORDER BY cnt DESC");
            if ($ebRes) {
                while ($r = mysqli_fetch_assoc($ebRes)) $eventBreakdown[] = $r;
            }

            $tpRes = @mysqli_query($this->db, "SELECT page_path, COUNT(*) AS views, COUNT(DISTINCT session_id) AS sessions FROM analytics_events WHERE $evWhere AND page_path IS NOT NULL AND page_path <> '' GROUP BY page_path ORDER BY views DESC LIMIT 15");
            if ($tpRes) {
                while ($r = mysqli_fetch_assoc($tpRes)) $topPages[] = $r;
            }

            $prodRes = @mysqli_query($this->db, "SELECT ae.target_id, ae.target_type, MAX(ae.page_path) AS page_path,
                SUM(CASE WHEN ae.event_type='product_view' THEN 1 ELSE 0 END) AS views,
                SUM(CASE WHEN ae.event_type='cart_add' THEN 1 ELSE 0 END) AS cart_adds,
                COUNT(DISTINCT ae.session_id) AS sessions
                FROM analytics_events ae
                WHERE $evWhere AND ae.target_id IS NOT NULL AND ae.event_type IN ('product_view','cart_add')
                GROUP BY ae.target_id, ae.target_type
                ORDER BY views DESC LIMIT 12");
            if ($prodRes) {
                while ($r = mysqli_fetch_assoc($prodRes)) {
                    $pid = (int)$r['target_id'];
                    $tt = strtolower((string)$r['target_type']);
                    $tbl = ($tt === 'garments' || $tt === 'garment') ? 'garment_product' : 'product';
                    $idCol = ($tbl === 'garment_product') ? 'gproduct_id' : 'product_id';
                    $nameCol = ($tbl === 'garment_product') ? 'gproduct_name' : 'product_name';
                    $skuCol = ($tbl === 'garment_product') ? 'gproduct_code' : 'product_code';
                    $pInfo = @mysqli_query($this->db, "SELECT $nameCol AS name, $skuCol AS sku FROM $tbl WHERE $idCol = $pid LIMIT 1");
                    $pr = $pInfo ? mysqli_fetch_assoc($pInfo) : null;
                    $r['name'] = $pr['name'] ?? ucwords(str_replace('-', ' ', (string)preg_replace('/-\d+$/', '', basename((string)$r['page_path']))));
                    $r['sku'] = $pr['sku'] ?? ('#' . $pid);
                    $topProducts[] = $r;
                }
            }

            $srcRes = @mysqli_query($this->db, "SELECT
                CASE WHEN IFNULL(utm_source,'') <> '' THEN CONCAT(utm_source, ' / ', IFNULL(NULLIF(utm_medium,''), 'none'))
                     WHEN IFNULL(referrer,'') <> '' THEN SUBSTRING_INDEX(REPLACE(REPLACE(referrer,'https://',''),'http://',''), '/', 1)
                     ELSE 'Direct / Bookmark' END AS source_label,
                COUNT(*) AS events,
                COUNT(DISTINCT session_id) AS sessions
                FROM analytics_events WHERE $evWhere GROUP BY source_label ORDER BY sessions DESC LIMIT 12");
            if ($srcRes) {
                while ($r = mysqli_fetch_assoc($srcRes)) $topSources[] = $r;
            }
        }

        $this->view('google/index', [
            'tab' => 'analytics',
            'pageTitle' => 'Google Analytics Hub',
            'settings' => $settings,
            'range' => $range,
            'kpis' => $kpis,
            'eventBreakdown' => $eventBreakdown,
            'topPages' => $topPages,
            'topProducts' => $topProducts,
            'topSources' => $topSources,
            'tagVerify' => $tagVerify,
            'flash' => $flash,
        ]);
    }

    public function merchant(): void
    {
        $flash = '';
        $feedCheck = null;
        $skuAudit = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string)($_POST['act'] ?? '');
            if ($act === 'save_merchant') {
                $this->saveSettings([
                    'gmc_account_id' => preg_replace('/[^0-9]/', '', (string)($_POST['gmc_account_id'] ?? '5937271630')),
                    'gmc_feed_url' => trim((string)($_POST['gmc_feed_url'] ?? 'https://srishringarr.com/API/v1/google-merchant-feed.php')),
                    'gmc_handling_days' => trim((string)($_POST['gmc_handling_days'] ?? '1-2')),
                    'gmc_transit_days' => trim((string)($_POST['gmc_transit_days'] ?? '3-7')),
                    'gmc_return_days' => preg_replace('/[^0-9]/', '', (string)($_POST['gmc_return_days'] ?? '7')),
                ]);
                $flash = 'Google Merchant Center configuration saved to `site_settings`.';
            } elseif ($act === 'refresh_feed') {
                $settings = $this->getSettings();
                $feedUrl = $this->isLocalHost()
                    ? 'http://127.0.0.1/ss/API/v1/google-merchant-feed.php?refresh=1'
                    : (rtrim($settings['gmc_feed_url'], '?&') . (str_contains($settings['gmc_feed_url'], '?') ? '&' : '?') . 'refresh=1');
                $res = $this->httpInspect($feedUrl, false, 60);
                $count = substr_count((string)$res['body'], '<item>');
                $oosCount = substr_count((string)$res['body'], '<g:availability>out_of_stock</g:availability>');
                $this->saveSettings([
                    'gmc_last_feed_count' => (string)$count,
                    'gmc_last_feed_checked_at' => date('Y-m-d H:i:s'),
                ]);
                $feedCheck = [
                    'url' => $feedUrl,
                    'http_code' => $res['http_code'],
                    'ttfb_ms' => $res['ttfb_ms'],
                    'bytes' => strlen((string)$res['body']),
                    'items' => $count,
                    'oos_items' => $oosCount,
                    'error' => $res['error'],
                ];
                $flash = "Rebuilt Merchant XML feed: {$count} in-stock item(s), {$oosCount} out-of-stock item(s) (HTTP {$res['http_code']}).";
            } elseif ($act === 'inspect_sku') {
                $qSku = trim((string)($_POST['sku_query'] ?? ''));
                if ($qSku !== '' && $this->db) {
                    $cleanId = 0;
                    $cleanType = '';
                    if (preg_match('/^SS-([JG])-(\d+)$/i', $qSku, $m)) {
                        $cleanType = strtoupper($m[1]) === 'G' ? 'garments' : 'jewellery';
                        $cleanId = (int)$m[2];
                    } elseif (ctype_digit($qSku)) {
                        $cleanId = (int)$qSku;
                    }

                    $row = null;
                    if ($cleanId > 0) {
                        if ($cleanType !== 'garments') {
                            $r = @mysqli_query($this->db, "SELECT 'jewellery' AS type, product_id AS id, product_code AS code, product_name AS name, sales_price, rent_price, availability, product_image AS img FROM product WHERE product_id = $cleanId LIMIT 1");
                            if ($r && mysqli_num_rows($r) > 0) $row = mysqli_fetch_assoc($r);
                        }
                        if (!$row && $cleanType !== 'jewellery') {
                            $r = @mysqli_query($this->db, "SELECT 'garments' AS type, gproduct_id AS id, gproduct_code AS code, gproduct_name AS name, sales_price, rent_price, availability, gproduct_image AS img FROM garment_product WHERE gproduct_id = $cleanId LIMIT 1");
                            if ($r && mysqli_num_rows($r) > 0) $row = mysqli_fetch_assoc($r);
                        }
                    } else {
                        $esc = mysqli_real_escape_string($this->db, $qSku);
                        $r = @mysqli_query($this->db, "SELECT 'jewellery' AS type, product_id AS id, product_code AS code, product_name AS name, sales_price, rent_price, availability, product_image AS img FROM product WHERE product_code = '$esc' LIMIT 1");
                        if ($r && mysqli_num_rows($r) > 0) {
                            $row = mysqli_fetch_assoc($r);
                        } else {
                            $r2 = @mysqli_query($this->db, "SELECT 'garments' AS type, gproduct_id AS id, gproduct_code AS code, gproduct_name AS name, sales_price, rent_price, availability, gproduct_image AS img FROM garment_product WHERE gproduct_code = '$esc' LIMIT 1");
                            if ($r2 && mysqli_num_rows($r2) > 0) $row = mysqli_fetch_assoc($r2);
                        }
                    }

                    if ($row) {
                        $posQty = null;
                        $posMrp = null;
                        if ($this->db3 && !empty($row['code'])) {
                            $skuEsc = mysqli_real_escape_string($this->db3, (string)$row['code']);
                            $pr = @mysqli_query($this->db3, "SELECT quantity, unit_price FROM phppos_items WHERE name = '$skuEsc' LIMIT 1");
                            if ($pr && ($prow = mysqli_fetch_assoc($pr))) {
                                $posQty = (int)$prow['quantity'];
                                $posMrp = (float)$prow['unit_price'];
                            }
                        }
                        $gId = ($row['type'] === 'garments' ? 'SS-G-' : 'SS-J-') . $row['id'];
                        $cacheFile = __DIR__ . '/../../API/cache/google-merchant-feed-all.xml';
                        $inXml = false;
                        if (is_file($cacheFile)) {
                            $xmlStr = @file_get_contents($cacheFile);
                            $inXml = ($xmlStr !== false && str_contains($xmlStr, "<g:id>{$gId}</g:id>"));
                        }
                        $skuAudit = [
                            'found' => true,
                            'gmc_id' => $gId,
                            'sku' => $row['code'],
                            'type' => $row['type'],
                            'name' => $row['name'],
                            'availability' => $row['availability'] ?: 'both',
                            'sales_price' => (float)$row['sales_price'],
                            'pos_qty' => $posQty,
                            'pos_mrp' => $posMrp,
                            'in_cached_xml' => $inXml,
                        ];
                    } else {
                        $skuAudit = ['found' => false, 'query' => $qSku];
                    }
                }
            }
        }

        $settings = $this->getSettings();
        $catalog = [
            'jewellery_total' => 0,
            'garments_total' => 0,
            'rent_only_excluded' => 0,
            'pos_in_stock' => 0,
            'pos_out_of_stock' => 0,
        ];
        $shippingRules = [];

        if ($this->db) {
            $rj = @mysqli_query($this->db, "SELECT COUNT(*), SUM(CASE WHEN IFNULL(availability,'both')='rent' THEN 1 ELSE 0 END) FROM product WHERE TRIM(IFNULL(product_name,'')) <> ''");
            if ($rj && ($row = mysqli_fetch_row($rj))) {
                $catalog['jewellery_total'] = (int)$row[0];
                $catalog['rent_only_excluded'] += (int)$row[1];
            }
            $rg = @mysqli_query($this->db, "SELECT COUNT(*), SUM(CASE WHEN IFNULL(availability,'both')='rent' THEN 1 ELSE 0 END) FROM garment_product WHERE TRIM(IFNULL(gproduct_name,'')) <> ''");
            if ($rg && ($row = mysqli_fetch_row($rg))) {
                $catalog['garments_total'] = (int)$row[0];
                $catalog['rent_only_excluded'] += (int)$row[1];
            }
            $sr = @mysqli_query($this->db, "SELECT min_amount, max_amount, charge, status FROM shipping_rules WHERE status='active' ORDER BY min_amount ASC");
            if ($sr) {
                while ($r = mysqli_fetch_assoc($sr)) $shippingRules[] = $r;
            }
        }
        if ($this->db3) {
            $rp = @mysqli_query($this->db3, "SELECT SUM(CASE WHEN quantity > 0 THEN 1 ELSE 0 END), SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END) FROM phppos_items");
            if ($rp && ($row = mysqli_fetch_row($rp))) {
                $catalog['pos_in_stock'] = (int)$row[0];
                $catalog['pos_out_of_stock'] = (int)$row[1];
            }
        }

        // Inspect cached XML feed file if present locally
        $feedMeta = [
            'exists' => false,
            'updated_at' => 'Not cached yet',
            'size_kb' => 0,
            'total_items' => 0,
            'jewellery_items' => 0,
            'garment_items' => 0,
            'in_stock_items' => 0,
            'oos_items' => 0,
            'samples' => [],
        ];
        $cacheFile = __DIR__ . '/../../API/cache/google-merchant-feed-all.xml';
        if (is_file($cacheFile)) {
            $feedMeta['exists'] = true;
            $feedMeta['updated_at'] = date('Y-m-d H:i:s', filemtime($cacheFile));
            $feedMeta['size_kb'] = (int)round(filesize($cacheFile) / 1024);
            $xml = @simplexml_load_file($cacheFile);
            if ($xml && isset($xml->channel->item)) {
                $ns = $xml->getNamespaces(true);
                $gNs = $ns['g'] ?? 'http://base.google.com/ns/1.0';
                foreach ($xml->channel->item as $item) {
                    $g = $item->children($gNs);
                    $gid = (string)$g->id;
                    $avail = (string)$g->availability;
                    $feedMeta['total_items']++;
                    if (str_starts_with($gid, 'SS-G-')) $feedMeta['garment_items']++;
                    else $feedMeta['jewellery_items']++;
                    if ($avail === 'in_stock') $feedMeta['in_stock_items']++;
                    else $feedMeta['oos_items']++;

                    if (count($feedMeta['samples']) < 12) {
                        $feedMeta['samples'][] = [
                            'id' => $gid,
                            'title' => (string)$g->title,
                            'link' => (string)$g->link,
                            'image' => (string)$g->image_link,
                            'price' => (string)$g->price,
                            'sale_price' => (string)$g->sale_price,
                            'availability' => $avail,
                            'mpn' => (string)$g->mpn,
                        ];
                    }
                }
            }
        }

        $this->view('google/index', [
            'tab' => 'merchant',
            'pageTitle' => 'Google Merchant Center Hub',
            'settings' => $settings,
            'catalog' => $catalog,
            'feedMeta' => $feedMeta,
            'feedCheck' => $feedCheck,
            'skuAudit' => $skuAudit,
            'shippingRules' => $shippingRules,
            'flash' => $flash,
        ]);
    }

    public function console(): void
    {
        $flash = '';
        $inspectResult = null;
        $crawlAudit = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = (string)($_POST['act'] ?? '');
            if ($act === 'save_console') {
                $this->saveSettings([
                    'gsc_property' => trim((string)($_POST['gsc_property'] ?? 'sc-domain:srishringarr.com')),
                    'gsc_verification_code' => trim((string)($_POST['gsc_verification_code'] ?? '')),
                    'gsc_sitemap_url' => trim((string)($_POST['gsc_sitemap_url'] ?? 'https://srishringarr.com/sitemap.xml')),
                ]);
                $flash = 'Search Console property & sitemap settings saved.';
            } elseif ($act === 'inspect_url') {
                $rawInput = trim((string)($_POST['inspect_target'] ?? 'https://srishringarr.com/'));
                if ($rawInput !== '' && !preg_match('#^https?://#i', $rawInput)) {
                    $rawInput = 'https://srishringarr.com/' . ltrim($rawInput, '/');
                }
                $res = $this->httpInspect($rawInput, false, 15);
                $body = (string)$res['body'];

                $pageTitleTag = preg_match('#<title>(.*?)</title>#is', $body, $m) ? html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
                $metaDesc = preg_match('#<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']#i', $body, $m) ? html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
                $metaRobots = preg_match('#<meta[^>]+name=["\']robots["\'][^>]+content=["\']([^"\']*)["\']#i', $body, $m) ? trim($m[1]) : '';
                $canonical = preg_match('#<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']*)["\']#i', $body, $m) ? trim($m[1]) : '';
                $h1Text = preg_match('#<h1[^>]*>(.*?)</h1>#is', $body, $m) ? trim(strip_tags($m[1])) : '';

                $schemasFound = [];
                if (preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $body, $sm)) {
                    foreach ($sm[1] as $rawJson) {
                        $dec = json_decode($rawJson, true);
                        if (is_array($dec) && isset($dec['@type'])) {
                            $t = is_array($dec['@type']) ? implode('+', $dec['@type']) : (string)$dec['@type'];
                            $schemasFound[] = $t;
                        }
                    }
                }

                $inspectResult = [
                    'url' => $rawInput,
                    'http_code' => $res['http_code'],
                    'ttfb_ms' => $res['ttfb_ms'],
                    'location' => $res['headers']['location'] ?? '',
                    'x_robots' => $res['headers']['x-robots-tag'] ?? '',
                    'meta_robots' => $metaRobots,
                    'title' => $pageTitleTag,
                    'description' => $metaDesc,
                    'canonical' => $canonical,
                    'h1' => $h1Text,
                    'schemas' => $schemasFound,
                    'has_shipping_schema' => str_contains($body, 'OfferShippingDetails'),
                    'has_return_schema' => str_contains($body, 'MerchantReturnPolicy'),
                    'error' => $res['error'],
                ];
            } elseif ($act === 'audit_crawlability') {
                $probes = [
                    ['label' => 'Canonical Home (/)', 'url' => 'https://srishringarr.com/', 'expect' => '200'],
                    ['label' => 'WWW -> Non-WWW 301', 'url' => 'https://www.srishringarr.com/', 'expect' => '301'],
                    ['label' => 'Bare /index.php -> / 301', 'url' => 'https://srishringarr.com/index.php', 'expect' => '301'],
                    ['label' => 'Spam /shop/U846... -> 410 Gone', 'url' => 'https://srishringarr.com/shop/U846295716/', 'expect' => '410'],
                    ['label' => 'Spam /index.php/... -> 410 Gone', 'url' => 'https://srishringarr.com/index.php/b42610517419053/', 'expect' => '410'],
                    ['label' => 'Spam /?shop/... -> 410 Gone', 'url' => 'https://srishringarr.com/?shop/M304400154/', 'expect' => '410'],
                    ['label' => 'Robots.txt (Allow: /API/)', 'url' => 'https://srishringarr.com/robots.txt', 'expect' => '200'],
                    ['label' => 'API X-Robots-Tag noindex', 'url' => 'https://srishringarr.com/API/v1/product-detail.php?id=14106&type=jewellery', 'expect' => '200'],
                    ['label' => 'Sitemap Index XML', 'url' => 'https://srishringarr.com/sitemap.xml', 'expect' => '200'],
                ];
                $crawlAudit = [];
                foreach ($probes as $p) {
                    $r = $this->httpInspect($p['url'], $p['label'] === 'API X-Robots-Tag noindex', 10);
                    $ok = ((string)$r['http_code'] === $p['expect']);
                    if ($p['label'] === 'Robots.txt (Allow: /API/)') {
                        $ok = $ok && str_contains($r['body'], 'Allow: /API/');
                    } elseif ($p['label'] === 'API X-Robots-Tag noindex') {
                        $ok = $ok && stripos((string)($r['headers']['x-robots-tag'] ?? ''), 'noindex') !== false;
                    }
                    $crawlAudit[] = [
                        'label' => $p['label'],
                        'url' => $p['url'],
                        'expect' => $p['expect'],
                        'actual' => $r['http_code'],
                        'ttfb_ms' => $r['ttfb_ms'],
                        'note' => $r['headers']['location'] ?? ($r['headers']['x-robots-tag'] ?? ''),
                        'ok' => $ok,
                    ];
                }
            }
        }

        $settings = $this->getSettings();
        $seoStats = [
            'total_products' => 0,
            'missing_meta_title' => 0,
            'missing_meta_desc' => 0,
            'weak_names' => 0,
            'thin_desc' => 0,
            'seo_meta_rows' => 0,
            'published_blogs' => 0,
        ];
        if ($this->db) {
            $q1 = @mysqli_query($this->db, "SELECT COUNT(*), SUM(CASE WHEN TRIM(IFNULL(meta_title,''))='' THEN 1 ELSE 0 END), SUM(CASE WHEN TRIM(IFNULL(meta_description,''))='' THEN 1 ELSE 0 END), SUM(CASE WHEN CHAR_LENGTH(TRIM(IFNULL(product_name,''))) < 6 THEN 1 ELSE 0 END), SUM(CASE WHEN CHAR_LENGTH(TRIM(IFNULL(product_desc,''))) < 40 THEN 1 ELSE 0 END) FROM product");
            if ($q1 && ($r = mysqli_fetch_row($q1))) {
                $seoStats['total_products'] += (int)$r[0];
                $seoStats['missing_meta_title'] += (int)$r[1];
                $seoStats['missing_meta_desc'] += (int)$r[2];
                $seoStats['weak_names'] += (int)$r[3];
                $seoStats['thin_desc'] += (int)$r[4];
            }
            $q2 = @mysqli_query($this->db, "SELECT COUNT(*), SUM(CASE WHEN TRIM(IFNULL(meta_title,''))='' THEN 1 ELSE 0 END), SUM(CASE WHEN TRIM(IFNULL(meta_description,''))='' THEN 1 ELSE 0 END), SUM(CASE WHEN CHAR_LENGTH(TRIM(IFNULL(gproduct_name,''))) < 6 THEN 1 ELSE 0 END), SUM(CASE WHEN CHAR_LENGTH(TRIM(IFNULL(gproduct_desc,''))) < 40 THEN 1 ELSE 0 END) FROM garment_product");
            if ($q2 && ($r = mysqli_fetch_row($q2))) {
                $seoStats['total_products'] += (int)$r[0];
                $seoStats['missing_meta_title'] += (int)$r[1];
                $seoStats['missing_meta_desc'] += (int)$r[2];
                $seoStats['weak_names'] += (int)$r[3];
                $seoStats['thin_desc'] += (int)$r[4];
            }
            $q3 = @mysqli_query($this->db, "SELECT COUNT(*) FROM seo_meta");
            if ($q3) $seoStats['seo_meta_rows'] = (int)mysqli_fetch_row($q3)[0];
            $q4 = @mysqli_query($this->db, "SELECT COUNT(*) FROM blogs WHERE isPublished=1 AND status=1");
            if ($q4) $seoStats['published_blogs'] = (int)mysqli_fetch_row($q4)[0];
        }

        $sitemaps = [];
        $publicDir = realpath(__DIR__ . '/../../client/public') ?: '';
        foreach (['sitemap.xml', 'sitemap-products.xml', 'sitemap-static.xml'] as $smFile) {
            $fp = $publicDir ? ($publicDir . DIRECTORY_SEPARATOR . $smFile) : '';
            $exists = ($fp !== '' && is_file($fp));
            $urlCount = 0;
            if ($exists) {
                $txt = (string)@file_get_contents($fp);
                $urlCount = substr_count($txt, '<loc>');
            }
            $sitemaps[] = [
                'name' => $smFile,
                'public_url' => 'https://srishringarr.com/' . $smFile,
                'exists' => $exists,
                'size_kb' => $exists ? round(filesize($fp) / 1024, 1) : 0,
                'modified' => $exists ? date('Y-m-d H:i', filemtime($fp)) : 'Missing',
                'urls' => $urlCount,
            ];
        }

        $robotsPath = $publicDir ? ($publicDir . DIRECTORY_SEPARATOR . 'robots.txt') : '';
        $robotsContent = ($robotsPath !== '' && is_file($robotsPath)) ? (string)@file_get_contents($robotsPath) : '';

        $this->view('google/index', [
            'tab' => 'console',
            'pageTitle' => 'Google Search Console Hub',
            'settings' => $settings,
            'seoStats' => $seoStats,
            'sitemaps' => $sitemaps,
            'robotsContent' => $robotsContent,
            'inspectResult' => $inspectResult,
            'crawlAudit' => $crawlAudit,
            'flash' => $flash,
        ]);
    }
}
