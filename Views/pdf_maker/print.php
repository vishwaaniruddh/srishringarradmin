<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($catalogueTitle); ?> - <?php echo htmlspecialchars($brandTitle); ?></title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; font-family: 'Inter', -apple-system, Arial, sans-serif; }
        body { margin: 0; padding: 24px; background: #f8fafc; color: #0f172a; font-size: 13px; }
        .toolbar { max-width: 900px; margin: 0 auto 16px auto; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .btn { padding: 8px 14px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; font-size: 12.5px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn-primary { background: #0f172a; border-color: #0f172a; color: #fff; }
        .doc { max-width: 900px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 34px; }
        .cover { text-align: center; padding: 48px 24px; border-bottom: 2px solid #0f172a; margin-bottom: 28px; }
        .cover h1 { margin: 0 0 8px 0; font-size: 26px; letter-spacing: 0.04em; text-transform: uppercase; }
        .cover h2 { margin: 0 0 10px 0; font-size: 18px; color: #334155; font-weight: 500; }
        .cover p { margin: 4px 0; color: #64748b; font-size: 12.5px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .grid-1 { display: grid; grid-template-columns: 1fr; gap: 24px; }
        .card { border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; break-inside: avoid; background: #fff; }
        .card img { width: 100%; height: <?php echo $layout === 'hero' ? '440px' : '280px'; ?>; object-fit: cover; display: block; background: #f1f5f9; }
        .card-body { padding: 14px; }
        .sku { font-size: 11px; color: #64748b; font-family: monospace; text-transform: uppercase; }
        .name { font-size: 15px; font-weight: 600; margin: 4px 0 8px 0; color: #0f172a; }
        .price { font-size: 12.5px; font-weight: 600; color: #334155; }
        .link { display: inline-block; margin-top: 8px; font-size: 11.5px; color: #0f172a; text-decoration: underline; }
        .notes { margin-top: 28px; padding: 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 12px; color: #334155; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .doc { border: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="index.php?controller=pdf_maker" class="btn">&larr; Back to PDF Maker</a>
        <div style="display:flex; gap:8px;">
            <button type="button" onclick="downloadLookbook()" class="btn">Download HTML Lookbook</button>
            <button type="button" onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button>
        </div>
    </div>

    <div class="doc" id="lookbookDoc">
        <div class="cover">
            <h1><?php echo htmlspecialchars($brandTitle); ?></h1>
            <h2><?php echo htmlspecialchars($catalogueTitle); ?></h2>
            <p><?php echo htmlspecialchars($brandSubtitle); ?></p>
            <?php if (!empty($clientName)): ?>
                <p style="margin-top:14px; color:#0f172a; font-weight:600;">Prepared Exclusively For: <?php echo htmlspecialchars($clientName); ?></p>
            <?php endif; ?>
            <p>Shyamkamal Building B, Vile Parle East, Mumbai &bull; +91-9324243011</p>
        </div>

        <div class="<?php echo $layout === 'hero' ? 'grid-1' : 'grid-2'; ?>">
            <?php foreach ($products as $p):
                $img = (string)($p['selected_image'] ?? ($p['images'][0] ?? ''));
                $rent = (float)($p['rent_price'] ?? 0);
                $sale = (float)($p['sales_price'] ?? 0);
            ?>
                <div class="card">
                    <?php if ($img !== ''): ?>
                        <img src="<?php echo htmlspecialchars($img); ?>" alt="">
                    <?php endif; ?>
                    <div class="card-body">
                        <?php if ($showSku): ?>
                            <div class="sku"><?php echo htmlspecialchars((string)($p['sku'] ?? '')); ?> &bull; <?php echo htmlspecialchars((string)($p['category_name'] ?? '')); ?></div>
                        <?php endif; ?>
                        <div class="name"><?php echo htmlspecialchars((string)($p['name'] ?? '')); ?></div>
                        <?php if ($showPrice): ?>
                            <div class="price">
                                <?php if ($rent > 0): ?>Rent: &#8377;<?php echo number_format($rent); ?><?php endif; ?>
                                <?php if ($rent > 0 && $sale > 0): ?> &bull; <?php endif; ?>
                                <?php if ($sale > 0): ?>Buy: &#8377;<?php echo number_format($sale); ?><?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($showLink && !empty($p['url'])): ?>
                            <a href="<?php echo htmlspecialchars($p['url']); ?>" target="_blank" class="link">View Product Online &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($customNotes)): ?>
            <div class="notes">
                <strong>Studio Notes:</strong> <?php echo nl2br(htmlspecialchars($customNotes)); ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
    function downloadLookbook() {
        const html = '<!DOCTYPE html><html>' + document.head.outerHTML + '<body>' + document.getElementById('lookbookDoc').outerHTML + '</body></html>';
        const blob = new Blob([html], { type: 'text/html;charset=utf-8' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'SriShringarr_Lookbook_<?php echo date('Ymd'); ?>.html';
        a.click();
    }
    </script>
</body>
</html>
