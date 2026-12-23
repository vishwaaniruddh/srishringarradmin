<?php
namespace Models;

use Core\Database;

class SeoAgentModel
{
    private $db;
    public string $lastQueryError = '';

    public function __construct()
    {
        date_default_timezone_set('Asia/Kolkata');
        $this->db = Database::getConnection('con');
        if ($this->db) {
            @mysqli_query($this->db, "SET time_zone = '+05:30'");
            $this->ensureAgentTables();
        }
    }

    public function hasConnection(): bool
    {
        return (bool)$this->db;
    }

    private function ensureAgentTables(): void
    {
        $sqlTasks = "CREATE TABLE IF NOT EXISTS `seo_agent_tasks` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `phase` varchar(80) NOT NULL,
            `task_key` varchar(100) NOT NULL,
            `title` varchar(255) NOT NULL,
            `description` text DEFAULT NULL,
            `action_tab` varchar(50) DEFAULT 'overview',
            `priority` enum('high','medium','low') DEFAULT 'medium',
            `status` enum('pending','in_progress','done') DEFAULT 'pending',
            `ai_notes` text DEFAULT NULL,
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_task_key` (`task_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        @mysqli_query($this->db, $sqlTasks);

        $sqlLogs = "CREATE TABLE IF NOT EXISTS `seo_agent_logs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `action_type` varchar(80) NOT NULL,
            `target_ref` varchar(150) DEFAULT NULL,
            `summary` varchar(500) DEFAULT NULL,
            `model_requested` varchar(80) DEFAULT NULL,
            `model_used` varchar(80) DEFAULT NULL,
            `fallback_chain` text DEFAULT NULL,
            `status` varchar(30) DEFAULT 'success',
            `generated_payload` longtext DEFAULT NULL,
            `saved_payload` longtext DEFAULT NULL,
            `saved_tables` varchar(255) DEFAULT NULL,
            `tokens_used` int(11) DEFAULT 0,
            `latency_ms` int(11) DEFAULT 0,
            `error_message` text DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            KEY `idx_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        @mysqli_query($this->db, $sqlLogs);

        // Migrate existing seo_agent_logs columns if table already existed from earlier version
        $existingCols = [];
        $colRes = @mysqli_query($this->db, "SHOW COLUMNS FROM seo_agent_logs");
        if ($colRes) {
            while ($c = mysqli_fetch_assoc($colRes)) {
                $existingCols[$c['Field']] = true;
            }
        }
        $alterCols = [
            'model_requested' => "ALTER TABLE seo_agent_logs ADD COLUMN model_requested varchar(80) DEFAULT NULL AFTER summary",
            'fallback_chain' => "ALTER TABLE seo_agent_logs ADD COLUMN fallback_chain text DEFAULT NULL AFTER model_used",
            'status' => "ALTER TABLE seo_agent_logs ADD COLUMN status varchar(30) DEFAULT 'success' AFTER fallback_chain",
            'generated_payload' => "ALTER TABLE seo_agent_logs ADD COLUMN generated_payload longtext DEFAULT NULL AFTER status",
            'saved_payload' => "ALTER TABLE seo_agent_logs ADD COLUMN saved_payload longtext DEFAULT NULL AFTER generated_payload",
            'saved_tables' => "ALTER TABLE seo_agent_logs ADD COLUMN saved_tables varchar(255) DEFAULT NULL AFTER saved_payload",
            'latency_ms' => "ALTER TABLE seo_agent_logs ADD COLUMN latency_ms int(11) DEFAULT 0 AFTER tokens_used",
            'error_message' => "ALTER TABLE seo_agent_logs ADD COLUMN error_message text DEFAULT NULL AFTER latency_ms",
        ];
        foreach ($alterCols as $col => $ddl) {
            if (!isset($existingCols[$col])) {
                @mysqli_query($this->db, $ddl);
            }
        }

        $cntRes = @mysqli_query($this->db, "SELECT COUNT(*) AS cnt FROM seo_agent_tasks");
        $cntRow = $cntRes ? mysqli_fetch_assoc($cntRes) : ['cnt' => 0];
        if ((int)($cntRow['cnt'] ?? 0) === 0) {
            $this->seedChecklistTasks();
        }

        // Ensure seo_meta has rich visible content columns for category/page SEO packages
        $metaCols = [];
        $mcRes = @mysqli_query($this->db, "SHOW COLUMNS FROM seo_meta");
        if ($mcRes) {
            while ($mc = mysqli_fetch_assoc($mcRes)) {
                $metaCols[$mc['Field']] = true;
            }
        }
        $metaAlters = [
            'h1' => "ALTER TABLE seo_meta ADD COLUMN h1 VARCHAR(255) DEFAULT NULL AFTER focus_keyword",
            'intro_copy_html' => "ALTER TABLE seo_meta ADD COLUMN intro_copy_html MEDIUMTEXT DEFAULT NULL AFTER h1",
            'faqs_json' => "ALTER TABLE seo_meta ADD COLUMN faqs_json LONGTEXT DEFAULT NULL AFTER intro_copy_html",
        ];
        foreach ($metaAlters as $col => $ddl) {
            if (!isset($metaCols[$col])) {
                @mysqli_query($this->db, $ddl);
            }
        }
    }

    private function seedChecklistTasks(): void
    {
        $tasks = [
            ['1. Onboarding & Tracking', 'onb_gsc_sitemap', 'Verify GSC Property & Submit XML Sitemap', 'Confirm srishringarr.com in Google Search Console and submit dynamic sitemap.xml.', 'technical', 'high'],
            ['1. Onboarding & Tracking', 'onb_ga4_events', 'Track Rent, Buy & WhatsApp Conversions in GA4', 'Configure conversion events for Rent clicks, Buy checkout, and Mumbai showroom inquiries.', 'technical', 'high'],
            ['1. Onboarding & Tracking', 'onb_gbp_claim', 'Claim & Audit Google Business Profile (Vile Parle)', 'Verify showroom address, phone, hours, and Rental/Bridal categories on Google Maps.', 'schema', 'high'],

            ['2. Technical SEO', 'tech_js_render', 'Verify JS Rendering & Indexability in GSC', 'Ensure Googlebot sees rendered product titles, prices, and descriptions via URL Inspection.', 'technical', 'high'],
            ['2. Technical SEO', 'tech_canonicals_robots', 'Audit robots.txt, Canonicals & Parameter URLs', 'Block filter/days= duplicate URLs and enforce clean canonical URLs across products.', 'technical', 'high'],
            ['2. Technical SEO', 'tech_images_cwv', 'Fix Small/Blurry Thumbnails & Core Web Vitals', 'Upgrade 150x200 thumbnails, convert heavy PNGs to WebP, and keep Mobile LCP < 2.5s.', 'technical', 'medium'],

            ['3. Keyword Strategy', 'kw_3bucket_plan', 'Build 3-Bucket Keyword Plan (Rent, Buy, Guides)', 'Separate local Mumbai rental keywords from pan-India purchase and blog keywords.', 'keywords', 'high'],

            ['4. On-Page & Catalog', 'cat_fix_placeholders', 'Fix Placeholder Product Names & Thin Descriptions', 'Replace weak names (like "1") and write descriptive Rent + Buy titles & descriptions.', 'products', 'high'],
            ['4. On-Page & Catalog', 'cat_meta_tags', 'Optimize Meta Titles, Descriptions & Keywords', 'Populate unique <=60 char titles and <=155 char descriptions across all active SKUs.', 'products', 'high'],
            ['4. On-Page & Catalog', 'cat_landing_copy', 'Write Category Landing Copy & Mumbai Local Pages', 'Add 180-250 word SEO copy + FAQs to Lehenga Choli, Evening Gowns & Bridal Jewellery.', 'keywords', 'medium'],

            ['5. Structured Data', 'sch_product_local', 'Deploy Product + Offer, LocalBusiness & FAQ Schema', 'Validate JSON-LD rich snippets for Rent/Buy prices, stock, and Mumbai showroom.', 'schema', 'high'],

            ['6. Local SEO (GBP)', 'loc_reviews_posts', 'Run Weekly GBP Posts & Customer Review Workflow', 'Publish weekly Mumbai showroom updates and collect keyword-rich bride reviews.', 'schema', 'medium'],

            ['7. Content & Blogs', 'cnt_blog_calendar', 'Publish Bridal Styling & Rental Guide Blogs', 'Publish 2-4 SEO blogs/month targeting wedding outfit pairing & rental tips.', 'blogs', 'medium'],
            ['7. Content & Blogs', 'cnt_backlinks', 'Build Quality Wedding Directory Links (No Spam)', 'List on WedMeGood, WeddingWire India, and Mumbai fashion directories.', 'overview', 'low'],
        ];

        $stmt = mysqli_prepare($this->db, "INSERT IGNORE INTO seo_agent_tasks (phase, task_key, title, description, action_tab, priority) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            foreach ($tasks as $t) {
                mysqli_stmt_bind_param($stmt, "ssssss", $t[0], $t[1], $t[2], $t[3], $t[4], $t[5]);
                @mysqli_stmt_execute($stmt);
            }
            mysqli_stmt_close($stmt);
        }
    }

    public function getChecklistTasks(): array
    {
        if (!$this->db) return [];
        $res = @mysqli_query($this->db, "SELECT * FROM seo_agent_tasks ORDER BY id ASC");
        $rows = [];
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $rows[] = $r;
            }
        }
        return $rows;
    }

    public function updateChecklistTask(int $id, string $status, ?string $aiNotes = null): bool
    {
        if (!$this->db) return false;
        if (!in_array($status, ['pending', 'in_progress', 'done'], true)) return false;

        if ($aiNotes !== null) {
            $stmt = mysqli_prepare($this->db, "UPDATE seo_agent_tasks SET status = ?, ai_notes = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $status, $aiNotes, $id);
        } else {
            $stmt = mysqli_prepare($this->db, "UPDATE seo_agent_tasks SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $status, $id);
        }
        $ok = $stmt ? @mysqli_stmt_execute($stmt) : false;
        if ($stmt) mysqli_stmt_close($stmt);
        return $ok;
    }

    public function logAction(array $entry): int
    {
        if (!$this->db) return 0;

        $actionType = (string)($entry['action_type'] ?? 'seo_call');
        $targetRef = substr((string)($entry['target_ref'] ?? ''), 0, 150);
        $summary = substr((string)($entry['summary'] ?? ''), 0, 490);
        $modelRequested = substr((string)($entry['model_requested'] ?? ''), 0, 80);
        $modelUsed = substr((string)($entry['model_used'] ?? ''), 0, 80);
        $fallbackChain = is_string($entry['fallback_chain'] ?? null)
            ? $entry['fallback_chain']
            : json_encode($entry['fallback_chain'] ?? [], JSON_UNESCAPED_UNICODE);
        $status = substr((string)($entry['status'] ?? 'success'), 0, 30);
        $generatedPayload = is_string($entry['generated_payload'] ?? null)
            ? $entry['generated_payload']
            : json_encode($entry['generated_payload'] ?? null, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $savedPayload = is_string($entry['saved_payload'] ?? null)
            ? $entry['saved_payload']
            : json_encode($entry['saved_payload'] ?? null, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $savedTables = substr((string)($entry['saved_tables'] ?? ''), 0, 255);
        $tokens = (int)($entry['tokens_used'] ?? 0);
        $latencyMs = (int)($entry['latency_ms'] ?? 0);
        $errorMessage = (string)($entry['error_message'] ?? '');

        $sql = "INSERT INTO seo_agent_logs (
            action_type, target_ref, summary, model_requested, model_used,
            fallback_chain, status, generated_payload, saved_payload, saved_tables,
            tokens_used, latency_ms, error_message
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($this->db, $sql);
        if (!$stmt) return 0;
        mysqli_stmt_bind_param(
            $stmt,
            "ssssssssssiis",
            $actionType,
            $targetRef,
            $summary,
            $modelRequested,
            $modelUsed,
            $fallbackChain,
            $status,
            $generatedPayload,
            $savedPayload,
            $savedTables,
            $tokens,
            $latencyMs,
            $errorMessage
        );
        $ok = @mysqli_stmt_execute($stmt);
        $id = $ok ? (int)mysqli_insert_id($this->db) : 0;
        mysqli_stmt_close($stmt);
        return $id;
    }

    public function getRecentLogs(int $limit = 50, string $statusFilter = 'all'): array
    {
        if (!$this->db) return [];
        $limit = max(1, min(200, $limit));
        $where = '';
        if (in_array($statusFilter, ['success', 'fallback_success', 'error'], true)) {
            $esc = mysqli_real_escape_string($this->db, $statusFilter);
            $where = "WHERE status = '{$esc}'";
        }
        $res = @mysqli_query($this->db, "SELECT * FROM seo_agent_logs {$where} ORDER BY id DESC LIMIT {$limit}");
        $rows = [];
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $rows[] = $r;
            }
        }
        return $rows;
    }

    public function getCatalogHealthStats(): array
    {
        $stats = [
            'db_connected' => $this->hasConnection(),
            'total_products' => 0,
            'jewellery_count' => 0,
            'garments_count' => 0,
            'weak_names' => 0,
            'missing_meta_title' => 0,
            'missing_meta_desc' => 0,
            'missing_keywords' => 0,
            'weak_descriptions' => 0,
            'missing_images' => 0,
            'optimized_products' => 0,
            'seo_meta_pages' => 0,
            'saved_keywords_count' => 0,
            'published_blogs_count' => 0,
            'total_blogs_count' => 0,
            'health_score' => 0,
        ];
        if (!$this->db) return $stats;

        $q1 = "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN TRIM(IFNULL(product_name,'')) = '' OR CHAR_LENGTH(TRIM(product_name)) < 6 OR TRIM(product_name) REGEXP '^[0-9]+$' THEN 1 ELSE 0 END) AS weak_names,
            SUM(CASE WHEN TRIM(IFNULL(meta_title,'')) = '' THEN 1 ELSE 0 END) AS missing_mt,
            SUM(CASE WHEN TRIM(IFNULL(meta_description,'')) = '' THEN 1 ELSE 0 END) AS missing_md,
            SUM(CASE WHEN TRIM(IFNULL(meta_keywords,'')) = '' AND TRIM(IFNULL(ss_seo_keywords,'')) = '' THEN 1 ELSE 0 END) AS missing_kw,
            SUM(CASE WHEN CHAR_LENGTH(TRIM(IFNULL(product_desc,''))) < 40 THEN 1 ELSE 0 END) AS weak_desc,
            SUM(CASE WHEN TRIM(IFNULL(product_image,'')) = '' AND NOT EXISTS (SELECT 1 FROM product_images_new pin WHERE pin.product_id = p.product_id) THEN 1 ELSE 0 END) AS missing_img,
            SUM(CASE WHEN TRIM(IFNULL(meta_title,'')) <> '' AND TRIM(IFNULL(meta_description,'')) <> '' THEN 1 ELSE 0 END) AS optimized_cnt
            FROM product p";
        $r1 = @mysqli_query($this->db, $q1);
        $j = $r1 ? mysqli_fetch_assoc($r1) : [];

        $q2 = "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN TRIM(IFNULL(gproduct_name,'')) = '' OR CHAR_LENGTH(TRIM(gproduct_name)) < 6 OR TRIM(gproduct_name) REGEXP '^[0-9]+$' THEN 1 ELSE 0 END) AS weak_names,
            SUM(CASE WHEN TRIM(IFNULL(meta_title,'')) = '' THEN 1 ELSE 0 END) AS missing_mt,
            SUM(CASE WHEN TRIM(IFNULL(meta_description,'')) = '' THEN 1 ELSE 0 END) AS missing_md,
            SUM(CASE WHEN TRIM(IFNULL(meta_keywords,'')) = '' AND TRIM(IFNULL(ss_seo_keywords,'')) = '' THEN 1 ELSE 0 END) AS missing_kw,
            SUM(CASE WHEN CHAR_LENGTH(TRIM(IFNULL(gproduct_desc,''))) < 40 THEN 1 ELSE 0 END) AS weak_desc,
            SUM(CASE WHEN TRIM(IFNULL(gproduct_image,'')) = '' AND NOT EXISTS (SELECT 1 FROM product_images_new pin WHERE pin.gproduct_id = gp.gproduct_id) THEN 1 ELSE 0 END) AS missing_img,
            SUM(CASE WHEN TRIM(IFNULL(meta_title,'')) <> '' AND TRIM(IFNULL(meta_description,'')) <> '' THEN 1 ELSE 0 END) AS optimized_cnt
            FROM garment_product gp";
        $r2 = @mysqli_query($this->db, $q2);
        $g = $r2 ? mysqli_fetch_assoc($r2) : [];

        $stats['jewellery_count'] = (int)($j['total'] ?? 0);
        $stats['garments_count'] = (int)($g['total'] ?? 0);
        $stats['total_products'] = $stats['jewellery_count'] + $stats['garments_count'];
        $stats['weak_names'] = (int)($j['weak_names'] ?? 0) + (int)($g['weak_names'] ?? 0);
        $stats['missing_meta_title'] = (int)($j['missing_mt'] ?? 0) + (int)($g['missing_mt'] ?? 0);
        $stats['missing_meta_desc'] = (int)($j['missing_md'] ?? 0) + (int)($g['missing_md'] ?? 0);
        $stats['missing_keywords'] = (int)($j['missing_kw'] ?? 0) + (int)($g['missing_kw'] ?? 0);
        $stats['weak_descriptions'] = (int)($j['weak_desc'] ?? 0) + (int)($g['weak_desc'] ?? 0);
        $stats['missing_images'] = (int)($j['missing_img'] ?? 0) + (int)($g['missing_img'] ?? 0);
        $stats['optimized_products'] = (int)($j['optimized_cnt'] ?? 0) + (int)($g['optimized_cnt'] ?? 0);

        $rMeta = @mysqli_query($this->db, "SELECT COUNT(*) AS cnt FROM seo_meta");
        if ($rMeta && ($row = mysqli_fetch_assoc($rMeta))) $stats['seo_meta_pages'] = (int)$row['cnt'];

        $rKw = @mysqli_query($this->db, "SELECT COUNT(*) AS cnt FROM seokeywords");
        if ($rKw && ($row = mysqli_fetch_assoc($rKw))) $stats['saved_keywords_count'] = (int)$row['cnt'];

        $rBlog = @mysqli_query($this->db, "SELECT COUNT(*) AS total, SUM(CASE WHEN isPublished = 1 THEN 1 ELSE 0 END) AS pub FROM blogs");
        if ($rBlog && ($row = mysqli_fetch_assoc($rBlog))) {
            $stats['total_blogs_count'] = (int)$row['total'];
            $stats['published_blogs_count'] = (int)($row['pub'] ?? 0);
        }

        if ($stats['total_products'] > 0) {
            $totalChecks = $stats['total_products'] * 5;
            $failures = $stats['weak_names'] + $stats['missing_meta_title'] + $stats['missing_meta_desc'] + $stats['missing_keywords'] + $stats['weak_descriptions'];
            $stats['health_score'] = max(0, min(100, (int)round((($totalChecks - $failures) / $totalChecks) * 100)));
        }

        return $stats;
    }

    /**
     * Build simple, plain-English "What to do next" recommendations based on live DB numbers.
     */
    public function getSmartRecommendations(array $health): array
    {
        $recs = [];

        if (($health['weak_names'] ?? 0) > 0) {
            $recs[] = [
                'priority' => 'Step 1 — Urgent',
                'title' => "Fix {$health['weak_names']} products with placeholder or tiny names (like '1')",
                'why' => 'Google cannot understand or rank products named "1" or empty. Gemini will read the SKU/category/price and write clear, searchable Rent & Buy titles.',
                'cta' => 'Open Weak Names Queue',
                'tab' => 'products',
                'filter' => 'weak_names',
            ];
        }

        if (($health['missing_meta_title'] ?? 0) > 0) {
            $recs[] = [
                'priority' => 'Step 2 — High Impact',
                'title' => "Generate SEO titles & descriptions for " . number_format($health['missing_meta_title']) . " products",
                'why' => 'Only ' . number_format($health['optimized_products'] ?? 0) . ' products currently have full SEO meta tags. Adding Meta Titles & Descriptions increases clicks from Google for both Rent and Buy searches.',
                'cta' => 'Run Product Auto-SEO',
                'tab' => 'products',
                'filter' => 'needs_seo',
            ];
        }

        if (($health['saved_keywords_count'] ?? 0) < 15) {
            $recs[] = [
                'priority' => 'Step 3 — Local Rentals',
                'title' => "Research & save Mumbai Rent + Buy keywords ({$health['saved_keywords_count']} saved so far)",
                'why' => 'Customers search "bridal lehenga on rent in Mumbai" or "kundan set on rent". Saving keywords gives your team exact terms to target on category & product pages.',
                'cta' => 'Research Keywords Now',
                'tab' => 'keywords',
                'filter' => '',
            ];
        }

        if (($health['seo_meta_pages'] ?? 0) < 8) {
            $recs[] = [
                'priority' => 'Step 4 — Category Pages',
                'title' => 'Optimize Category & Mumbai Rental Landing Pages',
                'why' => 'Category pages (Lehenga Choli, Evening Gowns, Kundan Sets) win the highest-volume Google searches. Generate H1s, intro copy, and FAQs and save to seo_meta.',
                'cta' => 'Optimize Categories',
                'tab' => 'keywords',
                'filter' => '',
            ];
        }

        $recs[] = [
            'priority' => 'Step 5 — Website & Technical',
            'title' => 'Verify live srishringarr.com pages, Sitemap & Schema',
            'why' => 'Run a live Googlebot audit on your homepage or product URLs and download an updated sitemap.xml to submit to Google Search Console.',
            'cta' => 'Run Live Audit',
            'tab' => 'technical',
            'filter' => '',
        ];

        return $recs;
    }

    public function getProductsNeedingSeo(string $filter = 'needs_seo', string $type = 'all', string $search = '', int $limit = 40): array
    {
        if (!$this->db) return [];
        $this->lastQueryError = '';
        $limit = max(1, min(200, $limit));
        $searchEsc = mysqli_real_escape_string($this->db, trim($search));

        $whereJ = "1=1";
        $whereG = "1=1";
        if ($filter === 'weak_names') {
            $whereJ .= " AND (TRIM(IFNULL(p.product_name,'')) = '' OR CHAR_LENGTH(TRIM(p.product_name)) < 6 OR TRIM(p.product_name) REGEXP '^[0-9]+$')";
            $whereG .= " AND (TRIM(IFNULL(gp.gproduct_name,'')) = '' OR CHAR_LENGTH(TRIM(gp.gproduct_name)) < 6 OR TRIM(gp.gproduct_name) REGEXP '^[0-9]+$')";
        } elseif ($filter === 'missing_desc') {
            $whereJ .= " AND CHAR_LENGTH(TRIM(IFNULL(p.product_desc,''))) < 40";
            $whereG .= " AND CHAR_LENGTH(TRIM(IFNULL(gp.gproduct_desc,''))) < 40";
        } elseif ($filter === 'missing_meta') {
            $whereJ .= " AND (TRIM(IFNULL(p.meta_title,'')) = '' OR TRIM(IFNULL(p.meta_description,'')) = '')";
            $whereG .= " AND (TRIM(IFNULL(gp.meta_title,'')) = '' OR TRIM(IFNULL(gp.meta_description,'')) = '')";
        } elseif ($filter === 'missing_keywords') {
            $whereJ .= " AND TRIM(IFNULL(p.meta_keywords,'')) = '' AND TRIM(IFNULL(p.ss_seo_keywords,'')) = ''";
            $whereG .= " AND TRIM(IFNULL(gp.meta_keywords,'')) = '' AND TRIM(IFNULL(gp.ss_seo_keywords,'')) = ''";
        } elseif ($filter === 'missing_images') {
            $whereJ .= " AND TRIM(IFNULL(p.product_image,'')) = '' AND NOT EXISTS (SELECT 1 FROM product_images_new pin WHERE pin.product_id = p.product_id)";
            $whereG .= " AND TRIM(IFNULL(gp.gproduct_image,'')) = '' AND NOT EXISTS (SELECT 1 FROM product_images_new pin WHERE pin.gproduct_id = gp.gproduct_id)";
        } elseif ($filter === 'optimized') {
            $whereJ .= " AND TRIM(IFNULL(p.meta_title,'')) <> '' AND TRIM(IFNULL(p.meta_description,'')) <> ''";
            $whereG .= " AND TRIM(IFNULL(gp.meta_title,'')) <> '' AND TRIM(IFNULL(gp.meta_description,'')) <> ''";
        } elseif ($filter === 'needs_seo') {
            $whereJ .= " AND (TRIM(IFNULL(p.meta_title,'')) = '' OR TRIM(IFNULL(p.meta_description,'')) = '' OR (TRIM(IFNULL(p.meta_keywords,'')) = '' AND TRIM(IFNULL(p.ss_seo_keywords,'')) = '') OR CHAR_LENGTH(TRIM(IFNULL(p.product_desc,''))) < 40 OR CHAR_LENGTH(TRIM(IFNULL(p.product_name,''))) < 6 OR TRIM(IFNULL(p.product_name,'')) REGEXP '^[0-9]+$')";
            $whereG .= " AND (TRIM(IFNULL(gp.meta_title,'')) = '' OR TRIM(IFNULL(gp.meta_description,'')) = '' OR (TRIM(IFNULL(gp.meta_keywords,'')) = '' AND TRIM(IFNULL(gp.ss_seo_keywords,'')) = '') OR CHAR_LENGTH(TRIM(IFNULL(gp.gproduct_desc,''))) < 40 OR CHAR_LENGTH(TRIM(IFNULL(gp.gproduct_name,''))) < 6 OR TRIM(IFNULL(gp.gproduct_name,'')) REGEXP '^[0-9]+$')";
        }

        if ($searchEsc !== '') {
            $whereJ .= " AND (p.product_code LIKE '%{$searchEsc}%' OR p.product_name LIKE '%{$searchEsc}%')";
            $whereG .= " AND (gp.gproduct_code LIKE '%{$searchEsc}%' OR gp.gproduct_name LIKE '%{$searchEsc}%')";
        }

        $queries = [];
        if ($type === 'all' || $type === 'jewellery') {
            $queries[] = "SELECT CONVERT('jewellery' USING utf8mb4) AS type,
                p.product_id AS id,
                CONVERT(IFNULL(p.product_code,'') USING utf8mb4) AS code,
                CONVERT(IFNULL(p.product_name,'') USING utf8mb4) AS name,
                CONVERT(IFNULL(p.product_desc,'') USING utf8mb4) AS description,
                CONVERT(IFNULL(p.short_desc,'') USING utf8mb4) AS short_desc,
                CONVERT(IFNULL(p.meta_title,'') USING utf8mb4) AS meta_title,
                CONVERT(IFNULL(p.meta_description,'') USING utf8mb4) AS meta_description,
                CONVERT(IFNULL(p.meta_keywords,'') USING utf8mb4) AS meta_keywords,
                CONVERT(IFNULL(p.ss_seo_keywords,'') USING utf8mb4) AS ss_seo_keywords,
                CONVERT(IFNULL(p.rent_price,'') USING utf8mb4) AS rent_price,
                CONVERT(IFNULL(p.sales_price,'') USING utf8mb4) AS sales_price,
                CONVERT(IFNULL(p.availability,'both') USING utf8mb4) AS availability,
                CONVERT(IFNULL(p.brand_color,'') USING utf8mb4) AS brand_color,
                CONVERT(IFNULL(js.categories_name, 'Jewellery') USING utf8mb4) AS category_name,
                CONVERT(COALESCE((SELECT pin.img_name FROM product_images_new pin WHERE pin.product_id = p.product_id ORDER BY pin.rank ASC, pin.id ASC LIMIT 1), IFNULL(p.product_image,'')) USING utf8mb4) AS image
                FROM product p
                LEFT JOIN jewel_subcat js ON p.categories_id = js.subcat_id
                WHERE {$whereJ}";
        }
        if ($type === 'all' || $type === 'garments') {
            $queries[] = "SELECT CONVERT('garments' USING utf8mb4) AS type,
                gp.gproduct_id AS id,
                CONVERT(IFNULL(gp.gproduct_code,'') USING utf8mb4) AS code,
                CONVERT(IFNULL(gp.gproduct_name,'') USING utf8mb4) AS name,
                CONVERT(IFNULL(gp.gproduct_desc,'') USING utf8mb4) AS description,
                CONVERT(IFNULL(gp.short_desc,'') USING utf8mb4) AS short_desc,
                CONVERT(IFNULL(gp.meta_title,'') USING utf8mb4) AS meta_title,
                CONVERT(IFNULL(gp.meta_description,'') USING utf8mb4) AS meta_description,
                CONVERT(IFNULL(gp.meta_keywords,'') USING utf8mb4) AS meta_keywords,
                CONVERT(IFNULL(gp.ss_seo_keywords,'') USING utf8mb4) AS ss_seo_keywords,
                CONVERT(IFNULL(gp.rent_price,'') USING utf8mb4) AS rent_price,
                CONVERT(IFNULL(gp.sales_price,'') USING utf8mb4) AS sales_price,
                CONVERT(IFNULL(gp.availability,'both') USING utf8mb4) AS availability,
                CONVERT(IFNULL(gp.brand_color,'') USING utf8mb4) AS brand_color,
                CONVERT(IFNULL(g.name, 'Apparel') USING utf8mb4) AS category_name,
                CONVERT(COALESCE((SELECT pin.img_name FROM product_images_new pin WHERE pin.gproduct_id = gp.gproduct_id ORDER BY pin.rank ASC, pin.id ASC LIMIT 1), IFNULL(gp.gproduct_image,'')) USING utf8mb4) AS image
                FROM garment_product gp
                LEFT JOIN garments g ON gp.garment_id = g.garment_id
                WHERE {$whereG}";
        }

        $sql = implode(" UNION ALL ", $queries) . " ORDER BY id DESC LIMIT {$limit}";
        $res = @mysqli_query($this->db, $sql);
        if (!$res) {
            $this->lastQueryError = mysqli_error($this->db);
            return [];
        }
        $rows = [];
        while ($r = mysqli_fetch_assoc($res)) {
            $rows[] = $r;
        }
        return $rows;
    }

    public function getProductForSeo(int $id, string $type): ?array
    {
        if (!$this->db) return null;
        if ($type === 'garments') {
            $sql = "SELECT 'garments' AS type, gp.gproduct_id AS id, gp.gproduct_code AS code, gp.gproduct_name AS name,
                gp.gproduct_desc AS description, gp.short_desc, gp.meta_title, gp.meta_description, gp.meta_keywords,
                gp.ss_seo_keywords, gp.rent_price, gp.sales_price, gp.availability, gp.brand_color,
                IFNULL(g.name, 'Designer Outfit') AS category_name,
                COALESCE((SELECT pin.img_name FROM product_images_new pin WHERE pin.gproduct_id = gp.gproduct_id ORDER BY pin.rank ASC, pin.id ASC LIMIT 1), gp.gproduct_image) AS image
                FROM garment_product gp
                LEFT JOIN garments g ON gp.garment_id = g.garment_id
                WHERE gp.gproduct_id = ? LIMIT 1";
        } else {
            $sql = "SELECT 'jewellery' AS type, p.product_id AS id, p.product_code AS code, p.product_name AS name,
                p.product_desc AS description, p.short_desc, p.meta_title, p.meta_description, p.meta_keywords,
                p.ss_seo_keywords, p.rent_price, p.sales_price, p.availability, p.brand_color,
                IFNULL(js.categories_name, 'Bridal Jewellery') AS category_name,
                COALESCE((SELECT pin.img_name FROM product_images_new pin WHERE pin.product_id = p.product_id ORDER BY pin.rank ASC, pin.id ASC LIMIT 1), p.product_image) AS image
                FROM product p
                LEFT JOIN jewel_subcat js ON p.categories_id = js.subcat_id
                WHERE p.product_id = ? LIMIT 1";
        }
        $stmt = mysqli_prepare($this->db, $sql);
        if (!$stmt) return null;
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return $row ?: null;
    }

    /**
     * Save optimized SEO fields to `product` / `garment_product` and `seo_meta`.
     * Returns ['ok' => bool, 'saved_fields' => array, 'tables' => string, 'error' => string].
     */
    public function saveProductSeo(int $id, string $type, array $seo, bool $updateNameAndDesc = true): array
    {
        if (!$this->db) return ['ok' => false, 'saved_fields' => [], 'tables' => '', 'error' => 'No DB connection'];

        $metaTitle = substr(trim((string)($seo['meta_title'] ?? '')), 0, 250);
        $metaDesc = trim((string)($seo['meta_description'] ?? ''));
        $metaKeywords = trim((string)($seo['meta_keywords'] ?? ''));
        $focusKw = substr(trim((string)($seo['focus_keyword'] ?? '')), 0, 255);
        $shortDesc = substr(trim((string)($seo['short_desc'] ?? '')), 0, 250);
        $score = max(0, min(100, (int)($seo['seo_score'] ?? 88)));

        $existing = $this->getProductForSeo($id, $type);
        if (!$existing) return ['ok' => false, 'saved_fields' => [], 'tables' => '', 'error' => 'Product not found'];

        $currentName = trim((string)($existing['name'] ?? ''));
        $isPlaceholder = ($currentName === '' || strlen($currentName) < 6 || is_numeric($currentName));
        $newName = trim((string)($seo['suggested_name'] ?? ''));
        $newDesc = trim((string)($seo['product_desc'] ?? ''));

        $savedFields = [
            'meta_title' => $metaTitle,
            'meta_description' => $metaDesc,
            'meta_keywords' => $metaKeywords,
            'short_desc' => $shortDesc,
            'focus_keyword' => $focusKw,
            'seo_score' => $score,
        ];

        $willUpdateName = ($updateNameAndDesc && $newName !== '' && ($isPlaceholder || !empty($seo['force_name_update'])));
        $existingDescLen = mb_strlen(trim(strip_tags((string)($existing['description'] ?? ''))));
        $preserveExistingDesc = !empty($seo['preserve_existing_desc']) && $existingDescLen >= 80;
        $willUpdateDesc = ($updateNameAndDesc && $newDesc !== '' && !$preserveExistingDesc);

        if ($type === 'garments') {
            if ($willUpdateName) {
                $descVal = $willUpdateDesc ? substr($newDesc, 0, 1000) : ($existing['description'] ?? '');
                $savedFields['gproduct_name'] = $newName;
                if ($willUpdateDesc) $savedFields['gproduct_desc'] = $descVal;
                $stmt = mysqli_prepare($this->db, "UPDATE garment_product SET gproduct_name = ?, gproduct_desc = ?, short_desc = ?, meta_title = ?, meta_keywords = ?, meta_description = ?, ss_seo_keywords = ? WHERE gproduct_id = ?");
                mysqli_stmt_bind_param($stmt, "sssssssi", $newName, $descVal, $shortDesc, $metaTitle, $metaKeywords, $metaDesc, $metaKeywords, $id);
            } elseif ($willUpdateDesc) {
                $descVal = substr($newDesc, 0, 1000);
                $savedFields['gproduct_desc'] = $descVal;
                $stmt = mysqli_prepare($this->db, "UPDATE garment_product SET gproduct_desc = ?, short_desc = ?, meta_title = ?, meta_keywords = ?, meta_description = ?, ss_seo_keywords = ? WHERE gproduct_id = ?");
                mysqli_stmt_bind_param($stmt, "ssssssi", $descVal, $shortDesc, $metaTitle, $metaKeywords, $metaDesc, $metaKeywords, $id);
            } else {
                $stmt = mysqli_prepare($this->db, "UPDATE garment_product SET short_desc = ?, meta_title = ?, meta_keywords = ?, meta_description = ?, ss_seo_keywords = ? WHERE gproduct_id = ?");
                mysqli_stmt_bind_param($stmt, "sssssi", $shortDesc, $metaTitle, $metaKeywords, $metaDesc, $metaKeywords, $id);
            }
        } else {
            if ($willUpdateName) {
                $descVal = $willUpdateDesc ? $newDesc : ($existing['description'] ?? '');
                $savedFields['product_name'] = $newName;
                if ($willUpdateDesc) $savedFields['product_desc'] = $descVal;
                $stmt = mysqli_prepare($this->db, "UPDATE product SET product_name = ?, product_desc = ?, short_desc = ?, meta_title = ?, meta_keywords = ?, meta_description = ?, ss_seo_keywords = ? WHERE product_id = ?");
                mysqli_stmt_bind_param($stmt, "sssssssi", $newName, $descVal, $shortDesc, $metaTitle, $metaKeywords, $metaDesc, $metaKeywords, $id);
            } elseif ($willUpdateDesc) {
                $savedFields['product_desc'] = $newDesc;
                $stmt = mysqli_prepare($this->db, "UPDATE product SET product_desc = ?, short_desc = ?, meta_title = ?, meta_keywords = ?, meta_description = ?, ss_seo_keywords = ? WHERE product_id = ?");
                mysqli_stmt_bind_param($stmt, "ssssssi", $newDesc, $shortDesc, $metaTitle, $metaKeywords, $metaDesc, $metaKeywords, $id);
            } else {
                $stmt = mysqli_prepare($this->db, "UPDATE product SET short_desc = ?, meta_title = ?, meta_keywords = ?, meta_description = ?, ss_seo_keywords = ? WHERE product_id = ?");
                mysqli_stmt_bind_param($stmt, "sssssi", $shortDesc, $metaTitle, $metaKeywords, $metaDesc, $metaKeywords, $id);
            }
        }

        $ok = $stmt ? @mysqli_stmt_execute($stmt) : false;
        $err = $ok ? '' : ($stmt ? mysqli_stmt_error($stmt) : mysqli_error($this->db));
        if ($stmt) mysqli_stmt_close($stmt);

        $tables = ($type === 'garments') ? 'garment_product' : 'product';

        if ($ok) {
            $pageType = ($type === 'garments') ? 'garment' : 'product';
            $slugName = $willUpdateName ? $newName : $currentName;
            $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $slugName), '-')) . '-' . $id;
            $savedFields['url_slug'] = $slug;
            $metaStmt = mysqli_prepare($this->db, "INSERT INTO seo_meta (page_type, entity_id, url_slug, meta_title, meta_description, meta_keywords, focus_keyword, seo_score)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE url_slug = VALUES(url_slug), meta_title = VALUES(meta_title), meta_description = VALUES(meta_description), meta_keywords = VALUES(meta_keywords), focus_keyword = VALUES(focus_keyword), seo_score = VALUES(seo_score)");
            if ($metaStmt) {
                mysqli_stmt_bind_param($metaStmt, "sisssssi", $pageType, $id, $slug, $metaTitle, $metaDesc, $metaKeywords, $focusKw, $score);
                if (@mysqli_stmt_execute($metaStmt)) {
                    $tables .= ', seo_meta';
                }
                mysqli_stmt_close($metaStmt);
            }
        }

        return ['ok' => $ok, 'saved_fields' => $savedFields, 'tables' => $tables, 'error' => $err];
    }

    public function countProductsNeedingSeo(string $filter = 'needs_seo', string $type = 'all'): int
    {
        if (!$this->db) return 0;
        $whereJ = "1=1";
        $whereG = "1=1";
        if ($filter === 'weak_names') {
            $whereJ = "(TRIM(IFNULL(product_name,'')) = '' OR CHAR_LENGTH(TRIM(product_name)) < 6 OR TRIM(product_name) REGEXP '^[0-9]+$')";
            $whereG = "(TRIM(IFNULL(gproduct_name,'')) = '' OR CHAR_LENGTH(TRIM(gproduct_name)) < 6 OR TRIM(gproduct_name) REGEXP '^[0-9]+$')";
        } elseif ($filter === 'missing_desc') {
            $whereJ = "CHAR_LENGTH(TRIM(IFNULL(product_desc,''))) < 40";
            $whereG = "CHAR_LENGTH(TRIM(IFNULL(gproduct_desc,''))) < 40";
        } elseif ($filter === 'missing_meta') {
            $whereJ = "(TRIM(IFNULL(meta_title,'')) = '' OR TRIM(IFNULL(meta_description,'')) = '')";
            $whereG = "(TRIM(IFNULL(meta_title,'')) = '' OR TRIM(IFNULL(meta_description,'')) = '')";
        } elseif ($filter === 'missing_keywords') {
            $whereJ = "(TRIM(IFNULL(meta_keywords,'')) = '' AND TRIM(IFNULL(ss_seo_keywords,'')) = '')";
            $whereG = "(TRIM(IFNULL(meta_keywords,'')) = '' AND TRIM(IFNULL(ss_seo_keywords,'')) = '')";
        } elseif ($filter === 'missing_images') {
            $whereJ = "(TRIM(IFNULL(product_image,'')) = '' AND NOT EXISTS (SELECT 1 FROM product_images_new pin WHERE pin.product_id = product.product_id))";
            $whereG = "(TRIM(IFNULL(gproduct_image,'')) = '' AND NOT EXISTS (SELECT 1 FROM product_images_new pin WHERE pin.gproduct_id = garment_product.gproduct_id))";
        } elseif ($filter === 'needs_seo') {
            $whereJ = "(TRIM(IFNULL(meta_title,'')) = '' OR TRIM(IFNULL(meta_description,'')) = '' OR (TRIM(IFNULL(meta_keywords,'')) = '' AND TRIM(IFNULL(ss_seo_keywords,'')) = '') OR CHAR_LENGTH(TRIM(IFNULL(product_desc,''))) < 40 OR CHAR_LENGTH(TRIM(IFNULL(product_name,''))) < 6 OR TRIM(IFNULL(product_name,'')) REGEXP '^[0-9]+$')";
            $whereG = "(TRIM(IFNULL(meta_title,'')) = '' OR TRIM(IFNULL(meta_description,'')) = '' OR (TRIM(IFNULL(meta_keywords,'')) = '' AND TRIM(IFNULL(ss_seo_keywords,'')) = '') OR CHAR_LENGTH(TRIM(IFNULL(gproduct_desc,''))) < 40 OR CHAR_LENGTH(TRIM(IFNULL(gproduct_name,''))) < 6 OR TRIM(IFNULL(gproduct_name,'')) REGEXP '^[0-9]+$')";
        }
        $total = 0;
        if ($type === 'all' || $type === 'jewellery') {
            $r = @mysqli_query($this->db, "SELECT COUNT(*) FROM product WHERE {$whereJ}");
            if ($r) $total += (int)mysqli_fetch_row($r)[0];
        }
        if ($type === 'all' || $type === 'garments') {
            $r = @mysqli_query($this->db, "SELECT COUNT(*) FROM garment_product WHERE {$whereG}");
            if ($r) $total += (int)mysqli_fetch_row($r)[0];
        }
        return $total;
    }

    private function ensureUtf8mb4KeywordsTable(): void
    {
        if (!$this->db) return;
        $chk = @mysqli_query($this->db, "SELECT CHARACTER_SET_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'seokeywords' AND COLUMN_NAME = 'keywordName' LIMIT 1");
        if ($chk && ($row = mysqli_fetch_row($chk)) && strtolower((string)$row[0]) !== 'utf8mb4') {
            @mysqli_query($this->db, "ALTER TABLE seokeywords CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
    }

    public function saveKeywordsBatch(array $keywords, string $keywordFor = 'both'): array
    {
        if (!$this->db || empty($keywords)) return ['count' => 0, 'saved_keywords' => []];
        $this->ensureUtf8mb4KeywordsTable();
        @mysqli_set_charset($this->db, 'utf8mb4');
        $savedList = [];
        $now = date('Y-m-d H:i:s');
        $forVal = substr($keywordFor, 0, 10);

        $chkStmt = mysqli_prepare($this->db, "SELECT id FROM seokeywords WHERE LOWER(keywordName) = LOWER(?) LIMIT 1");
        $insStmt = mysqli_prepare($this->db, "INSERT INTO seokeywords (keywordName, keywordFor, status, created_at) VALUES (?, ?, 1, ?)");

        foreach ($keywords as $kw) {
            $kwClean = mb_substr(trim((string)$kw), 0, 300, 'UTF-8');
            if ($kwClean === '') continue;

            mysqli_stmt_bind_param($chkStmt, "s", $kwClean);
            mysqli_stmt_execute($chkStmt);
            $r = mysqli_stmt_get_result($chkStmt);
            if ($r && mysqli_num_rows($r) > 0) continue;

            mysqli_stmt_bind_param($insStmt, "sss", $kwClean, $forVal, $now);
            if (@mysqli_stmt_execute($insStmt)) {
                $savedList[] = $kwClean;
            }
        }
        if ($chkStmt) mysqli_stmt_close($chkStmt);
        if ($insStmt) mysqli_stmt_close($insStmt);
        return ['count' => count($savedList), 'saved_keywords' => $savedList];
    }

    public function saveProductKeywordsOnly(int $id, string $type, string $keywordsCsv, string $focusKw = ''): bool
    {
        if (!$this->db || $id <= 0 || trim($keywordsCsv) === '') return false;
        @mysqli_set_charset($this->db, 'utf8mb4');
        $existing = $this->getProductForSeo($id, $type);
        if (!$existing) return false;

        $kwUtf8 = trim($keywordsCsv);
        $focusClean = mb_substr(trim($focusKw), 0, 255, 'UTF-8');

        // `product` legacy table is latin1; filter out non-Latin1 bytes when writing legacy columns while keeping full UTF-8 in `seo_meta`
        $kwForLegacy = ($type === 'garments')
            ? mb_substr($kwUtf8, 0, 1000, 'UTF-8')
            : trim((string)preg_replace('/[^\x20-\x7E]+/', '', $kwUtf8));
        $kwForLegacy = trim((string)preg_replace('/(,\s*)+/', ', ', trim($kwForLegacy, ', ')));
        if ($kwForLegacy === '' && $focusClean !== '') {
            $kwForLegacy = trim((string)preg_replace('/[^\x20-\x7E]+/', '', $focusClean));
        }

        $ok = true;
        if ($kwForLegacy !== '') {
            if ($type === 'garments') {
                $stmt = mysqli_prepare($this->db, "UPDATE garment_product SET meta_keywords = ?, ss_seo_keywords = ? WHERE gproduct_id = ?");
            } else {
                $stmt = mysqli_prepare($this->db, "UPDATE product SET meta_keywords = ?, ss_seo_keywords = ? WHERE product_id = ?");
            }
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssi", $kwForLegacy, $kwForLegacy, $id);
                $ok = @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }

        $pageType = ($type === 'garments') ? 'garment' : 'product';
        $slugName = (string)($existing['name'] ?? '');
        $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $slugName), '-')) . '-' . $id;
        $metaTitle = (string)($existing['meta_title'] ?? '');
        $metaDesc = (string)($existing['meta_description'] ?? '');
        $score = 90;
        $metaStmt = mysqli_prepare($this->db, "INSERT INTO seo_meta (page_type, entity_id, url_slug, meta_title, meta_description, meta_keywords, focus_keyword, seo_score)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE meta_keywords = VALUES(meta_keywords), focus_keyword = IF(VALUES(focus_keyword) <> '', VALUES(focus_keyword), focus_keyword)");
        if ($metaStmt) {
            mysqli_stmt_bind_param($metaStmt, "sisssssi", $pageType, $id, $slug, $metaTitle, $metaDesc, $kwUtf8, $focusClean, $score);
            @mysqli_stmt_execute($metaStmt);
            mysqli_stmt_close($metaStmt);
        }

        return $ok;
    }

    public function getSavedKeywords(int $limit = 60): array
    {
        if (!$this->db) return [];
        $res = @mysqli_query($this->db, "SELECT id, keywordName, keywordFor, status, created_at FROM seokeywords ORDER BY id DESC LIMIT " . max(1, min(200, $limit)));
        $rows = [];
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
        }
        return $rows;
    }

    public function savePageMeta(
        string $pageType,
        string $urlSlug,
        string $metaTitle,
        string $metaDesc,
        string $metaKeywords,
        string $focusKw,
        int $score = 90,
        ?string $h1 = null,
        ?string $introCopyHtml = null,
        ?array $faqs = null
    ): bool {
        if (!$this->db) return false;
        @mysqli_set_charset($this->db, 'utf8mb4');
        $faqsJson = !empty($faqs) ? json_encode($faqs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        $chk = mysqli_prepare($this->db, "SELECT id FROM seo_meta WHERE page_type = ? AND url_slug = ? LIMIT 1");
        mysqli_stmt_bind_param($chk, "ss", $pageType, $urlSlug);
        mysqli_stmt_execute($chk);
        $res = mysqli_stmt_get_result($chk);
        $existing = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($chk);

        if ($existing) {
            $eid = (int)$existing['id'];
            $upd = mysqli_prepare($this->db, "UPDATE seo_meta SET meta_title = ?, meta_description = ?, meta_keywords = ?, focus_keyword = ?, seo_score = ?, h1 = COALESCE(?, h1), intro_copy_html = COALESCE(?, intro_copy_html), faqs_json = COALESCE(?, faqs_json) WHERE id = ?");
            mysqli_stmt_bind_param($upd, "ssssisssi", $metaTitle, $metaDesc, $metaKeywords, $focusKw, $score, $h1, $introCopyHtml, $faqsJson, $eid);
            $ok = @mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);
            return $ok;
        }

        $ins = mysqli_prepare($this->db, "INSERT INTO seo_meta (page_type, entity_id, url_slug, meta_title, meta_description, meta_keywords, focus_keyword, seo_score, h1, intro_copy_html, faqs_json) VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($ins, "ssssssisss", $pageType, $urlSlug, $metaTitle, $metaDesc, $metaKeywords, $focusKw, $score, $h1, $introCopyHtml, $faqsJson);
        $ok = @mysqli_stmt_execute($ins);
        mysqli_stmt_close($ins);
        return $ok;
    }

    /**
     * Authoritative map of all canonical category & core storefront routes matching client/src/routes & categories.js.
     */
    public function getCanonicalRouteCatalog(): array
    {
        return [
            // Core Storefront Pages (15)
            ['slug' => '/',                'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'Homepage'],
            ['slug' => '/shop',            'page_type' => 'page', 'type' => 'both',      'group' => 'Core Pages', 'label' => 'Shop All Bridal Wear & Jewellery'],
            ['slug' => '/bridal',          'page_type' => 'category', 'type' => 'outfit', 'group' => 'Core Pages', 'label' => 'All Bridal Wear & Outfits'],
            ['slug' => '/jewellery',       'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Core Pages', 'label' => 'All Bridal & Heritage Jewellery'],
            ['slug' => '/how-it-works',    'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'How Rental Works'],
            ['slug' => '/about',           'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'About Sri Shringarr'],
            ['slug' => '/contact',         'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'Contact & Mumbai Studio'],
            ['slug' => '/faq',             'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'Rental FAQs'],
            ['slug' => '/client-diary',    'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'Client Diary'],
            ['slug' => '/testimonials',    'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'Customer Testimonials'],
            ['slug' => '/blogs',           'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'Bridal Fashion Journal'],
            ['slug' => '/shipping-policy', 'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'Shipping & Delivery Policy'],
            ['slug' => '/return-policy',   'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'Return & Exchange Policy'],
            ['slug' => '/privacy-policy',  'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'Privacy Policy'],
            ['slug' => '/terms',           'page_type' => 'page', 'type' => 'page',      'group' => 'Core Pages', 'label' => 'Terms & Rental Policy'],

            // Bridal Wear Categories (4)
            ['slug' => '/bridal/lehenga-choli',        'page_type' => 'category', 'type' => 'outfit', 'group' => 'Bridal Wear', 'label' => 'Bridal Lehenga Choli'],
            ['slug' => '/bridal/evening-gowns',        'page_type' => 'category', 'type' => 'outfit', 'group' => 'Bridal Wear', 'label' => 'Evening Gowns'],
            ['slug' => '/bridal/indo-western-outfits', 'page_type' => 'category', 'type' => 'outfit', 'group' => 'Bridal Wear', 'label' => 'Indo-Western Outfits'],
            ['slug' => '/bridal/trail-gowns',          'page_type' => 'category', 'type' => 'outfit', 'group' => 'Bridal Wear', 'label' => 'Trail & Infinity Gowns'],

            // Jewellery Main Categories (14)
            ['slug' => '/jewellery/necklace-sets',     'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Necklace Sets'],
            ['slug' => '/jewellery/earrings',          'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Earrings'],
            ['slug' => '/jewellery/damini-mathapatti', 'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Damini / Mathapatti'],
            ['slug' => '/jewellery/bangles',           'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Bangles & Kadas'],
            ['slug' => '/jewellery/tikka',             'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Maang Tikka'],
            ['slug' => '/jewellery/hath-phool',        'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Hath Phool'],
            ['slug' => '/jewellery/kamar-patta',       'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Kamar Patta'],
            ['slug' => '/jewellery/borlas',            'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Borlas'],
            ['slug' => '/jewellery/baju-bandh',        'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Baju Bandh'],
            ['slug' => '/jewellery/bracelet',          'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Bracelet'],
            ['slug' => '/jewellery/hair-accessories',  'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Hair Accessories'],
            ['slug' => '/jewellery/payal-pag-pan',     'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Payal / Pag Pan'],
            ['slug' => '/jewellery/pendant-set',       'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Pendant Set'],
            ['slug' => '/jewellery/ring',              'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Jewellery Main', 'label' => 'Bridal Rings'],

            // Jewellery Sub-Categories (16)
            ['slug' => '/jewellery/necklace-sets/kundan',           'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Necklace Sub-Types', 'label' => 'Kundan Necklace Sets'],
            ['slug' => '/jewellery/necklace-sets/american-diamond', 'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Necklace Sub-Types', 'label' => 'American Diamond Necklace Sets'],
            ['slug' => '/jewellery/necklace-sets/vilandi-polki',    'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Necklace Sub-Types', 'label' => 'Vilandi / Polki Necklace Sets'],
            ['slug' => '/jewellery/necklace-sets/antique',          'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Necklace Sub-Types', 'label' => 'Antique Gold Necklace Sets'],
            ['slug' => '/jewellery/necklace-sets/south-indian-set', 'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Necklace Sub-Types', 'label' => 'South Indian Temple Necklace Sets'],
            ['slug' => '/jewellery/necklace-sets/marathi-set',      'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Necklace Sub-Types', 'label' => 'Marathi Long Necklace Sets'],
            ['slug' => '/jewellery/necklace-sets/long-set',         'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Necklace Sub-Types', 'label' => 'Long Bridal Necklace Sets'],
            ['slug' => '/jewellery/necklace-sets/mala',             'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Necklace Sub-Types', 'label' => 'Bridal Mala Necklace Sets'],
            ['slug' => '/jewellery/necklace-sets/imitation',        'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Necklace Sub-Types', 'label' => 'Imitation Necklace Sets'],
            ['slug' => '/jewellery/earrings/kundan',                'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Earring Sub-Types',  'label' => 'Kundan Earrings'],
            ['slug' => '/jewellery/earrings/antique',               'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Earring Sub-Types',  'label' => 'Antique Earrings'],
            ['slug' => '/jewellery/earrings/vilandi',               'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Earring Sub-Types',  'label' => 'Vilandi Earrings'],
            ['slug' => '/jewellery/earrings/diamond',               'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Earring Sub-Types',  'label' => 'American Diamond Earrings'],
            ['slug' => '/jewellery/earrings/bugadi',                'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Earring Sub-Types',  'label' => 'Bugadi Marathi Earrings'],
            ['slug' => '/jewellery/earrings/oxidized',              'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Earring Sub-Types',  'label' => 'Oxidized Earrings'],
            ['slug' => '/jewellery/earrings/imitation',             'page_type' => 'category', 'type' => 'jewellery', 'group' => 'Earring Sub-Types',  'label' => 'Imitation Earrings'],
        ];
    }

    public function getCanonicalRouteCatalogWithStatus(): array
    {
        $catalog = $this->getCanonicalRouteCatalog();
        $savedMap = [];
        if ($this->db) {
            $res = @mysqli_query($this->db, "SELECT url_slug, page_type, meta_title, meta_description, meta_keywords, focus_keyword, h1, intro_copy_html, faqs_json, seo_score, updated_at FROM seo_meta WHERE page_type IN ('category','page','static')");
            if ($res) {
                while ($r = mysqli_fetch_assoc($res)) {
                    $s = '/' . ltrim(trim((string)$r['url_slug']), '/');
                    if ($s === '/index.php') $s = '/';
                    if ($s === '/how-it-works.php') $s = '/how-it-works';
                    $savedMap[$s] = $r;
                }
            }
        }
        foreach ($catalog as &$item) {
            $meta = $savedMap[$item['slug']] ?? null;
            $hasTitleDesc = $meta && trim((string)($meta['meta_title'] ?? '')) !== '' && trim((string)($meta['meta_description'] ?? '')) !== '';
            $item['is_saved'] = (bool)$hasTitleDesc;
            $item['meta_title'] = (string)($meta['meta_title'] ?? '');
            $item['meta_description'] = (string)($meta['meta_description'] ?? '');
            $item['meta_keywords'] = (string)($meta['meta_keywords'] ?? '');
            $item['focus_keyword'] = (string)($meta['focus_keyword'] ?? '');
            $item['h1'] = (string)($meta['h1'] ?? '');
            $item['has_rich_copy'] = $meta && trim((string)($meta['intro_copy_html'] ?? '')) !== '';
            $item['seo_score'] = (int)($meta['seo_score'] ?? 0);
            $item['updated_at'] = (string)($meta['updated_at'] ?? '');
        }
        return $catalog;
    }

    public function getSavedPageMetas(): array
    {
        if (!$this->db) return [];
        $res = @mysqli_query($this->db, "SELECT * FROM seo_meta ORDER BY updated_at DESC LIMIT 50");
        $rows = [];
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
        }
        return $rows;
    }

    public function getCategoriesList(): array
    {
        if (!$this->db) return [];
        $seen = [];
        $rows = [];
        $addRow = static function (string $name, string $parentType) use (&$seen, &$rows): void {
            $clean = trim($name);
            if ($clean === '') return;
            $key = strtolower(preg_replace('/\s+/', ' ', $clean));
            if (isset($seen[$key])) return;
            $seen[$key] = true;
            $rows[] = ['name' => $clean, 'parent_type' => $parentType];
        };

        $res = @mysqli_query($this->db, "SELECT name, parent_type FROM categories ORDER BY parent_type ASC, name ASC");
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $addRow((string)$r['name'], (string)$r['parent_type']);
            }
        }
        $rSub = @mysqli_query($this->db, "SELECT categories_name AS name FROM jewel_subcat ORDER BY categories_name ASC");
        if ($rSub) {
            while ($r = mysqli_fetch_assoc($rSub)) {
                $addRow(ucwords(strtolower((string)$r['name'])), 'jewellery');
            }
        }
        $rGar = @mysqli_query($this->db, "SELECT name FROM garments ORDER BY name ASC");
        if ($rGar) {
            while ($r = mysqli_fetch_assoc($rGar)) {
                $addRow(ucwords(strtolower((string)$r['name'])), 'outfit');
            }
        }

        foreach (['Kundan Necklace Sets', 'American Diamond Necklace Sets', 'Vilandi & Polki Sets', 'Antique Gold Jewellery', 'South Indian Temple Jewellery'] as $subCol) {
            $addRow($subCol, 'jewellery');
        }

        usort($rows, static fn($a, $b) => [$a['parent_type'], $a['name']] <=> [$b['parent_type'], $b['name']]);
        return $rows;
    }

    private function sanitizeBlogTitleForTable(string $title): string
    {
        // blogs table is latin1 in legacy DB: map common Unicode punctuation cleanly before saving
        $title = strtr($title, [
            "\xE2\x82\xB9" => 'Rs. ',
            "\xE2\x80\x94" => ' - ',
            "\xE2\x80\x93" => '-',
            "\xE2\x80\x98" => "'",
            "\xE2\x80\x99" => "'",
            "\xE2\x80\x9C" => '"',
            "\xE2\x80\x9D" => '"',
            "\xE2\x80\xA2" => '|',
        ]);
        $title = preg_replace('/[^\x09\x0A\x0D\x20-\xFF]/u', '', $title) ?? $title;
        return substr(trim($title), 0, 255);
    }

    private function encodeHtmlEntitiesForLatin1(string $html): string
    {
        if (function_exists('mb_encode_numericentity')) {
            return mb_encode_numericentity($html, [0x100, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
        }
        return str_replace(["\xE2\x82\xB9", "\xE2\x80\x94", "\xE2\x80\x93"], ['&#8377;', '&mdash;', '&ndash;'], $html);
    }

    public function saveBlogPost(string $title, string $contentHtml, string $slug, int $publish = 0, string $image = ''): int
    {
        if (!$this->db) return 0;
        $title = $this->sanitizeBlogTitleForTable($title);
        $contentHtml = $this->encodeHtmlEntitiesForLatin1($contentHtml);
        $slug = substr(trim($slug), 0, 255);
        $image = substr(trim($image), 0, 255);
        $site = 'ss';
        $status = 1;
        $createdAt = date('Y-m-d H:i:s');
        $stmt = mysqli_prepare($this->db, "INSERT INTO blogs (title, content, image, link, created_at, site, isPublished, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) return 0;
        mysqli_stmt_bind_param($stmt, "ssssssii", $title, $contentHtml, $image, $slug, $createdAt, $site, $publish, $status);
        $ok = @mysqli_stmt_execute($stmt);
        $newId = $ok ? (int)mysqli_insert_id($this->db) : 0;
        mysqli_stmt_close($stmt);
        return $newId;
    }

    public function updateBlogPost(int $id, string $title, string $contentHtml, string $slug, string $image, int $publish): bool
    {
        if (!$this->db || $id <= 0) return false;
        $title = $this->sanitizeBlogTitleForTable($title);
        $contentHtml = $this->encodeHtmlEntitiesForLatin1($contentHtml);
        $slug = substr(trim($slug), 0, 255);
        $image = substr(trim($image), 0, 255);
        $publish = $publish ? 1 : 0;
        $stmt = mysqli_prepare($this->db, "UPDATE blogs SET title = ?, content = ?, image = ?, link = ?, isPublished = ?, status = 1 WHERE id = ?");
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "ssssii", $title, $contentHtml, $image, $slug, $publish, $id);
        $ok = @mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }

    public function toggleBlogPublish(int $id, int $publish): bool
    {
        if (!$this->db || $id <= 0) return false;
        $publish = $publish ? 1 : 0;
        $stmt = mysqli_prepare($this->db, "UPDATE blogs SET isPublished = ? WHERE id = ?");
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "ii", $publish, $id);
        $ok = @mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }

    public function deleteBlogPost(int $id): bool
    {
        if (!$this->db || $id <= 0) return false;
        $stmt = mysqli_prepare($this->db, "DELETE FROM blogs WHERE id = ? LIMIT 1");
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "i", $id);
        $ok = @mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }

    public function getBlogById(int $id): ?array
    {
        if (!$this->db || $id <= 0) return null;
        $stmt = mysqli_prepare($this->db, "SELECT id, title, content, image, link, created_at, site, isPublished, status FROM blogs WHERE id = ? LIMIT 1");
        if (!$stmt) return null;
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $blog = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        if (!$blog) return null;

        if (str_contains((string)($blog['content'] ?? ''), '&lt;')) {
            $blog['content'] = html_entity_decode((string)$blog['content'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $link = trim((string)($blog['link'] ?? ''), '/');
        $candidates = array_values(array_filter(array_unique([$link, $link !== '' ? ($link . '-' . $id) : '', 'blog-' . $id])));
        $blog['meta_title'] = '';
        $blog['meta_description'] = '';
        $blog['meta_keywords'] = '';
        $blog['focus_keyword'] = '';
        if (!empty($candidates)) {
            $escList = implode(',', array_map(fn($s) => "'" . mysqli_real_escape_string($this->db, $s) . "'", $candidates));
            $mr = @mysqli_query($this->db, "SELECT meta_title, meta_description, meta_keywords, focus_keyword FROM seo_meta WHERE page_type = 'blog' AND url_slug IN ({$escList}) LIMIT 1");
            if ($mr && ($m = mysqli_fetch_assoc($mr))) {
                $blog['meta_title'] = (string)($m['meta_title'] ?? '');
                $blog['meta_description'] = (string)($m['meta_description'] ?? '');
                $blog['meta_keywords'] = (string)($m['meta_keywords'] ?? '');
                $blog['focus_keyword'] = (string)($m['focus_keyword'] ?? '');
            }
        }
        $blog['image_url'] = self::resolveImageUrl((string)($blog['image'] ?? ''));
        return $blog;
    }

    public function getBlogs(int $limit = 30, string $search = ''): array
    {
        if (!$this->db) return [];
        $limit = max(1, min(200, $limit));
        $where = "status = 1";
        $searchTrim = trim($search);
        if ($searchTrim !== '') {
            $esc = mysqli_real_escape_string($this->db, $searchTrim);
            $where .= " AND (title LIKE '%{$esc}%' OR link LIKE '%{$esc}%')";
        }
        $res = @mysqli_query($this->db, "SELECT id, title, content, image, link, site, isPublished, status, created_at FROM blogs WHERE {$where} ORDER BY id DESC LIMIT {$limit}");
        $rows = [];
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $r['image_url'] = self::resolveImageUrl((string)($r['image'] ?? ''));
                $rows[] = $r;
            }
        }
        return $rows;
    }

    public static function resolveImageUrl(string $img): string
    {
        $img = trim($img);
        if ($img === '') return '';
        if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
            return $img;
        }
        $clean = ltrim($img, '/');
        if (str_starts_with($clean, 'yn/')) {
            $clean = substr($clean, 3);
        }
        if (str_starts_with($clean, 'uploads/')) {
            return 'https://srishringarr.com/yn/' . $clean;
        }
        return 'https://srishringarr.com/yn/uploads/' . $clean;
    }

    public function searchCatalogProductsForBlog(string $query = '', string $type = 'all', int $limit = 24): array
    {
        if (!$this->db) return [];
        $limit = max(1, min(60, $limit));
        $esc = mysqli_real_escape_string($this->db, trim($query));
        $queries = [];

        $imgSubJ = "(SELECT pin.img_name FROM product_images_new pin WHERE pin.product_id = p.product_id AND pin.img_name <> '' AND pin.img_name NOT LIKE '%2020/%' ORDER BY pin.rank ASC, pin.id ASC LIMIT 1)";
        $imgSubG = "(SELECT pin.img_name FROM product_images_new pin WHERE pin.gproduct_id = gp.gproduct_id AND pin.img_name <> '' AND pin.img_name NOT LIKE '%2020/%' ORDER BY pin.rank ASC, pin.id ASC LIMIT 1)";

        if ($type === 'all' || $type === 'jewellery') {
            $whereJ = "CHAR_LENGTH(TRIM(IFNULL(p.product_name,''))) >= 6 AND TRIM(p.product_name) NOT REGEXP '^[0-9]+$' AND ({$imgSubJ}) IS NOT NULL";
            if ($esc !== '') {
                $whereJ .= " AND (p.product_name LIKE '%{$esc}%' OR p.product_code LIKE '%{$esc}%' OR IFNULL(js.categories_name,'') LIKE '%{$esc}%')";
            }
            $queries[] = "SELECT CONVERT('jewellery' USING utf8mb4) AS type, p.product_id AS id,
                CONVERT(IFNULL(p.product_code,'') USING utf8mb4) AS code,
                CONVERT(p.product_name USING utf8mb4) AS name,
                CONVERT(IFNULL(js.categories_name,'Jewellery') USING utf8mb4) AS category_name,
                CONVERT(IFNULL(p.rent_price,'') USING utf8mb4) AS rent_price,
                CONVERT(IFNULL(p.sales_price,'') USING utf8mb4) AS sales_price,
                CONVERT(IFNULL(p.availability,'both') USING utf8mb4) AS availability,
                CONVERT({$imgSubJ} USING utf8mb4) AS img_name
                FROM product p
                LEFT JOIN jewel_subcat js ON p.categories_id = js.subcat_id
                WHERE {$whereJ}";
        }

        if ($type === 'all' || $type === 'garments') {
            $whereG = "CHAR_LENGTH(TRIM(IFNULL(gp.gproduct_name,''))) >= 6 AND TRIM(gp.gproduct_name) NOT REGEXP '^[0-9]+$' AND ({$imgSubG}) IS NOT NULL";
            if ($esc !== '') {
                $whereG .= " AND (gp.gproduct_name LIKE '%{$esc}%' OR gp.gproduct_code LIKE '%{$esc}%' OR IFNULL(g.name,'') LIKE '%{$esc}%')";
            }
            $queries[] = "SELECT CONVERT('garments' USING utf8mb4) AS type, gp.gproduct_id AS id,
                CONVERT(IFNULL(gp.gproduct_code,'') USING utf8mb4) AS code,
                CONVERT(gp.gproduct_name USING utf8mb4) AS name,
                CONVERT(IFNULL(g.name,'Designer Wear') USING utf8mb4) AS category_name,
                CONVERT(IFNULL(gp.rent_price,'') USING utf8mb4) AS rent_price,
                CONVERT(IFNULL(gp.sales_price,'') USING utf8mb4) AS sales_price,
                CONVERT(IFNULL(gp.availability,'both') USING utf8mb4) AS availability,
                CONVERT({$imgSubG} USING utf8mb4) AS img_name
                FROM garment_product gp
                LEFT JOIN garments g ON gp.garment_id = g.garment_id
                WHERE {$whereG}";
        }

        if (empty($queries)) return [];
        $sql = implode(" UNION ALL ", $queries) . " ORDER BY id DESC LIMIT {$limit}";
        $res = @mysqli_query($this->db, $sql);
        $rows = [];
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $imgName = ltrim(trim((string)($r['img_name'] ?? '')), '/');
                $r['image_rel'] = str_starts_with($imgName, 'uploads/') ? $imgName : ('uploads/' . $imgName);
                $r['image_url'] = self::resolveImageUrl($r['image_rel']);
                $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', (string)$r['name']), '-')) . '-' . (int)$r['id'];
                $r['product_url'] = 'https://www.srishringarr.com/product/' . $slug;
                $rows[] = $r;
            }
        }
        return $rows;
    }

    public function getBlogShowcaseProducts(string $keyword = '', int $limit = 3): array
    {
        if (!$this->db) return [];
        $stopWords = ['with', 'from', 'that', 'this', 'your', 'mumbai', 'guide', 'complete', 'best', 'indian', 'wedding', 'online', 'rent', 'rental', 'rentals', 'style', 'ideas', 'how'];
        $tokens = preg_split('/[^a-z0-9]+/i', strtolower($keyword)) ?: [];
        $terms = [];
        foreach ($tokens as $tk) {
            if (strlen($tk) >= 4 && !in_array($tk, $stopWords, true)) {
                $terms[] = $tk;
            }
        }

        $type = 'all';
        $kwLower = strtolower($keyword);
        $isJewel = str_contains($kwLower, 'jewel') || str_contains($kwLower, 'kundan') || str_contains($kwLower, 'polki') || str_contains($kwLower, 'choker') || str_contains($kwLower, 'necklace') || str_contains($kwLower, 'earring') || str_contains($kwLower, 'nath') || str_contains($kwLower, 'tikka') || str_contains($kwLower, 'bangle');
        $isGarment = str_contains($kwLower, 'lehenga') || str_contains($kwLower, 'gown') || str_contains($kwLower, 'saree') || str_contains($kwLower, 'outfit') || str_contains($kwLower, 'indo') || str_contains($kwLower, 'apparel') || str_contains($kwLower, 'trail');
        if ($isJewel && !$isGarment) $type = 'jewellery';
        elseif ($isGarment && !$isJewel) $type = 'garments';

        $picked = [];
        $seen = [];
        foreach (array_slice($terms, 0, 3) as $term) {
            $matches = $this->searchCatalogProductsForBlog($term, $type, $limit * 2);
            foreach ($matches as $m) {
                $key = $m['type'] . '#' . $m['id'];
                if (!isset($seen[$key])) {
                    $seen[$key] = true;
                    $picked[] = $m;
                    if (count($picked) >= $limit) return $picked;
                }
            }
        }

        if (count($picked) < $limit) {
            $fallback = $this->searchCatalogProductsForBlog('', $type, $limit * 3);
            foreach ($fallback as $m) {
                $key = $m['type'] . '#' . $m['id'];
                if (!isset($seen[$key])) {
                    $seen[$key] = true;
                    $picked[] = $m;
                    if (count($picked) >= $limit) break;
                }
            }
        }

        if (count($picked) < $limit && $type !== 'all') {
            $fallbackAny = $this->searchCatalogProductsForBlog('', 'all', $limit * 2);
            foreach ($fallbackAny as $m) {
                $key = $m['type'] . '#' . $m['id'];
                if (!isset($seen[$key])) {
                    $seen[$key] = true;
                    $picked[] = $m;
                    if (count($picked) >= $limit) break;
                }
            }
        }

        return $picked;
    }

    public function getAutopilotSettings(): array
    {
        $defaults = [
            'seo_autopilot_enabled' => '1',
            'seo_autopilot_hourly_products' => '8',
            'seo_autopilot_daily_blog' => '1',
            'seo_autopilot_blog_publish' => '1',
            'seo_autopilot_weekly_keywords' => '1',
            'seo_autopilot_write_sitemap' => '1',
            'seo_autopilot_last_hourly_at' => '',
            'seo_autopilot_last_blog_date' => '',
            'seo_autopilot_last_weekly_at' => '',
            'seo_autopilot_last_status' => 'Never run yet',
        ];
        if (!$this->db) return $defaults;

        $res = @mysqli_query($this->db, "SELECT setting_key, setting_value FROM seo_config WHERE setting_key LIKE 'seo_autopilot_%'");
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                if (array_key_exists($r['setting_key'], $defaults)) {
                    $defaults[$r['setting_key']] = (string)($r['setting_value'] ?? '');
                }
            }
        }
        return $defaults;
    }

    public function saveAutopilotSetting(string $key, string $value): bool
    {
        if (!$this->db) return false;
        $stmt = mysqli_prepare($this->db, "INSERT INTO seo_config (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "ss", $key, $value);
        $ok = @mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }

    public function saveAutopilotSettings(array $input): bool
    {
        $allowed = [
            'seo_autopilot_enabled' => !empty($input['enabled']) ? '1' : '0',
            'seo_autopilot_hourly_products' => (string)max(1, min(25, (int)($input['hourly_products'] ?? 8))),
            'seo_autopilot_daily_blog' => !empty($input['daily_blog']) ? '1' : '0',
            'seo_autopilot_blog_publish' => !empty($input['blog_publish']) ? '1' : '0',
            'seo_autopilot_weekly_keywords' => !empty($input['weekly_keywords']) ? '1' : '0',
            'seo_autopilot_write_sitemap' => !empty($input['write_sitemap']) ? '1' : '0',
        ];
        $ok = true;
        foreach ($allowed as $k => $v) {
            if (!$this->saveAutopilotSetting($k, $v)) $ok = false;
        }
        return $ok;
    }

    public function acquireLock(string $name = 'ss_seo_autopilot'): bool
    {
        if (!$this->db) return false;
        $esc = mysqli_real_escape_string($this->db, $name);
        $res = @mysqli_query($this->db, "SELECT GET_LOCK('{$esc}', 0) AS locked");
        $row = $res ? mysqli_fetch_assoc($res) : null;
        return ((int)($row['locked'] ?? 0) === 1);
    }

    public function releaseLock(string $name = 'ss_seo_autopilot'): void
    {
        if (!$this->db) return;
        $esc = mysqli_real_escape_string($this->db, $name);
        @mysqli_query($this->db, "DO RELEASE_LOCK('{$esc}')");
    }

    public function hasBlogPostedToday(): bool
    {
        if (!$this->db) return true;
        $settings = $this->getAutopilotSettings();
        $today = date('Y-m-d');
        if ($settings['seo_autopilot_last_blog_date'] === $today) {
            return true;
        }
        $res = @mysqli_query($this->db, "SELECT COUNT(*) AS cnt FROM blogs WHERE DATE(created_at) = CURDATE()");
        $row = $res ? mysqli_fetch_assoc($res) : ['cnt' => 0];
        return ((int)($row['cnt'] ?? 0) > 0);
    }

    public function pickNextDailyBlogTopic(): array
    {
        $existingTitles = [];
        if ($this->db) {
            $res = @mysqli_query($this->db, "SELECT LOWER(title) AS t FROM blogs ORDER BY id DESC LIMIT 150");
            if ($res) {
                while ($r = mysqli_fetch_assoc($res)) $existingTitles[] = $r['t'];
            }
        }

        $calendar = [
            ['topic' => 'How to Rent a Bridal Lehenga in Mumbai: Complete Guide to Fitting, Deposit & Styling', 'keyword' => 'bridal lehenga on rent in Mumbai'],
            ['topic' => 'Kundan vs Polki vs American Diamond Jewellery: What to Rent for Your Wedding Events', 'keyword' => 'bridal jewellery on rent in Mumbai'],
            ['topic' => 'Renting vs Buying Designer Lehengas: How Smart Brides Save 70% Without Compromising Luxury', 'keyword' => 'designer lehenga rental Mumbai'],
            ['topic' => 'Top Sangeet & Reception Evening Gown Trends to Rent in Mumbai This Wedding Season', 'keyword' => 'evening gown on rent in Mumbai'],
            ['topic' => 'Bridal Jewellery Pairing Guide: Matching Necklace Sets, Maang Tikka & Earrings to Pastel Lehengas', 'keyword' => 'kundan necklace set on rent'],
            ['topic' => 'Pre-Wedding Photoshoot Trail Gowns on Rent in Vile Parle & Mumbai Western Suburbs', 'keyword' => 'trail gown on rent in Mumbai'],
            ['topic' => 'Haldi & Mehendi Outfit and Floral-Kundan Jewellery Styling Ideas for Bridesmaids', 'keyword' => 'haldi mehendi jewellery on rent'],
            ['topic' => 'Indo-Western Outfits on Rent for Cocktail & Engagement Nights in Mumbai', 'keyword' => 'indo western outfit on rent Mumbai'],
            ['topic' => 'Why Vile Parle East is Mumbai Hub for Bridal Outfit & Jewellery Rentals', 'keyword' => 'bridal wear rental Vile Parle Mumbai'],
            ['topic' => 'Complete Indian Bridal Jewellery Checklist: Matha Patti, Nath, Hathphool, Choker & Payal', 'keyword' => 'indian bridal jewellery set on rent'],
            ['topic' => 'How to Choose the Right Lehenga Color for Your Skin Tone and Wedding Lighting', 'keyword' => 'designer bridal lehenga on rent'],
            ['topic' => 'Statement Earrings & Choker Sets on Rent for Wedding Guests and Sangeet Nights', 'keyword' => 'statement earrings on rent online'],
        ];

        // Prefer unused topic from seokeywords first if available
        if ($this->db) {
            $kwRes = @mysqli_query($this->db, "SELECT keywordName FROM seokeywords WHERE status = 1 ORDER BY RAND() LIMIT 25");
            if ($kwRes) {
                while ($kr = mysqli_fetch_assoc($kwRes)) {
                    $kw = trim((string)$kr['keywordName']);
                    if ($kw === '') continue;
                    $alreadyCovered = false;
                    foreach ($existingTitles as $et) {
                        if (str_contains($et, strtolower($kw))) {
                            $alreadyCovered = true;
                            break;
                        }
                    }
                    if (!$alreadyCovered) {
                        return [
                            'topic' => 'Complete Style & Rental/Buying Guide: ' . ucwords($kw),
                            'keyword' => $kw,
                        ];
                    }
                }
            }
        }

        foreach ($calendar as $item) {
            $kwLower = strtolower($item['keyword']);
            $found = false;
            foreach ($existingTitles as $et) {
                if (str_contains($et, $kwLower)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) return $item;
        }

        $idx = count($existingTitles) % count($calendar);
        return $calendar[$idx];
    }

    public function buildSitemapXml(string $baseUrl = 'https://srishringarr.com', int $maxProducts = 10000): string
    {
        $baseUrl = rtrim($baseUrl, '/');
        $today = date('Y-m-d');
        $normImg = static function (?string $raw) use ($baseUrl): string {
            $raw = trim((string)$raw);
            if ($raw === '' || stripos($raw, 'default.jpg') !== false) {
                return '';
            }
            if (preg_match('#^https?://#i', $raw)) {
                return str_replace(' ', '%20', $raw);
            }
            $clean = ltrim(str_replace(['../../yn/uploads', '../yn/uploads', '/yn/uploads', 'yn/uploads/'], ['', '', '', ''], $raw), '/');
            if (str_starts_with($clean, 'yn/')) $clean = substr($clean, 3);
            if (str_starts_with($clean, 'uploads/')) {
                return str_replace(' ', '%20', $baseUrl . '/yn/' . $clean);
            }
            return str_replace(' ', '%20', $baseUrl . '/yn/uploads/' . $clean);
        };

        $urls = [
            ['loc' => $baseUrl . '/', 'lastmod' => $today, 'priority' => '1.0', 'changefreq' => 'daily', 'images' => [['loc' => $baseUrl . '/banners/rental-collection.jpg', 'title' => 'Sri Shringarr Bridal Lehenga & Jewellery Rental Studio']]],
            ['loc' => $baseUrl . '/shop', 'lastmod' => $today, 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $baseUrl . '/blogs', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => $baseUrl . '/bridal', 'lastmod' => $today, 'priority' => '0.9', 'changefreq' => 'weekly', 'images' => [['loc' => $baseUrl . '/banners/bridal-lehenga.jpg', 'title' => 'Bridal Wear on Rent & Buy in Mumbai']]],
            ['loc' => $baseUrl . '/bridal/evening-gowns', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly', 'images' => [['loc' => $baseUrl . '/banners/evening-gown.jpg', 'title' => 'Designer Evening & Reception Gowns on Rent']]],
            ['loc' => $baseUrl . '/bridal/indo-western-outfits', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/bridal/lehenga-choli', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly', 'images' => [['loc' => $baseUrl . '/banners/bridal-lehenga.jpg', 'title' => 'Bridal Lehenga Choli on Rent & Buy']]],
            ['loc' => $baseUrl . '/bridal/trail-gowns', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery', 'lastmod' => $today, 'priority' => '0.9', 'changefreq' => 'weekly', 'images' => [['loc' => $baseUrl . '/banners/necklace-sets.jpg', 'title' => 'Bridal Jewellery on Rent & Buy Mumbai']]],
            ['loc' => $baseUrl . '/jewellery/baju-bandh', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/bangles', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/borlas', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/bracelet', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/damini-mathapatti', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/earrings', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/earrings/antique', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/earrings/bugadi', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/earrings/diamond', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/earrings/imitation', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/earrings/kundan', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/earrings/oxidized', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/earrings/vilandi', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/hair-accessories', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/hath-phool', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/tikka', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/kamar-patta', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/necklace-sets', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/necklace-sets/american-diamond', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly', 'images' => [['loc' => $baseUrl . '/banners/american-diamond.jpg', 'title' => 'American Diamond Necklace Sets']]],
            ['loc' => $baseUrl . '/jewellery/necklace-sets/antique', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/necklace-sets/imitation', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/necklace-sets/kundan', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly', 'images' => [['loc' => $baseUrl . '/banners/kundan-jewellery.jpg', 'title' => 'Kundan Bridal Necklace Sets']]],
            ['loc' => $baseUrl . '/jewellery/necklace-sets/long-set', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/necklace-sets/mala', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/necklace-sets/marathi-set', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/necklace-sets/south-indian-set', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/necklace-sets/vilandi-polki', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/payal-pag-pan', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/pendant-set', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/jewellery/ring', 'lastmod' => $today, 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/how-it-works', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/about', 'lastmod' => $today, 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/faq', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/testimonials', 'lastmod' => $today, 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/client-diary', 'lastmod' => $today, 'priority' => '0.6', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl . '/contact', 'lastmod' => $today, 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/shipping-policy', 'lastmod' => $today, 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/return-policy', 'lastmod' => $today, 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl . '/privacy-policy', 'lastmod' => $today, 'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        if ($this->db) {
            @mysqli_set_charset($this->db, 'utf8mb4');
            $slugify = function ($name, $id) {
                $s = strtolower((string)$name);
                $s = preg_replace('/[^\w\s-]/', '', $s);
                $s = preg_replace('/[\s_-]+/', '-', $s);
                $s = trim((string)$s, '-');
                return $s !== '' ? "{$s}-{$id}" : (string)$id;
            };

            // Preload gallery images in one batched query (up to 4 images per product)
            $jImgs = [];
            $gImgs = [];
            $ir = @mysqli_query($this->db, "SELECT product_id, gproduct_id, img_name FROM product_images_new WHERE TRIM(IFNULL(img_name,'')) <> '' AND img_name NOT LIKE '%default.jpg%' ORDER BY rank ASC, id ASC");
            if ($ir) {
                while ($imRow = mysqli_fetch_assoc($ir)) {
                    $u = $normImg((string)$imRow['img_name']);
                    if ($u === '') continue;
                    $pid = (int)$imRow['product_id'];
                    $gid = (int)$imRow['gproduct_id'];
                    if ($pid > 0 && count($jImgs[$pid] ?? []) < 4 && !in_array($u, $jImgs[$pid] ?? [], true)) {
                        $jImgs[$pid][] = $u;
                    }
                    if ($gid > 0 && count($gImgs[$gid] ?? []) < 4 && !in_array($u, $gImgs[$gid] ?? [], true)) {
                        $gImgs[$gid][] = $u;
                    }
                }
            }

            $r1 = @mysqli_query($this->db, "SELECT product_id, product_name, product_image, date_added FROM product WHERE TRIM(IFNULL(product_name,'')) <> '' ORDER BY product_id DESC LIMIT {$maxProducts}");
            if ($r1) {
                while ($row = mysqli_fetch_assoc($r1)) {
                    $id = (int)$row['product_id'];
                    $name = trim((string)$row['product_name']);
                    $slug = $slugify($name, $id);
                    if ($slug === (string)$id) continue;
                    $imgs = $jImgs[$id] ?? [];
                    $mainU = $normImg((string)($row['product_image'] ?? ''));
                    if ($mainU !== '' && !in_array($mainU, $imgs, true)) {
                        array_unshift($imgs, $mainU);
                    }
                    $imgObjs = array_map(static fn($iu) => ['loc' => $iu, 'title' => $name], array_slice(array_values(array_unique($imgs)), 0, 4));
                    $lm = !empty($row['date_added']) && strtotime((string)$row['date_added']) > 946684800
                        ? substr((string)$row['date_added'], 0, 10)
                        : $today;
                    $urls[] = [
                        'loc' => $baseUrl . '/product/' . $slug,
                        'lastmod' => $lm,
                        'priority' => '0.8',
                        'changefreq' => 'weekly',
                        'images' => $imgObjs,
                    ];
                }
            }

            $garmentLimit = max(2000, $maxProducts);
            $r2 = @mysqli_query($this->db, "SELECT gproduct_id, gproduct_name, gproduct_image, date_added FROM garment_product WHERE TRIM(IFNULL(gproduct_name,'')) <> '' ORDER BY gproduct_id DESC LIMIT {$garmentLimit}");
            if ($r2) {
                while ($row = mysqli_fetch_assoc($r2)) {
                    $id = (int)$row['gproduct_id'];
                    $name = trim((string)$row['gproduct_name']);
                    $slug = $slugify($name, $id);
                    if ($slug === (string)$id) continue;
                    $imgs = $gImgs[$id] ?? [];
                    $mainU = $normImg((string)($row['gproduct_image'] ?? ''));
                    if ($mainU !== '' && !in_array($mainU, $imgs, true)) {
                        array_unshift($imgs, $mainU);
                    }
                    $imgObjs = array_map(static fn($iu) => ['loc' => $iu, 'title' => $name], array_slice(array_values(array_unique($imgs)), 0, 4));
                    $lm = !empty($row['date_added']) && strtotime((string)$row['date_added']) > 946684800
                        ? substr((string)$row['date_added'], 0, 10)
                        : $today;
                    $urls[] = [
                        'loc' => $baseUrl . '/product/' . $slug,
                        'lastmod' => $lm,
                        'priority' => '0.8',
                        'changefreq' => 'weekly',
                        'images' => $imgObjs,
                    ];
                }
            }

            $r3 = @mysqli_query($this->db, "SELECT id, title, image, content, link, created_at FROM blogs WHERE isPublished = 1 AND status = 1 ORDER BY id DESC LIMIT 200");
            if ($r3) {
                while ($row = mysqli_fetch_assoc($r3)) {
                    $title = trim((string)($row['title'] ?? ''));
                    $slug = trim((string)($row['link'] ?? ''));
                    if ($slug === '' || str_starts_with($slug, 'http')) {
                        $slug = $slugify($title, $row['id']);
                    } else {
                        $slug = trim($slug, '/') . '-' . $row['id'];
                    }
                    $bImg = trim((string)($row['image'] ?? ''));
                    if ($bImg === '' && !empty($row['content']) && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', (string)$row['content'], $bm)) {
                        $bImg = trim($bm[1]);
                    }
                    $bImgUrl = $normImg($bImg);
                    $bLastmod = !empty($row['created_at']) && strtotime((string)$row['created_at']) > 946684800
                        ? substr((string)$row['created_at'], 0, 10)
                        : $today;
                    $urls[] = [
                        'loc' => $baseUrl . '/blogs/' . $slug,
                        'lastmod' => $bLastmod,
                        'priority' => '0.7',
                        'changefreq' => 'weekly',
                        'images' => $bImgUrl !== '' ? [['loc' => $bImgUrl, 'title' => $title]] : [],
                    ];
                }
            }
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\">\n";
        foreach ($urls as $u) {
            $loc = htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8');
            $lm = htmlspecialchars((string)($u['lastmod'] ?? $today), ENT_XML1, 'UTF-8');
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <lastmod>{$lm}</lastmod>\n";
            $xml .= "    <changefreq>{$u['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$u['priority']}</priority>\n";
            foreach ($u['images'] ?? [] as $im) {
                $imLoc = htmlspecialchars((string)$im['loc'], ENT_XML1, 'UTF-8');
                $imTitle = htmlspecialchars((string)($im['title'] ?? ''), ENT_XML1, 'UTF-8');
                $xml .= "    <image:image>\n";
                $xml .= "      <image:loc>{$imLoc}</image:loc>\n";
                if ($imTitle !== '') {
                    $xml .= "      <image:title>{$imTitle}</image:title>\n";
                }
                $xml .= "    </image:image>\n";
            }
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";
        return $xml;
    }

    /**
     * Build live multi-table database context for the AI SEO Agency Director chat
     * so Gemini can cite exact product SKUs, IDs, names, gaps, draft blogs, and analytics.
     */
    public function getDirectorLiveContext(string $userMessage): array
    {
        $ctx = [
            'missing_images_products' => [],
            'missing_keywords_products' => [],
            'weak_name_products' => [],
            'missing_meta_products' => [],
            'missing_desc_products' => [],
            'unpublished_blogs' => [],
            'published_blogs_recent' => [],
            'saved_keywords_sample' => [],
            'matched_products' => [],
            'analytics_30d' => [],
            'pos_inventory_summary' => [],
            'reviews_summary' => [],
            'google_config' => [],
        ];
        if (!$this->db) return $ctx;

        $compactRows = static function (array $rows): array {
            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'id' => (int)($r['id'] ?? 0),
                    'type' => (string)($r['type'] ?? ''),
                    'sku' => (string)($r['code'] ?? ''),
                    'name' => (string)($r['name'] ?? ''),
                    'category' => (string)($r['category_name'] ?? ''),
                    'rent_price' => $r['rent_price'] ?? '',
                    'sales_price' => $r['sales_price'] ?? '',
                    'meta_title' => (string)($r['meta_title'] ?? ''),
                    'has_keywords' => trim((string)($r['meta_keywords'] ?? '') . (string)($r['ss_seo_keywords'] ?? '')) !== '',
                ];
            }
            return $out;
        };

        $ctx['missing_images_products']   = $compactRows($this->getProductsNeedingSeo('missing_images', 'all', '', 50));
        $ctx['missing_keywords_products'] = $compactRows($this->getProductsNeedingSeo('missing_keywords', 'all', '', 50));
        $ctx['weak_name_products']        = $compactRows($this->getProductsNeedingSeo('weak_names', 'all', '', 25));
        $ctx['missing_meta_products']     = $compactRows($this->getProductsNeedingSeo('missing_meta', 'all', '', 25));
        $ctx['missing_desc_products']     = $compactRows($this->getProductsNeedingSeo('missing_desc', 'all', '', 25));

        // Blogs (drafts vs published)
        $rb1 = @mysqli_query($this->db, "SELECT id, title, link, created_at FROM blogs WHERE IFNULL(isPublished,0) = 0 ORDER BY id DESC LIMIT 30");
        if ($rb1) {
            while ($r = mysqli_fetch_assoc($rb1)) {
                $ctx['unpublished_blogs'][] = ['id' => (int)$r['id'], 'title' => trim((string)$r['title']), 'created_at' => (string)$r['created_at']];
            }
        }
        $rb2 = @mysqli_query($this->db, "SELECT id, title, link, created_at FROM blogs WHERE isPublished = 1 ORDER BY id DESC LIMIT 10");
        if ($rb2) {
            while ($r = mysqli_fetch_assoc($rb2)) {
                $ctx['published_blogs_recent'][] = ['id' => (int)$r['id'], 'title' => trim((string)$r['title']), 'created_at' => (string)$r['created_at']];
            }
        }

        // Saved keywords sample
        $rkw = @mysqli_query($this->db, "SELECT keywordName, keywordFor FROM seokeywords ORDER BY id DESC LIMIT 25");
        if ($rkw) {
            while ($r = mysqli_fetch_assoc($rkw)) {
                $ctx['saved_keywords_sample'][] = $r['keywordName'];
            }
        }

        // Analytics 30d + reviews + settings
        $ra = @mysqli_query($this->db, "SELECT event_type, COUNT(*) AS cnt FROM analytics_events WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY event_type");
        if ($ra) {
            while ($r = mysqli_fetch_assoc($ra)) {
                $ctx['analytics_30d'][$r['event_type']] = (int)$r['cnt'];
            }
        }

        $rr = @mysqli_query($this->db, "SELECT COUNT(*) AS total, SUM(CASE WHEN is_approved = 1 THEN 1 ELSE 0 END) AS approved FROM google_reviews");
        if ($rr && ($row = mysqli_fetch_assoc($rr))) {
            $ctx['reviews_summary'] = ['total' => (int)$row['total'], 'approved' => (int)($row['approved'] ?? 0)];
        }

        $rs = @mysqli_query($this->db, "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('ga4_measurement_id','gmc_account_id','gsc_property','gsc_sitemap_url','gmc_last_feed_count')");
        if ($rs) {
            while ($r = mysqli_fetch_assoc($rs)) {
                $ctx['google_config'][$r['setting_key']] = (string)$r['setting_value'];
            }
        }

        // POS live stock summary
        $db3 = Database::getConnection('con3');
        if ($db3) {
            $rp = @mysqli_query($db3, "SELECT COUNT(*) AS total_skus, SUM(CASE WHEN CAST(quantity AS DECIMAL(10,2)) > 0 THEN 1 ELSE 0 END) AS in_stock_skus FROM phppos_items");
            if ($rp && ($row = mysqli_fetch_assoc($rp))) {
                $ctx['pos_inventory_summary'] = [
                    'active_pos_skus' => (int)$row['total_skus'],
                    'in_stock_pos_skus' => (int)($row['in_stock_skus'] ?? 0),
                ];
            }
        }

        // Duplicate product names causing Google keyword cannibalization
        $ctx['duplicate_product_names'] = ['total_affected_skus' => 0, 'top_groups' => []];
        $rDup = @mysqli_query($this->db, "SELECT product_name, COUNT(*) AS cnt, GROUP_CONCAT(product_id ORDER BY product_id DESC SEPARATOR ',') AS ids FROM product WHERE TRIM(IFNULL(product_name,'')) <> '' GROUP BY product_name HAVING cnt > 1 ORDER BY cnt DESC LIMIT 12");
        if ($rDup) {
            while ($r = mysqli_fetch_assoc($rDup)) {
                $ctx['duplicate_product_names']['top_groups'][] = [
                    'name' => (string)$r['product_name'],
                    'count' => (int)$r['cnt'],
                    'sample_ids' => array_slice(explode(',', (string)$r['ids']), 0, 5),
                ];
            }
        }
        $rDupTot = @mysqli_query($this->db, "SELECT SUM(cnt) FROM (SELECT COUNT(*) AS cnt FROM product WHERE TRIM(IFNULL(product_name,'')) <> '' GROUP BY product_name HAVING cnt > 1) t");
        if ($rDupTot && ($row = mysqli_fetch_row($rDupTot))) {
            $ctx['duplicate_product_names']['total_affected_skus'] = (int)($row[0] ?? 0);
        }

        // Overlong meta titles (> 60 chars) truncating on Google SERPs
        $ctx['overlong_meta_titles'] = ['count' => 0, 'sample' => []];
        $rLongCnt = @mysqli_query($this->db, "SELECT (SELECT COUNT(*) FROM product WHERE CHAR_LENGTH(TRIM(IFNULL(meta_title,''))) > 60) + (SELECT COUNT(*) FROM garment_product WHERE CHAR_LENGTH(TRIM(IFNULL(meta_title,''))) > 60)");
        if ($rLongCnt && ($row = mysqli_fetch_row($rLongCnt))) {
            $ctx['overlong_meta_titles']['count'] = (int)($row[0] ?? 0);
        }
        $rLongSample = @mysqli_query($this->db, "SELECT 'garments' AS type, gproduct_id AS id, gproduct_code AS sku, meta_title, CHAR_LENGTH(meta_title) AS len FROM garment_product WHERE CHAR_LENGTH(TRIM(IFNULL(meta_title,''))) > 60 UNION ALL SELECT 'jewellery' AS type, product_id AS id, product_code AS sku, meta_title, CHAR_LENGTH(meta_title) AS len FROM product WHERE CHAR_LENGTH(TRIM(IFNULL(meta_title,''))) > 60 LIMIT 8");
        if ($rLongSample) {
            while ($r = mysqli_fetch_assoc($rLongSample)) {
                $ctx['overlong_meta_titles']['sample'][] = $r;
            }
        }

        // High-traffic viewed products with low/zero add-to-cart conversions (30d CRO leaks) — two fast passes
        $ctx['analytics_top_viewed_no_cart'] = [];
        $cartAddedSet = [];
        $rCart = @mysqli_query($this->db, "SELECT DISTINCT target_id FROM analytics_events WHERE event_type = 'cart_add' AND target_id > 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        if ($rCart) {
            while ($rc = mysqli_fetch_row($rCart)) {
                $cartAddedSet[(int)$rc[0]] = true;
            }
        }
        $rViews = @mysqli_query($this->db, "SELECT target_id, target_type, COUNT(*) AS views FROM analytics_events WHERE event_type = 'product_view' AND target_id > 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY target_id, target_type ORDER BY views DESC LIMIT 20");
        if ($rViews) {
            while ($r = mysqli_fetch_assoc($rViews)) {
                $tid = (int)$r['target_id'];
                if (isset($cartAddedSet[$tid])) continue;
                $ttype = (stripos((string)$r['target_type'], 'garment') !== false) ? 'garments' : 'jewellery';
                $prod = $this->getProductForSeo($tid, $ttype);
                if (!$prod) {
                    $altType = ($ttype === 'garments') ? 'jewellery' : 'garments';
                    $prod = $this->getProductForSeo($tid, $altType);
                    if ($prod) $ttype = $altType;
                }
                if (!$prod) continue;
                $ctx['analytics_top_viewed_no_cart'][] = [
                    'id' => $tid,
                    'type' => $ttype,
                    'views_30d' => (int)$r['views'],
                    'name' => (string)($prod['name'] ?? "#{$tid}"),
                    'sku' => (string)($prod['code'] ?? ''),
                    'rent_price' => $prod['rent_price'] ?? '',
                    'sales_price' => $prod['sales_price'] ?? '',
                ];
                if (count($ctx['analytics_top_viewed_no_cart']) >= 8) break;
            }
        }

        // Storefront search demand & zero-result queries
        $ctx['analytics_searches_top'] = [];
        $ctx['analytics_searches_zero'] = [];
        $rSrch = @mysqli_query($this->db, "SELECT query, COUNT(*) AS searches, MAX(results_count) AS max_results FROM analytics_searches WHERE TRIM(IFNULL(query,'')) <> '' GROUP BY query ORDER BY searches DESC LIMIT 10");
        if ($rSrch) {
            while ($r = mysqli_fetch_assoc($rSrch)) {
                $item = ['query' => (string)$r['query'], 'searches' => (int)$r['searches'], 'results' => (int)$r['max_results']];
                $ctx['analytics_searches_top'][] = $item;
                if ((int)$r['max_results'] === 0) $ctx['analytics_searches_zero'][] = $item;
            }
        }

        // Completed SEO Agent runs + checklist progress so AI avoids repeating basic advice
        $ctx['completed_work_history'] = ['recent_actions' => [], 'checklist_done' => 0, 'checklist_total' => 0];
        $rLogs = @mysqli_query($this->db, "SELECT action_type, COUNT(*) AS runs, SUM(CASE WHEN status IN ('success','fallback_success') THEN 1 ELSE 0 END) AS ok_runs, MAX(created_at) AS last_run FROM seo_agent_logs GROUP BY action_type ORDER BY last_run DESC LIMIT 15");
        if ($rLogs) {
            while ($r = mysqli_fetch_assoc($rLogs)) {
                $ctx['completed_work_history']['recent_actions'][] = $r;
            }
        }
        $rChk = @mysqli_query($this->db, "SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) AS done_cnt FROM seo_agent_tasks");
        if ($rChk && ($row = mysqli_fetch_assoc($rChk))) {
            $ctx['completed_work_history']['checklist_done'] = (int)($row['done_cnt'] ?? 0);
            $ctx['completed_work_history']['checklist_total'] = (int)($row['total'] ?? 0);
        }

        // High-ticket bridal lehengas for featured GBP & internal-link strategies
        $ctx['high_ticket_lehengas'] = [];
        $rHt = @mysqli_query($this->db, "SELECT gproduct_id AS id, gproduct_code AS sku, gproduct_name AS name, rent_price, sales_price FROM garment_product WHERE CAST(IFNULL(rent_price,'0') AS DECIMAL(10,2)) >= 12000 AND TRIM(IFNULL(gproduct_image,'')) <> '' ORDER BY CAST(rent_price AS DECIMAL(10,2)) DESC LIMIT 6");
        if ($rHt) {
            while ($r = mysqli_fetch_assoc($rHt)) {
                $ctx['high_ticket_lehengas'][] = $r;
            }
        }

        // Dynamic SKU / keyword lookup from user's question
        $stopWords = array_flip(['what','which','where','when','show','list','find','tell','have','with','from','that','this','missing','images','image','keywords','keyword','products','product','mumbai','rental','rentals','rent','please','today','fix','make','should','about','your','store']);
        $tokens = preg_split('/[^a-zA-Z0-9._-]+/', $userMessage) ?: [];
        $terms = [];
        foreach ($tokens as $tok) {
            $low = strtolower(trim($tok));
            if (strlen($low) >= 3 && !isset($stopWords[$low])) {
                $terms[] = $tok;
            }
        }
        $terms = array_values(array_unique(array_slice($terms, 0, 3)));
        foreach ($terms as $term) {
            $matches = $compactRows($this->getProductsNeedingSeo('all', 'all', $term, 8));
            foreach ($matches as $m) {
                $k = $m['type'] . '#' . $m['id'];
                $ctx['matched_products'][$k] = $m;
            }
        }
        $ctx['matched_products'] = array_values(array_slice($ctx['matched_products'], 0, 15));

        return $ctx;
    }
}
