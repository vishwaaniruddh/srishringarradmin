<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($pageTitle); ?> - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php $mode = $mode ?? 'lookbooks'; ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight"><?php echo htmlspecialchars($pageTitle); ?></h1>
                            <p class="text-xs text-slate-500 mt-1">Curate bridal &amp; occasion outfit style lookbooks or group products automatically with Gemini AI.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="index.php?controller=collections" class="shadcn-btn <?php echo $mode === 'lookbooks' ? 'shadcn-btn-primary' : ''; ?>">All Lookbooks</a>
                            <a href="index.php?controller=collections&action=aiSorter" class="shadcn-btn <?php echo $mode === 'ai_sorter' ? 'shadcn-btn-primary' : ''; ?>">AI Outfit Sorter</a>
                            <?php if ($mode === 'lookbooks'): ?>
                                <a href="index.php?controller=collections&new=1" class="shadcn-btn shadcn-btn-primary">+ New Lookbook</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($flash)): ?>
                        <div class="shadcn-card border-slate-300 mb-4"><div class="shadcn-card-body py-3 text-xs flex items-center gap-2"><span class="status-dot status-dot-ok"></span><span><?php echo htmlspecialchars($flash); ?></span></div></div>
                    <?php endif; ?>

                    <?php if ($mode === 'lookbooks'): ?>
                        <?php if (!empty($openEditor)): $lb = $editLookbook ?? []; $eItems = $editItems ?? []; ?>
                            <div class="shadcn-card mb-5">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900"><?php echo !empty($lb['id']) ? 'Edit Lookbook #' . (int)$lb['id'] : 'Create Outfit Style / Lookbook'; ?></span>
                                    <a href="index.php?controller=collections" class="shadcn-btn shadcn-btn-sm">Close</a>
                                </div>
                                <form method="POST" action="index.php?controller=collections" id="lbForm" class="shadcn-card-body grid grid-cols-1 lg:grid-cols-12 gap-5">
                                    <input type="hidden" name="act" value="save_lookbook">
                                    <input type="hidden" name="id" value="<?php echo (int)($lb['id'] ?? 0); ?>">
                                    <input type="hidden" name="items_json" id="lbItemsJson" value="<?php echo htmlspecialchars(json_encode($eItems)); ?>">

                                    <div class="lg:col-span-5 space-y-3">
                                        <div>
                                            <label class="shadcn-label">Lookbook Title *</label>
                                            <input type="text" name="title" required class="shadcn-input" value="<?php echo htmlspecialchars((string)($lb['title'] ?? '')); ?>" placeholder="e.g. Royal Crimson Bridal Suite">
                                        </div>
                                        <div>
                                            <label class="shadcn-label">Occasion</label>
                                            <select name="occasion" class="shadcn-select">
                                                <?php foreach (['Bridal', 'Sangeet', 'Mehendi', 'Haldi', 'Reception', 'Cocktail', 'Festive'] as $occ): ?>
                                                    <option value="<?php echo $occ; ?>" <?php echo ($lb['occasion'] ?? 'Bridal') === $occ ? 'selected' : ''; ?>><?php echo $occ; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="shadcn-label">Cover Image URL</label>
                                            <input type="text" name="cover_image" id="lbCoverInput" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)($lb['cover_image'] ?? '')); ?>" placeholder="Auto-picked from first item or paste URL">
                                        </div>
                                        <div>
                                            <label class="shadcn-label">Styling Story</label>
                                            <textarea name="description" rows="3" class="shadcn-textarea" placeholder="Describe outfit silhouette & jewellery pairing..."><?php echo htmlspecialchars((string)($lb['description'] ?? '')); ?></textarea>
                                        </div>
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                                            <input type="checkbox" name="is_published" <?php echo !isset($lb['is_published']) || !empty($lb['is_published']) ? 'checked' : ''; ?>> Published
                                        </label>
                                        <div>
                                            <button type="submit" class="shadcn-btn shadcn-btn-primary w-full">Save Lookbook</button>
                                        </div>
                                    </div>

                                    <div class="lg:col-span-7 space-y-3">
                                        <div class="flex items-center gap-2">
                                            <input type="text" id="lbSearchInput" class="shadcn-input h-8 text-xs flex-1" placeholder="Search lehenga, kundan, choker, SKU to add...">
                                            <button type="button" id="btnLbSearch" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary">Search</button>
                                        </div>
                                        <div id="lbSearchGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-56 overflow-y-auto p-2 rounded border border-slate-200 bg-slate-50"></div>

                                        <div class="text-xs font-semibold text-slate-800 pt-2">Selected Items in Lookbook (<span id="lbSelCount">0</span>)</div>
                                        <div id="lbSelectedList" class="space-y-2 max-h-48 overflow-y-auto"></div>
                                    </div>
                                </form>
                                <script>
                                (function(){
                                    let selected = [];
                                    try { selected = JSON.parse(document.getElementById('lbItemsJson').value || '[]'); } catch (e) {}
                                    const grid = document.getElementById('lbSearchGrid');
                                    const list = document.getElementById('lbSelectedList');
                                    const cntEl = document.getElementById('lbSelCount');
                                    const coverInput = document.getElementById('lbCoverInput');

                                    function syncHidden() {
                                        document.getElementById('lbItemsJson').value = JSON.stringify(selected);
                                        cntEl.textContent = String(selected.length);
                                        if (!coverInput.value.trim() && selected[0]?.image_url) {
                                            coverInput.value = selected[0].image_url;
                                        }
                                        list.innerHTML = selected.map((it, idx) => `
                                            <div class="flex items-center justify-between p-2 rounded border border-slate-200 bg-white text-xs gap-2">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    ${it.image_url ? `<img src="${it.image_url}" class="w-8 h-8 rounded object-cover flex-shrink-0">` : ''}
                                                    <div class="min-w-0 truncate"><strong>${it.sku}</strong> ${it.name}</div>
                                                </div>
                                                <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="window._lbRemove(${idx})">Remove</button>
                                            </div>
                                        `).join('') || '<p class="text-xs text-slate-400">No items added yet.</p>';
                                    }
                                    window._lbRemove = function(idx) { selected.splice(idx, 1); syncHidden(); };
                                    window._lbAdd = function(idx) {
                                        const it = (window._lbPool || [])[idx];
                                        if (!it) return;
                                        if (!selected.some(s => s.type === it.type && Number(s.id) === Number(it.id))) {
                                            selected.push(it);
                                            syncHidden();
                                        }
                                    };
                                    async function loadCatalog() {
                                        const q = document.getElementById('lbSearchInput').value.trim();
                                        grid.innerHTML = '<div class="col-span-3 text-center text-slate-400 py-4 text-xs">Loading...</div>';
                                        const res = await fetch('index.php?controller=collections&action=searchProducts&q=' + encodeURIComponent(q));
                                        const data = await res.json();
                                        const items = data.products || [];
                                        window._lbPool = items;
                                        grid.innerHTML = items.map((p, i) => `
                                            <div class="p-2 rounded border border-slate-200 bg-white text-xs flex flex-col justify-between gap-1.5">
                                                <div class="flex items-center gap-2">
                                                    ${p.image_url ? `<img src="${p.image_url}" class="w-10 h-10 rounded object-cover flex-shrink-0">` : ''}
                                                    <div class="min-w-0"><div class="font-mono text-[10px] text-slate-500">${p.sku}</div><div class="font-medium clamp-2">${p.name}</div></div>
                                                </div>
                                                <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="window._lbAdd(${i})">+ Add</button>
                                            </div>
                                        `).join('');
                                    }
                                    document.getElementById('btnLbSearch').addEventListener('click', loadCatalog);
                                    syncHidden();
                                    loadCatalog();
                                })();
                                </script>
                            </div>
                        <?php endif; ?>

                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Outfit Styles &amp; Lookbooks</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="shadcn-table">
                                    <thead>
                                        <tr>
                                            <th style="width:6%;">#</th>
                                            <th style="width:10%;">Cover</th>
                                            <th style="width:36%;">Title &amp; Styling Story</th>
                                            <th style="width:14%;">Occasion</th>
                                            <th style="width:10%; text-align:center;">Items</th>
                                            <th style="width:10%;">Status</th>
                                            <th style="width:14%; text-align:right;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($lookbooks)): ?>
                                            <tr><td colspan="7" class="text-center text-slate-400 py-8">No lookbooks created yet. Click <strong>+ New Lookbook</strong> or try the <strong>AI Outfit Sorter</strong>.</td></tr>
                                        <?php else: foreach ($lookbooks as $idx => $lb): ?>
                                            <tr>
                                                <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                <td>
                                                    <?php if (!empty($lb['cover_image'])): ?>
                                                        <img src="<?php echo htmlspecialchars($lb['cover_image']); ?>" class="w-12 h-12 rounded object-cover border border-slate-200" alt="">
                                                    <?php else: ?>
                                                        <div class="w-12 h-12 rounded bg-slate-100 border border-slate-200 flex items-center justify-center text-[10px] text-slate-400">None</div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="font-semibold text-slate-900"><?php echo htmlspecialchars($lb['title']); ?></div>
                                                    <div class="text-xs text-slate-500 clamp-2"><?php echo htmlspecialchars((string)$lb['description']); ?></div>
                                                </td>
                                                <td><span class="shadcn-badge"><?php echo htmlspecialchars($lb['occasion']); ?></span></td>
                                                <td class="text-center font-mono text-xs"><?php echo (int)$lb['items_count']; ?></td>
                                                <td>
                                                    <span class="shadcn-badge">
                                                        <span class="status-dot <?php echo !empty($lb['is_published']) ? 'status-dot-ok' : 'status-dot-muted'; ?>"></span>
                                                        <?php echo !empty($lb['is_published']) ? 'Published' : 'Draft'; ?>
                                                    </span>
                                                </td>
                                                <td style="text-align:right;">
                                                    <div class="inline-flex gap-1">
                                                        <a href="index.php?controller=collections&edit=<?php echo (int)$lb['id']; ?>" class="shadcn-btn shadcn-btn-sm">Edit</a>
                                                        <form method="POST" action="index.php?controller=collections" class="inline" onsubmit="return confirm('Delete lookbook?');">
                                                            <input type="hidden" name="act" value="delete_lookbook">
                                                            <input type="hidden" name="id" value="<?php echo (int)$lb['id']; ?>">
                                                            <button type="submit" class="shadcn-btn shadcn-btn-sm">Delete</button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php elseif ($mode === 'ai_sorter'): ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Gemini AI Lookbook &amp; Outfit Pairing Sorter</span>
                            </div>
                            <div class="shadcn-card-body space-y-4">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div class="md:col-span-2">
                                        <label class="shadcn-label">Curation Theme / Occasion Brief</label>
                                        <input type="text" id="aiSortTheme" class="shadcn-input" value="2026 Bridal, Sangeet &amp; Reception Rental + Purchase Lookbooks">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Filter Keyword (optional)</label>
                                        <input type="text" id="aiSortQuery" class="shadcn-input" placeholder="e.g. lehenga, kundan, gown">
                                    </div>
                                </div>
                                <button type="button" id="btnRunAiSort" class="shadcn-btn shadcn-btn-primary">
                                    <i class="fa-solid fa-wand-magic-sparkles"></i> Generate AI Curated Lookbooks
                                </button>
                                <div id="aiSortResult" class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2"></div>
                            </div>
                        </div>
                        <script>
                        document.getElementById('btnRunAiSort').addEventListener('click', async function() {
                            const btn = this;
                            const out = document.getElementById('aiSortResult');
                            btn.disabled = true;
                            btn.textContent = 'Analyzing catalog with Gemini...';
                            out.innerHTML = '';
                            try {
                                const res = await fetch('index.php?controller=collections&action=runAiSort', {
                                    method: 'POST',
                                    headers: {'Content-Type': 'application/json'},
                                    body: JSON.stringify({
                                        theme: document.getElementById('aiSortTheme').value,
                                        query: document.getElementById('aiSortQuery').value
                                    })
                                });
                                const data = await res.json();
                                if (!data.ok) throw new Error(data.error || 'Failed');
                                window._aiLookbooks = data.lookbooks || [];
                                out.innerHTML = window._aiLookbooks.map((lb, idx) => `
                                    <div class="border border-slate-200 rounded-lg p-4 bg-white flex flex-col justify-between gap-3">
                                        <div>
                                            <span class="shadcn-badge mb-2">${lb.occasion}</span>
                                            <h3 class="font-semibold text-sm text-slate-900">${lb.title}</h3>
                                            <p class="text-xs text-slate-600 mt-1">${lb.description}</p>
                                            <div class="mt-3 space-y-1.5">
                                                ${(lb.items || []).map(it => `<div class="flex items-center gap-2 text-xs"><img src="${it.image_url}" class="w-8 h-8 rounded object-cover"> <span class="truncate">${it.sku} — ${it.name}</span></div>`).join('')}
                                            </div>
                                        </div>
                                        <button type="button" class="shadcn-btn shadcn-btn-primary w-full" onclick="saveAiLb(${idx}, this)">Save as Lookbook</button>
                                    </div>
                                `).join('');
                            } catch (err) {
                                out.innerHTML = `<div class="col-span-3 text-xs text-slate-600">Error: ${err.message}</div>`;
                            } finally {
                                btn.disabled = false;
                                btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i> Generate AI Curated Lookbooks';
                            }
                        });
                        async function saveAiLb(idx, btn) {
                            const lb = (window._aiLookbooks || [])[idx];
                            if (!lb) return;
                            btn.disabled = true; btn.textContent = 'Saving...';
                            const res = await fetch('index.php?controller=collections&action=saveAiLookbook', {
                                method: 'POST',
                                headers: {'Content-Type': 'application/json'},
                                body: JSON.stringify(lb)
                            });
                            const d = await res.json();
                            btn.textContent = d.ok ? 'Saved Lookbook #' + d.id : 'Error';
                        }
                        </script>
                    <?php endif; ?>

                </div>
            </main>
        </div>
    </div>
</body>
</html>
