<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($pageTitle); ?> - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php
    $mode = $mode ?? 'products';
    $preset = $range['preset'] ?? '7days';
    $actionMap = [
        'products' => 'products',
        'categories' => 'categories',
        'pages' => 'pages',
        'campaigns' => 'campaigns',
        'checkout_visitors' => 'checkoutVisitors',
    ];
    $currentActionName = $actionMap[$mode] ?? 'index';
    $baseUrl = "index.php?controller=analytics&action={$currentActionName}";
    ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <!-- Header + Sub-nav -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight"><?php echo htmlspecialchars($pageTitle); ?></h1>
                            <p class="text-xs text-slate-500 mt-0.5">Live tracking powered by `analytics_events` &amp; `srishringarr.com` storefront traffic.</p>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <?php foreach (['today' => 'Today', '7days' => '7 Days', '30days' => '30 Days', '90days' => '90 Days', 'all' => 'All Time'] as $pk => $pl): ?>
                                <a href="<?php echo $baseUrl; ?>&preset=<?php echo $pk; ?><?php echo !empty($tab) ? '&tab=' . urlencode($tab) : ''; ?>"
                                   class="shadcn-btn shadcn-btn-sm <?php echo $preset === $pk ? 'shadcn-btn-primary' : ''; ?>">
                                    <?php echo $pl; ?>
                                </a>
                            <?php endforeach; ?>
                            <a href="<?php echo $baseUrl; ?>&preset=<?php echo urlencode($preset); ?><?php echo !empty($tab) ? '&tab=' . urlencode($tab) : ''; ?><?php echo !empty($search) ? '&s=' . urlencode($search) : ''; ?><?php echo !empty($statusFilter) ? '&status=' . urlencode($statusFilter) : ''; ?>&export=csv"
                               class="shadcn-btn shadcn-btn-sm">
                                <i class="fa-solid fa-file-csv text-slate-400"></i> Export CSV
                            </a>
                        </div>
                    </div>

                    <!-- Shared Analytics Suite Tabs -->
                    <div class="shadcn-tabs">
                        <a href="index.php?controller=analytics&action=index" class="shadcn-tab">Overview</a>
                        <a href="index.php?controller=analytics&action=products&preset=<?php echo urlencode($preset); ?>" class="shadcn-tab <?php echo $mode === 'products' ? 'active' : ''; ?>">Product Analytics</a>
                        <a href="index.php?controller=analytics&action=categories&preset=<?php echo urlencode($preset); ?>" class="shadcn-tab <?php echo $mode === 'categories' ? 'active' : ''; ?>">Category Analytics</a>
                        <a href="index.php?controller=analytics&action=pages&preset=<?php echo urlencode($preset); ?>" class="shadcn-tab <?php echo $mode === 'pages' ? 'active' : ''; ?>">Pages &amp; Search</a>
                        <a href="index.php?controller=analytics&action=campaigns&preset=<?php echo urlencode($preset); ?>" class="shadcn-tab <?php echo $mode === 'campaigns' ? 'active' : ''; ?>">Campaigns &amp; UTM</a>
                        <a href="index.php?controller=analytics&action=checkoutVisitors&preset=<?php echo urlencode($preset); ?>" class="shadcn-tab <?php echo $mode === 'checkout_visitors' ? 'active' : ''; ?>">Checkout Visitors</a>
                    </div>

                    <?php if ($mode === 'products'): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 mb-5">
                            <div class="shadcn-stat-card">
                                <div><span class="text-[11px] uppercase text-slate-500 font-medium block">Tracked Products</span><span class="text-xl font-semibold font-mono"><?php echo count($items); ?></span></div>
                                <div class="shadcn-icon-box"><i class="fa-solid fa-box"></i></div>
                            </div>
                            <div class="shadcn-stat-card">
                                <div><span class="text-[11px] uppercase text-slate-500 font-medium block">Total Product Views</span><span class="text-xl font-semibold font-mono"><?php echo number_format($totalViews); ?></span></div>
                                <div class="shadcn-icon-box"><i class="fa-solid fa-eye"></i></div>
                            </div>
                            <div class="shadcn-stat-card">
                                <div><span class="text-[11px] uppercase text-slate-500 font-medium block">Add-to-Cart Actions</span><span class="text-xl font-semibold font-mono"><?php echo number_format($totalCartAdds); ?></span></div>
                                <div class="shadcn-icon-box"><i class="fa-solid fa-cart-plus"></i></div>
                            </div>
                        </div>

                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Product Views &amp; Conversion Table</span>
                                <form method="GET" action="index.php" class="flex items-center gap-2">
                                    <input type="hidden" name="controller" value="analytics">
                                    <input type="hidden" name="action" value="products">
                                    <input type="hidden" name="preset" value="<?php echo htmlspecialchars($preset); ?>">
                                    <input type="text" name="s" value="<?php echo htmlspecialchars($search ?? ''); ?>" placeholder="Search SKU or name..." class="shadcn-input h-8 text-xs w-56">
                                    <button type="submit" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary">Filter</button>
                                </form>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="shadcn-table">
                                    <thead>
                                        <tr>
                                            <th style="width:5%;">#</th>
                                            <th style="width:45%;">Product</th>
                                            <th style="width:14%;">SKU &amp; Type</th>
                                            <th style="width:10%; text-align:right;">Views</th>
                                            <th style="width:10%; text-align:right;">Unique</th>
                                            <th style="width:8%; text-align:right;">Cart</th>
                                            <th style="width:8%; text-align:right;">Conv %</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($items)): ?>
                                            <tr><td colspan="7" class="text-center text-slate-400 py-8">No product views tracked in this date range.</td></tr>
                                        <?php else: foreach ($items as $idx => $it): ?>
                                            <tr>
                                                <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                <td>
                                                    <div class="flex items-center gap-3">
                                                        <?php if (!empty($it['image_url'])): ?>
                                                            <img src="<?php echo htmlspecialchars($it['image_url']); ?>" class="w-10 h-10 rounded object-cover border border-slate-200 flex-shrink-0" alt="">
                                                        <?php endif; ?>
                                                        <div class="min-w-0">
                                                            <a href="<?php echo htmlspecialchars($it['page_url']); ?>" target="_blank" class="font-medium text-slate-900 hover:underline clamp-2"><?php echo htmlspecialchars($it['name']); ?></a>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="font-mono text-xs font-semibold"><?php echo htmlspecialchars($it['sku']); ?></div>
                                                    <span class="shadcn-badge mt-0.5"><?php echo htmlspecialchars($it['type']); ?> #<?php echo (int)$it['id']; ?></span>
                                                </td>
                                                <td class="font-mono text-right font-semibold"><?php echo number_format($it['views']); ?></td>
                                                <td class="font-mono text-right text-slate-600"><?php echo number_format($it['unique_visitors']); ?></td>
                                                <td class="font-mono text-right text-slate-700"><?php echo number_format($it['cart_adds']); ?></td>
                                                <td class="font-mono text-right"><span class="shadcn-badge"><?php echo $it['conversion_rate']; ?>%</span></td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php elseif ($mode === 'categories'): ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Category Engagement Breakdown (<?php echo number_format($totalViews); ?> Total Views)</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="shadcn-table">
                                    <thead>
                                        <tr>
                                            <th style="width:6%;">#</th>
                                            <th style="width:34%;">Category / Collection</th>
                                            <th style="width:28%;">Storefront Path</th>
                                            <th style="width:12%; text-align:right;">Views</th>
                                            <th style="width:12%; text-align:right;">Unique Sessions</th>
                                            <th style="width:8%; text-align:right;">Share</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($items)): ?>
                                            <tr><td colspan="6" class="text-center text-slate-400 py-8">No category views tracked for this period.</td></tr>
                                        <?php else: foreach ($items as $idx => $it):
                                            $share = $totalViews > 0 ? round(($it['views'] / $totalViews) * 100, 1) : 0;
                                        ?>
                                            <tr>
                                                <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                <td class="font-semibold text-slate-900"><?php echo htmlspecialchars($it['label']); ?></td>
                                                <td class="font-mono text-xs text-slate-500"><?php echo htmlspecialchars($it['path']); ?></td>
                                                <td class="font-mono text-right font-semibold"><?php echo number_format($it['views']); ?></td>
                                                <td class="font-mono text-right text-slate-600"><?php echo number_format($it['unique_visitors']); ?></td>
                                                <td class="font-mono text-right"><span class="shadcn-badge"><?php echo $share; ?>%</span></td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php elseif ($mode === 'pages'): ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <?php foreach (['all' => 'All URLs', 'products' => 'Product Pages', 'categories' => 'Category Pages', 'blogs' => 'Blogs', 'searches' => 'Search Terms'] as $tk => $tl): ?>
                                        <a href="index.php?controller=analytics&action=pages&preset=<?php echo urlencode($preset); ?>&tab=<?php echo $tk; ?>"
                                           class="shadcn-btn shadcn-btn-sm <?php echo ($tab ?? 'all') === $tk ? 'shadcn-btn-primary' : ''; ?>">
                                            <?php echo $tl; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                                <form method="GET" action="index.php" class="flex items-center gap-2">
                                    <input type="hidden" name="controller" value="analytics">
                                    <input type="hidden" name="action" value="pages">
                                    <input type="hidden" name="preset" value="<?php echo htmlspecialchars($preset); ?>">
                                    <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab ?? 'all'); ?>">
                                    <input type="text" name="s" value="<?php echo htmlspecialchars($search ?? ''); ?>" placeholder="Filter URL or term..." class="shadcn-input h-8 text-xs w-56">
                                    <button type="submit" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary">Search</button>
                                </form>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="shadcn-table">
                                    <thead>
                                        <tr>
                                            <th style="width:6%;">#</th>
                                            <th style="width:52%;"><?php echo ($tab ?? 'all') === 'searches' ? 'Search Query' : 'URL Path'; ?></th>
                                            <th style="width:12%; text-align:right;">Hits</th>
                                            <th style="width:14%; text-align:right;">Unique Sessions</th>
                                            <th style="width:16%;">Last Activity</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($items)): ?>
                                            <tr><td colspan="5" class="text-center text-slate-400 py-8">No activity recorded for this tab.</td></tr>
                                        <?php else: foreach ($items as $idx => $it): ?>
                                            <tr>
                                                <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                <td class="font-mono text-xs text-slate-900"><?php echo htmlspecialchars((string)$it['path']); ?></td>
                                                <td class="font-mono text-right font-semibold"><?php echo number_format($it['views']); ?></td>
                                                <td class="font-mono text-right text-slate-600"><?php echo number_format($it['sessions']); ?></td>
                                                <td class="font-mono text-xs text-slate-500"><?php echo htmlspecialchars((string)($it['last_at'] ?? '')); ?></td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php elseif ($mode === 'campaigns'): ?>
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                            <div class="lg:col-span-2 shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">UTM, Meta Ads &amp; Campaign Traffic (<?php echo number_format($totalHits); ?> Hits)</span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="shadcn-table">
                                        <thead>
                                            <tr>
                                                <th style="width:6%;">#</th>
                                                <th style="width:18%;">Source</th>
                                                <th style="width:14%;">Medium</th>
                                                <th style="width:24%;">Campaign</th>
                                                <th style="width:20%;">Landing Page</th>
                                                <th style="width:9%; text-align:right;">Hits</th>
                                                <th style="width:9%; text-align:right;">Unique</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($items)): ?>
                                                <tr><td colspan="7" class="text-center text-slate-400 py-8">No UTM / Facebook / Google Ad campaign hits detected in this range yet. Use the UTM URL Generator on the right to tag your ads.</td></tr>
                                            <?php else: foreach ($items as $idx => $it): ?>
                                                <tr>
                                                    <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                    <td class="font-semibold text-slate-900"><?php echo htmlspecialchars($it['source']); ?></td>
                                                    <td class="text-xs text-slate-600"><?php echo htmlspecialchars($it['medium']); ?></td>
                                                    <td class="text-xs text-slate-800"><?php echo htmlspecialchars($it['campaign']); ?></td>
                                                    <td class="font-mono text-xs text-slate-500"><?php echo htmlspecialchars($it['landing']); ?></td>
                                                    <td class="font-mono text-right font-semibold"><?php echo number_format($it['hits']); ?></td>
                                                    <td class="font-mono text-right text-slate-600"><?php echo number_format($it['unique_visitors']); ?></td>
                                                </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- UTM URL Builder -->
                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">UTM Campaign URL Generator</span>
                                </div>
                                <div class="shadcn-card-body space-y-3">
                                    <div>
                                        <label class="shadcn-label">Target Storefront URL</label>
                                        <input type="text" id="utmBaseUrl" class="shadcn-input" value="https://www.srishringarr.com/bridal">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Campaign Source (`utm_source`)</label>
                                        <input type="text" id="utmSource" class="shadcn-input" value="instagram" placeholder="instagram, facebook, google">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Campaign Medium (`utm_medium`)</label>
                                        <input type="text" id="utmMedium" class="shadcn-input" value="paid_social" placeholder="cpc, reels, bio_link">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Campaign Name (`utm_campaign`)</label>
                                        <input type="text" id="utmCampaign" class="shadcn-input" value="bridal_lehenga_mumbai_2026">
                                    </div>
                                    <button type="button" onclick="buildUtmUrl()" class="shadcn-btn shadcn-btn-primary w-full">Generate Tracked URL</button>
                                    <div>
                                        <label class="shadcn-label">Shareable Link</label>
                                        <textarea id="utmOutput" rows="3" readonly class="shadcn-textarea font-mono text-xs bg-slate-50"></textarea>
                                    </div>
                                    <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('utmOutput').value); this.textContent='Copied!';" class="shadcn-btn shadcn-btn-sm w-full">Copy Tracked Link</button>
                                </div>
                            </div>
                        </div>
                        <script>
                        function buildUtmUrl() {
                            const base = document.getElementById('utmBaseUrl').value.trim() || 'https://www.srishringarr.com/';
                            const u = new URL(base);
                            const s = document.getElementById('utmSource').value.trim();
                            const m = document.getElementById('utmMedium').value.trim();
                            const c = document.getElementById('utmCampaign').value.trim();
                            if (s) u.searchParams.set('utm_source', s);
                            if (m) u.searchParams.set('utm_medium', m);
                            if (c) u.searchParams.set('utm_campaign', c);
                            document.getElementById('utmOutput').value = u.toString();
                        }
                        buildUtmUrl();
                        </script>

                    <?php elseif ($mode === 'checkout_visitors'): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5 mb-5">
                            <div class="shadcn-stat-card">
                                <div><span class="text-[11px] uppercase text-slate-500 font-medium block">Checkout / Cart Sessions</span><span class="text-xl font-semibold font-mono"><?php echo (int)$stats['total']; ?></span></div>
                                <div class="shadcn-icon-box"><i class="fa-solid fa-cart-shopping"></i></div>
                            </div>
                            <div class="shadcn-stat-card">
                                <div><span class="text-[11px] uppercase text-slate-500 font-medium block">Payment Initiated</span><span class="text-xl font-semibold font-mono"><?php echo (int)$stats['checkout_started']; ?></span></div>
                                <div class="shadcn-icon-box"><i class="fa-solid fa-credit-card"></i></div>
                            </div>
                            <div class="shadcn-stat-card">
                                <div><span class="text-[11px] uppercase text-slate-500 font-medium block">Abandoned Carts (&gt;30m)</span><span class="text-xl font-semibold font-mono"><?php echo (int)$stats['abandoned']; ?></span></div>
                                <div class="shadcn-icon-box"><i class="fa-solid fa-clock-rotate-left"></i></div>
                            </div>
                            <div class="shadcn-stat-card">
                                <div><span class="text-[11px] uppercase text-slate-500 font-medium block">Completed</span><span class="text-xl font-semibold font-mono"><?php echo (int)$stats['completed']; ?></span></div>
                                <div class="shadcn-icon-box"><i class="fa-solid fa-check"></i></div>
                            </div>
                        </div>

                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Checkout Funnel &amp; Abandoned Carts</span>
                                <form method="GET" action="index.php" class="flex items-center gap-2 flex-wrap">
                                    <input type="hidden" name="controller" value="analytics">
                                    <input type="hidden" name="action" value="checkoutVisitors">
                                    <input type="hidden" name="preset" value="<?php echo htmlspecialchars($preset); ?>">
                                    <select name="status" class="shadcn-select h-8 text-xs w-40">
                                        <option value="all" <?php echo ($statusFilter ?? '') === 'all' ? 'selected' : ''; ?>>All Stages</option>
                                        <option value="visited" <?php echo ($statusFilter ?? '') === 'visited' ? 'selected' : ''; ?>>Cart Visited</option>
                                        <option value="payment_initiated" <?php echo ($statusFilter ?? '') === 'payment_initiated' ? 'selected' : ''; ?>>Checkout Started</option>
                                        <option value="abandoned" <?php echo ($statusFilter ?? '') === 'abandoned' ? 'selected' : ''; ?>>Abandoned</option>
                                        <option value="completed" <?php echo ($statusFilter ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    </select>
                                    <input type="text" name="s" value="<?php echo htmlspecialchars($search ?? ''); ?>" placeholder="Search shopper/session..." class="shadcn-input h-8 text-xs w-48">
                                    <button type="submit" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary">Filter</button>
                                </form>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="shadcn-table">
                                    <thead>
                                        <tr>
                                            <th style="width:5%;">#</th>
                                            <th style="width:16%;">Time</th>
                                            <th style="width:20%;">Shopper / Contact</th>
                                            <th style="width:12%;">Session</th>
                                            <th style="width:10%; text-align:right;">Items</th>
                                            <th style="width:13%; text-align:right;">Est. Value</th>
                                            <th style="width:12%;">Stage</th>
                                            <th style="width:12%; text-align:right;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($items)): ?>
                                            <tr><td colspan="8" class="text-center text-slate-400 py-8">No checkout or cart sessions found in this range.</td></tr>
                                        <?php else: foreach ($items as $idx => $it): ?>
                                            <tr>
                                                <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                <td class="font-mono text-xs text-slate-600"><?php echo htmlspecialchars((string)$it['created_at']); ?></td>
                                                <td>
                                                    <div class="font-semibold text-slate-900"><?php echo htmlspecialchars($it['customer']); ?></div>
                                                    <div class="text-xs text-slate-500"><?php echo htmlspecialchars($it['contact']); ?></div>
                                                </td>
                                                <td class="font-mono text-xs text-slate-500"><?php echo htmlspecialchars($it['session']); ?></td>
                                                <td class="font-mono text-right"><?php echo (int)$it['items_count']; ?></td>
                                                <td class="font-mono text-right font-semibold">&#8377;<?php echo number_format((float)$it['cart_total']); ?></td>
                                                <td>
                                                    <span class="shadcn-badge">
                                                        <span class="status-dot <?php echo $it['status'] === 'completed' ? 'status-dot-ok' : ($it['status'] === 'abandoned' ? 'status-dot-warn' : 'status-dot-muted'); ?>"></span>
                                                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $it['status']))); ?>
                                                    </span>
                                                </td>
                                                <td style="text-align:right; white-space:nowrap;">
                                                    <?php
                                                        $rawPhone = preg_replace('/[^0-9]/', '', (string)($it['phone'] ?? ''));
                                                        if (strlen($rawPhone) === 10) {
                                                            $rawPhone = '91' . $rawPhone;
                                                        }
                                                    ?>
                                                    <?php if ($rawPhone !== '' && $it['status'] !== 'completed'): ?>
                                                        <?php
                                                            $waMsg = sprintf(
                                                                'Hi %s! This is Sri Shringarr Fashion Studio. We noticed %d item(s) worth Rs.%s in your bag at srishringarr.com/cart — let us know if you need help with sizing, dates, or completing your booking!',
                                                                $it['customer'] !== 'Guest Shopper' ? $it['customer'] : 'there',
                                                                (int)$it['items_count'],
                                                                number_format((float)$it['cart_total'])
                                                            );
                                                        ?>
                                                        <a href="https://wa.me/<?php echo htmlspecialchars($rawPhone); ?>?text=<?php echo rawurlencode($waMsg); ?>"
                                                           target="_blank"
                                                           rel="noopener noreferrer"
                                                           class="shadcn-btn shadcn-btn-sm shadcn-btn-primary mr-1">
                                                            WhatsApp
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if ($it['id'] > 0): ?>
                                                        <form method="POST" action="index.php?controller=analytics&action=checkoutVisitors" class="inline">
                                                            <input type="hidden" name="action_type" value="delete_visitor">
                                                            <input type="hidden" name="id" value="<?php echo (int)$it['id']; ?>">
                                                            <button type="submit" class="shadcn-btn shadcn-btn-sm">Delete</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="text-[11px] text-slate-400">Live Event</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </main>
        </div>
    </div>
</body>
</html>
