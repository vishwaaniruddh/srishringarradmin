<!DOCTYPE html>
<html lang="en">
<head>
    <title>Orders Management - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php
    $currSt = strtolower((string)($currentStatus ?? 'all'));
    $search = $search ?? '';
    $counts = $statusCounts ?? ['all' => 0];
    ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php $pageTitle = 'Orders & Bookings'; include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight">Orders &amp; Bookings Management</h1>
                            <p class="text-xs text-slate-500 mt-1">Manage web rentals &amp; purchases, update tracking statuses, send customer notifications, and print invoices.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="index.php?controller=orders&status=<?php echo urlencode($currSt); ?>&s=<?php echo urlencode($search); ?>&export=csv" class="shadcn-btn">
                                <i class="fa-solid fa-file-csv text-slate-400"></i>
                                <span>Export Orders CSV</span>
                            </a>
                        </div>
                    </div>

                    <!-- Status Tabs -->
                    <div class="shadcn-tabs">
                        <?php foreach (['all' => 'All', 'paid' => 'Paid', 'pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $sk => $sl): ?>
                            <a href="index.php?controller=orders&status=<?php echo $sk; ?>&s=<?php echo urlencode($search); ?>"
                               class="shadcn-tab <?php echo $currSt === $sk ? 'active' : ''; ?>">
                                <span><?php echo $sl; ?></span>
                                <span class="text-[10px] opacity-75 font-mono">(<?php echo (int)($counts[$sk] ?? 0); ?>)</span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <div class="shadcn-card">
                        <div class="shadcn-card-header">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Orders List (<?php echo count($orders); ?>)</span>
                            <form method="GET" action="index.php" class="flex items-center gap-2">
                                <input type="hidden" name="controller" value="orders">
                                <input type="hidden" name="status" value="<?php echo htmlspecialchars($currSt); ?>">
                                <input type="text" name="s" value="<?php echo htmlspecialchars($search); ?>" placeholder="Order #, customer, phone, email..." class="shadcn-input h-8 text-xs w-64">
                                <button type="submit" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary">Search</button>
                                <?php if ($search !== ''): ?>
                                    <a href="index.php?controller=orders&status=<?php echo urlencode($currSt); ?>" class="shadcn-btn shadcn-btn-sm">Reset</a>
                                <?php endif; ?>
                            </form>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="shadcn-table">
                                <thead>
                                    <tr>
                                        <th style="width:5%;">#</th>
                                        <th style="width:12%;">Order #</th>
                                        <th style="width:26%;">Customer</th>
                                        <th style="width:14%;">Bill Date</th>
                                        <th style="width:9%; text-align:center;">Items</th>
                                        <th style="width:12%; text-align:right;">Total</th>
                                        <th style="width:11%;">Status</th>
                                        <th style="width:11%; text-align:right;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($orders)): ?>
                                        <tr><td colspan="8" class="text-center text-slate-400 py-8">No orders matched this filter.</td></tr>
                                    <?php else: foreach ($orders as $idx => $order):
                                        $oid = (int)$order['id'];
                                        $st = strtolower((string)($order['status'] ?: 'pending'));
                                        $dotClass = in_array($st, ['paid', 'delivered'], true) ? 'status-dot-ok' : (in_array($st, ['cancelled', 'pending'], true) ? 'status-dot-warn' : 'status-dot-muted');
                                    ?>
                                        <tr>
                                            <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                            <td class="font-mono font-semibold text-slate-900">#SR-<?php echo $oid + 5000; ?></td>
                                            <td>
                                                <div class="font-semibold text-slate-900"><?php echo htmlspecialchars($order['cust_name'] ?: 'Guest Customer'); ?></div>
                                                <div class="text-[11px] text-slate-500"><?php echo htmlspecialchars((string)($order['phone'] ?: $order['email'] ?: '')); ?></div>
                                            </td>
                                            <td class="font-mono text-xs text-slate-600"><?php echo date('d M Y', strtotime((string)$order['created_at'])); ?></td>
                                            <td class="text-center font-mono text-xs"><span class="shadcn-badge"><?php echo (int)$order['item_count']; ?></span></td>
                                            <td class="text-right font-mono font-semibold text-slate-900">&#8377;<?php echo number_format((float)$order['total_amount']); ?></td>
                                            <td>
                                                <span class="shadcn-badge">
                                                    <span class="status-dot <?php echo $dotClass; ?>"></span>
                                                    <?php echo htmlspecialchars(ucfirst($st)); ?>
                                                </span>
                                            </td>
                                            <td style="text-align:right;">
                                                <div class="inline-flex items-center gap-1">
                                                    <a href="index.php?controller=orders&action=view&id=<?php echo $oid; ?>" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary">Manage</a>
                                                    <a href="index.php?controller=orders&action=invoice&id=<?php echo $oid; ?>" target="_blank" class="shadcn-btn shadcn-btn-sm" title="Print / PDF Invoice">PDF</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>
</body>
</html>
