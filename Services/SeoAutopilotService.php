<?php
namespace Services;

use Models\SeoAgentModel;

/**
 * Autonomous 24/7 SEO Agency Runner.
 * Shared by Hostinger Cron CLI (scripts/seo_autopilot_cron.php) and admin UI manual triggers.
 */
class SeoAutopilotService
{
    private SeoAgentModel $model;
    private SeoGeminiService $gemini;

    public function __construct(?SeoAgentModel $model = null, ?SeoGeminiService $gemini = null)
    {
        date_default_timezone_set('Asia/Kolkata');
        $this->model = $model ?? new SeoAgentModel();
        $this->gemini = $gemini ?? new SeoGeminiService();
    }

    public function run(string $task = 'auto', bool $dryRun = false, bool $force = false): array
    {
        $report = [
            'ok' => true,
            'task' => $task,
            'dry_run' => $dryRun,
            'started_at' => date('Y-m-d H:i:s'),
            'steps' => [],
        ];

        if (!$this->model->hasConnection()) {
            return ['ok' => false, 'error' => 'Database connection unavailable.'];
        }
        if (!$this->gemini->isConfigured()) {
            return ['ok' => false, 'error' => 'Gemini API key is not configured.'];
        }

        $settings = $this->model->getAutopilotSettings();
        if (!$force && $settings['seo_autopilot_enabled'] !== '1') {
            $report['skipped'] = 'Autopilot is currently paused (seo_autopilot_enabled = 0).';
            return $report;
        }

        if (!$this->model->acquireLock('ss_seo_autopilot')) {
            return ['ok' => false, 'error' => 'Another SEO Autopilot run is already in progress.'];
        }

        try {
            $runHourly = in_array($task, ['auto', 'hourly', 'products'], true);
            $runDaily = in_array($task, ['auto', 'daily', 'blog', 'sitemap'], true);
            $runWeekly = in_array($task, ['auto', 'weekly', 'keywords'], true);

            if ($runHourly) {
                $report['steps']['hourly_products'] = $this->runHourlyProducts($settings, $dryRun);
            }

            if ($runDaily) {
                $shouldBlog = ($task === 'daily' || $task === 'blog')
                    || ($task === 'auto' && $settings['seo_autopilot_daily_blog'] === '1' && !$this->model->hasBlogPostedToday());

                if ($task === 'daily' || $task === 'blog' || $shouldBlog) {
                    $report['steps']['daily_blog'] = $this->runDailyBlog($settings, $dryRun, $task === 'blog' && $force);
                }

                $shouldSitemap = ($task === 'daily' || $task === 'sitemap')
                    || ($task === 'auto' && $settings['seo_autopilot_write_sitemap'] === '1' && $this->needsDailyRefresh($settings['seo_autopilot_last_blog_date'], $settings['seo_autopilot_last_hourly_at']));
                if ($shouldSitemap || $task === 'daily' || $task === 'sitemap') {
                    $report['steps']['sitemap'] = $this->runSitemapRefresh($dryRun);
                }
            }

            if ($runWeekly) {
                $lastWeekly = $settings['seo_autopilot_last_weekly_at'] ?? '';
                $dueWeekly = ($task === 'weekly' || $task === 'keywords')
                    || ($lastWeekly === '' || (time() - strtotime($lastWeekly)) >= 7 * 86400);
                if ($dueWeekly && $settings['seo_autopilot_weekly_keywords'] === '1') {
                    $report['steps']['weekly_keywords'] = $this->runWeeklyKeywordsAndCategories($dryRun);
                }
            }

            if (!$dryRun) {
                $summaryParts = [];
                foreach ($report['steps'] as $k => $st) {
                    $summaryParts[] = $k . ': ' . ($st['summary'] ?? 'done');
                }
                $this->model->saveAutopilotSetting('seo_autopilot_last_status', date('Y-m-d H:i') . ' | ' . implode('; ', $summaryParts));
            }
        } finally {
            $this->model->releaseLock('ss_seo_autopilot');
        }

        $report['finished_at'] = date('Y-m-d H:i:s');
        return $report;
    }

    private function needsDailyRefresh(string $lastBlogDate, string $lastHourly): bool
    {
        if ($lastHourly === '') return true;
        return substr($lastHourly, 0, 10) !== date('Y-m-d') || $lastBlogDate !== date('Y-m-d');
    }

    private function runHourlyProducts(array $settings, bool $dryRun): array
    {
        $limit = max(1, min(25, (int)($settings['seo_autopilot_hourly_products'] ?? 8)));

        // Prioritize weak/placeholder names first, then remaining products missing SEO
        $weak = $this->model->getProductsNeedingSeo('weak_names', 'all', '', $limit);
        $queue = $weak;
        if (count($queue) < $limit) {
            $remaining = $limit - count($queue);
            $more = $this->model->getProductsNeedingSeo('needs_seo', 'all', '', $limit + 10);
            $seen = [];
            foreach ($queue as $q) $seen[$q['type'] . '#' . $q['id']] = true;
            foreach ($more as $m) {
                $key = $m['type'] . '#' . $m['id'];
                if (isset($seen[$key])) continue;
                $queue[] = $m;
                $seen[$key] = true;
                if (count($queue) >= $limit) break;
            }
        }

        if ($dryRun) {
            return [
                'queued' => count($queue),
                'items' => array_map(fn($q) => $q['code'] . ' (' . $q['type'] . '#' . $q['id'] . ')', $queue),
                'summary' => 'Dry run: ' . count($queue) . ' product(s) queued',
            ];
        }

        $processed = 0;
        $savedCount = 0;
        $errors = 0;

        foreach ($queue as $p) {
            $processed++;
            $res = $this->gemini->optimizeProductSeo($p);
            if (!($res['ok'] ?? false)) {
                $errors++;
                $this->logGem('autopilot_product', "{$p['code']} ({$p['type']}#{$p['id']})", 'Autopilot optimization failed', $res);
                continue;
            }

            $seo = $res['data'];
            $mt = trim((string)($seo['meta_title'] ?? ''));
            $md = trim((string)($seo['meta_description'] ?? ''));
            if ($mt === '' || $md === '') {
                $errors++;
                $this->logGem('autopilot_product', "{$p['code']} ({$p['type']}#{$p['id']})", 'Skipped save: incomplete Gemini output', $res);
                continue;
            }

            $saveRes = $this->model->saveProductSeo((int)$p['id'], (string)$p['type'], $seo, true);
            if (!empty($saveRes['ok'])) {
                $savedCount++;
            } else {
                $errors++;
            }

            $this->logGem(
                'autopilot_product',
                "{$p['code']} ({$p['type']}#{$p['id']})",
                $mt . (!empty($saveRes['ok']) ? ' [Auto-Saved]' : ' [Save Failed]'),
                $res,
                !empty($saveRes['ok']) ? $saveRes['saved_fields'] : null,
                $saveRes['tables'] ?? ''
            );

            sleep(1);
        }

        $this->model->saveAutopilotSetting('seo_autopilot_last_hourly_at', date('Y-m-d H:i:s'));

        return [
            'processed' => $processed,
            'saved' => $savedCount,
            'errors' => $errors,
            'summary' => "{$savedCount}/{$processed} SKUs optimized",
        ];
    }

    private function runDailyBlog(array $settings, bool $dryRun, bool $forceDuplicate = false): array
    {
        if (!$forceDuplicate && $this->model->hasBlogPostedToday()) {
            return ['skipped' => true, 'summary' => 'Already posted today (' . date('Y-m-d') . ')'];
        }

        $pick = $this->model->pickNextDailyBlogTopic();
        if ($dryRun) {
            return [
                'dry_run' => true,
                'next_topic' => $pick,
                'summary' => 'Dry run: would write "' . $pick['topic'] . '"',
            ];
        }

        $featuredProducts = $this->model->getBlogShowcaseProducts($pick['keyword'], 3);
        $res = $this->gemini->generateBlogPost(
            $pick['topic'],
            $pick['keyword'],
            'Brides, Wedding Guests & Shoppers in Mumbai and India',
            $featuredProducts
        );

        if (!($res['ok'] ?? false)) {
            $this->logGem('autopilot_daily_blog', $pick['keyword'], 'Daily blog generation failed', $res);
            return ['ok' => false, 'error' => $res['error'] ?? 'Gemini error', 'summary' => 'Failed'];
        }

        $d = $res['data'];
        $title = trim((string)($d['title'] ?? ''));
        $html = trim((string)($d['content_html'] ?? ''));
        if ($title === '' || strlen(strip_tags($html)) < 250) {
            $this->logGem('autopilot_daily_blog', $pick['keyword'], 'Rejected thin/empty blog draft', $res);
            return ['ok' => false, 'error' => 'Generated blog too short', 'summary' => 'Rejected thin content'];
        }

        $html = SeoGeminiService::enrichBlogHtmlWithProducts($html, $featuredProducts);

        // Try AI cover image first, fall back cleanly to featured catalog product high-res photo
        $coverImage = '';
        $imgRes = $this->gemini->generateBlogCoverImage($title, (string)($d['image_prompt'] ?? ''));
        if (!empty($imgRes['ok']) && !empty($imgRes['relative_path'])) {
            $coverImage = (string)$imgRes['relative_path'];
        } elseif (!empty($featuredProducts[0]['image_rel'])) {
            $coverImage = (string)$featuredProducts[0]['image_rel'];
        }

        $publish = ($settings['seo_autopilot_blog_publish'] === '1') ? 1 : 0;
        $slug = trim((string)($d['slug'] ?? strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title))), '-');
        $blogId = $this->model->saveBlogPost($title, $html, $slug, $publish, $coverImage);

        $savedTables = '';
        $savedPayload = null;
        if ($blogId > 0) {
            $savedTables = 'blogs';
            $savedPayload = [
                'blog_id' => $blogId,
                'title' => $title,
                'slug' => $slug,
                'image' => $coverImage,
                'published' => $publish,
            ];
            if ($this->model->savePageMeta(
                'blog',
                $slug ?: ('blog-' . $blogId),
                (string)($d['meta_title'] ?? $title),
                (string)($d['meta_description'] ?? ''),
                (string)($d['keywords'] ?? $pick['keyword']),
                $pick['keyword'],
                92
            )) {
                $savedTables .= ', seo_meta';
            }
            $this->model->saveAutopilotSetting('seo_autopilot_last_blog_date', date('Y-m-d'));
        }

        $this->logGem(
            'autopilot_daily_blog',
            $pick['keyword'],
            $title . ($blogId > 0 ? " [Blog #{$blogId}]" : ''),
            $res,
            $savedPayload,
            $savedTables
        );

        return [
            'ok' => ($blogId > 0),
            'blog_id' => $blogId,
            'title' => $title,
            'published' => $publish,
            'summary' => $blogId > 0 ? "Published Blog #{$blogId}: {$title}" : 'Failed to insert blog',
        ];
    }

    private function runSitemapRefresh(bool $dryRun): array
    {
        $rootDir = realpath(__DIR__ . '/../../') ?: dirname(__DIR__, 2);
        $sitemapPath = $rootDir . DIRECTORY_SEPARATOR . 'sitemap.xml';
        $robotsPath = $rootDir . DIRECTORY_SEPARATOR . 'robots.txt';

        $xml = $this->model->buildSitemapXml('https://srishringarr.com', 10000);
        if ($dryRun) {
            return ['dry_run' => true, 'bytes' => strlen($xml), 'path' => $sitemapPath, 'summary' => 'Dry run sitemap (' . strlen($xml) . ' bytes)'];
        }

        $wroteSitemap = (@file_put_contents($sitemapPath, $xml) !== false);
        if (!file_exists($robotsPath)) {
            $robots = "User-agent: *\nAllow: /\n\nDisallow: /new_admin/\nDisallow: /pos/\nDisallow: /API/\nDisallow: /auth\nDisallow: /login\nDisallow: /register\nDisallow: /cart\nDisallow: /checkout\nDisallow: /account\nDisallow: /wishlist\nDisallow: /*?days=\n\nSitemap: https://srishringarr.com/sitemap.xml\n";
            @file_put_contents($robotsPath, $robots);
        }

        $this->model->logAction([
            'action_type' => 'autopilot_sitemap',
            'target_ref' => 'sitemap.xml',
            'summary' => $wroteSitemap ? 'Regenerated sitemap.xml (' . strlen($xml) . ' bytes)' : 'Failed writing sitemap.xml',
            'model_requested' => 'system',
            'model_used' => 'system',
            'status' => $wroteSitemap ? 'success' : 'error',
            'saved_payload' => ['path' => $sitemapPath, 'bytes' => strlen($xml)],
            'saved_tables' => 'filesystem',
        ]);

        return ['ok' => $wroteSitemap, 'bytes' => strlen($xml), 'summary' => 'Sitemap updated (' . strlen($xml) . ' B)'];
    }

    private function runWeeklyKeywordsAndCategories(bool $dryRun): array
    {
        $topics = [
            ['topic' => 'Bridal Lehenga & Designer Outfits on Rent', 'intent' => 'rent', 'cat' => 'Lehenga Choli', 'type' => 'outfit'],
            ['topic' => 'Kundan Polki & Bridal Jewellery Sets', 'intent' => 'both', 'cat' => 'Bridal Jewellery', 'type' => 'jewellery'],
            ['topic' => 'Evening Gowns & Cocktail Trail Gowns', 'intent' => 'rent', 'cat' => 'Evening Gowns', 'type' => 'outfit'],
            ['topic' => 'Artificial Wedding Earrings Tikka & Bangles', 'intent' => 'sell', 'cat' => 'Earrings', 'type' => 'jewellery'],
        ];
        $weekIdx = (int)date('W') % count($topics);
        $pick = $topics[$weekIdx];

        if ($dryRun) {
            return ['dry_run' => true, 'pick' => $pick, 'summary' => 'Dry run weekly keywords: ' . $pick['topic']];
        }

        $kwRes = $this->gemini->generateKeywordStrategy($pick['topic'], $pick['intent'], 'Mumbai');
        $savedKw = 0;
        if (($kwRes['ok'] ?? false) && !empty($kwRes['data']['flat_keywords'])) {
            $saveRes = $this->model->saveKeywordsBatch($kwRes['data']['flat_keywords'], $pick['intent']);
            $savedKw = $saveRes['count'] ?? 0;
            $this->logGem('autopilot_keywords', $pick['topic'], "Weekly keywords saved: {$savedKw}", $kwRes, $saveRes['saved_keywords'] ?? null, 'seokeywords');
        }

        $catRes = $this->gemini->generateCategorySeoPackage($pick['cat'], $pick['type'], 'Mumbai');
        if ($catRes['ok'] ?? false) {
            $d = $catRes['data'];
            $slug = (string)($d['url_slug'] ?? strtolower(str_replace(' ', '-', $pick['cat'])));
            $this->model->savePageMeta('category', $slug, (string)($d['meta_title'] ?? ''), (string)($d['meta_description'] ?? ''), (string)($d['meta_keywords'] ?? ''), (string)($d['focus_keyword'] ?? ''), 92);
            $this->logGem('autopilot_category_seo', $pick['cat'], 'Updated category seo_meta: ' . $slug, $catRes, ['slug' => $slug], 'seo_meta');
        }

        $this->model->saveAutopilotSetting('seo_autopilot_last_weekly_at', date('Y-m-d H:i:s'));
        return ['saved_keywords' => $savedKw, 'category' => $pick['cat'], 'summary' => "Saved {$savedKw} keywords + updated {$pick['cat']} meta"];
    }

    private function logGem(string $actionType, string $targetRef, string $summary, array $gemRes, $savedPayload = null, string $savedTables = ''): void
    {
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
}
