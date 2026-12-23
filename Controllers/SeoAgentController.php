<?php
namespace Controllers;

use Core\Controller;
use Models\SeoAgentModel;
use Services\SeoGeminiService;
use Services\SeoAutopilotService;

class SeoAgentController extends Controller
{
    private SeoAgentModel $model;
    private SeoGeminiService $gemini;

    public function __construct()
    {
        $this->model = new SeoAgentModel();
        $this->gemini = new SeoGeminiService();
    }

    private function releaseSessionLock(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
    }

    private function getJsonInput(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return $_POST ?? [];
    }

    private function logGeminiOperation(
        string $actionType,
        string $targetRef,
        string $summary,
        array $gemRes,
        $savedPayload = null,
        string $savedTables = ''
    ): void {
        $ok = !empty($gemRes['ok']);
        $status = !$ok ? 'error' : (!empty($gemRes['used_fallback']) ? 'fallback_success' : 'success');
        $genPayload = $ok ? ($gemRes['data'] ?? $gemRes['text'] ?? $gemRes['raw'] ?? null) : null;

        $this->model->logAction([
            'action_type' => $actionType,
            'target_ref' => $targetRef,
            'summary' => $summary,
            'model_requested' => $gemRes['model_requested'] ?? '',
            'model_used' => $gemRes['model'] ?? '',
            'fallback_chain' => $gemRes['attempts'] ?? [],
            'status' => $status,
            'generated_payload' => $genPayload,
            'saved_payload' => $savedPayload,
            'saved_tables' => $savedTables,
            'tokens_used' => (int)($gemRes['tokens'] ?? 0),
            'latency_ms' => (int)($gemRes['latency_ms'] ?? 0),
            'error_message' => $ok ? '' : (string)($gemRes['error'] ?? ''),
        ]);
    }

    public function index(): void
    {
        $health = $this->model->getCatalogHealthStats();
        $recommendations = $this->model->getSmartRecommendations($health);
        $tasks = $this->model->getChecklistTasks();
        $categories = $this->model->getCategoriesList();
        $canonicalRoutes = $this->model->getCanonicalRouteCatalogWithStatus();
        $products = $this->model->getProductsNeedingSeo('needs_seo', 'all', '', 30);
        $keywords = $this->model->getSavedKeywords(50);
        $pageMetas = $this->model->getSavedPageMetas();
        $blogs = $this->model->getBlogs(15);
        $logs = $this->model->getRecentLogs(50);
        $autopilot = $this->model->getAutopilotSettings();

        $this->view('seo_agent/index', [
            'geminiConfigured' => $this->gemini->isConfigured(),
            'health' => $health,
            'recommendations' => $recommendations,
            'tasks' => $tasks,
            'categories' => $categories,
            'canonicalRoutes' => $canonicalRoutes,
            'products' => $products,
            'keywords' => $keywords,
            'pageMetas' => $pageMetas,
            'blogs' => $blogs,
            'logs' => $logs,
            'autopilot' => $autopilot,
            'productQueryError' => $this->model->lastQueryError,
        ]);
    }

    public function saveAutopilot(): void
    {
        $in = $this->getJsonInput();
        $ok = $this->model->saveAutopilotSettings($in);
        $settings = $this->model->getAutopilotSettings();
        $this->json(['ok' => $ok, 'autopilot' => $settings]);
    }

    public function runAutopilotNow(): void
    {
        $in = $this->getJsonInput();
        $task = (string)($in['task'] ?? 'hourly');
        $dryRun = !empty($in['dry_run']);
        $force = !empty($in['force']);
        if (!in_array($task, ['auto', 'hourly', 'daily', 'blog', 'sitemap', 'weekly'], true)) {
            $this->json(['ok' => false, 'error' => 'Invalid autopilot task'], 400);
        }
        $svc = new SeoAutopilotService($this->model, $this->gemini);
        $res = $svc->run($task, $dryRun, $force);
        $res['autopilot'] = $this->model->getAutopilotSettings();
        $this->json($res, !empty($res['ok']) ? 200 : 500);
    }

    public function fetchLogs(): void
    {
        $in = $this->getJsonInput();
        $status = (string)($in['status'] ?? $_GET['status'] ?? 'all');
        $limit = (int)($in['limit'] ?? $_GET['limit'] ?? 60);
        $logs = $this->model->getRecentLogs($limit, $status);
        $this->json(['ok' => true, 'logs' => $logs]);
    }

    public function generateActionPlan(): void
    {
        $health = $this->model->getCatalogHealthStats();
        $tasks = $this->model->getChecklistTasks();
        $liveCtx = $this->model->getDirectorLiveContext('weekly seo growth conversion cannibalization analysis');
        $res = $this->gemini->generateAgencyActionPlan($health, $tasks, $liveCtx);

        if (!($res['ok'] ?? false)) {
            $this->logGeminiOperation('agency_plan', 'Catalog & Checklist', 'Action plan failed', $res);
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gemini error'], 500);
        }

        $this->logGeminiOperation(
            'agency_plan',
            'Catalog & Checklist',
            $res['data']['executive_summary'] ?? 'Generated SEO Agency Action Plan',
            $res
        );

        $this->json([
            'ok' => true,
            'plan' => $res['data'],
            'model' => $res['model'],
            'used_fallback' => $res['used_fallback'] ?? false,
            'tokens' => $res['tokens'],
        ]);
    }

    public function toggleTask(): void
    {
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $status = (string)($in['status'] ?? 'pending');
        $notes = isset($in['ai_notes']) ? (string)$in['ai_notes'] : null;

        if ($id <= 0) {
            $this->json(['ok' => false, 'error' => 'Invalid task ID'], 400);
        }

        $ok = $this->model->updateChecklistTask($id, $status, $notes);
        $this->json(['ok' => $ok]);
    }

    public function fetchProducts(): void
    {
        $this->releaseSessionLock();
        $in = $this->getJsonInput();
        $filter = (string)($in['filter'] ?? $_GET['filter'] ?? 'needs_seo');
        $type = (string)($in['type'] ?? $_GET['type'] ?? 'all');
        $search = (string)($in['search'] ?? $_GET['search'] ?? '');
        $limit = (int)($in['limit'] ?? $_GET['limit'] ?? 40);

        $rows = $this->model->getProductsNeedingSeo($filter, $type, $search, $limit);
        $this->json([
            'ok' => $this->model->lastQueryError === '',
            'products' => $rows,
            'count' => count($rows),
            'error' => $this->model->lastQueryError ?: null,
        ]);
    }

    public function optimizeProduct(): void
    {
        $this->releaseSessionLock();
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $type = (($in['type'] ?? '') === 'garments') ? 'garments' : 'jewellery';
        $autoSave = !empty($in['auto_save']);
        $updateNameDesc = !isset($in['update_name_desc']) || !empty($in['update_name_desc']);

        if ($id <= 0) {
            $this->json(['ok' => false, 'error' => 'Invalid product ID'], 400);
        }

        $product = $this->model->getProductForSeo($id, $type);
        if (!$product) {
            $this->json(['ok' => false, 'error' => 'Product not found'], 404);
        }

        $res = $this->gemini->optimizeProductSeo($product);
        if (!($res['ok'] ?? false)) {
            $this->logGeminiOperation('product_seo_error', ($product['code'] ?? $id) . " ({$type})", 'Failed to optimize product', $res);
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gemini API failed'], 500);
        }

        $seo = $res['data'];
        $saveRes = ['ok' => false, 'saved_fields' => null, 'tables' => ''];
        if ($autoSave) {
            $saveRes = $this->model->saveProductSeo($id, $type, $seo, $updateNameDesc);
        }

        $this->logGeminiOperation(
            $autoSave ? 'product_seo_saved' : 'product_seo_preview',
            ($product['code'] ?? $id) . " ({$type}#{$id})",
            ($seo['meta_title'] ?? 'Optimized SEO metadata') . (!empty($saveRes['ok']) ? ' [Saved to website DB]' : ''),
            $res,
            $saveRes['ok'] ? $saveRes['saved_fields'] : null,
            $saveRes['ok'] ? $saveRes['tables'] : ''
        );

        $this->json([
            'ok' => true,
            'product' => $product,
            'seo' => $seo,
            'saved' => !empty($saveRes['ok']),
            'saved_tables' => $saveRes['tables'],
            'model' => $res['model'],
            'used_fallback' => $res['used_fallback'] ?? false,
            'tokens' => $res['tokens'],
        ]);
    }

    public function saveProductSeo(): void
    {
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $type = (($in['type'] ?? '') === 'garments') ? 'garments' : 'jewellery';
        $seo = is_array($in['seo'] ?? null) ? $in['seo'] : $in;
        $updateNameDesc = !isset($in['update_name_desc']) || !empty($in['update_name_desc']);

        if ($id <= 0) {
            $this->json(['ok' => false, 'error' => 'Invalid product ID'], 400);
        }

        $saveRes = $this->model->saveProductSeo($id, $type, $seo, $updateNameDesc);
        $this->model->logAction([
            'action_type' => 'product_seo_saved',
            'target_ref' => "{$type}#{$id}",
            'summary' => (string)($seo['meta_title'] ?? 'Approved SEO saved'),
            'model_requested' => 'manual_review',
            'model_used' => 'manual_review',
            'fallback_chain' => [],
            'status' => !empty($saveRes['ok']) ? 'success' : 'error',
            'generated_payload' => $seo,
            'saved_payload' => $saveRes['ok'] ? $saveRes['saved_fields'] : null,
            'saved_tables' => $saveRes['ok'] ? $saveRes['tables'] : '',
            'error_message' => (string)($saveRes['error'] ?? ''),
        ]);

        $this->json([
            'ok' => !empty($saveRes['ok']),
            'error' => !empty($saveRes['ok']) ? null : ($saveRes['error'] ?: 'Failed to update database'),
        ]);
    }

    public function optimizeBatch(): void
    {
        $this->releaseSessionLock();
        @set_time_limit(120);
        $in = $this->getJsonInput();
        $filter = (string)($in['filter'] ?? 'needs_seo');
        if (!in_array($filter, ['needs_seo', 'weak_names', 'missing_desc', 'missing_meta'], true)) {
            $filter = 'needs_seo';
        }
        $type = (string)($in['type'] ?? 'all');
        if (!in_array($type, ['all', 'jewellery', 'garments'], true)) {
            $type = 'all';
        }
        $batchSize = max(1, min(10, (int)($in['batch_size'] ?? 5)));
        $overwriteDesc = !empty($in['overwrite_desc']);
        $search = trim((string)($in['search'] ?? ''));

        $queue = [];
        if (!empty($in['items']) && is_array($in['items'])) {
            foreach (array_slice($in['items'], 0, 10) as $reqItem) {
                $rid = (int)($reqItem['id'] ?? 0);
                $rtype = (($reqItem['type'] ?? '') === 'garments') ? 'garments' : 'jewellery';
                if ($rid <= 0) continue;
                $prod = $this->model->getProductForSeo($rid, $rtype);
                if ($prod) $queue[] = $prod;
            }
        } elseif ($filter === 'needs_seo' && $search === '') {
            $weak = $this->model->getProductsNeedingSeo('weak_names', $type, '', $batchSize);
            $queue = $weak;
            if (count($queue) < $batchSize) {
                $more = $this->model->getProductsNeedingSeo('needs_seo', $type, '', $batchSize + count($queue));
                $seen = [];
                foreach ($queue as $q) $seen[$q['type'] . '#' . $q['id']] = true;
                foreach ($more as $m) {
                    $k = $m['type'] . '#' . $m['id'];
                    if (isset($seen[$k])) continue;
                    $seen[$k] = true;
                    $queue[] = $m;
                    if (count($queue) >= $batchSize) break;
                }
            }
        } else {
            $queue = $this->model->getProductsNeedingSeo($filter, $type, $search, $batchSize);
        }

        if (empty($queue)) {
            $this->json([
                'ok' => true,
                'processed' => 0,
                'saved' => 0,
                'errors' => 0,
                'remaining' => 0,
                'results' => [],
                'done' => true,
            ]);
        }

        $gemRes = $this->gemini->optimizeProductsBatch($queue);
        if (!($gemRes['ok'] ?? false)) {
            $this->logGeminiOperation('product_seo_batch_error', $filter, 'Batch optimization failed (' . count($queue) . ' items)', $gemRes);
            $this->json(['ok' => false, 'error' => $gemRes['error'] ?? 'Gemini batch error'], 500);
        }

        $rawItems = $gemRes['data']['items'] ?? (is_array($gemRes['data']) && array_is_list($gemRes['data']) ? $gemRes['data'] : []);
        $byKey = [];
        $byIdOnly = [];
        foreach ((array)$rawItems as $it) {
            if (!is_array($it) || empty($it['id'])) continue;
            $itType = (($it['type'] ?? '') === 'garments') ? 'garments' : 'jewellery';
            $byKey[$itType . '#' . (int)$it['id']] = $it;
            $byIdOnly[(int)$it['id']] = $it;
        }

        $saved = 0;
        $errors = 0;
        $results = [];
        foreach ($queue as $p) {
            $k = $p['type'] . '#' . (int)$p['id'];
            $seo = $byKey[$k] ?? ($byIdOnly[(int)$p['id']] ?? null);
            if (!is_array($seo) || trim((string)($seo['meta_title'] ?? '')) === '' || trim((string)($seo['meta_description'] ?? '')) === '') {
                $errors++;
                $results[] = ['id' => (int)$p['id'], 'type' => $p['type'], 'code' => $p['code'], 'ok' => false, 'error' => 'Missing output in batch'];
                continue;
            }

            if (!$overwriteDesc) {
                $seo['preserve_existing_desc'] = true;
            }
            $saveRes = $this->model->saveProductSeo((int)$p['id'], (string)$p['type'], $seo, true);
            if (!empty($saveRes['ok'])) {
                $saved++;
                $results[] = [
                    'id' => (int)$p['id'],
                    'type' => $p['type'],
                    'code' => $p['code'],
                    'ok' => true,
                    'suggested_name' => $saveRes['saved_fields']['product_name'] ?? $saveRes['saved_fields']['gproduct_name'] ?? '',
                    'meta_title' => $seo['meta_title'] ?? '',
                    'meta_description' => $seo['meta_description'] ?? '',
                    'tables' => $saveRes['tables'],
                ];
            } else {
                $errors++;
                $results[] = ['id' => (int)$p['id'], 'type' => $p['type'], 'code' => $p['code'], 'ok' => false, 'error' => $saveRes['error'] ?? 'DB save failed'];
            }
        }

        $remaining = $this->model->countProductsNeedingSeo($filter, $type);
        $this->logGeminiOperation(
            'product_seo_batch',
            "{$filter}/{$type}",
            "Batch optimized {$saved}/" . count($queue) . " products ({$remaining} remaining)",
            $gemRes,
            ['saved' => $saved, 'errors' => $errors, 'remaining' => $remaining],
            'product, garment_product, seo_meta'
        );

        $this->json([
            'ok' => true,
            'processed' => count($queue),
            'saved' => $saved,
            'errors' => $errors,
            'remaining' => $remaining,
            'model' => $gemRes['model'] ?? '',
            'tokens' => (int)($gemRes['tokens'] ?? 0),
            'results' => $results,
            'done' => ($remaining <= 0),
        ]);
    }

    public function generateKeywords(): void
    {
        $in = $this->getJsonInput();
        $scope = trim((string)($in['scope'] ?? 'category'));
        $topic = trim((string)($in['topic'] ?? 'Bridal Lehenga & Jewellery'));
        $intent = (string)($in['intent'] ?? 'both');
        $city = trim((string)($in['city'] ?? 'Mumbai'));
        $langMode = trim((string)($in['language'] ?? 'en_hinglish'));
        $saveToDb = !empty($in['save_to_db']);
        $saveToProduct = !empty($in['save_to_product']);
        $productId = (int)($in['product_id'] ?? 0);
        $productType = (string)($in['product_type'] ?? 'jewellery');

        $product = null;
        if ($scope === 'product' && $productId > 0) {
            $product = $this->model->getProductForSeo($productId, $productType);
            if ($product && !empty($product['name'])) {
                $topic = (string)$product['name'];
            }
        }

        $res = $this->gemini->generateKeywordStrategy($topic, $intent, $city, $langMode, $scope, $product);
        if (!($res['ok'] ?? false)) {
            $this->logGeminiOperation('keyword_research', $topic, 'Keyword research failed', $res);
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gemini error'], 500);
        }

        $flat = [];
        if (!empty($res['data']['flat_keywords']) && is_array($res['data']['flat_keywords'])) {
            $flat = $res['data']['flat_keywords'];
        }
        if (!empty($res['data']['multilingual_keywords']) && is_array($res['data']['multilingual_keywords'])) {
            foreach ($res['data']['multilingual_keywords'] as $mk) {
                $kw = trim((string)($mk['keyword'] ?? ''));
                if ($kw !== '' && !in_array($kw, $flat, true)) $flat[] = $kw;
                $tr = trim((string)($mk['transliteration'] ?? ''));
                if ($tr !== '' && !in_array($tr, $flat, true)) $flat[] = $tr;
            }
        }

        $savedResult = ['count' => 0, 'saved_keywords' => []];
        if ($saveToDb && !empty($flat)) {
            $savedResult = $this->model->saveKeywordsBatch($flat, $intent);
        }

        $savedToProduct = false;
        if ($scope === 'product' && $saveToProduct && $productId > 0 && !empty($flat)) {
            $focusKw = (string)($res['data']['rental_keywords'][0]['keyword'] ?? $flat[0] ?? '');
            $savedToProduct = $this->model->saveProductKeywordsOnly(
                $productId,
                $productType,
                implode(', ', array_slice($flat, 0, 18)),
                $focusKw
            );
        }

        $tables = trim(implode(', ', array_filter([
            $savedResult['count'] > 0 ? 'seokeywords' : '',
            $savedToProduct ? ($productType === 'garments' ? 'garment_product, seo_meta' : 'product, seo_meta') : '',
        ])));

        $this->logGeminiOperation(
            'keyword_research',
            $topic,
            "Generated {$scope} strategy ({$intent}, {$city}, {$langMode})"
                . ($savedResult['count'] > 0 ? ", saved {$savedResult['count']} keywords" : '')
                . ($savedToProduct ? " + updated product #{$productId}" : ''),
            $res,
            $savedResult['count'] > 0 ? $savedResult['saved_keywords'] : null,
            $tables
        );

        $this->json([
            'ok' => true,
            'strategy' => $res['data'],
            'saved_count' => $savedResult['count'],
            'saved_to_product' => $savedToProduct,
            'model' => $res['model'],
            'used_fallback' => $res['used_fallback'] ?? false,
            'tokens' => $res['tokens'],
        ]);
    }

    public function generateCategorySeo(): void
    {
        $in = $this->getJsonInput();
        $category = trim((string)($in['category'] ?? 'Bridal Lehenga Choli'));
        $canonicalSlug = trim((string)($in['url_slug'] ?? ''));
        $pageType = trim((string)($in['page_type'] ?? 'category'));
        if (!in_array($pageType, ['category', 'page'], true)) $pageType = 'category';
        $type = trim((string)($in['type'] ?? 'outfit'));
        $city = trim((string)($in['city'] ?? 'Mumbai'));
        $langMode = trim((string)($in['language'] ?? 'en_hinglish'));
        $saveToDb = !empty($in['save_to_db']);

        $res = $this->gemini->generateCategorySeoPackage($category, $type, $city, $langMode, $canonicalSlug);
        if (!($res['ok'] ?? false)) {
            $this->logGeminiOperation('category_seo', $canonicalSlug ?: $category, 'Category SEO failed', $res);
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gemini error'], 500);
        }

        $saved = false;
        $savedPayload = null;
        $d = $res['data'];
        $slug = $canonicalSlug !== ''
            ? ('/' . ltrim($canonicalSlug, '/'))
            : ('/' . ltrim((string)($d['url_slug'] ?? strtolower(str_replace(' ', '-', $category))), '/'));
        if ($canonicalSlug === '/') $slug = '/';
        $d['url_slug'] = $slug;

        if ($saveToDb) {
            $saved = $this->model->savePageMeta(
                $pageType,
                $slug,
                (string)($d['meta_title'] ?? ''),
                (string)($d['meta_description'] ?? ''),
                (string)($d['meta_keywords'] ?? ''),
                (string)($d['focus_keyword'] ?? ''),
                92,
                (string)($d['h1'] ?? ''),
                (string)($d['intro_copy_html'] ?? ''),
                is_array($d['faqs'] ?? null) ? $d['faqs'] : null
            );
            if ($saved) {
                $savedPayload = [
                    'page_type' => $pageType,
                    'url_slug' => $slug,
                    'h1' => $d['h1'] ?? '',
                    'meta_title' => $d['meta_title'] ?? '',
                    'meta_description' => $d['meta_description'] ?? '',
                    'focus_keyword' => $d['focus_keyword'] ?? '',
                ];
            }
        }

        $this->logGeminiOperation(
            'category_seo',
            $slug,
            ($d['meta_title'] ?? 'Category SEO package') . ($saved ? ' [Saved to seo_meta]' : ''),
            $res,
            $savedPayload,
            $saved ? 'seo_meta' : ''
        );

        $this->json([
            'ok' => true,
            'package' => $d,
            'saved' => $saved,
            'model' => $res['model'],
            'used_fallback' => $res['used_fallback'] ?? false,
            'tokens' => $res['tokens'],
        ]);
    }

    public function optimizeCategoryRouteBatch(): void
    {
        $this->releaseSessionLock();
        $in = $this->getJsonInput();
        $items = is_array($in['items'] ?? null) ? array_slice($in['items'], 0, 5) : [];
        $city = trim((string)($in['city'] ?? 'Mumbai'));
        $langMode = trim((string)($in['language'] ?? 'en_hinglish'));

        if (empty($items)) {
            $this->json(['ok' => false, 'error' => 'No category/page routes selected.'], 400);
        }

        $catalogMap = [];
        foreach ($this->model->getCanonicalRouteCatalog() as $cr) {
            $catalogMap[$cr['slug']] = $cr;
        }

        $inputRoutes = [];
        foreach ($items as $it) {
            $slug = trim((string)($it['slug'] ?? ''));
            if ($slug === '' || !isset($catalogMap[$slug])) continue;
            $inputRoutes[] = $catalogMap[$slug];
        }
        if (empty($inputRoutes)) {
            $this->json(['ok' => false, 'error' => 'No valid canonical routes in batch.'], 400);
        }

        $res = $this->gemini->optimizeCategoriesBatch($inputRoutes, $city, $langMode);
        if (!($res['ok'] ?? false)) {
            $this->logGeminiOperation('category_batch', count($inputRoutes) . ' routes', 'Batch category SEO failed', $res);
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gemini error'], 500);
        }

        $genItems = $res['data']['items'] ?? [];
        $bySlug = [];
        foreach ($genItems as $gi) {
            if (!is_array($gi) || empty($gi['slug'])) continue;
            $bySlug[trim((string)$gi['slug'])] = $gi;
        }

        $saved = 0;
        $errors = 0;
        $results = [];
        foreach ($inputRoutes as $r) {
            $slug = $r['slug'];
            $d = $bySlug[$slug] ?? null;
            if (!$d) {
                $errors++;
                $results[] = ['slug' => $slug, 'ok' => false, 'error' => 'Missing in Gemini batch output'];
                continue;
            }
            $ok = $this->model->savePageMeta(
                $r['page_type'],
                $slug,
                (string)($d['meta_title'] ?? ''),
                (string)($d['meta_description'] ?? ''),
                (string)($d['meta_keywords'] ?? ''),
                (string)($d['focus_keyword'] ?? ''),
                92,
                (string)($d['h1'] ?? ''),
                (string)($d['intro_copy_html'] ?? ''),
                is_array($d['faqs'] ?? null) ? $d['faqs'] : null
            );
            if ($ok) {
                $saved++;
                $results[] = [
                    'slug' => $slug,
                    'ok' => true,
                    'h1' => $d['h1'] ?? '',
                    'meta_title' => $d['meta_title'] ?? '',
                    'meta_description' => $d['meta_description'] ?? '',
                    'meta_keywords' => $d['meta_keywords'] ?? '',
                ];
            } else {
                $errors++;
                $results[] = ['slug' => $slug, 'ok' => false, 'error' => 'DB save error'];
            }
        }

        $this->logGeminiOperation(
            'category_batch',
            implode(', ', array_column($inputRoutes, 'slug')),
            "Saved {$saved}/" . count($inputRoutes) . " canonical route SEO packages ({$langMode})",
            $res,
            ['saved' => $saved, 'errors' => $errors],
            $saved > 0 ? 'seo_meta' : ''
        );

        $this->json([
            'ok' => true,
            'saved' => $saved,
            'errors' => $errors,
            'results' => $results,
            'model' => $res['model'],
            'used_fallback' => $res['used_fallback'] ?? false,
            'tokens' => $res['tokens'],
        ]);
    }

    public function auditUrl(): void
    {
        $in = $this->getJsonInput();
        $url = trim((string)($in['url'] ?? 'https://srishringarr.com/'));
        if (!preg_match('#^https?://#i', $url)) {
            $url = 'https://srishringarr.com/' . ltrim($url, '/');
        }

        $parsed = parse_url($url);
        $origin = ($parsed['scheme'] ?? 'https') . '://' . ($parsed['host'] ?? 'srishringarr.com');

        $crawl = $this->fetchUrlMetrics($url);
        $robots = $this->fetchHeadStatus($origin . '/robots.txt');
        $sitemap = $this->fetchHeadStatus($origin . '/sitemap.xml');

        $metrics = array_merge($crawl, [
            'robots_txt_status' => $robots,
            'sitemap_xml_status' => $sitemap,
        ]);

        $aiRes = $this->gemini->analyzeTechnicalCrawl($metrics);
        if (!($aiRes['ok'] ?? false)) {
            $this->logGeminiOperation('technical_audit', $url, 'Technical audit AI step failed', $aiRes, $metrics, '');
            $this->json(['ok' => true, 'metrics' => $metrics, 'analysis' => null, 'ai_error' => $aiRes['error'] ?? '']);
        }

        $this->logGeminiOperation(
            'technical_audit',
            $url,
            "Score: " . ($aiRes['data']['technical_score'] ?? '?') . "/100 (HTTP " . ($crawl['http_code'] ?? 0) . ")",
            $aiRes,
            $metrics,
            ''
        );

        $this->json([
            'ok' => true,
            'metrics' => $metrics,
            'analysis' => $aiRes['data'],
            'model' => $aiRes['model'] ?? '',
            'used_fallback' => $aiRes['used_fallback'] ?? false,
            'tokens' => (int)($aiRes['tokens'] ?? 0),
        ]);
    }

    private function fetchHeadStatus(string $url): int
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'SriShringarr-SEO-Agent/1.0',
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        @curl_close($ch);
        return $code;
    }

    private function fetchUrlMetrics(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
        ]);
        $html = (string)curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $totalTimeMs = round((float)curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000);
        $finalUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        $bytes = strlen($html);
        @curl_close($ch);

        // Retry with standard browser UA if edge WAF blocks unverified Googlebot IP (e.g. from local dev)
        if ($httpCode === 403) {
            $ch2 = curl_init($url);
            curl_setopt_array($ch2, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
            ]);
            $html = (string)curl_exec($ch2);
            $err = curl_error($ch2);
            $httpCode = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
            $totalTimeMs = round((float)curl_getinfo($ch2, CURLINFO_TOTAL_TIME) * 1000);
            $finalUrl = (string)curl_getinfo($ch2, CURLINFO_EFFECTIVE_URL);
            $bytes = strlen($html);
            @curl_close($ch2);
        }

        if ($err || $html === '') {
            return [
                'url' => $url,
                'final_url' => $finalUrl ?: $url,
                'http_code' => $httpCode,
                'load_time_ms' => $totalTimeMs,
                'html_bytes' => $bytes,
                'error' => $err ?: 'Empty response',
            ];
        }

        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $titleNodes = $xpath->query('//title');
        $title = ($titleNodes && $titleNodes->length > 0) ? trim($titleNodes->item(0)->textContent) : '';

        $descNode = $xpath->query('//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="description"]/@content');
        $metaDesc = ($descNode && $descNode->length > 0) ? trim($descNode->item(0)->nodeValue) : '';

        $canonNode = $xpath->query('//link[translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="canonical"]/@href');
        $canonical = ($canonNode && $canonNode->length > 0) ? trim($canonNode->item(0)->nodeValue) : '';

        $robotsNode = $xpath->query('//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="robots"]/@content');
        $robotsMeta = ($robotsNode && $robotsNode->length > 0) ? trim($robotsNode->item(0)->nodeValue) : '';

        $h1Nodes = $xpath->query('//h1');
        $h1List = [];
        if ($h1Nodes) {
            foreach ($h1Nodes as $h) {
                $t = trim(preg_replace('/\s+/', ' ', $h->textContent));
                if ($t !== '') $h1List[] = $t;
            }
        }

        $ogTitleNode = $xpath->query('//meta[@property="og:title"]/@content');
        $ogTitle = ($ogTitleNode && $ogTitleNode->length > 0) ? trim($ogTitleNode->item(0)->nodeValue) : '';

        $ogDescNode = $xpath->query('//meta[@property="og:description"]/@content');
        $ogDesc = ($ogDescNode && $ogDescNode->length > 0) ? trim($ogDescNode->item(0)->nodeValue) : '';

        $ogImageNode = $xpath->query('//meta[@property="og:image"]/@content');
        $ogImage = ($ogImageNode && $ogImageNode->length > 0) ? trim($ogImageNode->item(0)->nodeValue) : '';

        $ogUrlNode = $xpath->query('//meta[@property="og:url"]/@content');
        $ogUrl = ($ogUrlNode && $ogUrlNode->length > 0) ? trim($ogUrlNode->item(0)->nodeValue) : '';

        $twitterCardNode = $xpath->query('//meta[@name="twitter:card"]/@content');
        $twitterCard = ($twitterCardNode && $twitterCardNode->length > 0) ? trim($twitterCardNode->item(0)->nodeValue) : '';

        $ldNodes = $xpath->query('//script[@type="application/ld+json"]');
        $schemaCount = $ldNodes ? $ldNodes->length : 0;
        $jsonLdTypes = [];
        $hasLocalBusinessSchema = false;
        $localBizHasAddress = false;
        $localBizHasPhoneHours = false;
        $jsonLdSummary = [];

        if ($ldNodes) {
            foreach ($ldNodes as $ldNode) {
                $decoded = json_decode(trim((string)$ldNode->textContent), true);
                if (!is_array($decoded)) {
                    continue;
                }
                $nodesToScan = isset($decoded['@graph']) && is_array($decoded['@graph']) ? $decoded['@graph'] : [$decoded];
                foreach ($nodesToScan as $item) {
                    if (!is_array($item)) continue;
                    $types = $item['@type'] ?? [];
                    if (is_string($types)) $types = [$types];
                    if (is_array($types)) {
                        foreach ($types as $tp) {
                            $tpStr = (string)$tp;
                            if ($tpStr !== '') $jsonLdTypes[] = $tpStr;
                            if (in_array($tpStr, ['LocalBusiness', 'ClothingStore', 'JewelryStore', 'Store'], true)) {
                                $hasLocalBusinessSchema = true;
                                if (!empty($item['address']['addressLocality']) || !empty($item['address']['streetAddress'])) {
                                    $localBizHasAddress = true;
                                }
                                if (!empty($item['telephone']) && !empty($item['openingHoursSpecification'])) {
                                    $localBizHasPhoneHours = true;
                                }
                            }
                        }
                    }
                    $jsonLdSummary[] = [
                        '@type' => $item['@type'] ?? null,
                        'name' => $item['name'] ?? null,
                        'has_address' => !empty($item['address']),
                        'has_telephone' => !empty($item['telephone']),
                        'has_openingHours' => !empty($item['openingHoursSpecification']),
                    ];
                }
            }
        }
        $jsonLdTypes = array_values(array_unique($jsonLdTypes));

        $imgNodes = $xpath->query('//img');
        $totalImgs = $imgNodes ? $imgNodes->length : 0;
        $missingAlt = 0;
        if ($imgNodes) {
            foreach ($imgNodes as $img) {
                if (trim((string)$img->getAttribute('alt')) === '') $missingAlt++;
            }
        }

        $bodyNodes = $xpath->query('//body');
        $bodyTextLen = ($bodyNodes && $bodyNodes->length > 0)
            ? strlen(trim(preg_replace('/\s+/', ' ', $bodyNodes->item(0)->textContent)))
            : 0;

        return [
            'url' => $url,
            'final_url' => $finalUrl,
            'http_code' => $httpCode,
            'load_time_ms' => $totalTimeMs,
            'html_bytes' => $bytes,
            'rendered_body_text_chars' => $bodyTextLen,
            'is_likely_empty_spa_shell' => ($bodyTextLen < 250 && $schemaCount === 0),
            'title' => $title,
            'title_length' => strlen($title),
            'meta_description' => $metaDesc,
            'meta_description_length' => strlen($metaDesc),
            'canonical' => $canonical,
            'robots_meta' => $robotsMeta,
            'h1_count' => count($h1List),
            'h1_sample' => array_slice($h1List, 0, 3),
            'og_title' => $ogTitle,
            'og_description' => $ogDesc,
            'og_image' => $ogImage,
            'og_url' => $ogUrl,
            'twitter_card' => $twitterCard,
            'json_ld_blocks' => $schemaCount,
            'json_ld_types' => $jsonLdTypes,
            'has_local_business_schema' => $hasLocalBusinessSchema,
            'local_business_has_address' => $localBizHasAddress,
            'local_business_has_phone_hours' => $localBizHasPhoneHours,
            'json_ld_summary' => $jsonLdSummary,
            'total_images' => $totalImgs,
            'images_missing_alt' => $missingAlt,
        ];
    }

    public function downloadSitemap(): void
    {
        $xml = $this->model->buildSitemapXml('https://srishringarr.com', 10000);
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="sitemap.xml"');
        echo $xml;
        exit;
    }

    public function downloadRobots(): void
    {
        $txt = "User-agent: *\n"
            . "Allow: /\n\n"
            . "# Block admin, internal APIs, and private / no-SEO-value pages\n"
            . "Disallow: /new_admin/\n"
            . "Disallow: /pos/\n"
            . "Disallow: /API/\n"
            . "Disallow: /auth\n"
            . "Disallow: /login\n"
            . "Disallow: /register\n"
            . "Disallow: /cart\n"
            . "Disallow: /checkout\n"
            . "Disallow: /account\n"
            . "Disallow: /wishlist\n"
            . "Disallow: /*?days=\n\n"
            . "Sitemap: https://srishringarr.com/sitemap.xml\n";
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="robots.txt"');
        echo $txt;
        exit;
    }

    public function generateSchema(): void
    {
        $in = $this->getJsonInput();
        $schemaType = (string)($in['schema_type'] ?? 'local_business');
        $productId = (int)($in['product_id'] ?? 0);
        $productType = (($in['product_type'] ?? '') === 'garments') ? 'garments' : 'jewellery';

        $schemas = [];

        if ($schemaType === 'local_business' || $schemaType === 'all') {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => ['ClothingStore', 'JewelryStore'],
                'name' => 'Sri Shringarr Fashion Studio',
                'url' => 'https://srishringarr.com',
                'image' => 'https://srishringarr.com/banners/rental-collection.jpg',
                'telephone' => '+91-7400413163',
                'email' => 'support@srishringarr.com',
                'priceRange' => '₹₹-₹₹₹',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => 'Shyamkamal Building B, Wing B-1, Flat 104, First Floor, Agarwal Market, Vile Parle East',
                    'addressLocality' => 'Mumbai',
                    'addressRegion' => 'MH',
                    'postalCode' => '400057',
                    'addressCountry' => 'IN',
                ],
                'areaServed' => ['Mumbai', 'Maharashtra', 'India'],
                'openingHours' => 'Tu-Su 11:00-20:00',
                'openingHoursSpecification' => [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => ['Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                    'opens' => '11:00',
                    'closes' => '20:00',
                ],
            ];
        }

        if (($schemaType === 'product' || $schemaType === 'all') && $productId > 0) {
            $p = $this->model->getProductForSeo($productId, $productType);
            if ($p) {
                $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', (string)$p['name']), '-')) . '-' . $p['id'];
                $img = !empty($p['image']) ? 'https://srishringarr.com/yn/uploads/' . ltrim((string)$p['image'], '/') : 'https://srishringarr.com/banners/rental-collection.jpg';
                $offers = [];
                if ((float)($p['rent_price'] ?? 0) > 0) {
                    $offers[] = [
                        '@type' => 'Offer',
                        'name' => '3-Day Rental',
                        'price' => (float)$p['rent_price'],
                        'priceCurrency' => 'INR',
                        'availability' => 'https://schema.org/InStock',
                        'url' => "https://srishringarr.com/product/{$slug}",
                    ];
                }
                if ((float)($p['sales_price'] ?? 0) > 0) {
                    $offers[] = [
                        '@type' => 'Offer',
                        'name' => 'Purchase Price',
                        'price' => (float)$p['sales_price'],
                        'priceCurrency' => 'INR',
                        'availability' => 'https://schema.org/InStock',
                        'url' => "https://srishringarr.com/product/{$slug}",
                    ];
                }
                $schemas[] = [
                    '@context' => 'https://schema.org',
                    '@type' => 'Product',
                    'name' => $p['name'],
                    'sku' => $p['code'],
                    'category' => $p['category_name'],
                    'image' => $img,
                    'description' => trim(strip_tags((string)($p['meta_description'] ?: $p['description']))),
                    'brand' => ['@type' => 'Brand', 'name' => 'Sri Shringarr'],
                    'offers' => count($offers) === 1 ? $offers[0] : $offers,
                ];
            }
        }

        if ($schemaType === 'faq' || $schemaType === 'all') {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'How does bridal lehenga and jewellery rental work at Sri Shringarr?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'You can book online or visit our Vile Parle East, Mumbai showroom for custom fitting. Standard rental duration is 3 days with a refundable security deposit, and dry-cleaning is included.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Can I both rent and buy designer outfits and jewellery from Sri Shringarr?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Yes, most Sri Shringarr bridal jewellery sets, designer lehengas, and evening gowns are available for both short-term rental and direct purchase across India.',
                        ],
                    ],
                ],
            ];
        }

        $jsonLd = "<script type=\"application/ld+json\">\n"
            . json_encode(count($schemas) === 1 ? $schemas[0] : $schemas, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            . "\n</script>";

        $this->json(['ok' => true, 'json_ld' => $jsonLd]);
    }

    public function generateGbp(): void
    {
        $in = $this->getJsonInput();
        $mode = trim((string)($in['mode'] ?? 'Weekly Bridal Collection Post'));
        $context = trim((string)($in['context'] ?? 'New bridal lehengas and Kundan jewellery available for rent and purchase at Vile Parle East Mumbai showroom.'));

        $res = $this->gemini->generateGbpContent($mode, $context);
        if (!($res['ok'] ?? false)) {
            $this->logGeminiOperation('gbp_content', $mode, 'GBP generation failed', $res);
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gemini error'], 500);
        }

        $this->logGeminiOperation('gbp_content', $mode, $res['data']['gbp_post_title'] ?? 'GBP content generated', $res);
        $this->json([
            'ok' => true,
            'gbp' => $res['data'],
            'model' => $res['model'],
            'used_fallback' => $res['used_fallback'] ?? false,
            'tokens' => $res['tokens'],
        ]);
    }

    public function generateBlog(): void
    {
        $in = $this->getJsonInput();
        $topic = trim((string)($in['topic'] ?? 'How to Choose & Rent Your Dream Bridal Lehenga in Mumbai'));
        $focusKeyword = trim((string)($in['focus_keyword'] ?? 'bridal lehenga on rent in Mumbai'));
        $audience = trim((string)($in['audience'] ?? 'Brides & Wedding Shoppers in Mumbai and India'));
        $saveMode = (string)($in['save_mode'] ?? 'preview'); // preview | draft | publish
        $customImage = trim((string)($in['image'] ?? ''));
        $generateCover = !isset($in['generate_cover']) || !empty($in['generate_cover']);

        $featuredProducts = $this->model->getBlogShowcaseProducts($focusKeyword ?: $topic, 3);
        $res = $this->gemini->generateBlogPost($topic, $focusKeyword, $audience, $featuredProducts);
        if (!($res['ok'] ?? false)) {
            $this->logGeminiOperation('blog_generate', $focusKeyword, 'Blog generation failed', $res);
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gemini error'], 500);
        }

        $d = $res['data'];
        $d['content_html'] = SeoGeminiService::enrichBlogHtmlWithProducts((string)($d['content_html'] ?? ''), $featuredProducts);

        $coverImage = $customImage;
        if ($coverImage === '' && $generateCover) {
            $imgRes = $this->gemini->generateBlogCoverImage((string)($d['title'] ?? $topic), (string)($d['image_prompt'] ?? ''));
            if (!empty($imgRes['ok']) && !empty($imgRes['relative_path'])) {
                $coverImage = (string)$imgRes['relative_path'];
            }
        }
        if ($coverImage === '' && !empty($featuredProducts[0]['image_rel'])) {
            $coverImage = (string)$featuredProducts[0]['image_rel'];
        }
        $d['image'] = $coverImage;
        $d['image_url'] = SeoAgentModel::resolveImageUrl($coverImage);

        $blogId = 0;
        $savedPayload = null;
        $savedTables = '';
        if ($saveMode === 'draft' || $saveMode === 'publish') {
            $pubFlag = ($saveMode === 'publish') ? 1 : 0;
            $blogId = $this->model->saveBlogPost(
                (string)($d['title'] ?? $topic),
                (string)($d['content_html'] ?? ''),
                (string)($d['slug'] ?? ''),
                $pubFlag,
                $coverImage
            );
            if ($blogId > 0) {
                $savedTables = 'blogs';
                $savedPayload = [
                    'blog_id' => $blogId,
                    'title' => $d['title'] ?? $topic,
                    'slug' => $d['slug'] ?? '',
                    'image' => $coverImage,
                    'published' => $pubFlag,
                ];
                $metaOk = $this->model->savePageMeta(
                    'blog',
                    (string)($d['slug'] ?? ('blog-' . $blogId)),
                    (string)($d['meta_title'] ?? ''),
                    (string)($d['meta_description'] ?? ''),
                    (string)($d['keywords'] ?? ''),
                    $focusKeyword,
                    90
                );
                if ($metaOk) $savedTables .= ', seo_meta';
            }
        }

        $this->logGeminiOperation(
            $blogId > 0 ? 'blog_saved' : 'blog_preview',
            $focusKeyword,
            ($d['title'] ?? $topic) . ($blogId > 0 ? " [Blog #{$blogId}]" : ''),
            $res,
            $savedPayload,
            $savedTables
        );

        $this->json([
            'ok' => true,
            'blog' => $d,
            'blog_id' => $blogId,
            'featured_products' => $featuredProducts,
            'model' => $res['model'],
            'used_fallback' => $res['used_fallback'] ?? false,
            'tokens' => $res['tokens'],
        ]);
    }

    public function chat(): void
    {
        $in = $this->getJsonInput();
        $message = trim((string)($in['message'] ?? ''));
        if ($message === '') {
            $this->json(['ok' => false, 'error' => 'Please enter a question.'], 400);
        }

        $health = $this->model->getCatalogHealthStats();
        $liveCtx = $this->model->getDirectorLiveContext($message);
        $history = is_array($in['history'] ?? null) ? array_slice($in['history'], -6) : [];
        $res = $this->gemini->chatWithDirector($message, $health, $liveCtx, $history);
        if (!($res['ok'] ?? false)) {
            $this->logGeminiOperation('director_chat', 'SEO Director', substr($message, 0, 120), $res);
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gemini error'], 500);
        }

        $this->logGeminiOperation('director_chat', 'SEO Director', substr($message, 0, 120), $res);
        $this->json([
            'ok' => true,
            'reply' => $res['text'],
            'model' => $res['model'],
            'used_fallback' => $res['used_fallback'] ?? false,
            'tokens' => $res['tokens'],
        ]);
    }
}
