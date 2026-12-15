<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($pageTitle); ?> - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php $mode = $mode ?? 'cache'; ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight"><?php echo htmlspecialchars($pageTitle); ?></h1>
                            <p class="text-xs text-slate-500 mt-1"><?php echo $mode === 'cache' ? 'Inspect or purge system cache files and warm sitemap.xml.' : 'Manage deliverable Indian states, cities, and courier logistics partners.'; ?></p>
                        </div>
                        <div class="shadcn-tabs mb-0">
                            <a href="index.php?controller=system&action=cache" class="shadcn-tab <?php echo $mode === 'cache' ? 'active' : ''; ?>">Cache Manager</a>
                            <a href="index.php?controller=system&action=masters" class="shadcn-tab <?php echo $mode === 'masters' ? 'active' : ''; ?>">Location &amp; Logistics Masters</a>
                        </div>
                    </div>

                    <?php if (!empty($flash)): ?>
                        <div class="shadcn-card border-slate-300 mb-4"><div class="shadcn-card-body py-3 text-xs flex items-center gap-2"><span class="status-dot status-dot-ok"></span><span><?php echo htmlspecialchars($flash); ?></span></div></div>
                    <?php endif; ?>

                    <?php if ($mode === 'cache'): ?>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
                            <div class="shadcn-stat-card">
                                <div><span class="text-[11px] uppercase text-slate-500 font-medium block">Cached Files</span><span class="text-xl font-semibold font-mono"><?php echo count($cacheFiles ?? []); ?></span></div>
                                <div class="shadcn-icon-box"><i class="fa-solid fa-bolt"></i></div>
                            </div>
                            <div class="shadcn-stat-card">
                                <div><span class="text-[11px] uppercase text-slate-500 font-medium block">Sitemap Status</span><span class="text-sm font-semibold font-mono"><?php echo !empty($sitemapInfo['exists']) ? number_format((int)$sitemapInfo['size']) . ' B' : 'Missing'; ?></span></div>
                                <div class="shadcn-icon-box"><i class="fa-solid fa-sitemap"></i></div>
                            </div>
                            <div class="shadcn-stat-card">
                                <form method="POST" action="index.php?controller=system&action=cache" class="flex gap-2 w-full">
                                    <button type="submit" name="act" value="purge_all" class="shadcn-btn shadcn-btn-primary flex-1">Purge All Caches</button>
                                    <button type="submit" name="act" value="warm_sitemap" class="shadcn-btn flex-1">Warm Sitemap</button>
                                </form>
                            </div>
                        </div>

                        <div class="shadcn-card">
                            <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Cache Directory Entries</span></div>
                            <div class="overflow-x-auto">
                                <table class="shadcn-table">
                                    <thead>
                                        <tr>
                                            <th style="width:6%;">#</th>
                                            <th style="width:20%;">Location</th>
                                            <th style="width:38%;">Filename</th>
                                            <th style="width:12%; text-align:right;">Size</th>
                                            <th style="width:14%;">Modified</th>
                                            <th style="width:10%; text-align:right;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($cacheFiles)): ?>
                                            <tr><td colspan="6" class="text-center text-slate-400 py-8">Cache directories are clean (0 cached files).</td></tr>
                                        <?php else: foreach ($cacheFiles as $idx => $cf): ?>
                                            <tr>
                                                <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                <td><span class="shadcn-badge"><?php echo htmlspecialchars($cf['group']); ?></span></td>
                                                <td class="font-mono text-xs"><?php echo htmlspecialchars($cf['name']); ?></td>
                                                <td class="font-mono text-xs text-right"><?php echo number_format((int)$cf['size']); ?> B</td>
                                                <td class="font-mono text-xs text-slate-500"><?php echo htmlspecialchars($cf['mtime']); ?></td>
                                                <td style="text-align:right;">
                                                    <form method="POST" action="index.php?controller=system&action=cache" class="inline">
                                                        <input type="hidden" name="act" value="purge_single">
                                                        <input type="hidden" name="file_path" value="<?php echo htmlspecialchars($cf['path']); ?>">
                                                        <button type="submit" class="shadcn-btn shadcn-btn-sm">Purge</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php elseif ($mode === 'masters'): ?>
                        <div class="shadcn-tabs">
                            <a href="index.php?controller=system&action=masters&tab=city" class="shadcn-tab <?php echo ($tab ?? '') === 'city' ? 'active' : ''; ?>">Cities</a>
                            <a href="index.php?controller=system&action=masters&tab=state" class="shadcn-tab <?php echo ($tab ?? '') === 'state' ? 'active' : ''; ?>">States</a>
                            <a href="index.php?controller=system&action=masters&tab=logistics" class="shadcn-tab <?php echo ($tab ?? '') === 'logistics' ? 'active' : ''; ?>">Logistics Partners</a>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                            <div class="lg:col-span-4 shadcn-card">
                                <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Add <?php echo ucfirst($tab); ?></span></div>
                                <form method="POST" action="index.php?controller=system&action=masters&tab=<?php echo htmlspecialchars($tab); ?>" class="shadcn-card-body space-y-3">
                                    <input type="hidden" name="act" value="add">
                                    <div>
                                        <label class="shadcn-label">Name *</label>
                                        <input type="text" name="name" required class="shadcn-input">
                                    </div>
                                    <?php if ($tab === 'city'): ?>
                                        <div>
                                            <label class="shadcn-label">State *</label>
                                            <select name="state_id" class="shadcn-select" required>
                                                <option value="">Select State</option>
                                                <?php foreach ($states ?? [] as $st): ?>
                                                    <option value="<?php echo (int)$st['id']; ?>"><?php echo htmlspecialchars($st['name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    <?php elseif ($tab === 'logistics'): ?>
                                        <div>
                                            <label class="shadcn-label">Tracking URL Template</label>
                                            <input type="text" name="tracking_url_template" class="shadcn-input font-mono text-xs" placeholder="https://track.example.com/{AWB}">
                                        </div>
                                        <div>
                                            <label class="shadcn-label">Support Phone</label>
                                            <input type="text" name="support_phone" class="shadcn-input">
                                        </div>
                                    <?php endif; ?>
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary w-full">Save Entry</button>
                                </form>
                            </div>

                            <div class="lg:col-span-8 shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900"><?php echo ucfirst($tab); ?> Records (<?php echo count($rows ?? []); ?>)</span>
                                    <?php if ($tab !== 'logistics'): ?>
                                        <form method="GET" action="index.php" class="flex items-center gap-2">
                                            <input type="hidden" name="controller" value="system">
                                            <input type="hidden" name="action" value="masters">
                                            <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
                                            <input type="text" name="s" value="<?php echo htmlspecialchars($search ?? ''); ?>" placeholder="Search..." class="shadcn-input h-8 text-xs w-48">
                                            <button type="submit" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary">Find</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="shadcn-table">
                                        <thead>
                                            <tr>
                                                <th style="width:6%;">#</th>
                                                <th style="width:36%;">Name</th>
                                                <th style="width:28%;"><?php echo $tab === 'city' ? 'State' : ($tab === 'logistics' ? 'Tracking / Phone' : 'Country'); ?></th>
                                                <th style="width:14%;">Status</th>
                                                <th style="width:16%; text-align:right;">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($rows)): ?>
                                                <tr><td colspan="5" class="text-center text-slate-400 py-8">No records found.</td></tr>
                                            <?php else: foreach ($rows as $idx => $r): ?>
                                                <tr>
                                                    <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                    <td class="font-semibold text-slate-900"><?php echo htmlspecialchars($r['name']); ?></td>
                                                    <td class="text-xs text-slate-600"><?php echo htmlspecialchars((string)($r['state_name'] ?? $r['tracking_url_template'] ?? 'India')); ?></td>
                                                    <td>
                                                        <span class="shadcn-badge">
                                                            <span class="status-dot <?php echo ($r['status'] ?? 'active') === 'active' ? 'status-dot-ok' : 'status-dot-muted'; ?>"></span>
                                                            <?php echo htmlspecialchars(ucfirst($r['status'] ?? 'active')); ?>
                                                        </span>
                                                    </td>
                                                    <td style="text-align:right;">
                                                        <form method="POST" action="index.php?controller=system&action=masters&tab=<?php echo htmlspecialchars($tab); ?>" class="inline">
                                                            <input type="hidden" name="act" value="delete">
                                                            <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                                            <button type="submit" class="shadcn-btn shadcn-btn-sm" onclick="return confirm('Delete this record?');">Delete</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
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
