<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #SR-<?php echo (int)$order['id'] + 5000; ?> - Sri Shringarr Fashion Studio</title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif; }
        body { margin: 0; padding: 24px; background: #f8fafc; color: #0f172a; font-size: 13px; }
        .toolbar { max-width: 820px; margin: 0 auto 16px auto; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .btn { padding: 8px 14px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; font-size: 12.5px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn-primary { background: #0f172a; border-color: #0f172a; color: #fff; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 34px; box-shadow: 0 2px 6px rgba(0,0,0,0.04); }
        .top { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0f172a; padding-bottom: 18px; margin-bottom: 22px; }
        .brand h1 { margin: 0; font-size: 20px; letter-spacing: 0.04em; }
        .brand p { margin: 4px 0 0 0; font-size: 11.5px; color: #475569; line-height: 1.5; }
        .inv-meta { text-align: right; }
        .inv-meta h2 { margin: 0; font-size: 18px; text-transform: uppercase; letter-spacing: 0.06em; }
        .inv-meta p { margin: 3px 0; font-size: 12px; color: #475569; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 22px; }
        .box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px; font-size: 12px; line-height: 1.55; }
        .box h3 { margin: 0 0 6px 0; font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 12.5px; }
        th { background: #f1f5f9; border-bottom: 1px solid #cbd5e1; padding: 9px 10px; text-align: left; font-size: 11px; text-transform: uppercase; color: #475569; }
        td { padding: 10px; border-bottom: 1px solid #e2e8f0; }
        .totals { width: 290px; margin-left: auto; font-size: 12.5px; }
        .totals-row { display: flex; justify-content: space-between; padding: 5px 0; }
        .totals-grand { border-top: 2px solid #0f172a; padding-top: 8px; margin-top: 6px; font-weight: 700; font-size: 15px; }
        .footer { margin-top: 32px; padding-top: 14px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #64748b; text-align: center; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { border: none; box-shadow: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <?php $oid = (int)$order['id']; $orderNo = 'SR-' . ($oid + 5000); ?>
    <div class="toolbar">
        <a href="index.php?controller=orders&action=view&id=<?php echo $oid; ?>" class="btn">&larr; Back to Order</a>
        <div style="display:flex; gap:8px;">
            <button type="button" onclick="downloadHtmlInvoice()" class="btn">Download HTML Invoice</button>
            <button type="button" onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button>
        </div>
    </div>

    <div class="sheet" id="invoiceSheet">
        <div class="top">
            <div class="brand">
                <h1>SRI SHRINGARR FASHION STUDIO</h1>
                <p>Shyamkamal Building B, Wing B-1, Flat 104, First Floor<br>
                Agarwal Market, Vile Parle East, Mumbai - 400057<br>
                Phone: +91-9324243011 &bull; Email: rajanipodar@gmail.com</p>
            </div>
            <div class="inv-meta">
                <h2>Tax / Order Invoice</h2>
                <p><strong>Invoice No:</strong> #<?php echo $orderNo; ?></p>
                <p><strong>Date:</strong> <?php echo date('d M Y', strtotime((string)$order['created_at'])); ?></p>
                <p><strong>Status:</strong> <?php echo htmlspecialchars(strtoupper((string)($order['status'] ?: 'PAID'))); ?></p>
            </div>
        </div>

        <div class="grid-2">
            <div class="box">
                <h3>Billed / Shipped To</h3>
                <strong><?php echo htmlspecialchars($order['cust_name'] ?: 'Guest Customer'); ?></strong><br>
                <?php echo htmlspecialchars(trim(($order['address'] ?? '') . ', ' . ($order['landmark'] ?? ''), ', ')); ?><br>
                <?php echo htmlspecialchars(trim(($order['city'] ?? '') . ', ' . ($order['state'] ?? '') . ' - ' . ($order['pincode'] ?? ''), ', -')); ?><br>
                Phone: <?php echo htmlspecialchars((string)($order['phone'] ?: 'N/A')); ?><br>
                Email: <?php echo htmlspecialchars((string)($order['email'] ?: 'N/A')); ?>
            </div>
            <div class="box">
                <h3>Payment Summary</h3>
                <strong>Method:</strong> Razorpay Online<br>
                <strong>Order Ref:</strong> <?php echo htmlspecialchars((string)($order['razorpay_order_id'] ?: '-')); ?><br>
                <strong>Payment ID:</strong> <?php echo htmlspecialchars((string)($order['razorpay_payment_id'] ?: '-')); ?><br>
                <?php if (!empty($order['coupon_code'])): ?>
                    <strong>Coupon Applied:</strong> <?php echo htmlspecialchars((string)$order['coupon_code']); ?><br>
                <?php endif; ?>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width:6%;">#</th>
                    <th style="width:42%;">Item Description &amp; SKU</th>
                    <th style="width:16%;">Mode</th>
                    <th style="width:10%; text-align:center;">Qty</th>
                    <th style="width:13%; text-align:right;">Rate</th>
                    <th style="width:13%; text-align:right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php $sub = 0; foreach ($details as $idx => $item): $sub += (float)$item['total']; ?>
                    <tr>
                        <td><?php echo $idx + 1; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars((string)$item['product_name']); ?></strong><br>
                            <span style="font-size:11px; color:#64748b;">SKU: <?php echo htmlspecialchars((string)($item['sku'] ?: '-')); ?></span>
                        </td>
                        <td>
                            <?php echo htmlspecialchars(strtoupper((string)($item['booking_type'] ?: 'BUY'))); ?>
                            <?php if (!empty($item['start_date'])): ?>
                                <br><span style="font-size:11px; color:#64748b;"><?php echo htmlspecialchars($item['start_date']); ?> (<?php echo (int)$item['days']; ?>d)</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;"><?php echo (int)$item['qty']; ?></td>
                        <td style="text-align:right;">&#8377;<?php echo number_format((float)$item['price'], 2); ?></td>
                        <td style="text-align:right;">&#8377;<?php echo number_format((float)$item['total'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals">
            <div class="totals-row"><span>Items Subtotal</span><span>&#8377;<?php echo number_format($sub, 2); ?></span></div>
            <div class="totals-row"><span>Shipping Charges</span><span>&#8377;<?php echo number_format((float)($order['shipping_charge'] ?? 0), 2); ?></span></div>
            <?php if ((float)($order['deposit_amount'] ?? 0) > 0): ?>
                <div class="totals-row"><span>Refundable Security Deposit</span><span>&#8377;<?php echo number_format((float)$order['deposit_amount'], 2); ?></span></div>
            <?php endif; ?>
            <?php if ((float)($order['discount_amount'] ?? 0) > 0): ?>
                <div class="totals-row"><span>Discount</span><span>-&#8377;<?php echo number_format((float)$order['discount_amount'], 2); ?></span></div>
            <?php endif; ?>
            <div class="totals-row totals-grand"><span>Grand Total</span><span>&#8377;<?php echo number_format((float)$order['total_amount'], 2); ?></span></div>
        </div>

        <div class="footer">
            Thank you for choosing Sri Shringarr Fashion Studio. For rental bookings, security deposits are refunded after return inspection. Dry-cleaning is included on all rental apparel.
        </div>
    </div>

    <script>
    function downloadHtmlInvoice() {
        const html = '<!DOCTYPE html><html>' + document.head.outerHTML + '<body>' + document.getElementById('invoiceSheet').outerHTML + '</body></html>';
        const blob = new Blob([html], { type: 'text/html;charset=utf-8' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'Invoice_<?php echo $orderNo; ?>.html';
        a.click();
    }
    </script>
</body>
</html>
