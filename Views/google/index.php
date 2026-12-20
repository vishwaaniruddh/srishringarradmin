<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($pageTitle); ?> - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php
        $tab = $tab ?? 'analytics';
        $settings = $settings ?? [];
        $gaAcct = htmlspecialchars((string)($settings['ga4_account_id'] ?? '396204523'));
        $gaProp = htmlspecialchars((string)($settings['ga4_property_id'] ?? '539543861'));
        $gaBase = "https://analytics.google.com/analytics/web/#/a{$gaAcct}p{$gaProp}";
        $gmcId = htmlspecialchars((string)($settings['gmc_account_id'] ?? '5937271630'));
        $gmcBase = "https://merchants.google.com/mc";
        $gscProp = rawurlencode((string)($settings['gsc_property'] ?? 'sc-domain:srishringarr.com'));
        $gscBase = "https://search.google.com/search-console";
    ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <!-- Header -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-4">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight"><?php echo htmlspecialchars($pageTitle); ?></h1>
                            <p class="text-xs text-slate-500 mt-1">Central control center for Google Analytics 4, Google Merchant Center, and Google Search Console telemetry &amp; diagnostics.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <?php if ($tab === 'analytics'): ?>
                                <a href="<?php echo $gaBase; ?>/reports/intelligenthome" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Open GA4 Reports</a>
                                <a href="<?php echo $gaBase; ?>/reports/realtime" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Realtime</a>
                                <a href="<?php echo $gaBase; ?>/admin" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">GA4 Admin</a>
                            <?php elseif ($tab === 'merchant'): ?>
                                <a href="<?php echo $gmcBase; ?>/overview?a=<?php echo $gmcId; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Merchant Overview</a>
                                <a href="<?php echo $gmcBase; ?>/products/diagnostics?a=<?php echo $gmcId; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Needs Attention</a>
                                <form method="POST" action="index.php?controller=google&action=merchant" class="inline">
                                    <input type="hidden" name="act" value="refresh_feed">
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Rebuild &amp; Verify XML Feed</button>
                                </form>
                            <?php else: ?>
                                <a href="<?php echo $gscBase; ?>/index?resource_id=<?php echo $gscProp; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Open Search Console</a>
                                <a href="<?php echo $gscBase; ?>/sitemaps?resource_id=<?php echo $gscProp; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Sitemaps</a>
                                <form method="POST" action="index.php?controller=google&action=console" class="inline">
                                    <input type="hidden" name="act" value="audit_crawlability">
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Run 9-Point Crawl Audit</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Navigation Tabs -->
                    <div class="shadcn-tabs">
                        <a href="index.php?controller=google&action=analytics" class="shadcn-tab <?php echo $tab === 'analytics' ? 'active' : ''; ?>">Analytics (GA4)</a>
                        <a href="index.php?controller=google&action=merchant" class="shadcn-tab <?php echo $tab === 'merchant' ? 'active' : ''; ?>">Merchant Center</a>
                        <a href="index.php?controller=google&action=console" class="shadcn-tab <?php echo $tab === 'console' ? 'active' : ''; ?>">Search Console</a>
                    </div>

                    <?php if (!empty($flash)): ?>
                        <div class="shadcn-card border-slate-300 mb-5">
                            <div class="shadcn-card-body py-3 text-xs flex items-center gap-2.5 text-slate-800">
                                <span class="status-dot status-dot-ok"></span>
                                <span><?php echo htmlspecialchars($flash); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- ================================================================== -->
                    <!-- TAB 1: GOOGLE ANALYTICS                                            -->
                    <!-- ================================================================== -->
                    <?php if ($tab === 'analytics'): ?>
                        <?php $curPreset = $range['preset'] ?? '30days'; ?>
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <?php foreach (['today' => 'Today', '7days' => '7 Days', '30days' => '30 Days', '90days' => '90 Days', 'all' => 'All Time'] as $pk => $pl): ?>
                                    <a href="index.php?controller=google&action=analytics&preset=<?php echo $pk; ?>" class="shadcn-btn shadcn-btn-sm <?php echo $curPreset === $pk ? 'shadcn-btn-primary' : 'shadcn-btn-outline'; ?>">
                                        <?php echo $pl; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                <span class="shadcn-badge"><span class="status-dot status-dot-ok"></span>ID: <?php echo htmlspecialchars((string)($settings['ga4_measurement_id'] ?? 'G-X8LZBGGKE2')); ?></span>
                                <span class="shadcn-badge">Stream: <?php echo htmlspecialchars((string)($settings['ga4_stream_id'] ?? '14970768711')); ?></span>
                                <span class="shadcn-badge">GTM: <?php echo htmlspecialchars((string)($settings['gtm_container_id'] ?? '253996536')); ?></span>
                            </div>
                        </div>

                        <!-- KPI Grid -->
                        <div class="grid grid-cols-2 lg:grid-cols-6 gap-4 mb-5">
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Sessions</p>
                                <p class="text-xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format((int)$kpis['unique_sessions']); ?></p>
                            </div></div>
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Events Logged</p>
                                <p class="text-xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format((int)$kpis['total_events']); ?></p>
                            </div></div>
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Product Views</p>
                                <p class="text-xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format((int)$kpis['product_views']); ?></p>
                            </div></div>
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Cart Adds</p>
                                <p class="text-xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format((int)$kpis['cart_adds']); ?></p>
                            </div></div>
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Checkout Starts</p>
                                <p class="text-xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format((int)$kpis['checkout_starts']); ?></p>
                            </div></div>
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Paid Orders</p>
                                <p class="text-xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format((int)$kpis['orders_count']); ?> <span class="text-xs font-normal text-slate-500">&#8377;<?php echo number_format((float)$kpis['orders_revenue']); ?></span></p>
                            </div></div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-5">
                            <!-- Live Tag Verification & GA4 Config -->
                            <div class="lg:col-span-5 space-y-5">
                                <div class="shadcn-card">
                                    <div class="shadcn-card-header">
                                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Verify Live GA4 Tag Injection</span>
                                    </div>
                                    <form method="POST" action="index.php?controller=google&action=analytics&preset=<?php echo urlencode($curPreset); ?>" class="shadcn-card-body space-y-3">
                                        <input type="hidden" name="act" value="verify_live_tag">
                                        <div class="flex gap-2">
                                            <input type="url" name="verify_url" class="shadcn-input text-xs font-mono" value="<?php echo htmlspecialchars((string)($tagVerify['url'] ?? 'https://srishringarr.com/')); ?>">
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm whitespace-nowrap">Verify Live Tag</button>
                                        </div>
                                        <?php if ($tagVerify !== null): ?>
                                            <div class="rounded border border-slate-200 bg-slate-50 p-3 text-xs space-y-1.5">
                                                <div class="flex justify-between"><span>HTTP / TTFB:</span><strong class="font-mono"><?php echo (int)$tagVerify['http_code']; ?> (<?php echo (int)$tagVerify['ttfb_ms']; ?>ms)</strong></div>
                                                <div class="flex justify-between"><span>Measurement ID Present:</span><span><span class="status-dot <?php echo $tagVerify['has_gtag'] ? 'status-dot-ok' : 'status-dot-err'; ?>"></span><?php echo $tagVerify['has_gtag'] ? 'Found' : 'Missing'; ?></span></div>
                                                <div class="flex justify-between"><span>Single Pageview Mode (<code>send_page_view: false</code>):</span><span><span class="status-dot <?php echo $tagVerify['has_send_page_view_false'] ? 'status-dot-ok' : 'status-dot-warn'; ?>"></span><?php echo $tagVerify['has_send_page_view_false'] ? 'Enabled' : 'Disabled'; ?></span></div>
                                                <div class="flex justify-between"><span>Async <code>gtag.js</code> Loader:</span><span><span class="status-dot <?php echo $tagVerify['has_gtm_script'] ? 'status-dot-ok' : 'status-dot-err'; ?>"></span><?php echo $tagVerify['has_gtm_script'] ? 'Found' : 'Missing'; ?></span></div>
                                            </div>
                                        <?php endif; ?>
                                    </form>
                                </div>

                                <div class="shadcn-card">
                                    <div class="shadcn-card-header">
                                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">GA4, Tag Manager &amp; Pixel IDs</span>
                                    </div>
                                    <form method="POST" action="index.php?controller=google&action=analytics&preset=<?php echo urlencode($curPreset); ?>" class="shadcn-card-body space-y-3">
                                        <input type="hidden" name="act" value="save_analytics">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            <div>
                                                <label class="shadcn-label">GA4 Measurement ID</label>
                                                <input type="text" name="ga4_measurement_id" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['ga4_measurement_id']); ?>">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">GA4 Property ID</label>
                                                <input type="text" name="ga4_property_id" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['ga4_property_id']); ?>">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">GA4 Account ID</label>
                                                <input type="text" name="ga4_account_id" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['ga4_account_id']); ?>">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">Data Stream ID</label>
                                                <input type="text" name="ga4_stream_id" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['ga4_stream_id']); ?>">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">GTM Container ID</label>
                                                <input type="text" name="gtm_container_id" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['gtm_container_id']); ?>">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">Google Ads ID (optional)</label>
                                                <input type="text" name="google_ads_id" class="shadcn-input font-mono text-xs" placeholder="AW-..." value="<?php echo htmlspecialchars((string)$settings['google_ads_id']); ?>">
                                            </div>
                                        </div>
                                        <div>
                                            <label class="shadcn-label">Meta Pixel ID (optional)</label>
                                            <input type="text" name="meta_pixel_id" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['meta_pixel_id']); ?>">
                                        </div>
                                        <div class="flex items-center justify-between pt-1">
                                            <a href="index.php?controller=analytics&action=checkoutVisitors" class="text-xs text-slate-600 underline">Open Abandoned Carts (<?php echo (int)$kpis['abandoned_count']; ?>)</a>
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Save Analytics Config</button>
                                        </div>
                                    </form>
                                </div>

                                <!-- GA4 Direct Portal Controls -->
                                <div class="shadcn-card">
                                    <div class="shadcn-card-header">
                                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Quick GA4 Portal Deep Links</span>
                                    </div>
                                    <div class="shadcn-card-body flex flex-wrap gap-2">
                                        <a href="<?php echo $gaBase; ?>/admin/events/overview" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Events &amp; Key Events</a>
                                        <a href="<?php echo $gaBase; ?>/admin/dataretention" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Data Retention (14m)</a>
                                        <a href="<?php echo $gaBase; ?>/admin/datacollection" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Google Signals</a>
                                        <a href="<?php echo $gaBase; ?>/admin/merchantcenterlinks" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Merchant Links</a>
                                        <a href="<?php echo $gaBase; ?>/reports/lifecycle-monetization-ecommerce-purchases" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Ecommerce Purchases</a>
                                        <a href="<?php echo $gaBase; ?>/reports/acquisition-traffic-acquisition" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Traffic Acquisition</a>
                                    </div>
                                </div>
                            </div>

                            <!-- Storefront Event Funnel & Traffic Tables -->
                            <div class="lg:col-span-7 space-y-5">
                                <div class="shadcn-card">
                                    <div class="shadcn-card-header">
                                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Live Storefront Event Breakdown (`analytics_events`)</span>
                                        <span class="text-xs text-slate-500">Range: <?php echo htmlspecialchars($curPreset); ?></span>
                                    </div>
                                    <div class="overflow-x-auto">
                                        <table class="shadcn-table">
                                            <thead>
                                                <tr>
                                                    <th>Event Type</th>
                                                    <th class="text-right">Event Count</th>
                                                    <th class="text-right">Unique Sessions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($eventBreakdown)): ?>
                                                    <tr><td colspan="3" class="text-center py-6 text-xs text-slate-500">No events recorded in this range yet.</td></tr>
                                                <?php else: foreach ($eventBreakdown as $eb): ?>
                                                    <tr>
                                                        <td class="font-mono text-xs text-slate-900"><?php echo htmlspecialchars((string)$eb['event_type']); ?></td>
                                                        <td class="text-right font-mono text-xs"><?php echo number_format((int)$eb['cnt']); ?></td>
                                                        <td class="text-right font-mono text-xs text-slate-600"><?php echo number_format((int)$eb['sessions']); ?></td>
                                                    </tr>
                                                <?php endforeach; endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="shadcn-card">
                                    <div class="shadcn-card-header">
                                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Top Traffic Sources / UTM Referrers</span>
                                    </div>
                                    <div class="overflow-x-auto">
                                        <table class="shadcn-table">
                                            <thead>
                                                <tr>
                                                    <th>Source / Referrer</th>
                                                    <th class="text-right">Sessions</th>
                                                    <th class="text-right">Events</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($topSources)): ?>
                                                    <tr><td colspan="3" class="text-center py-6 text-xs text-slate-500">No referrer data in this range.</td></tr>
                                                <?php else: foreach ($topSources as $ts): ?>
                                                    <tr>
                                                        <td class="text-xs font-mono text-slate-800"><?php echo htmlspecialchars((string)$ts['source_label']); ?></td>
                                                        <td class="text-right font-mono text-xs"><?php echo number_format((int)$ts['sessions']); ?></td>
                                                        <td class="text-right font-mono text-xs text-slate-600"><?php echo number_format((int)$ts['events']); ?></td>
                                                    </tr>
                                                <?php endforeach; endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Top Viewed &amp; Added Products</span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="shadcn-table">
                                        <thead>
                                            <tr>
                                                <th>SKU / Product</th>
                                                <th class="text-right">Views</th>
                                                <th class="text-right">Cart Adds</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($topProducts)): ?>
                                                <tr><td colspan="3" class="text-center py-6 text-xs text-slate-500">No product views logged in this range.</td></tr>
                                            <?php else: foreach ($topProducts as $tp): ?>
                                                <tr>
                                                    <td>
                                                        <div class="text-xs font-medium text-slate-900 truncate max-w-xs"><?php echo htmlspecialchars((string)$tp['name']); ?></div>
                                                        <div class="text-[11px] font-mono text-slate-500"><?php echo htmlspecialchars((string)$tp['sku']); ?> · <?php echo htmlspecialchars((string)$tp['target_type']); ?></div>
                                                    </td>
                                                    <td class="text-right font-mono text-xs"><?php echo number_format((int)$tp['views']); ?></td>
                                                    <td class="text-right font-mono text-xs"><?php echo number_format((int)$tp['cart_adds']); ?></td>
                                                </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Top Storefront Paths</span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="shadcn-table">
                                        <thead>
                                            <tr>
                                                <th>Path</th>
                                                <th class="text-right">Views</th>
                                                <th class="text-right">Sessions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($topPages)): ?>
                                                <tr><td colspan="3" class="text-center py-6 text-xs text-slate-500">No page views logged in this range.</td></tr>
                                            <?php else: foreach ($topPages as $pg): ?>
                                                <tr>
                                                    <td class="text-xs font-mono text-slate-800 truncate max-w-xs"><?php echo htmlspecialchars((string)$pg['page_path']); ?></td>
                                                    <td class="text-right font-mono text-xs"><?php echo number_format((int)$pg['views']); ?></td>
                                                    <td class="text-right font-mono text-xs text-slate-600"><?php echo number_format((int)$pg['sessions']); ?></td>
                                                </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    <!-- ================================================================== -->
                    <!-- TAB 2: GOOGLE MERCHANT CENTER                                      -->
                    <!-- ================================================================== -->
                    <?php elseif ($tab === 'merchant'): ?>
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Cached XML Items</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format((int)($feedMeta['total_items'] ?: (int)($settings['gmc_last_feed_count'] ?? 0))); ?></p>
                                <p class="text-[11px] text-slate-500 mt-1">Out-of-stock excluded: <?php echo (int)$feedMeta['oos_items']; ?></p>
                            </div></div>
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Web Catalog SKUs</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format($catalog['jewellery_total'] + $catalog['garments_total']); ?></p>
                                <p class="text-[11px] text-slate-500 mt-1">J: <?php echo number_format($catalog['jewellery_total']); ?> · G: <?php echo number_format($catalog['garments_total']); ?></p>
                            </div></div>
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">POS Inventory (`phppos`)</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format($catalog['pos_in_stock']); ?> <span class="text-xs font-normal text-slate-500">in stock</span></p>
                                <p class="text-[11px] text-slate-500 mt-1"><?php echo number_format($catalog['pos_out_of_stock']); ?> OOS skipped</p>
                            </div></div>
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Feed Cache Status</p>
                                <p class="text-sm font-semibold text-slate-900 mt-1 font-mono"><?php echo htmlspecialchars($feedMeta['exists'] ? ($feedMeta['size_kb'] . ' KB') : 'Not Built'); ?></p>
                                <p class="text-[11px] text-slate-500 mt-1"><?php echo htmlspecialchars($feedMeta['updated_at']); ?></p>
                            </div></div>
                        </div>

                        <?php if ($feedCheck !== null): ?>
                            <div class="shadcn-card mb-5">
                                <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Latest Live Feed Rebuild Result</span></div>
                                <div class="shadcn-card-body grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
                                    <div><span class="text-slate-500 block">HTTP / Time</span><strong class="font-mono"><?php echo (int)$feedCheck['http_code']; ?> (<?php echo (int)$feedCheck['ttfb_ms']; ?>ms)</strong></div>
                                    <div><span class="text-slate-500 block">XML Payload</span><strong class="font-mono"><?php echo number_format(round($feedCheck['bytes'] / 1024)); ?> KB</strong></div>
                                    <div><span class="text-slate-500 block">Items Exported</span><strong class="font-mono"><?php echo number_format((int)$feedCheck['items']); ?></strong></div>
                                    <div><span class="text-slate-500 block">Out-of-Stock Items</span><strong class="font-mono"><?php echo (int)$feedCheck['oos_items']; ?></strong></div>
                                    <div><span class="text-slate-500 block">Feed Endpoint</span><a href="<?php echo htmlspecialchars($settings['gmc_feed_url']); ?>" target="_blank" rel="noopener noreferrer" class="underline text-slate-800">Open XML</a></div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-5">
                            <!-- SKU Inspector + Config -->
                            <div class="lg:col-span-5 space-y-5">
                                <div class="shadcn-card">
                                    <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Product Feed &amp; POS Stock Debugger</span></div>
                                    <form method="POST" action="index.php?controller=google&action=merchant" class="shadcn-card-body space-y-3">
                                        <input type="hidden" name="act" value="inspect_sku">
                                        <div class="flex gap-2">
                                            <input type="text" name="sku_query" class="shadcn-input font-mono text-xs" placeholder="Enter SKU (K2106) or GMC ID (SS-J-14106)" value="<?php echo htmlspecialchars((string)($_POST['sku_query'] ?? '')); ?>">
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm whitespace-nowrap">Inspect SKU</button>
                                        </div>
                                        <?php if ($skuAudit !== null): ?>
                                            <?php if (empty($skuAudit['found'])): ?>
                                                <div class="text-xs text-slate-600 p-2.5 rounded border border-slate-200 bg-slate-50">No product matched <code><?php echo htmlspecialchars($skuAudit['query']); ?></code>.</div>
                                            <?php else: ?>
                                                <div class="rounded border border-slate-200 bg-slate-50 p-3 text-xs space-y-1.5">
                                                    <div class="font-semibold text-slate-900"><?php echo htmlspecialchars((string)$skuAudit['name']); ?></div>
                                                    <div class="flex justify-between"><span>GMC ID / SKU:</span><span class="font-mono"><?php echo htmlspecialchars($skuAudit['gmc_id']); ?> / <?php echo htmlspecialchars((string)$skuAudit['sku']); ?></span></div>
                                                    <div class="flex justify-between"><span>Availability Flag:</span><span class="font-mono"><?php echo htmlspecialchars($skuAudit['availability']); ?></span></div>
                                                    <div class="flex justify-between"><span>POS Stock Qty / MRP:</span><span class="font-mono"><?php echo $skuAudit['pos_qty'] !== null ? ((int)$skuAudit['pos_qty'] . ' pcs / Rs.' . number_format((float)$skuAudit['pos_mrp'])) : 'No POS match'; ?></span></div>
                                                    <div class="flex justify-between"><span>In Cached XML Feed:</span><span><span class="status-dot <?php echo $skuAudit['in_cached_xml'] ? 'status-dot-ok' : 'status-dot-warn'; ?>"></span><?php echo $skuAudit['in_cached_xml'] ? 'Included' : 'Excluded (OOS/Rent-only/<500px image)'; ?></span></div>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </form>
                                </div>

                                <div class="shadcn-card">
                                    <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Merchant Center Settings &amp; Deep Links</span></div>
                                    <form method="POST" action="index.php?controller=google&action=merchant" class="shadcn-card-body space-y-3">
                                        <input type="hidden" name="act" value="save_merchant">
                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="shadcn-label">Merchant Account ID</label>
                                                <input type="text" name="gmc_account_id" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['gmc_account_id']); ?>">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">Return Window (Days)</label>
                                                <input type="number" name="gmc_return_days" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['gmc_return_days']); ?>">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">Handling Days</label>
                                                <input type="text" name="gmc_handling_days" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['gmc_handling_days']); ?>">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">Transit Days</label>
                                                <input type="text" name="gmc_transit_days" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['gmc_transit_days']); ?>">
                                            </div>
                                        </div>
                                        <div>
                                            <label class="shadcn-label">Product Feed URL</label>
                                            <input type="url" name="gmc_feed_url" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['gmc_feed_url']); ?>">
                                        </div>
                                        <div class="flex items-center justify-between pt-1">
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Save Merchant Config</button>
                                            <a href="index.php?controller=commerce&action=shipping" class="text-xs text-slate-600 underline">Edit Shipping Slabs (<?php echo count($shippingRules); ?>)</a>
                                        </div>
                                        <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                                            <a href="<?php echo $gmcBase; ?>/items?a=<?php echo $gmcId; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">All Products</a>
                                            <a href="<?php echo $gmcBase; ?>/products/sources?a=<?php echo $gmcId; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Data Sources</a>
                                            <a href="<?php echo $gmcBase; ?>/shipping/services?a=<?php echo $gmcId; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Delivery &amp; Returns</a>
                                            <a href="<?php echo $gmcBase; ?>/automations?a=<?php echo $gmcId; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Automations</a>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Feed Sample Preview -->
                            <div class="lg:col-span-7 shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Cached XML Feed Preview (Latest <?php echo count($feedMeta['samples']); ?> Items)</span>
                                    <span class="text-xs text-slate-500">J: <?php echo number_format($feedMeta['jewellery_items']); ?> · G: <?php echo number_format($feedMeta['garment_items']); ?></span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="shadcn-table">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>SKU / g:id</th>
                                                <th>Price</th>
                                                <th>Availability</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($feedMeta['samples'])): ?>
                                                <tr><td colspan="4" class="text-center py-8 text-xs text-slate-500">No cached XML feed found locally yet. Click <strong>Rebuild &amp; Verify XML Feed</strong> above to generate and inspect all items.</td></tr>
                                            <?php else: foreach ($feedMeta['samples'] as $sm): ?>
                                                <tr>
                                                    <td>
                                                        <div class="flex items-center gap-2.5">
                                                            <img src="<?php echo htmlspecialchars($sm['image']); ?>" alt="" class="w-10 h-10 rounded object-cover border border-slate-200 flex-shrink-0" onerror="this.style.display='none'">
                                                            <a href="<?php echo htmlspecialchars($sm['link']); ?>" target="_blank" rel="noopener noreferrer" class="text-xs font-medium text-slate-900 hover:underline line-clamp-2 max-w-xs">
                                                                <?php echo htmlspecialchars($sm['title']); ?>
                                                            </a>
                                                        </div>
                                                    </td>
                                                    <td class="text-xs font-mono">
                                                        <div><?php echo htmlspecialchars($sm['id']); ?></div>
                                                        <div class="text-slate-500"><?php echo htmlspecialchars($sm['mpn']); ?></div>
                                                    </td>
                                                    <td class="text-xs font-mono whitespace-nowrap">
                                                        <?php if ($sm['sale_price'] !== ''): ?>
                                                            <div class="font-semibold text-slate-900"><?php echo htmlspecialchars($sm['sale_price']); ?></div>
                                                            <div class="text-slate-400 line-through"><?php echo htmlspecialchars($sm['price']); ?></div>
                                                        <?php else: ?>
                                                            <div class="font-semibold text-slate-900"><?php echo htmlspecialchars($sm['price']); ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><span class="shadcn-badge"><span class="status-dot status-dot-ok"></span><?php echo htmlspecialchars($sm['availability']); ?></span></td>
                                                </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    <!-- ================================================================== -->
                    <!-- TAB 3: GOOGLE SEARCH CONSOLE                                       -->
                    <!-- ================================================================== -->
                    <?php else: ?>
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Indexable Catalog</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format((int)$seoStats['total_products']); ?></p>
                                <p class="text-[11px] text-slate-500 mt-1"><?php echo (int)$seoStats['published_blogs']; ?> published blogs</p>
                            </div></div>
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Missing Meta Titles</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format((int)$seoStats['missing_meta_title']); ?></p>
                                <p class="text-[11px] text-slate-500 mt-1">Desc missing: <?php echo number_format((int)$seoStats['missing_meta_desc']); ?></p>
                            </div></div>
                            <div class="shadcn-card"><div class="shadcn-card-body">
                                <p class="text-[11px] uppercase tracking-wider text-slate-500">Thin Content Gaps</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1 font-mono"><?php echo number_format((int)$seoStats['thin_desc']); ?></p>
                                <p class="text-[11px] text-slate-500 mt-1">Weak names: <?php echo (int)$seoStats['weak_names']; ?></p>
                            </div></div>
                            <div class="shadcn-card"><div class="shadcn-card-body flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] uppercase tracking-wider text-slate-500">AI SEO Agent</p>
                                    <p class="text-sm font-semibold text-slate-900 mt-1"><?php echo number_format((int)$seoStats['seo_meta_rows']); ?> `seo_meta` rows</p>
                                </div>
                                <a href="index.php?controller=seo_agent" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Fix With Gemini</a>
                            </div></div>
                        </div>

                        <?php if ($crawlAudit !== null): ?>
                            <div class="shadcn-card mb-5">
                                <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Live 9-Point Search Console &amp; Crawlability Audit</span></div>
                                <div class="overflow-x-auto">
                                    <table class="shadcn-table">
                                        <thead>
                                            <tr>
                                                <th>Check</th>
                                                <th>Expected</th>
                                                <th>Actual</th>
                                                <th>TTFB</th>
                                                <th>Header / Target</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($crawlAudit as $ca): ?>
                                                <tr>
                                                    <td class="text-xs font-medium text-slate-900">
                                                        <span class="status-dot <?php echo $ca['ok'] ? 'status-dot-ok' : 'status-dot-err'; ?>"></span>
                                                        <?php echo htmlspecialchars($ca['label']); ?>
                                                    </td>
                                                    <td class="text-xs font-mono"><?php echo htmlspecialchars($ca['expect']); ?></td>
                                                    <td class="text-xs font-mono font-semibold"><?php echo (int)$ca['actual']; ?></td>
                                                    <td class="text-xs font-mono text-slate-600"><?php echo (int)$ca['ttfb_ms']; ?>ms</td>
                                                    <td class="text-xs font-mono text-slate-600 truncate max-w-xs"><?php echo htmlspecialchars((string)($ca['note'] ?: $ca['url'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-5">
                            <!-- Live URL & JSON-LD Inspector -->
                            <div class="lg:col-span-7 shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Live URL, Canonical &amp; Rich Schema Inspector</span>
                                </div>
                                <form method="POST" action="index.php?controller=google&action=console" class="shadcn-card-body space-y-3">
                                    <input type="hidden" name="act" value="inspect_url">
                                    <div class="flex gap-2">
                                        <input type="text" id="inspectTargetInput" name="inspect_target" class="shadcn-input font-mono text-xs" placeholder="/product/... or https://srishringarr.com/..." value="<?php echo htmlspecialchars((string)($_POST['inspect_target'] ?? 'https://srishringarr.com/product/gold-plated-sparkling-solitaire-american-diamond-square-halo-statement-finger-ring-14057')); ?>">
                                        <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm whitespace-nowrap">Inspect URL</button>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <?php foreach (['/', '/shop', '/jewellery/earrings', '/bridal/lehenga-choli', '/shop/U846295716/', '/index.php'] as $presetUrl): ?>
                                            <button type="button" onclick="document.getElementById('inspectTargetInput').value='<?php echo htmlspecialchars($presetUrl); ?>'" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm text-[11px]"><?php echo htmlspecialchars($presetUrl); ?></button>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php if ($inspectResult !== null): ?>
                                        <div class="rounded border border-slate-200 bg-slate-50 p-3.5 text-xs space-y-2">
                                            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200">
                                                <span class="font-mono font-semibold text-slate-900">HTTP <?php echo (int)$inspectResult['http_code']; ?> · <?php echo (int)$inspectResult['ttfb_ms']; ?>ms</span>
                                                <div class="flex flex-wrap gap-1.5">
                                                    <?php foreach ($inspectResult['schemas'] as $sc): ?>
                                                        <span class="shadcn-badge"><?php echo htmlspecialchars($sc); ?></span>
                                                    <?php endforeach; ?>
                                                    <?php if ($inspectResult['has_shipping_schema']): ?><span class="shadcn-badge"><span class="status-dot status-dot-ok"></span>shippingDetails</span><?php endif; ?>
                                                    <?php if ($inspectResult['has_return_schema']): ?><span class="shadcn-badge"><span class="status-dot status-dot-ok"></span>hasMerchantReturnPolicy</span><?php endif; ?>
                                                </div>
                                            </div>
                                            <?php if ($inspectResult['location'] !== ''): ?>
                                                <div><strong>Redirect Target:</strong> <code class="text-slate-700"><?php echo htmlspecialchars($inspectResult['location']); ?></code></div>
                                            <?php endif; ?>
                                            <div><strong>Title:</strong> <?php echo htmlspecialchars($inspectResult['title'] ?: '(empty)'); ?></div>
                                            <div><strong>Canonical:</strong> <code class="text-slate-700"><?php echo htmlspecialchars($inspectResult['canonical'] ?: '(none)'); ?></code></div>
                                            <div><strong>H1:</strong> <?php echo htmlspecialchars($inspectResult['h1'] ?: '(none)'); ?></div>
                                            <div><strong>Robots Meta / Header:</strong> <code><?php echo htmlspecialchars($inspectResult['meta_robots'] ?: 'none'); ?></code> / <code><?php echo htmlspecialchars($inspectResult['x_robots'] ?: 'none'); ?></code></div>
                                        </div>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <!-- Search Console Config & Deep Links -->
                            <div class="lg:col-span-5 shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Property Config &amp; Quick Console Reports</span>
                                </div>
                                <form method="POST" action="index.php?controller=google&action=console" class="shadcn-card-body space-y-3">
                                    <input type="hidden" name="act" value="save_console">
                                    <div>
                                        <label class="shadcn-label">Search Console Resource Property</label>
                                        <input type="text" name="gsc_property" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['gsc_property']); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">HTML Meta Verification Code</label>
                                        <input type="text" name="gsc_verification_code" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['gsc_verification_code']); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Primary Sitemap Index URL</label>
                                        <input type="url" name="gsc_sitemap_url" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)$settings['gsc_sitemap_url']); ?>">
                                    </div>
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Save Console Config</button>

                                    <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                                        <a href="<?php echo $gscBase; ?>/index?resource_id=<?php echo $gscProp; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Pages Indexing</a>
                                        <a href="<?php echo $gscBase; ?>/settings/crawl-stats?resource_id=<?php echo $gscProp; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Crawl Stats</a>
                                        <a href="<?php echo $gscBase; ?>/inspect?resource_id=<?php echo $gscProp; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">URL Inspection</a>
                                        <a href="<?php echo $gscBase; ?>/r/merchant-listings?resource_id=<?php echo $gscProp; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Merchant Listings</a>
                                        <a href="<?php echo $gscBase; ?>/core-web-vitals?resource_id=<?php echo $gscProp; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Core Web Vitals</a>
                                        <a href="<?php echo $gscBase; ?>/performance/search-results?resource_id=<?php echo $gscProp; ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Search Performance</a>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                            <!-- Sitemaps Table -->
                            <div class="shadcn-card">
                                <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Built Sitemaps (`client/public/`)</span></div>
                                <div class="overflow-x-auto">
                                    <table class="shadcn-table">
                                        <thead>
                                            <tr>
                                                <th>File</th>
                                                <th class="text-right">URLs</th>
                                                <th class="text-right">Size</th>
                                                <th>Updated</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($sitemaps as $sm): ?>
                                                <tr>
                                                    <td class="text-xs font-mono">
                                                        <a href="<?php echo htmlspecialchars($sm['public_url']); ?>" target="_blank" rel="noopener noreferrer" class="text-slate-900 underline"><?php echo htmlspecialchars($sm['name']); ?></a>
                                                    </td>
                                                    <td class="text-right font-mono text-xs"><?php echo number_format((int)$sm['urls']); ?></td>
                                                    <td class="text-right font-mono text-xs"><?php echo $sm['size_kb']; ?> KB</td>
                                                    <td class="text-xs font-mono text-slate-500"><?php echo htmlspecialchars($sm['modified']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- robots.txt Preview -->
                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Current `robots.txt` Rules</span>
                                    <a href="https://srishringarr.com/robots.txt" target="_blank" rel="noopener noreferrer" class="text-xs text-slate-600 underline">View Live</a>
                                </div>
                                <div class="shadcn-card-body">
                                    <pre class="text-xs font-mono bg-slate-900 text-slate-100 rounded-md p-3.5 overflow-x-auto leading-relaxed"><?php echo htmlspecialchars($robotsContent ?: 'robots.txt not found locally.'); ?></pre>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </main>
        </div>
    </div>
</body>
</html>
