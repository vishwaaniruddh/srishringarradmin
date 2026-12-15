<!DOCTYPE html>
<html lang="en">
<head>
    <title>Order #SR-<?php echo (int)$order['id'] + 5000; ?> Details - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php $oid = (int)$order['id']; ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php $pageTitle = 'Order #SR-' . ($oid + 5000); include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5">
                        <div>
                            <a href="index.php?controller=orders" class="text-xs text-slate-500 hover:text-slate-900 inline-flex items-center gap-1 mb-1">
                                <i class="fa-solid fa-arrow-left"></i> Back to Orders
                            </a>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h1 class="text-xl font-semibold text-slate-900">Order #SR-<?php echo $oid + 5000; ?></h1>
                                <span class="shadcn-badge">
                                    <span class="status-dot status-dot-ok"></span>
                                    <?php echo htmlspecialchars(ucfirst((string)($order['status'] ?: 'Pending'))); ?>
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">Placed on <?php echo date('d M Y, h:i A', strtotime((string)$order['created_at'])); ?></p>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <form method="POST" action="index.php?controller=orders&action=view&id=<?php echo $oid; ?>" class="inline">
                                <input type="hidden" name="post_action" value="resend_email">
                                <button type="submit" class="shadcn-btn">
                                    <i class="fa-solid fa-envelope text-slate-400"></i> Resend Order Email
                                </button>
                            </form>
                            <a href="index.php?controller=orders&action=invoice&id=<?php echo $oid; ?>" target="_blank" class="shadcn-btn shadcn-btn-primary">
                                <i class="fa-solid fa-file-pdf"></i> Print / Save Invoice PDF
                            </a>
                        </div>
                    </div>

                    <?php if (!empty($flashMsg)): ?>
                        <div class="shadcn-card border-slate-300 mb-4">
                            <div class="shadcn-card-body py-3 text-xs flex items-center gap-2">
                                <span class="status-dot <?php echo ($flashType ?? '') === 'error' ? 'status-dot-warn' : 'status-dot-ok'; ?>"></span>
                                <span><?php echo htmlspecialchars($flashMsg); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <!-- Left 8 Cols -->
                        <div class="lg:col-span-8 space-y-5">
                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Order Items (<?php echo count($details); ?>)</span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="shadcn-table">
                                        <thead>
                                            <tr>
                                                <th style="width:6%;">#</th>
                                                <th style="width:46%;">Product</th>
                                                <th style="width:14%;">Type / Dates</th>
                                                <th style="width:8%; text-align:center;">Qty</th>
                                                <th style="width:13%; text-align:right;">Rate</th>
                                                <th style="width:13%; text-align:right;">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($details as $idx => $item): ?>
                                                <tr>
                                                    <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                    <td>
                                                        <div class="flex items-center gap-3">
                                                            <?php if (!empty($item['img_name'])): ?>
                                                                <img src="https://srishringarr.com/yn/uploads/<?php echo htmlspecialchars(ltrim((string)$item['img_name'], '/')); ?>" class="w-11 h-11 rounded object-cover border border-slate-200 flex-shrink-0" alt="">
                                                            <?php endif; ?>
                                                            <div>
                                                                <div class="font-semibold text-slate-900"><?php echo htmlspecialchars((string)$item['product_name']); ?></div>
                                                                <div class="text-[11px] font-mono text-slate-500"><?php echo htmlspecialchars((string)($item['sku'] ?: $item['product_type'])); ?></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="text-xs">
                                                        <span class="shadcn-badge uppercase"><?php echo htmlspecialchars((string)($item['booking_type'] ?: 'buy')); ?></span>
                                                        <?php if (!empty($item['start_date'])): ?>
                                                            <div class="text-[11px] text-slate-500 mt-1 font-mono"><?php echo htmlspecialchars($item['start_date']); ?> (<?php echo (int)$item['days']; ?>d)</div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center font-mono"><?php echo (int)$item['qty']; ?></td>
                                                    <td class="text-right font-mono">&#8377;<?php echo number_format((float)$item['price']); ?></td>
                                                    <td class="text-right font-mono font-semibold">&#8377;<?php echo number_format((float)$item['total']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="p-4 bg-slate-50 border-t border-slate-200 flex justify-end">
                                    <div class="w-full max-w-xs space-y-1.5 text-xs">
                                        <?php if ((float)($order['shipping_charge'] ?? 0) > 0): ?>
                                            <div class="flex justify-between"><span class="text-slate-500">Shipping:</span><span class="font-mono">&#8377;<?php echo number_format((float)$order['shipping_charge']); ?></span></div>
                                        <?php endif; ?>
                                        <?php if ((float)($order['deposit_amount'] ?? 0) > 0): ?>
                                            <div class="flex justify-between"><span class="text-slate-500">Refundable Deposit:</span><span class="font-mono">&#8377;<?php echo number_format((float)$order['deposit_amount']); ?></span></div>
                                        <?php endif; ?>
                                        <?php if ((float)($order['discount_amount'] ?? 0) > 0): ?>
                                            <div class="flex justify-between"><span class="text-slate-500">Discount (<?php echo htmlspecialchars((string)$order['coupon_code']); ?>):</span><span class="font-mono">-&#8377;<?php echo number_format((float)$order['discount_amount']); ?></span></div>
                                        <?php endif; ?>
                                        <div class="flex justify-between pt-2 border-t border-slate-200 text-sm font-semibold text-slate-900">
                                            <span>Total Paid:</span><span class="font-mono">&#8377;<?php echo number_format((float)$order['total_amount']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Status & Tracking History -->
                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Tracking &amp; Status History</span>
                                </div>
                                <div class="shadcn-card-body">
                                    <?php if (empty($history)): ?>
                                        <p class="text-xs text-slate-400">No status updates logged yet. Use the Update Status form on the right to record tracking details.</p>
                                    <?php else: ?>
                                        <div class="space-y-3">
                                            <?php foreach ($history as $h): ?>
                                                <div class="p-3 rounded border border-slate-200 bg-slate-50 text-xs flex justify-between gap-3 flex-wrap">
                                                    <div>
                                                        <span class="shadcn-badge mr-2"><?php echo htmlspecialchars($h['status']); ?></span>
                                                        <?php if (!empty($h['tracking_id'])): ?>
                                                            <span class="font-mono text-slate-700">AWB: <?php echo htmlspecialchars($h['tracking_id']); ?></span>
                                                        <?php endif; ?>
                                                        <?php if (!empty($h['tracking_url'])): ?>
                                                            <a href="<?php echo htmlspecialchars($h['tracking_url']); ?>" target="_blank" class="ml-2 underline text-slate-800">Track Link</a>
                                                        <?php endif; ?>
                                                        <?php if (!empty($h['message'])): ?>
                                                            <div class="text-slate-600 mt-1"><?php echo htmlspecialchars($h['message']); ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="font-mono text-[11px] text-slate-500"><?php echo htmlspecialchars($h['order_datetime']); ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Right 4 Cols: Update Status + Customer + Payment -->
                        <div class="lg:col-span-4 space-y-5">
                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Update Order Status &amp; Dispatch</span>
                                </div>
                                <form method="POST" action="index.php?controller=orders&action=view&id=<?php echo $oid; ?>" class="shadcn-card-body space-y-3">
                                    <input type="hidden" name="post_action" value="update_status">
                                    <div>
                                        <label class="shadcn-label">Order Status</label>
                                        <select name="status" class="shadcn-select">
                                            <?php
                                            $currSt = strtolower((string)($order['status'] ?: 'Pending'));
                                            foreach (['Pending', 'Paid', 'Processing', 'Shipped', 'Delivered', 'Cancelled'] as $stOpt):
                                            ?>
                                                <option value="<?php echo $stOpt; ?>" <?php echo strtolower($stOpt) === $currSt ? 'selected' : ''; ?>><?php echo $stOpt; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Courier Tracking ID / AWB</label>
                                        <input type="text" name="tracking_id" class="shadcn-input font-mono text-xs" placeholder="e.g. DLH12345678">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Courier Tracking URL</label>
                                        <input type="url" name="tracking_url" class="shadcn-input font-mono text-xs" placeholder="https://www.delhivery.com/track/...">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Status Note / Message</label>
                                        <textarea name="message" rows="2" class="shadcn-textarea" placeholder="Optional dispatch note..."></textarea>
                                    </div>
                                    <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                        <input type="checkbox" name="send_email" checked>
                                        <span>Notify customer via SMTP email</span>
                                    </label>
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary w-full">Save Status Update</button>
                                </form>
                            </div>

                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Customer &amp; Payment</span>
                                </div>
                                <div class="shadcn-card-body space-y-2.5 text-xs">
                                    <div class="font-semibold text-sm text-slate-900"><?php echo htmlspecialchars($order['cust_name'] ?: 'Guest'); ?></div>
                                    <div class="text-slate-600"><i class="fa-solid fa-phone mr-1.5 text-slate-400"></i><?php echo htmlspecialchars((string)($order['phone'] ?: 'N/A')); ?></div>
                                    <div class="text-slate-600"><i class="fa-solid fa-envelope mr-1.5 text-slate-400"></i><?php echo htmlspecialchars((string)($order['email'] ?: 'N/A')); ?></div>
                                    <div class="text-slate-600 pt-2 border-t border-slate-100">
                                        <?php echo htmlspecialchars(trim(($order['address'] ?? '') . ', ' . ($order['city'] ?? '') . ', ' . ($order['state'] ?? '') . ' - ' . ($order['pincode'] ?? ''), ', -')); ?>
                                    </div>
                                    <?php if (!empty($order['razorpay_payment_id'])): ?>
                                        <div class="p-2.5 bg-slate-50 rounded border border-slate-200 font-mono text-[11px] break-all">
                                            Razorpay: <?php echo htmlspecialchars($order['razorpay_payment_id']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>
</body>
</html>
