<!DOCTYPE html>
<html lang="en">
<head>
    <title>Quick SKU Lookup - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php $pageTitle = 'Quick SKU Lookup & Merchant Feed'; include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight">Quick Multi-SKU Lookup &amp; Merchant Feed</h1>
                            <p class="text-xs text-slate-500 mt-1">Paste multiple SKUs to fetch details &amp; export Excel, or download full Google Merchant Center `.xlsx` feed.</p>
                        </div>
                        <a href="index.php?controller=product&action=merchantFeed" class="shadcn-btn shadcn-btn-primary">
                            <i class="fa-solid fa-file-excel"></i> Download Merchant Feed (.xlsx)
                        </a>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <div class="lg:col-span-4 shadcn-card">
                            <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Enter SKUs (1 per line or comma)</span></div>
                            <form method="POST" action="index.php?controller=product&action=skuLookup" class="shadcn-card-body space-y-3">
                                <textarea name="skus" rows="8" class="shadcn-textarea font-mono text-xs" placeholder="FM5203-3&#10;K1049G&#10;EAR1194ON"><?php echo htmlspecialchars($rawSkus ?? ''); ?></textarea>
                                <div class="flex gap-2">
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary flex-1">Lookup SKUs</button>
                                    <?php if (!empty($results)): ?>
                                        <button type="submit" name="export_xlsx" value="1" class="shadcn-btn">Export Excel</button>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>

                        <div class="lg:col-span-8 shadcn-card">
                            <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Matched Results (<?php echo count($results ?? []); ?>)</span></div>
                            <div class="overflow-x-auto">
                                <table class="shadcn-table">
                                    <thead>
                                        <tr>
                                            <th style="width:6%;">#</th>
                                            <th style="width:10%;">Photo</th>
                                            <th style="width:16%;">SKU &amp; Type</th>
                                            <th style="width:44%;">Product Name</th>
                                            <th style="width:12%; text-align:right;">Rent</th>
                                            <th style="width:12%; text-align:right;">Sale</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($results)): ?>
                                            <tr><td colspan="6" class="text-center text-slate-400 py-8">Paste one or more SKU codes on the left and click Lookup SKUs.</td></tr>
                                        <?php else: foreach ($results as $idx => $r): ?>
                                            <tr>
                                                <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                <td>
                                                    <?php if (!empty($r['image_url'])): ?>
                                                        <img src="<?php echo htmlspecialchars($r['image_url']); ?>" class="w-10 h-10 rounded object-cover border border-slate-200" alt="">
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="font-mono text-xs font-semibold"><?php echo htmlspecialchars($r['sku']); ?></div>
                                                    <span class="shadcn-badge mt-0.5"><?php echo htmlspecialchars($r['type']); ?></span>
                                                </td>
                                                <td class="text-xs font-medium text-slate-900"><?php echo htmlspecialchars($r['name']); ?></td>
                                                <td class="font-mono text-xs text-right">&#8377;<?php echo number_format((float)$r['rent_price']); ?></td>
                                                <td class="font-mono text-xs text-right">&#8377;<?php echo number_format((float)$r['sales_price']); ?></td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>
</body>
</html>
