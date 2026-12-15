<!DOCTYPE html>
<html lang="en">
<head>
    <title>Digital PDF Catalog Maker - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight">Product PDF Maker &amp; Lookbook Creator</h1>
                            <p class="text-xs text-slate-500 mt-1">Select garments &amp; jewellery, pick desired photo angles, and export a bespoke client PDF catalogue.</p>
                        </div>
                        <span class="shadcn-badge"><strong id="trayCount" class="font-mono mr-1">0</strong> Products in Tray</span>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <!-- Step 1: Search & Add Products -->
                        <div class="lg:col-span-7 shadcn-card">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Step 1: Filter &amp; Select Catalog Items</span>
                            </div>
                            <div class="shadcn-card-body space-y-3">
                                <div class="flex flex-wrap gap-2">
                                    <input type="text" id="pdfSearch" class="shadcn-input h-8 text-xs flex-1" placeholder="Search SKU or product name...">
                                    <select id="pdfType" class="shadcn-select h-8 text-xs w-36">
                                        <option value="all">All Products</option>
                                        <option value="garments">Garments</option>
                                        <option value="jewellery">Jewellery</option>
                                    </select>
                                    <button type="button" id="btnPdfFind" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary">Search</button>
                                </div>

                                <div id="pdfCatalogGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-3 max-h-[540px] overflow-y-auto"></div>
                            </div>
                        </div>

                        <!-- Step 2 & 3: Selected Tray, Angle Picker & PDF Options -->
                        <div class="lg:col-span-5 space-y-5">
                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Step 2: Selected Tray &amp; Photo Angles</span>
                                </div>
                                <div id="pdfTrayList" class="shadcn-card-body space-y-3 max-h-72 overflow-y-auto text-xs text-slate-500">
                                    Add items from the catalog on the left.
                                </div>
                            </div>

                            <form method="POST" action="index.php?controller=pdf_maker&action=generate" target="_blank" id="pdfExportForm" class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Step 3: Catalogue Styling &amp; Export</span>
                                </div>
                                <div class="shadcn-card-body space-y-3">
                                    <input type="hidden" name="pdf_payload" id="pdfPayloadInput">
                                    <div>
                                        <label class="shadcn-label">Catalogue Title</label>
                                        <input type="text" id="optCatTitle" class="shadcn-input" value="Curated Bridal & Jewellery Lookbook">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="shadcn-label">Client Name (optional)</label>
                                            <input type="text" id="optClientName" class="shadcn-input" placeholder="e.g. Ms. Ananya">
                                        </div>
                                        <div>
                                            <label class="shadcn-label">Page Layout</label>
                                            <select id="optLayout" class="shadcn-select">
                                                <option value="grid">2-Column Editorial Grid</option>
                                                <option value="showcase">Detailed Showcase Cards</option>
                                                <option value="hero">1 Item Per Full Page</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Custom Notes / Appointment Details</label>
                                        <textarea id="optNotes" rows="2" class="shadcn-textarea" placeholder="Visit Shyamkamal B, Vile Parle East Mumbai or book video consultation..."></textarea>
                                    </div>
                                    <div class="flex flex-wrap gap-4 text-xs pt-1">
                                        <label class="flex items-center gap-1.5"><input type="checkbox" id="optPrice" checked> Show Rent &amp; Buy Prices</label>
                                        <label class="flex items-center gap-1.5"><input type="checkbox" id="optSku" checked> Show SKU</label>
                                        <label class="flex items-center gap-1.5"><input type="checkbox" id="optLink" checked> Include Website Links</label>
                                    </div>
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary w-full h-10">
                                        <i class="fa-solid fa-file-pdf"></i> Open Printable / PDF Lookbook
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <script>
    (function () {
        let tray = [];
        let pool = [];

        async function loadCatalog() {
            const q = document.getElementById('pdfSearch').value.trim();
            const type = document.getElementById('pdfType').value;
            const grid = document.getElementById('pdfCatalogGrid');
            grid.innerHTML = '<div class="col-span-3 text-center text-slate-400 py-8 text-xs">Loading live catalog...</div>';
            const res = await fetch('index.php?controller=pdf_maker&action=searchProducts&q=' + encodeURIComponent(q) + '&type=' + encodeURIComponent(type));
            const data = await res.json();
            pool = data.products || [];
            grid.innerHTML = pool.map((p, idx) => `
                <div class="border border-slate-200 rounded-md overflow-hidden bg-white flex flex-col justify-between">
                    <img src="${p.selected_image || ''}" class="w-full h-36 object-cover bg-slate-100" alt="">
                    <div class="p-2.5 flex flex-col justify-between gap-1.5 flex-1">
                        <div>
                            <div class="text-[10px] font-mono text-slate-500">${p.sku} &bull; ${p.category_name}</div>
                            <div class="text-xs font-medium text-slate-900 clamp-2">${p.name}</div>
                            <div class="text-[11px] text-slate-600 mt-0.5">Rent &#8377;${Number(p.rent_price || 0).toLocaleString('en-IN')}</div>
                        </div>
                        <button type="button" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary w-full" onclick="window._addPdfItem(${idx})">+ Add to Tray</button>
                    </div>
                </div>
            `).join('') || '<div class="col-span-3 text-center text-slate-400 py-8 text-xs">No matching items.</div>';
        }

        function renderTray() {
            document.getElementById('trayCount').textContent = String(tray.length);
            const box = document.getElementById('pdfTrayList');
            if (!tray.length) {
                box.innerHTML = 'Add items from the catalog on the left.';
                return;
            }
            box.innerHTML = tray.map((p, idx) => `
                <div class="p-2.5 rounded border border-slate-200 bg-slate-50 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 clamp-2">${p.name}</div>
                            <div class="font-mono text-[10px] text-slate-500">${p.sku}</div>
                        </div>
                        <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="window._remPdfItem(${idx})">Remove</button>
                    </div>
                    ${(p.images || []).length > 1 ? `
                        <div class="flex items-center gap-1.5 overflow-x-auto pt-1">
                            ${p.images.map((imgUrl, aIdx) => `
                                <img src="${imgUrl}" onclick="window._pickAngle(${idx}, ${aIdx})"
                                     class="w-10 h-10 rounded object-cover cursor-pointer border-2 ${p.selected_image === imgUrl ? 'border-slate-900' : 'border-transparent opacity-65'}" title="Select photo angle">
                            `).join('')}
                        </div>
                    ` : ''}
                </div>
            `).join('');
        }

        window._addPdfItem = function (idx) {
            const p = pool[idx];
            if (!p) return;
            if (!tray.some(t => t.type === p.type && Number(t.id) === Number(p.id))) {
                tray.push(Object.assign({}, p));
                renderTray();
            }
        };
        window._remPdfItem = function (idx) { tray.splice(idx, 1); renderTray(); };
        window._pickAngle = function (itemIdx, angleIdx) {
            if (tray[itemIdx] && tray[itemIdx].images[angleIdx]) {
                tray[itemIdx].selected_image = tray[itemIdx].images[angleIdx];
                renderTray();
            }
        };

        document.getElementById('btnPdfFind').addEventListener('click', loadCatalog);
        document.getElementById('pdfSearch').addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); loadCatalog(); }
        });

        document.getElementById('pdfExportForm').addEventListener('submit', function (e) {
            if (!tray.length) {
                e.preventDefault();
                alert('Please add at least one product to the tray first.');
                return;
            }
            document.getElementById('pdfPayloadInput').value = JSON.stringify({
                catalogue_title: document.getElementById('optCatTitle').value,
                client_name: document.getElementById('optClientName').value,
                layout: document.getElementById('optLayout').value,
                custom_notes: document.getElementById('optNotes').value,
                show_price: document.getElementById('optPrice').checked,
                show_sku: document.getElementById('optSku').checked,
                show_product_link: document.getElementById('optLink').checked,
                products: tray
            });
        });

        loadCatalog();
    })();
    </script>
</body>
</html>
