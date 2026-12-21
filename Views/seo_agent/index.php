<!DOCTYPE html>
<html lang="en">
<head>
    <title>AI SEO Agency Agent - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <style>
        :root {
            --wp-dark: #09090b;
            --wp-border: #e4e4e7;
            --wp-bg: #fafafa;
            --wp-text: #09090b;
            --wp-text-muted: #71717a;
            --font-stack: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        body {
            font-family: var(--font-stack) !important;
            background-color: #f8fafc !important;
            color: #0f172a !important;
            font-size: 13px !important;
            line-height: 1.5 !important;
        }
        .page-container { max-width: 1440px; margin: 0 auto; }
        .shadcn-stat-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px 18px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .shadcn-icon-box {
            width: 34px;
            height: 34px;
            border-radius: 6px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            color: #475569;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            flex-shrink: 0;
        }
        .shadcn-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            margin-bottom: 18px;
            overflow: hidden;
        }
        .shadcn-card-header {
            padding: 14px 18px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            flex-wrap: wrap;
            gap: 10px;
        }
        .shadcn-card-body { padding: 18px; }
        .shadcn-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 0 12px;
            height: 34px;
            font-size: 12.5px;
            font-weight: 500;
            cursor: pointer;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            transition: all 0.12s ease;
            text-decoration: none;
            white-space: nowrap;
        }
        .shadcn-btn:hover { background: #f8fafc; border-color: #cbd5e1; color: #0f172a; }
        .shadcn-btn:disabled { opacity: 0.55; cursor: not-allowed; }
        .shadcn-btn-sm { height: 28px; padding: 0 10px; font-size: 11.5px; border-radius: 5px; }
        .shadcn-btn-primary {
            background: #0f172a !important;
            border-color: #0f172a !important;
            color: #ffffff !important;
        }
        .shadcn-btn-primary:hover { background: #1e293b !important; border-color: #1e293b !important; }
        .shadcn-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 8px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 500;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }
        .status-dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; background: #64748b; }
        .status-dot-ok { background: #10b981; }
        .status-dot-warn { background: #f59e0b; }
        .shadcn-input, .shadcn-select, .shadcn-textarea {
            width: 100%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 7px 11px;
            font-size: 12.5px;
            color: #0f172a;
            outline: none;
            transition: border-color 0.12s ease;
        }
        .shadcn-input:focus, .shadcn-select:focus, .shadcn-textarea:focus { border-color: #0f172a; }
        .shadcn-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            padding: 4px;
            border-radius: 8px;
            margin-bottom: 18px;
        }
        .shadcn-tab-btn {
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            color: #64748b;
            background: transparent;
            border: none;
            cursor: pointer;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.12s ease;
        }
        .shadcn-tab-btn:hover { color: #0f172a; }
        .shadcn-tab-btn.active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }
        .shadcn-table { width: 100% !important; border-collapse: collapse !important; table-layout: fixed !important; }
        .shadcn-table th {
            background: #f8fafc !important;
            padding: 9px 10px !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.04em !important;
            color: #64748b !important;
            border-bottom: 1px solid #e2e8f0 !important;
            text-align: left !important;
            white-space: normal !important;
            word-break: break-word !important;
            vertical-align: middle !important;
        }
        .shadcn-table td {
            padding: 10px !important;
            vertical-align: top !important;
            border-bottom: 1px solid #f1f5f9 !important;
            font-size: 12.5px !important;
            color: #0f172a !important;
            white-space: normal !important;
            overflow-wrap: anywhere !important;
            word-break: break-word !important;
        }
        .shadcn-table th[style*="text-align:right"],
        .shadcn-table td[style*="text-align:right"] {
            text-align: right !important;
        }
        .shadcn-table tbody tr:hover td { background: #f8fafc; }
        .clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .guide-banner {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 16px;
            font-size: 12.5px;
            color: #334155;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .code-box {
            background: #0f172a;
            color: #e2e8f0;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12px;
            padding: 14px;
            border-radius: 6px;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-word;
            max-height: 380px;
        }
    </style>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php
            $pageTitle = 'AI SEO Agency Agent';
            include __DIR__ . '/../partials/topbar.php';
            ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <!-- Page Header -->
                    <div class="flex items-center justify-between gap-4 mb-5 flex-wrap sm:flex-nowrap">
                        <div class="flex items-center gap-2.5 flex-wrap min-w-0">
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight">AI SEO Agency Agent</h1>
                            <span class="shadcn-badge">
                                <span class="status-dot <?php echo $geminiConfigured ? 'status-dot-ok' : 'status-dot-warn'; ?>"></span>
                                <?php echo $geminiConfigured ? 'Gemini 3.1 Pro + 3.5 Flash Active' : 'Gemini API Key Missing'; ?>
                            </span>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 flex-nowrap whitespace-nowrap">
                            <a href="seo_agency_checklist.md" target="_blank" class="shadcn-btn">
                                <i class="fa-solid fa-file-lines text-slate-400 text-xs"></i>
                                <span>Checklist Doc</span>
                            </a>
                            <button type="button" id="btnGenActionPlan" class="shadcn-btn shadcn-btn-primary">
                                <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                                <span>Ask Gemini: Weekly Plan</span>
                            </button>
                        </div>
                    </div>

                    <?php if (empty($health['db_connected'])): ?>
                        <div class="shadcn-card border-slate-300 bg-white mb-5">
                            <div class="shadcn-card-body text-xs text-slate-700 flex items-center gap-2">
                                <i class="fa-solid fa-triangle-exclamation text-slate-500"></i>
                                <span>Storefront database (`u464193275_srishrinjewels`) is currently unreachable. Start MySQL or open on production to load live catalog metrics.</span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- 4 Clickable KPI Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 mb-5">
                        <div class="shadcn-stat-card cursor-pointer hover:border-slate-400 transition kpi-nav-card" role="button" tabindex="0" data-tab="products" data-filter="optimized" title="Open Optimized Products">
                            <div>
                                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider block">Catalog SEO Health</span>
                                <div class="flex items-baseline gap-2 mt-1">
                                    <span class="text-xl font-semibold text-slate-900 font-mono"><?php echo (int)$health['health_score']; ?>%</span>
                                    <span class="text-xs text-slate-500"><?php echo number_format($health['optimized_products'] ?? 0); ?> / <?php echo number_format($health['total_products']); ?> ready</span>
                                </div>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-heart-pulse"></i></div>
                        </div>

                        <div class="shadcn-stat-card cursor-pointer hover:border-slate-400 transition kpi-nav-card" role="button" tabindex="0" data-tab="products" data-filter="needs_seo" title="Open Products Needing Optimization">
                            <div>
                                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider block">Needs Optimization</span>
                                <div class="flex items-baseline gap-2 mt-1">
                                    <span class="text-xl font-semibold text-slate-900 font-mono"><?php echo number_format((int)$health['missing_meta_title'] + (int)$health['missing_keywords'] + (int)$health['weak_names']); ?></span>
                                    <span class="text-xs text-slate-500"><?php echo number_format($health['missing_keywords']); ?> kw · <?php echo number_format($health['missing_images']); ?> imgs</span>
                                </div>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-tags"></i></div>
                        </div>

                        <div class="shadcn-stat-card cursor-pointer hover:border-slate-400 transition kpi-nav-card" role="button" tabindex="0" data-tab="keywords" title="Open Keywords & Categories">
                            <div>
                                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider block">Tracked Keywords</span>
                                <div class="flex items-baseline gap-2 mt-1">
                                    <span class="text-xl font-semibold text-slate-900 font-mono"><?php echo number_format($health['saved_keywords_count']); ?></span>
                                    <span class="text-xs text-slate-500"><?php echo number_format($health['seo_meta_pages']); ?> meta entries</span>
                                </div>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-key"></i></div>
                        </div>

                        <div class="shadcn-stat-card cursor-pointer hover:border-slate-400 transition kpi-nav-card" role="button" tabindex="0" data-tab="blogs" title="Open AI Blog Writer & Logs">
                            <div>
                                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider block">SEO Blogs &amp; Logs</span>
                                <div class="flex items-baseline gap-2 mt-1">
                                    <span class="text-xl font-semibold text-slate-900 font-mono"><?php echo number_format($health['published_blogs_count']); ?></span>
                                    <span class="text-xs text-slate-500 underline kpi-logs-link" data-tab="logs"><?php echo count($logs); ?> recent AI logs</span>
                                </div>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-newspaper"></i></div>
                        </div>
                    </div>

                    <!-- Navigation Tabs -->
                    <div class="shadcn-tabs" role="tablist">
                        <button class="shadcn-tab-btn active" data-tab="overview"><i class="fa-solid fa-compass"></i> Next Steps &amp; Checklist</button>
                        <button class="shadcn-tab-btn" data-tab="products"><i class="fa-solid fa-boxes-stacked"></i> Product SEO Autopilot</button>
                        <button class="shadcn-tab-btn" data-tab="keywords"><i class="fa-solid fa-magnifying-glass-chart"></i> Keywords &amp; Categories</button>
                        <button class="shadcn-tab-btn" data-tab="technical"><i class="fa-solid fa-gauge-high"></i> Website Audit &amp; Sitemap</button>
                        <button class="shadcn-tab-btn" data-tab="schema"><i class="fa-solid fa-code"></i> Schema &amp; Google Maps</button>
                        <button class="shadcn-tab-btn" data-tab="blogs"><i class="fa-solid fa-pen-nib"></i> AI Blog Writer</button>
                        <button class="shadcn-tab-btn" data-tab="director"><i class="fa-solid fa-comments"></i> Ask SEO Director</button>
                        <button class="shadcn-tab-btn" data-tab="autopilot"><i class="fa-solid fa-robot"></i> 24/7 Autopilot</button>
                        <button class="shadcn-tab-btn" data-tab="logs"><i class="fa-solid fa-clock-rotate-left"></i> Logs &amp; Fallbacks</button>
                    </div>

                    <!-- ==================== TAB 1: OVERVIEW & NEXT STEPS ==================== -->
                    <div id="tab-overview" class="tab-panel active">
                        <!-- What To Do Next Recommendations -->
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <div>
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">What To Do Next (Recommended Priority Order)</h2>
                                    <span class="text-xs text-slate-500">Follow these steps in order to improve Google rankings for both Rent &amp; Buy searches.</span>
                                </div>
                                <span class="shadcn-badge">Auto-Calculated from Live Catalog</span>
                            </div>
                            <div class="shadcn-card-body grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                                <?php foreach ($recommendations as $rec): ?>
                                    <div class="p-4 rounded-lg border border-slate-200 bg-slate-50/70 flex flex-col justify-between gap-3">
                                        <div>
                                            <span class="shadcn-badge mb-2"><?php echo htmlspecialchars($rec['priority']); ?></span>
                                            <div class="font-semibold text-slate-900 text-[13px] leading-snug"><?php echo htmlspecialchars($rec['title']); ?></div>
                                            <p class="text-xs text-slate-600 mt-1.5 leading-relaxed"><?php echo htmlspecialchars($rec['why']); ?></p>
                                        </div>
                                        <div>
                                            <button type="button" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary rec-jump-btn"
                                                data-tab="<?php echo htmlspecialchars($rec['tab']); ?>"
                                                data-filter="<?php echo htmlspecialchars($rec['filter']); ?>">
                                                <span><?php echo htmlspecialchars($rec['cta']); ?></span>
                                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div id="aiActionPlanBox" class="shadcn-card hidden">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Gemini Pro Executive Action Plan</span>
                                <span id="planMetaBadge" class="shadcn-badge"></span>
                            </div>
                            <div class="shadcn-card-body space-y-4" id="aiActionPlanContent"></div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                            <!-- Agency Checklist -->
                            <div class="lg:col-span-2 shadcn-card">
                                <div class="shadcn-card-header">
                                    <div>
                                        <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">8-Phase SEO Agency Checklist</h2>
                                        <span class="text-xs text-slate-500">Mark items Done as you complete them. Click "Open Tool" to run the task here.</span>
                                    </div>
                                    <span class="shadcn-badge" id="checklistProgressBadge">
                                        <?php
                                        $doneCnt = count(array_filter($tasks, fn($t) => ($t['status'] ?? '') === 'done'));
                                        echo $doneCnt . ' / ' . count($tasks) . ' Done';
                                        ?>
                                    </span>
                                </div>
                                <div class="max-h-[520px] overflow-y-auto">
                                    <table class="shadcn-table">
                                        <thead>
                                            <tr>
                                                <th style="width:42px;">#</th>
                                                <th style="width:120px;">Status</th>
                                                <th>Task &amp; Plain-English Meaning</th>
                                                <th style="width:76px;">Priority</th>
                                                <th style="width:94px; text-align:right;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($tasks as $tIdx => $t): ?>
                                                <tr>
                                                    <td class="text-xs font-mono text-slate-500"><?php echo $tIdx + 1; ?></td>
                                                    <td>
                                                        <select class="shadcn-select text-xs py-1 px-2 task-status-select" data-id="<?php echo (int)$t['id']; ?>">
                                                            <option value="pending" <?php echo $t['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                            <option value="in_progress" <?php echo $t['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                                            <option value="done" <?php echo $t['status'] === 'done' ? 'selected' : ''; ?>>Done</option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <div class="text-[11px] font-medium text-slate-500"><?php echo htmlspecialchars($t['phase']); ?></div>
                                                        <div class="font-medium text-slate-900"><?php echo htmlspecialchars($t['title']); ?></div>
                                                        <div class="text-xs text-slate-500 mt-0.5 clamp-2" title="<?php echo htmlspecialchars($t['description'] ?? ''); ?>"><?php echo htmlspecialchars($t['description'] ?? ''); ?></div>
                                                    </td>
                                                    <td>
                                                        <span class="shadcn-badge uppercase text-[10px]"><?php echo htmlspecialchars($t['priority']); ?></span>
                                                    </td>
                                                    <td style="text-align:right;">
                                                        <button type="button" class="shadcn-btn shadcn-btn-sm jump-tab-btn" data-tab="<?php echo htmlspecialchars($t['action_tab'] ?: 'overview'); ?>">
                                                            Open Tool
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Catalog Breakdown -->
                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Where Your Website Stands</h2>
                                </div>
                                <div class="shadcn-card-body space-y-2.5 text-xs">
                                    <div class="flex justify-between py-1.5 border-b border-slate-100">
                                        <span class="text-slate-600">Jewellery / Garments SKUs</span>
                                        <span class="font-mono font-semibold"><?php echo number_format($health['jewellery_count']); ?> / <?php echo number_format($health['garments_count']); ?></span>
                                    </div>
                                    <div class="flex justify-between py-1.5 border-b border-slate-100">
                                        <span class="text-slate-600">Fully SEO-Ready Products</span>
                                        <span class="font-mono font-semibold"><?php echo number_format($health['optimized_products'] ?? 0); ?></span>
                                    </div>
                                    <div class="flex justify-between py-1.5 border-b border-slate-100">
                                        <span class="text-slate-600">Weak / Placeholder Names</span>
                                        <span class="font-mono font-semibold"><?php echo number_format($health['weak_names']); ?></span>
                                    </div>
                                    <div class="flex justify-between py-1.5 border-b border-slate-100">
                                        <span class="text-slate-600">Missing Meta Titles</span>
                                        <span class="font-mono font-semibold"><?php echo number_format($health['missing_meta_title']); ?></span>
                                    </div>
                                    <div class="flex justify-between py-1.5 border-b border-slate-100">
                                        <span class="text-slate-600">Missing Meta Descriptions</span>
                                        <span class="font-mono font-semibold"><?php echo number_format($health['missing_meta_desc']); ?></span>
                                    </div>
                                    <div class="flex justify-between py-1.5 border-b border-slate-100">
                                        <span class="text-slate-600">Missing SEO Keywords</span>
                                        <span class="font-mono font-semibold"><?php echo number_format($health['missing_keywords']); ?></span>
                                    </div>
                                    <div class="flex justify-between py-1.5 border-b border-slate-100">
                                        <span class="text-slate-600">Thin Descriptions (&lt;40 chars)</span>
                                        <span class="font-mono font-semibold"><?php echo number_format($health['weak_descriptions']); ?></span>
                                    </div>
                                    <div class="flex justify-between py-1.5">
                                        <span class="text-slate-600">Missing Product Images</span>
                                        <span class="font-mono font-semibold"><?php echo number_format($health['missing_images']); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== TAB 2: PRODUCT SEO AUTOPILOT ==================== -->
                    <div id="tab-products" class="tab-panel">
                        <div class="guide-banner">
                            <div class="shadcn-icon-box"><i class="fa-solid fa-circle-info"></i></div>
                            <div>
                                <div class="font-semibold text-slate-900">How Product Auto-SEO Works</div>
                                <div class="text-slate-600 mt-0.5">Filter products (start with <strong>Needs SEO</strong> or <strong>Missing / Thin Descriptions</strong>). Click <strong>Batch 5 / 50 / 200 / Run All</strong> — 2 parallel fast Gemini workers run <strong>without locking other admin tabs</strong> and update every row live right inside the table (<strong>Processing</strong> -> <strong>Done</strong>).</div>
                            </div>
                        </div>

                        <?php if (!empty($productQueryError)): ?>
                            <div class="p-3 mb-4 rounded border border-slate-300 bg-white text-xs text-slate-700">
                                Query notice: <?php echo htmlspecialchars($productQueryError); ?>
                            </div>
                        <?php endif; ?>

                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <select id="prodFilter" class="shadcn-select" style="width:210px;">
                                        <option value="needs_seo">Needs SEO (All Gaps)</option>
                                        <option value="weak_names">Weak / Placeholder Names</option>
                                        <option value="missing_desc">Missing / Thin Descriptions</option>
                                        <option value="missing_meta">Missing Meta Tags</option>
                                        <option value="missing_keywords">Missing Keywords (<?php echo (int)$health['missing_keywords']; ?>)</option>
                                        <option value="missing_images">Missing Images (<?php echo (int)$health['missing_images']; ?>)</option>
                                        <option value="optimized">Already Optimized</option>
                                        <option value="all">All Products</option>
                                    </select>
                                    <select id="prodType" class="shadcn-select" style="width:140px;">
                                        <option value="all">All Types</option>
                                        <option value="jewellery">Jewellery</option>
                                        <option value="garments">Garments</option>
                                    </select>
                                    <input type="text" id="prodSearch" class="shadcn-input" style="width:200px;" placeholder="Search SKU or name...">
                                    <button type="button" id="btnLoadProducts" class="shadcn-btn">Filter</button>
                                </div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <button type="button" class="shadcn-btn btn-batch-runner" data-target="10">
                                        <i class="fa-solid fa-bolt text-xs"></i>
                                        <span>Gemini Batch 10</span>
                                    </button>
                                    <button type="button" class="shadcn-btn btn-batch-runner" data-target="50">
                                        <span>Batch 50</span>
                                    </button>
                                    <button type="button" class="shadcn-btn btn-batch-runner" data-target="200">
                                        <span>Batch 200</span>
                                    </button>
                                    <button type="button" class="shadcn-btn shadcn-btn-primary btn-batch-runner" data-target="all">
                                        <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                                        <span>Run All Remaining</span>
                                    </button>
                                    <button type="button" id="btnStopBatch" class="shadcn-btn hidden">
                                        <i class="fa-solid fa-stop text-xs"></i>
                                        <span>Stop</span>
                                    </button>
                                </div>
                            </div>

                            <div id="bulkProgressWrap" class="hidden px-4 py-3 bg-slate-50 border-b border-slate-200">
                                <div class="flex items-center justify-between text-xs text-slate-700 mb-1.5">
                                    <span id="bulkProgressText" class="font-medium">Preparing Gemini batch...</span>
                                    <span id="bulkProgressPct" class="font-mono text-slate-600">0%</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                    <div id="bulkProgressBar" class="h-full bg-slate-900 transition-all duration-300" style="width: 0%;"></div>
                                </div>
                            </div>

                            <div id="bulkSeoLog" class="hidden px-4 py-3 bg-slate-900 text-slate-100 font-mono text-xs max-h-48 overflow-y-auto"></div>

                            <div>
                                <table class="shadcn-table">
                                    <thead>
                                        <tr>
                                            <th style="width:4%;">#</th>
                                            <th style="width:12%;">SKU &amp; Type</th>
                                            <th style="width:21%;">Current Name</th>
                                            <th style="width:16%;">Meta Title</th>
                                            <th style="width:17%;">Meta Description</th>
                                            <th style="width:8%;">Rent / Sale</th>
                                            <th style="width:10%;">Status</th>
                                            <th style="width:12%; text-align:right;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="prodTableBody">
                                        <?php if (empty($products)): ?>
                                            <tr><td colspan="8" class="text-center text-slate-500 py-8">No products matched this filter. Switch filter to "Needs SEO (All Gaps)" or "All Products" and click Filter.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($products as $pIdx => $p): ?>
                                                <?php $hasRowKw = !empty(trim((string)($p['meta_keywords'] ?? ''))) || !empty(trim((string)($p['ss_seo_keywords'] ?? ''))); ?>
                                                <?php $isRowOpt = !empty(trim((string)($p['meta_title'] ?? ''))) && !empty(trim((string)($p['meta_description'] ?? ''))) && $hasRowKw && mb_strlen(trim(strip_tags((string)($p['description'] ?? '')))) >= 40; ?>
                                                <tr data-id="<?php echo (int)$p['id']; ?>" data-type="<?php echo htmlspecialchars($p['type']); ?>" data-code="<?php echo htmlspecialchars($p['code']); ?>" data-status="<?php echo $isRowOpt ? 'done' : 'pending'; ?>">
                                                    <td class="text-xs font-mono text-slate-500"><?php echo $pIdx + 1; ?></td>
                                                    <td>
                                                        <div class="font-mono font-semibold text-slate-900 truncate" title="<?php echo htmlspecialchars($p['code']); ?>"><?php echo htmlspecialchars($p['code']); ?></div>
                                                        <span class="shadcn-badge mt-1"><?php echo htmlspecialchars($p['type']); ?> #<?php echo (int)$p['id']; ?></span>
                                                    </td>
                                                    <td>
                                                        <div class="font-medium text-slate-900 clamp-2 cell-name" title="<?php echo htmlspecialchars($p['name'] ?: '(empty)'); ?>"><?php echo htmlspecialchars($p['name'] ?: '(empty)'); ?></div>
                                                        <div class="text-[11px] text-slate-500 truncate mt-0.5"><?php echo htmlspecialchars($p['category_name']); ?></div>
                                                    </td>
                                                    <td class="text-xs text-slate-600"><div class="clamp-2 cell-meta-title" title="<?php echo htmlspecialchars($p['meta_title'] ?: ''); ?>"><?php echo htmlspecialchars($p['meta_title'] ?: '— missing —'); ?></div></td>
                                                    <td class="text-xs text-slate-600"><div class="clamp-2 cell-meta-desc" title="<?php echo htmlspecialchars($p['meta_description'] ?: ''); ?>"><?php echo htmlspecialchars($p['meta_description'] ?: '— missing —'); ?></div></td>
                                                    <td class="text-xs font-mono">
                                                        <div>₹<?php echo htmlspecialchars((string)$p['rent_price']); ?></div>
                                                        <div class="text-slate-500">₹<?php echo htmlspecialchars((string)$p['sales_price']); ?></div>
                                                    </td>
                                                    <td class="cell-status whitespace-nowrap">
                                                        <?php if ($isRowOpt): ?>
                                                            <span class="shadcn-badge"><span class="status-dot status-dot-ok"></span>Done</span>
                                                        <?php else: ?>
                                                            <span class="shadcn-badge text-slate-500"><span class="status-dot status-dot-muted"></span>Pending</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td style="text-align:right;">
                                                        <div class="flex flex-wrap justify-end gap-1">
                                                            <button type="button" class="shadcn-btn shadcn-btn-sm btn-preview-seo" data-id="<?php echo (int)$p['id']; ?>" data-type="<?php echo htmlspecialchars($p['type']); ?>">Preview</button>
                                                            <button type="button" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary btn-autosave-seo" data-id="<?php echo (int)$p['id']; ?>" data-type="<?php echo htmlspecialchars($p['type']); ?>">Auto-Fix</button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Preview & Edit Card -->
                        <div id="productSeoEditorCard" class="shadcn-card hidden">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-semibold text-slate-900 uppercase tracking-wider" id="editorModalTitle">AI Product SEO Preview</span>
                                <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="document.getElementById('productSeoEditorCard').classList.add('hidden')">Close</button>
                            </div>
                            <div class="shadcn-card-body grid grid-cols-1 md:grid-cols-2 gap-4">
                                <input type="hidden" id="editProdId">
                                <input type="hidden" id="editProdType">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Suggested Product Name (shown on website &amp; Google)</label>
                                    <input type="text" id="editSuggestedName" class="shadcn-input">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Focus Keyword</label>
                                    <input type="text" id="editFocusKw" class="shadcn-input">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Meta Title (&le; 60 chars)</label>
                                    <input type="text" id="editMetaTitle" class="shadcn-input">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Short Description</label>
                                    <input type="text" id="editShortDesc" class="shadcn-input">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Meta Description (135–155 chars)</label>
                                    <textarea id="editMetaDesc" rows="2" class="shadcn-textarea"></textarea>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Meta &amp; Search Keywords</label>
                                    <input type="text" id="editMetaKeywords" class="shadcn-input">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Full Product Description</label>
                                    <textarea id="editProdDesc" rows="4" class="shadcn-textarea"></textarea>
                                </div>
                                <div class="md:col-span-2 flex items-center justify-between pt-2">
                                    <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                                        <input type="checkbox" id="editForceName" checked>
                                        <span>Update product name on website too</span>
                                    </label>
                                    <button type="button" id="btnSaveEditedSeo" class="shadcn-btn shadcn-btn-primary">Save SEO to Website DB</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== TAB 3: KEYWORDS & CATEGORIES ==================== -->
                    <div id="tab-keywords" class="tab-panel">
                        <div class="guide-banner">
                            <div class="shadcn-icon-box"><i class="fa-solid fa-key"></i></div>
                            <div>
                                <div class="font-semibold text-slate-900">Why Separate Rental &amp; Buy Keywords?</div>
                                <div class="text-slate-600 mt-0.5">Rental shoppers search locally (e.g., <em>"bridal lehenga on rent in Mumbai"</em>), while buyers search across India (e.g., <em>"buy kundan necklace set online"</em>). Gemini researches both and saves them directly to `seokeywords` and `seo_meta` (automatically read by the live storefront).</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Keyword Researcher (Product / Category / Multi-Language)</h2>
                                </div>
                                <div class="shadcn-card-body space-y-3">
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Research By</label>
                                            <select id="kwScope" class="shadcn-select">
                                                <option value="category">Category-wise</option>
                                                <option value="product">Product-wise (SKU)</option>
                                                <option value="custom">Custom Topic</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Intent</label>
                                            <select id="kwIntent" class="shadcn-select">
                                                <option value="both">Rent &amp; Buy</option>
                                                <option value="rent">Rent Only</option>
                                                <option value="sell">Buy Only</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Search Languages</label>
                                            <select id="kwLang" class="shadcn-select">
                                                <option value="en_hinglish">English + Hinglish</option>
                                                <option value="all_indian">All Indian (EN+HI+MR+GU)</option>
                                                <option value="en_hindi">English + Hindi</option>
                                                <option value="en_marathi">English + Marathi</option>
                                                <option value="en_gujarati">English + Gujarati</option>
                                                <option value="en_only">English Only</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Category-wise selector -->
                                    <div id="kwScopeCategoryWrap">
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Select Category</label>
                                        <select id="kwCategorySel" class="shadcn-select">
                                            <?php foreach ($categories as $c): ?>
                                                <option value="<?php echo htmlspecialchars($c['name']); ?>" <?php echo stripos($c['name'], 'Lehenga') !== false ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($c['name'] . ' (' . ($c['parent_type'] === 'outfit' ? 'Outfit' : 'Jewellery') . ')'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <!-- Product-wise selector -->
                                    <div id="kwScopeProductWrap" class="hidden space-y-2">
                                        <label class="block text-xs font-medium text-slate-700">Find Product (by SKU or Name)</label>
                                        <div class="flex gap-2">
                                            <input type="text" id="kwProdSearch" class="shadcn-input" placeholder="e.g. FM5476, Kundan, Bangles...">
                                            <button type="button" id="btnKwFindProduct" class="shadcn-btn">Find</button>
                                        </div>
                                        <select id="kwProdSelect" class="shadcn-select">
                                            <?php foreach (array_slice($products, 0, 30) as $p): ?>
                                                <option value="<?php echo htmlspecialchars($p['type'] . '#' . (int)$p['id']); ?>">
                                                    <?php echo htmlspecialchars('[' . ($p['code'] ?: '#' . $p['id']) . '] ' . mb_substr($p['name'], 0, 65) . ' (' . $p['type'] . ')'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                                            <input type="checkbox" id="kwSaveToProduct" checked>
                                            <span>Save generated keywords directly to this Product (`meta_keywords` + `seo_meta`)</span>
                                        </label>
                                    </div>

                                    <!-- Custom topic input -->
                                    <div id="kwScopeCustomWrap" class="hidden">
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Custom Topic / Occasion</label>
                                        <input type="text" id="kwTopic" class="shadcn-input" value="Bridal Lehenga &amp; Kundan Jewellery">
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <input type="text" id="kwCity" class="shadcn-input" style="max-width:170px;" value="Mumbai" placeholder="City">
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                                            <input type="checkbox" id="kwSaveDb" checked>
                                            <span>Save to `seokeywords`</span>
                                        </label>
                                        <button type="button" id="btnGenKeywords" class="shadcn-btn shadcn-btn-primary">Research Keywords</button>
                                    </div>
                                    <div id="kwResultBox" class="space-y-3 pt-2 text-xs"></div>
                                </div>
                            </div>

                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Category &amp; Page SEO (`seo_meta`)</h2>
                                </div>
                                <div class="shadcn-card-body space-y-3">
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Canonical Route (Category / Page)</label>
                                            <select id="catSeoSelect" class="shadcn-select">
                                                <?php
                                                $groupedRoutes = [];
                                                foreach (($canonicalRoutes ?? []) as $cr) {
                                                    $groupedRoutes[$cr['group']][] = $cr;
                                                }
                                                foreach ($groupedRoutes as $grpName => $grpItems):
                                                ?>
                                                    <optgroup label="<?php echo htmlspecialchars($grpName); ?>">
                                                        <?php foreach ($grpItems as $cr): ?>
                                                            <option value="<?php echo htmlspecialchars($cr['slug']); ?>"
                                                                data-label="<?php echo htmlspecialchars($cr['label']); ?>"
                                                                data-page-type="<?php echo htmlspecialchars($cr['page_type']); ?>"
                                                                data-type="<?php echo htmlspecialchars($cr['type']); ?>"
                                                                <?php echo $cr['slug'] === '/bridal/lehenga-choli' ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($cr['label'] . ' (' . $cr['slug'] . ') ' . ($cr['is_saved'] ? '✓' : '')); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                <?php endforeach; ?>
                                                <option value="__custom__" data-label="" data-page-type="page" data-type="page">Custom Landing Page / Keyword...</option>
                                            </select>
                                            <input type="text" id="catSeoCustomInput" class="shadcn-input hidden mt-2" placeholder="e.g. Bridal Lehenga on Rent in Vile Parle Mumbai">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Type</label>
                                            <select id="catSeoType" class="shadcn-select">
                                                <option value="outfit">Outfit / Garment</option>
                                                <option value="jewellery">Jewellery</option>
                                                <option value="both">Both (Rent &amp; Buy)</option>
                                                <option value="page">Storefront Page</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Target City</label>
                                            <input type="text" id="catSeoCity" class="shadcn-input" value="Mumbai">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Search Languages</label>
                                            <select id="catSeoLang" class="shadcn-select">
                                                <option value="en_hinglish">English + Hinglish</option>
                                                <option value="all_indian">All Indian (EN+HI+MR+GU)</option>
                                                <option value="en_hindi">English + Hindi</option>
                                                <option value="en_marathi">English + Marathi</option>
                                                <option value="en_gujarati">English + Gujarati</option>
                                                <option value="en_only">English Only</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                                            <input type="checkbox" id="catSaveMeta" checked>
                                            <span>Save to `seo_meta`</span>
                                        </label>
                                        <button type="button" id="btnGenCatSeo" class="shadcn-btn shadcn-btn-primary">Generate &amp; Save</button>
                                    </div>
                                    <div id="catSeoResultBox" class="space-y-3 pt-2 text-xs"></div>
                                </div>
                            </div>
                        </div>

                        <?php
                        $catSavedCount = count(array_filter($canonicalRoutes ?? [], fn($r) => !empty($r['is_saved'])));
                        $catTotalCount = count($canonicalRoutes ?? []);
                        ?>
                        <!-- Batch All Canonical Categories & Core Pages SEO Runner -->
                        <div class="shadcn-card">
                            <div class="shadcn-card-header flex-wrap gap-3">
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">All Canonical Categories &amp; Core Pages SEO</h2>
                                    <span class="shadcn-badge" id="catCoverageBadge"><?php echo $catSavedCount . ' / ' . $catTotalCount; ?> Saved</span>
                                </div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <select id="catRouteFilter" class="shadcn-select" style="width:185px;">
                                        <option value="pending">Pending Only (<?php echo max(0, $catTotalCount - $catSavedCount); ?>)</option>
                                        <option value="all">All Canonical Routes (<?php echo $catTotalCount; ?>)</option>
                                        <option value="done">Already Saved (<?php echo $catSavedCount; ?>)</option>
                                    </select>
                                    <button type="button" class="shadcn-btn btn-cat-batch" data-target="5">
                                        <i class="fa-solid fa-bolt text-xs"></i> Batch 5
                                    </button>
                                    <button type="button" class="shadcn-btn btn-cat-batch" data-target="15">Batch 15</button>
                                    <button type="button" class="shadcn-btn shadcn-btn-primary btn-cat-batch" data-target="all">
                                        <i class="fa-solid fa-wand-magic-sparkles text-xs"></i> Run All Remaining
                                    </button>
                                    <button type="button" id="btnStopCatBatch" class="shadcn-btn hidden">Stop</button>
                                </div>
                            </div>

                            <div id="catBatchProgressWrap" class="hidden px-4 py-3 bg-slate-50 border-b border-slate-200">
                                <div class="flex items-center justify-between text-xs text-slate-700 mb-1.5">
                                    <span id="catBatchProgressText" class="font-medium">Preparing category SEO batch...</span>
                                    <span id="catBatchProgressPct" class="font-mono text-slate-600">0%</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                    <div id="catBatchProgressBar" class="h-full bg-slate-900 transition-all duration-300" style="width: 0%;"></div>
                                </div>
                            </div>

                            <div id="catBatchLog" class="hidden px-4 py-3 bg-slate-900 text-slate-100 font-mono text-xs max-h-44 overflow-y-auto"></div>

                            <div class="overflow-x-auto max-h-[520px] overflow-y-auto">
                                <table class="shadcn-table" style="table-layout:fixed; width:100%;">
                                    <thead>
                                        <tr>
                                            <th style="width:40px;">#</th>
                                            <th style="width:210px;">Canonical Route</th>
                                            <th style="width:170px;">H1 &amp; Group</th>
                                            <th style="width:210px;">Meta Title</th>
                                            <th>Meta Description &amp; Keywords</th>
                                            <th style="width:100px;">Status</th>
                                            <th style="width:92px; text-align:right;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="catRouteTableBody">
                                        <?php foreach (($canonicalRoutes ?? []) as $crIdx => $cr): ?>
                                            <?php $crStatus = !empty($cr['is_saved']) ? 'done' : 'pending'; ?>
                                            <tr class="cat-route-row <?php echo $crStatus === 'done' && ($catTotalCount - $catSavedCount) > 0 ? 'hidden' : ''; ?>"
                                                data-slug="<?php echo htmlspecialchars($cr['slug']); ?>"
                                                data-page-type="<?php echo htmlspecialchars($cr['page_type']); ?>"
                                                data-type="<?php echo htmlspecialchars($cr['type']); ?>"
                                                data-label="<?php echo htmlspecialchars($cr['label']); ?>"
                                                data-status="<?php echo $crStatus; ?>">
                                                <td class="text-xs font-mono text-slate-500"><?php echo $crIdx + 1; ?></td>
                                                <td>
                                                    <div class="font-medium text-slate-900 truncate" title="<?php echo htmlspecialchars($cr['label']); ?>"><?php echo htmlspecialchars($cr['label']); ?></div>
                                                    <code class="text-[11px] text-slate-500 break-all"><?php echo htmlspecialchars($cr['slug']); ?></code>
                                                </td>
                                                <td>
                                                    <span class="shadcn-badge mb-1"><?php echo htmlspecialchars($cr['group']); ?></span>
                                                    <div class="text-xs text-slate-700 clamp-2 cell-cat-h1"><?php echo htmlspecialchars($cr['h1'] ?: '—'); ?></div>
                                                </td>
                                                <td class="text-xs text-slate-700">
                                                    <div class="clamp-2 cell-cat-title"><?php echo htmlspecialchars($cr['meta_title'] ?: '— missing —'); ?></div>
                                                </td>
                                                <td class="text-xs text-slate-600">
                                                    <div class="clamp-2 cell-cat-desc"><?php echo htmlspecialchars($cr['meta_description'] ?: '— missing —'); ?></div>
                                                </td>
                                                <td class="cell-cat-status whitespace-nowrap">
                                                    <?php if ($crStatus === 'done'): ?>
                                                        <span class="shadcn-badge"><span class="status-dot status-dot-ok"></span>Done</span>
                                                    <?php else: ?>
                                                        <span class="shadcn-badge text-slate-500"><span class="status-dot status-dot-muted"></span>Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="text-align:right;">
                                                    <button type="button" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary btn-run-single-route">
                                                        <?php echo $crStatus === 'done' ? 'Re-run' : 'Generate'; ?>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Saved Keywords in Database (`seokeywords`)</h2>
                                <span class="shadcn-badge"><?php echo count($keywords); ?> recent</span>
                            </div>
                            <div class="shadcn-card-body flex flex-wrap gap-1.5">
                                <?php if (empty($keywords)): ?>
                                    <span class="text-xs text-slate-400">No keywords saved yet. Use the Researcher above to generate &amp; save your first batch!</span>
                                <?php else: ?>
                                    <?php foreach ($keywords as $kw): ?>
                                        <span class="shadcn-badge"><?php echo htmlspecialchars($kw['keywordName']); ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== TAB 4: WEBSITE AUDIT & SITEMAP ==================== -->
                    <div id="tab-technical" class="tab-panel">
                        <div class="guide-banner">
                            <div class="shadcn-icon-box"><i class="fa-solid fa-gauge-high"></i></div>
                            <div>
                                <div class="font-semibold text-slate-900">Check How Google Sees Your Live Website</div>
                                <div class="text-slate-600 mt-0.5">Enter any page URL on `srishringarr.com`. The agent crawls it like Googlebot, checks load speed, tags, `robots.txt`, and `sitemap.xml`, and explains what to fix in plain English.</div>
                            </div>
                        </div>

                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Live Technical &amp; On-Page URL Auditor</h2>
                                <div class="flex items-center gap-2">
                                    <a href="index.php?controller=seo_agent&action=downloadSitemap" class="shadcn-btn">
                                        <i class="fa-solid fa-sitemap text-slate-400 text-xs"></i> Download sitemap.xml
                                    </a>
                                    <a href="index.php?controller=seo_agent&action=downloadRobots" class="shadcn-btn">
                                        <i class="fa-solid fa-robot text-slate-400 text-xs"></i> Download robots.txt
                                    </a>
                                </div>
                            </div>
                            <div class="shadcn-card-body space-y-4">
                                <div class="flex flex-col sm:flex-row gap-2.5">
                                    <input type="text" id="auditUrlInput" class="shadcn-input" value="https://srishringarr.com/" placeholder="https://srishringarr.com/product/...">
                                    <button type="button" id="btnRunAudit" class="shadcn-btn shadcn-btn-primary">Run Live Technical Audit</button>
                                </div>
                                <div id="auditResultBox" class="space-y-4"></div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== TAB 5: SCHEMA & LOCAL GBP ==================== -->
                    <div id="tab-schema" class="tab-panel">
                        <div class="guide-banner">
                            <div class="shadcn-icon-box"><i class="fa-solid fa-map-location-dot"></i></div>
                            <div>
                                <div class="font-semibold text-slate-900">Google Maps (Local Rentals) &amp; Rich Snippets</div>
                                <div class="text-slate-600 mt-0.5">Product pages already auto-emit Rent + Buy `Product` JSON-LD on the storefront. Use these tools to generate Mumbai Showroom `LocalBusiness` schema and weekly Google Business Profile updates &amp; review replies.</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Schema.org JSON-LD Generator</h2>
                                    <button type="button" id="btnCopySchema" class="shadcn-btn shadcn-btn-sm">Copy JSON-LD</button>
                                </div>
                                <div class="shadcn-card-body space-y-3">
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Schema Type</label>
                                            <select id="schemaType" class="shadcn-select">
                                                <option value="all">All Combined</option>
                                                <option value="local_business">Mumbai Showroom</option>
                                                <option value="product">Product + Rent/Buy</option>
                                                <option value="faq">Rental FAQs</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Product ID (optional)</label>
                                            <input type="number" id="schemaProdId" class="shadcn-input" placeholder="e.g. 9746">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Product Table</label>
                                            <select id="schemaProdType" class="shadcn-select">
                                                <option value="jewellery">Jewellery</option>
                                                <option value="garments">Garments</option>
                                            </select>
                                        </div>
                                    </div>
                                    <button type="button" id="btnGenSchema" class="shadcn-btn shadcn-btn-primary">Generate Validated JSON-LD</button>
                                    <pre id="schemaOutput" class="code-box">Click "Generate Validated JSON-LD" to build structured data for Sri Shringarr.</pre>
                                </div>
                            </div>

                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Google Business Profile (Vile Parle Showroom)</h2>
                                </div>
                                <div class="shadcn-card-body space-y-3">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">GBP Content Goal</label>
                                        <select id="gbpMode" class="shadcn-select">
                                            <option value="Weekly Bridal Collection Update">Weekly Bridal Collection Update</option>
                                            <option value="Festive & Wedding Rental Offer">Festive &amp; Wedding Rental Offer</option>
                                            <option value="5-Star Customer Review Reply">5-Star Customer Review Reply</option>
                                            <option value="Showroom Fitting & Deposit Q&A">Showroom Fitting &amp; Deposit Q&amp;A</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Context / Customer Review / Offer Details</label>
                                        <textarea id="gbpContext" rows="3" class="shadcn-textarea">New designer bridal lehengas and Kundan jewellery sets ready for 3-day rental and purchase at our Vile Parle East, Mumbai showroom.</textarea>
                                    </div>
                                    <button type="button" id="btnGenGbp" class="shadcn-btn shadcn-btn-primary">Generate GBP Content</button>
                                    <div id="gbpResultBox" class="space-y-3 text-xs"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== TAB 6: AI BLOG WRITER ==================== -->
                    <div id="tab-blogs" class="tab-panel">
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                            <div class="lg:col-span-2 shadcn-card">
                                <div class="shadcn-card-header">
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">AI SEO Blog Writer (Direct Publish to `blogs`)</h2>
                                    <a href="index.php?controller=blogs" class="shadcn-btn shadcn-btn-sm">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                        <span>Manage / Create Blogs</span>
                                    </a>
                                </div>
                                <div class="shadcn-card-body space-y-3">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Article Topic</label>
                                            <input type="text" id="blogTopic" class="shadcn-input" value="How to Choose & Rent Your Dream Bridal Lehenga in Mumbai">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-700 mb-1">Focus Keyword</label>
                                            <input type="text" id="blogFocusKw" class="shadcn-input" value="bridal lehenga on rent in Mumbai">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Target Audience</label>
                                        <input type="text" id="blogAudience" class="shadcn-input" value="Brides & Wedding Shoppers in Mumbai and across India">
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <button type="button" class="shadcn-btn btn-gen-blog" data-save="preview">Generate Preview</button>
                                        <button type="button" class="shadcn-btn btn-gen-blog" data-save="draft">Generate &amp; Save Draft</button>
                                        <button type="button" class="shadcn-btn shadcn-btn-primary btn-gen-blog" data-save="publish">Generate &amp; Publish Live</button>
                                    </div>
                                    <div id="blogResultBox" class="space-y-3 pt-2"></div>
                                </div>
                            </div>

                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Recent Blogs (`blogs`)</h2>
                                    <a href="index.php?controller=blogs&new=1" class="shadcn-btn shadcn-btn-sm">+ New</a>
                                </div>
                                <div class="shadcn-card-body space-y-2.5 max-h-[520px] overflow-y-auto">
                                    <?php if (empty($blogs)): ?>
                                        <p class="text-xs text-slate-400">No blogs found.</p>
                                    <?php else: ?>
                                        <?php foreach ($blogs as $bIdx => $b): ?>
                                            <div class="p-2.5 rounded border border-slate-200 bg-slate-50/70 text-xs flex items-start gap-2.5">
                                                <?php if (!empty($b['image_url'])): ?>
                                                    <img src="<?php echo htmlspecialchars($b['image_url']); ?>" alt="" class="w-12 h-9 rounded object-cover border border-slate-200 flex-shrink-0 bg-white" onerror="this.style.display='none';">
                                                <?php endif; ?>
                                                <div class="min-w-0 flex-1">
                                                    <div class="font-medium text-slate-900 clamp-2"><?php echo htmlspecialchars($b['title']); ?></div>
                                                    <div class="flex justify-between items-center mt-1 text-[11px] text-slate-500">
                                                        <span><?php echo !empty($b['isPublished']) ? 'Published' : 'Draft'; ?></span>
                                                        <a href="index.php?controller=blogs&edit=<?php echo (int)$b['id']; ?>" class="text-slate-700 underline font-mono">Edit #<?php echo (int)$b['id']; ?></a>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== TAB 7: ASK SEO DIRECTOR ==================== -->
                    <div id="tab-director" class="tab-panel">
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <div>
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Ask Your AI SEO Agency Director (Gemini Pro)</h2>
                                    <span class="text-xs text-slate-500">Ask anything in plain English — aware of your live catalog numbers and Sri Shringarr Rent/Buy goals.</span>
                                </div>
                            </div>
                            <div class="shadcn-card-body space-y-3">
                                <div id="chatMessages" class="border border-slate-200 rounded-md bg-slate-50 p-4 h-96 overflow-y-auto space-y-3 text-xs">
                                    <div class="p-3 rounded bg-white border border-slate-200 text-slate-700">
                                        <strong>SEO Director:</strong> Hi! I have your live store stats (<?php echo number_format($health['total_products']); ?> products, <?php echo (int)$health['health_score']; ?>% SEO health). Ask me anything like <em>"What should I fix today to get more bridal lehenga rentals in Mumbai?"</em>
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <input type="text" id="chatInput" class="shadcn-input" placeholder="Ask your SEO Director in plain English...">
                                    <button type="button" id="btnSendChat" class="shadcn-btn shadcn-btn-primary">Send</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== TAB 8: 24/7 AUTOPILOT ==================== -->
                    <div id="tab-autopilot" class="tab-panel">
                        <div class="guide-banner">
                            <div class="shadcn-icon-box"><i class="fa-solid fa-robot"></i></div>
                            <div>
                                <div class="font-semibold text-slate-900">Zero-Human 24/7 SEO Autopilot (Hostinger Cron)</div>
                                <div class="text-slate-600 mt-0.5">Once the single Hostinger Cron Job below is active, the SEO Agent runs automatically every hour with a concurrency lock: fixing products in safe small batches, publishing 1 new SEO blog daily to `blogs`, refreshing `sitemap.xml`, and researching weekly keywords — with zero human clicks needed.</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Autopilot Controls &amp; Safety Limits</h2>
                                    <span class="shadcn-badge" id="apStatusBadge"><?php echo ($autopilot['seo_autopilot_enabled'] ?? '1') === '1' ? 'ENABLED' : 'PAUSED'; ?></span>
                                </div>
                                <div class="shadcn-card-body space-y-3 text-xs">
                                    <label class="flex items-center justify-between p-3 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                        <div>
                                            <div class="font-semibold text-slate-900">Master Autopilot Switch</div>
                                            <div class="text-slate-500">Turn off anytime to immediately pause all automated cron tasks.</div>
                                        </div>
                                        <input type="checkbox" id="apEnabled" <?php echo ($autopilot['seo_autopilot_enabled'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                    </label>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Products per Hourly Run (1–25)</label>
                                            <input type="number" id="apHourlyProducts" min="1" max="25" class="shadcn-input" value="<?php echo (int)($autopilot['seo_autopilot_hourly_products'] ?? 8); ?>">
                                        </div>
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Daily Blog Mode</label>
                                            <select id="apBlogPublish" class="shadcn-select">
                                                <option value="1" <?php echo ($autopilot['seo_autopilot_blog_publish'] ?? '1') === '1' ? 'selected' : ''; ?>>Publish Live Automatically</option>
                                                <option value="0" <?php echo ($autopilot['seo_autopilot_blog_publish'] ?? '1') !== '1' ? 'selected' : ''; ?>>Save as Draft Only</option>
                                            </select>
                                        </div>
                                    </div>

                                    <label class="flex items-center gap-2"><input type="checkbox" id="apDailyBlog" <?php echo ($autopilot['seo_autopilot_daily_blog'] ?? '1') === '1' ? 'checked' : ''; ?>> <span>Auto-write &amp; post 1 unique SEO blog per day</span></label>
                                    <label class="flex items-center gap-2"><input type="checkbox" id="apWriteSitemap" <?php echo ($autopilot['seo_autopilot_write_sitemap'] ?? '1') === '1' ? 'checked' : ''; ?>> <span>Auto-regenerate `sitemap.xml` &amp; `robots.txt` daily</span></label>
                                    <label class="flex items-center gap-2"><input type="checkbox" id="apWeeklyKeywords" <?php echo ($autopilot['seo_autopilot_weekly_keywords'] ?? '1') === '1' ? 'checked' : ''; ?>> <span>Auto-research weekly Rent/Buy keywords &amp; category SEO</span></label>

                                    <div class="pt-2 flex items-center gap-2 flex-wrap">
                                        <button type="button" id="btnSaveAutopilot" class="shadcn-btn shadcn-btn-primary">Save Autopilot Settings</button>
                                        <button type="button" class="shadcn-btn btn-run-autopilot" data-task="auto" data-dry="1">Dry-Run Check</button>
                                        <button type="button" class="shadcn-btn btn-run-autopilot" data-task="hourly" data-dry="0">Run Hourly Products Now</button>
                                        <button type="button" class="shadcn-btn btn-run-autopilot" data-task="daily" data-dry="0">Run Daily Blog + Sitemap Now</button>
                                    </div>
                                    <pre id="apRunOutput" class="code-box hidden"></pre>
                                </div>
                            </div>

                            <div class="shadcn-card">
                                <div class="shadcn-card-header">
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Hostinger Cron Setup &amp; Schedule Telemetry</h2>
                                </div>
                                <div class="shadcn-card-body space-y-3 text-xs">
                                    <div class="p-3 rounded border border-slate-200 bg-slate-50 space-y-1.5">
                                        <div class="flex justify-between"><span class="text-slate-500">Last Hourly Run:</span><span class="font-mono font-medium"><?php echo htmlspecialchars($autopilot['seo_autopilot_last_hourly_at'] ?: 'Never'); ?></span></div>
                                        <div class="flex justify-between"><span class="text-slate-500">Last Daily Blog Date:</span><span class="font-mono font-medium"><?php echo htmlspecialchars($autopilot['seo_autopilot_last_blog_date'] ?: 'Never'); ?></span></div>
                                        <div class="flex justify-between"><span class="text-slate-500">Last Weekly Run:</span><span class="font-mono font-medium"><?php echo htmlspecialchars($autopilot['seo_autopilot_last_weekly_at'] ?: 'Never'); ?></span></div>
                                        <div class="pt-1 border-t border-slate-200 text-slate-700"><strong>Last Status:</strong> <?php echo htmlspecialchars($autopilot['seo_autopilot_last_status'] ?: 'Ready'); ?></div>
                                    </div>

                                    <div>
                                        <div class="font-semibold text-slate-900 mb-1">Hostinger hPanel → Advanced → Cron Jobs (Custom)</div>
                                        <div class="text-slate-500 mb-1.5">Schedule: <code class="font-mono">0 * * * *</code> (Every Hour — handles hourly SKUs + 1 daily blog + daily sitemap + weekly keywords)</div>
                                        <pre class="code-box" id="cronCmdBox">/usr/bin/php /home/u464193275/domains/srishringarr.com/public_html/new_admin/scripts/seo_autopilot_cron.php --task=auto</pre>
                                        <button type="button" class="shadcn-btn shadcn-btn-sm mt-2" onclick="navigator.clipboard.writeText(document.getElementById('cronCmdBox').textContent); this.textContent='Copied';">Copy Cron Command</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== TAB 9: LOGS & FALLBACKS ==================== -->
                    <div id="tab-logs" class="tab-panel">
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <div>
                                    <h2 class="text-xs font-semibold text-slate-900 uppercase tracking-wider">Gemini SEO Call Logs, Fallbacks &amp; Saved Payloads</h2>
                                    <span class="text-xs text-slate-500">Complete audit trail of every Gemini request, fallback model chain, generated output, and database changes saved (IST +05:30).</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <select id="logStatusFilter" class="shadcn-select" style="width:160px;">
                                        <option value="all">All Statuses</option>
                                        <option value="success">Success</option>
                                        <option value="fallback_success">Fallback Success</option>
                                        <option value="error">Errors</option>
                                    </select>
                                    <button type="button" id="btnRefreshLogs" class="shadcn-btn">Refresh Logs</button>
                                </div>
                            </div>

                            <div class="max-h-[480px] overflow-y-auto">
                                <table class="shadcn-table">
                                    <thead>
                                        <tr>
                                            <th style="width:5%;">#</th>
                                            <th style="width:14%;">Time (IST)</th>
                                            <th style="width:33%;">Action &amp; Target</th>
                                            <th style="width:16%;">Status &amp; Model</th>
                                            <th style="width:11%;">Saved To</th>
                                            <th style="width:11%;">Tokens / Time</th>
                                            <th style="width:10%; text-align:right;">Inspect</th>
                                        </tr>
                                    </thead>
                                    <tbody id="logsTableBody">
                                        <?php if (empty($logs)): ?>
                                            <tr><td colspan="7" class="text-center text-slate-400 py-8">No SEO agent logs recorded yet.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($logs as $lIdx => $lg): ?>
                                                <tr>
                                                    <td class="text-xs font-mono text-slate-500"><?php echo $lIdx + 1; ?></td>
                                                    <td class="text-xs font-mono text-slate-500"><?php echo htmlspecialchars((string)($lg['created_at'] ?? '')); ?></td>
                                                    <td>
                                                        <div class="font-semibold text-slate-900 text-xs"><?php echo htmlspecialchars((string)($lg['action_type'] ?? '')); ?></div>
                                                        <div class="text-[11px] font-mono text-slate-500 truncate"><?php echo htmlspecialchars((string)($lg['target_ref'] ?? '')); ?></div>
                                                        <div class="text-xs text-slate-600 mt-0.5 clamp-2" title="<?php echo htmlspecialchars((string)($lg['summary'] ?? '')); ?>"><?php echo htmlspecialchars((string)($lg['summary'] ?? '')); ?></div>
                                                    </td>
                                                    <td class="text-xs">
                                                        <span class="shadcn-badge"><?php echo htmlspecialchars((string)($lg['status'] ?? 'success')); ?></span>
                                                        <div class="text-[11px] font-mono text-slate-600 mt-1 truncate" title="<?php echo htmlspecialchars((string)($lg['model_used'] ?: $lg['model_requested'] ?: '-')); ?>">
                                                            <?php echo htmlspecialchars((string)($lg['model_used'] ?: $lg['model_requested'] ?: '-')); ?>
                                                        </div>
                                                    </td>
                                                    <td class="text-xs font-mono text-slate-600"><?php echo htmlspecialchars((string)($lg['saved_tables'] ?: '-')); ?></td>
                                                    <td class="text-xs font-mono text-slate-600">
                                                        <div><?php echo (int)($lg['tokens_used'] ?? 0); ?> tok</div>
                                                        <div class="text-slate-400"><?php echo (int)($lg['latency_ms'] ?? 0); ?> ms</div>
                                                    </td>
                                                    <td style="text-align:right;">
                                                        <button type="button" class="shadcn-btn shadcn-btn-sm btn-inspect-log"
                                                            data-log="<?php echo htmlspecialchars(json_encode($lg, JSON_UNESCAPED_UNICODE), ENT_QUOTES); ?>">
                                                            Inspect
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Detailed Log Inspector -->
                        <div id="logInspectorCard" class="shadcn-card hidden">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-semibold text-slate-900 uppercase tracking-wider" id="logInspectorTitle">Log Detail</span>
                                <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="document.getElementById('logInspectorCard').classList.add('hidden')">Close</button>
                            </div>
                            <div class="shadcn-card-body grid grid-cols-1 lg:grid-cols-3 gap-4 text-xs">
                                <div>
                                    <div class="font-semibold text-slate-800 mb-1.5">Model &amp; Fallback Chain</div>
                                    <pre id="logFallbackBox" class="code-box"></pre>
                                </div>
                                <div>
                                    <div class="font-semibold text-slate-800 mb-1.5">What Gemini Generated</div>
                                    <pre id="logGeneratedBox" class="code-box"></pre>
                                </div>
                                <div>
                                    <div class="font-semibold text-slate-800 mb-1.5">What Was Saved to Website DB</div>
                                    <pre id="logSavedBox" class="code-box"></pre>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <?php include __DIR__ . '/../partials/scripts.php'; ?>
    <script>
    (function() {
        const API_BASE = 'index.php?controller=seo_agent&action=';

        function escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        async function postAction(action, payload = {}) {
            const resp = await fetch(API_BASE + action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const text = await resp.text();
            let data;
            try { data = JSON.parse(text); } catch (e) { throw new Error('Invalid JSON: ' + text.slice(0, 200)); }
            if (!resp.ok || data.ok === false) {
                throw new Error(data.error || ('Request failed: HTTP ' + resp.status));
            }
            return data;
        }

        function setTab(tabName) {
            document.querySelectorAll('.shadcn-tab-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === tabName));
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.toggle('active', p.id === 'tab-' + tabName));
        }

        document.querySelectorAll('.shadcn-tab-btn').forEach(btn => {
            btn.addEventListener('click', () => setTab(btn.dataset.tab));
        });
        document.querySelectorAll('.jump-tab-btn').forEach(btn => {
            btn.addEventListener('click', () => setTab(btn.dataset.tab));
        });
        document.querySelectorAll('.rec-jump-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                setTab(btn.dataset.tab);
                if (btn.dataset.tab === 'products' && btn.dataset.filter) {
                    document.getElementById('prodFilter').value = btn.dataset.filter;
                    document.getElementById('btnLoadProducts').click();
                }
            });
        });
        document.querySelectorAll('.kpi-nav-card').forEach(card => {
            const navigateCard = () => {
                const targetTab = card.dataset.tab || 'overview';
                setTab(targetTab);
                if (targetTab === 'products' && card.dataset.filter) {
                    document.getElementById('prodFilter').value = card.dataset.filter;
                    document.getElementById('btnLoadProducts').click();
                }
            };
            card.addEventListener('click', navigateCard);
            card.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); navigateCard(); }
            });
        });
        document.querySelectorAll('.kpi-logs-link').forEach(link => {
            link.addEventListener('click', e => {
                e.stopPropagation();
                setTab(link.dataset.tab || 'logs');
            });
        });

        // 1. Checklist Status Toggle
        document.querySelectorAll('.task-status-select').forEach(sel => {
            sel.addEventListener('change', async function() {
                try {
                    await postAction('toggleTask', { id: parseInt(this.dataset.id, 10), status: this.value });
                    const allSels = Array.from(document.querySelectorAll('.task-status-select'));
                    const done = allSels.filter(s => s.value === 'done').length;
                    document.getElementById('checklistProgressBadge').textContent = `${done} / ${allSels.length} Done`;
                } catch (e) { alert(e.message); }
            });
        });

        // 2. AI Agency Action Plan
        document.getElementById('btnGenActionPlan').addEventListener('click', async function() {
            const btn = this;
            const orig = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i> <span>Gemini Pro Thinking...</span>';
            try {
                const res = await postAction('generateActionPlan');
                const p = res.plan || {};
                const box = document.getElementById('aiActionPlanBox');
                const content = document.getElementById('aiActionPlanContent');
                document.getElementById('planMetaBadge').textContent = `${res.model || 'Gemini'}${res.used_fallback ? ' (Fallback)' : ''} · Readiness ${p.priority_score_estimate || '?'} / 100`;
                const actionsHtml = (p.top_5_actions_this_week || []).map(a => `
                    <div class="p-3 rounded border border-slate-200 bg-slate-50 flex items-start justify-between gap-3">
                        <div>
                            <div class="font-semibold text-slate-900 text-xs">${escHtml(a.action)}</div>
                            <div class="text-xs text-slate-600 mt-0.5">${escHtml(a.reason)}</div>
                        </div>
                        <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="document.querySelector('.shadcn-tab-btn[data-tab=\\'${escHtml(a.module_tab || 'products')}\\']')?.click()">Go (${escHtml(a.expected_impact || 'High')})</button>
                    </div>
                `).join('');
                const plan3090 = p['30_60_90_plan'] || {};
                content.innerHTML = `
                    <p class="text-xs text-slate-700 bg-slate-50 p-3 rounded border border-slate-200">${escHtml(p.executive_summary)}</p>
                    <div class="space-y-2">${actionsHtml}</div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                        <div class="p-3 rounded border border-slate-200"><strong>Day 1–30:</strong><div class="text-slate-600 mt-1">${escHtml(plan3090.day_30)}</div></div>
                        <div class="p-3 rounded border border-slate-200"><strong>Day 31–60:</strong><div class="text-slate-600 mt-1">${escHtml(plan3090.day_60)}</div></div>
                        <div class="p-3 rounded border border-slate-200"><strong>Day 61–90:</strong><div class="text-slate-600 mt-1">${escHtml(plan3090.day_90)}</div></div>
                    </div>
                `;
                box.classList.remove('hidden');
                setTab('overview');
                box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } catch (e) {
                alert(e.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        });

        // 3. Product SEO Autopilot
        function bindProductRowButtons() {
            document.querySelectorAll('.btn-preview-seo').forEach(btn => {
                btn.onclick = async function() {
                    const orig = this.textContent;
                    this.disabled = true; this.textContent = 'Running...';
                    try {
                        const res = await postAction('optimizeProduct', { id: this.dataset.id, type: this.dataset.type, auto_save: false });
                        const s = res.seo || {};
                        document.getElementById('editProdId').value = res.product.id;
                        document.getElementById('editProdType').value = res.product.type;
                        document.getElementById('editorModalTitle').textContent = `AI SEO Preview — ${res.product.code} (${res.model}${res.used_fallback ? ' fallback' : ''})`;
                        document.getElementById('editSuggestedName').value = s.suggested_name || res.product.name || '';
                        document.getElementById('editFocusKw').value = s.focus_keyword || '';
                        document.getElementById('editMetaTitle').value = s.meta_title || '';
                        document.getElementById('editShortDesc').value = s.short_desc || '';
                        document.getElementById('editMetaDesc').value = s.meta_description || '';
                        document.getElementById('editMetaKeywords').value = s.meta_keywords || '';
                        document.getElementById('editProdDesc').value = s.product_desc || '';
                        document.getElementById('productSeoEditorCard').classList.remove('hidden');
                        document.getElementById('productSeoEditorCard').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    } catch (e) { alert(e.message); }
                    finally { this.disabled = false; this.textContent = orig; }
                };
            });

            document.querySelectorAll('.btn-autosave-seo').forEach(btn => {
                btn.onclick = async function() {
                    const row = this.closest('tr');
                    const orig = this.textContent;
                    this.disabled = true; this.textContent = 'Fixing...';
                    setRowStatus(row, 'processing');
                    try {
                        const res = await postAction('optimizeProduct', { id: this.dataset.id, type: this.dataset.type, auto_save: true, update_name_desc: true });
                        if (res.saved) {
                            updateRowFromSeo(row, res.seo);
                            setRowStatus(row, 'done');
                            this.textContent = 'Saved';
                        } else {
                            setRowStatus(row, 'error', 'Failed to save');
                            this.textContent = orig;
                        }
                    } catch (e) {
                        setRowStatus(row, 'error', e.message);
                        this.textContent = orig;
                    } finally { this.disabled = false; }
                };
            });
        }

        function setRowStatus(row, state, errMsg) {
            if (!row) return;
            row.dataset.status = state;
            const statusCell = row.querySelector('.cell-status');
            row.classList.remove('bg-slate-100', 'bg-slate-50');
            if (state === 'processing') {
                row.classList.add('bg-slate-100');
                if (statusCell) statusCell.innerHTML = '<span class="shadcn-badge text-slate-900 font-medium"><i class="fa-solid fa-spinner fa-spin mr-1 text-[10px]"></i>Processing</span>';
            } else if (state === 'done') {
                row.classList.add('bg-slate-50');
                if (statusCell) statusCell.innerHTML = '<span class="shadcn-badge"><span class="status-dot status-dot-ok"></span>Done</span>';
            } else if (state === 'error') {
                if (statusCell) statusCell.innerHTML = `<span class="shadcn-badge" title="${escHtml(errMsg || 'Error')}"><span class="status-dot status-dot-err"></span>Error</span>`;
            } else {
                if (statusCell) statusCell.innerHTML = '<span class="shadcn-badge text-slate-500"><span class="status-dot status-dot-muted"></span>Pending</span>';
            }
        }

        function updateRowFromSeo(row, seo) {
            if (!row || !seo) return;
            const nameEl = row.querySelector('.cell-name');
            if (nameEl && seo.suggested_name && nameEl.textContent.trim().length < 6) {
                nameEl.textContent = seo.suggested_name;
                nameEl.title = seo.suggested_name;
            }
            const titleEl = row.querySelector('.cell-meta-title');
            if (titleEl && seo.meta_title) {
                titleEl.textContent = seo.meta_title;
                titleEl.title = seo.meta_title;
            }
            const descEl = row.querySelector('.cell-meta-desc');
            if (descEl && seo.meta_description) {
                descEl.textContent = seo.meta_description;
                descEl.title = seo.meta_description;
            }
        }

        async function loadProductsTable(limit = 100) {
            const res = await postAction('fetchProducts', {
                filter: document.getElementById('prodFilter').value,
                type: document.getElementById('prodType').value,
                search: document.getElementById('prodSearch').value,
                limit
            });
            const tbody = document.getElementById('prodTableBody');
            tbody.innerHTML = (res.products || []).map((p, idx) => {
                const hasKw = Boolean((p.meta_keywords || '').trim() || (p.ss_seo_keywords || '').trim());
                const isOpt = Boolean((p.meta_title || '').trim() && (p.meta_description || '').trim() && hasKw && String(p.description || '').replace(/<[^>]+>/g, '').trim().length >= 40);
                const statusBadge = isOpt
                    ? '<span class="shadcn-badge"><span class="status-dot status-dot-ok"></span>Done</span>'
                    : '<span class="shadcn-badge text-slate-500"><span class="status-dot status-dot-muted"></span>Pending</span>';
                return `
                <tr data-id="${p.id}" data-type="${escHtml(p.type)}" data-code="${escHtml(p.code)}" data-status="${isOpt ? 'done' : 'pending'}">
                    <td class="text-xs font-mono text-slate-500">${idx + 1}</td>
                    <td>
                        <div class="font-mono font-semibold text-slate-900 truncate" title="${escHtml(p.code)}">${escHtml(p.code)}</div>
                        <span class="shadcn-badge mt-1">${escHtml(p.type)} #${p.id}</span>
                    </td>
                    <td>
                        <div class="font-medium text-slate-900 clamp-2 cell-name" title="${escHtml(p.name || '(empty)')}">${escHtml(p.name || '(empty)')}</div>
                        <div class="text-[11px] text-slate-500 truncate mt-0.5">${escHtml(p.category_name)}</div>
                    </td>
                    <td class="text-xs text-slate-600"><div class="clamp-2 cell-meta-title" title="${escHtml(p.meta_title || '')}">${escHtml(p.meta_title || '— missing —')}</div></td>
                    <td class="text-xs text-slate-600"><div class="clamp-2 cell-meta-desc" title="${escHtml(p.meta_description || '')}">${escHtml(p.meta_description || '— missing —')}</div></td>
                    <td class="text-xs font-mono">
                        <div>₹${escHtml(p.rent_price)}</div>
                        <div class="text-slate-500">₹${escHtml(p.sales_price)}</div>
                    </td>
                    <td class="cell-status whitespace-nowrap">${statusBadge}</td>
                    <td style="text-align:right;">
                        <div class="flex flex-wrap justify-end gap-1">
                            <button type="button" class="shadcn-btn shadcn-btn-sm btn-preview-seo" data-id="${p.id}" data-type="${escHtml(p.type)}">Preview</button>
                            <button type="button" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary btn-autosave-seo" data-id="${p.id}" data-type="${escHtml(p.type)}">Auto-Fix</button>
                        </div>
                    </td>
                </tr>
            `;}).join('') || '<tr><td colspan="8" class="text-center text-slate-500 py-8">No products matched this filter. Switch filter to "Needs SEO (All Gaps)" or "All Products" and click Filter.</td></tr>';
            bindProductRowButtons();
            return res.products || [];
        }

        bindProductRowButtons();

        document.getElementById('btnLoadProducts').addEventListener('click', async function() {
            this.disabled = true;
            try {
                await loadProductsTable(100);
            } catch (e) { alert(e.message); }
            finally { this.disabled = false; }
        });

        document.getElementById('btnSaveEditedSeo').addEventListener('click', async function() {
            this.disabled = true;
            try {
                await postAction('saveProductSeo', {
                    id: document.getElementById('editProdId').value,
                    type: document.getElementById('editProdType').value,
                    update_name_desc: true,
                    seo: {
                        suggested_name: document.getElementById('editSuggestedName').value,
                        force_name_update: document.getElementById('editForceName').checked,
                        focus_keyword: document.getElementById('editFocusKw').value,
                        meta_title: document.getElementById('editMetaTitle').value,
                        short_desc: document.getElementById('editShortDesc').value,
                        meta_description: document.getElementById('editMetaDesc').value,
                        meta_keywords: document.getElementById('editMetaKeywords').value,
                        product_desc: document.getElementById('editProdDesc').value
                    }
                });
                alert('SEO metadata saved to Website DB!');
                document.getElementById('productSeoEditorCard').classList.add('hidden');
                document.getElementById('btnLoadProducts').click();
            } catch (e) { alert(e.message); }
            finally { this.disabled = false; }
        });

        let stopBatchRequested = false;
        const stopBatchBtn = document.getElementById('btnStopBatch');
        if (stopBatchBtn) {
            stopBatchBtn.addEventListener('click', () => {
                stopBatchRequested = true;
                stopBatchBtn.disabled = true;
                stopBatchBtn.querySelector('span').textContent = 'Stopping...';
            });
        }

        document.querySelectorAll('.btn-batch-runner').forEach(btn => {
            btn.addEventListener('click', async function() {
                const targetRaw = this.dataset.target || '5';
                const isAll = (targetRaw === 'all');
                const targetCount = isAll ? 999999 : parseInt(targetRaw, 10);
                let filter = document.getElementById('prodFilter').value;
                if (filter === 'all' || filter === 'optimized') {
                    filter = 'needs_seo';
                    document.getElementById('prodFilter').value = 'needs_seo';
                }
                const type = document.getElementById('prodType').value;
                const search = document.getElementById('prodSearch').value.trim();

                const logEl = document.getElementById('bulkSeoLog');
                const progWrap = document.getElementById('bulkProgressWrap');
                const progBar = document.getElementById('bulkProgressBar');
                const progText = document.getElementById('bulkProgressText');
                const progPct = document.getElementById('bulkProgressPct');

                stopBatchRequested = false;
                logEl.classList.remove('hidden');
                progWrap.classList.remove('hidden');
                stopBatchBtn.classList.remove('hidden');
                stopBatchBtn.disabled = false;
                stopBatchBtn.querySelector('span').textContent = 'Stop';
                document.querySelectorAll('.btn-batch-runner').forEach(b => b.disabled = true);

                let totalAttempted = 0;
                let totalSaved = 0;
                let totalErrors = 0;
                let initialRemaining = null;
                let consecutiveFailures = 0;
                logEl.textContent = `Starting 2 parallel Gemini workers (5 SKUs/worker, zero session lock, filter=${filter})...\n`;

                // Ensure table starts with unoptimized rows if all visible rows are already done
                const initialPending = Array.from(document.querySelectorAll('#prodTableBody tr[data-id][data-status="pending"]'));
                if (initialPending.length === 0) {
                    await loadProductsTable(100);
                }

                const runChunk = async (chunkRows) => {
                    const rowMap = new Map();
                    const reqItems = chunkRows.map(r => {
                        const key = `${r.dataset.type}#${r.dataset.id}`;
                        rowMap.set(key, r);
                        setRowStatus(r, 'processing');
                        return { id: parseInt(r.dataset.id, 10), type: r.dataset.type };
                    });

                    const res = await postAction('optimizeBatch', {
                        filter,
                        type,
                        search,
                        items: reqItems,
                        batch_size: reqItems.length,
                        overwrite_desc: false
                    });
                    if (initialRemaining === null) {
                        initialRemaining = (res.remaining || 0) + (res.saved || 0);
                    }
                    totalSaved += (res.saved || 0);
                    totalErrors += (res.errors || 0);

                    for (const item of (res.results || [])) {
                        const row = rowMap.get(`${item.type}#${item.id}`);
                        if (item.ok) {
                            updateRowFromSeo(row, item);
                            setRowStatus(row, 'done');
                            logEl.textContent += `  DONE [${item.code}] (${res.model}) -> ${item.meta_title}\n`;
                        } else {
                            setRowStatus(row, 'error', item.error);
                            logEl.textContent += `  ERR  [${item.code}] -> ${item.error}\n`;
                        }
                    }
                    logEl.scrollTop = logEl.scrollHeight;

                    const denom = isAll ? Math.max(1, initialRemaining || 1) : Math.max(1, targetCount);
                    const pct = Math.min(100, Math.round((totalSaved / denom) * 100));
                    progBar.style.width = `${pct}%`;
                    progPct.textContent = `${pct}%`;
                    progText.textContent = `Saved ${totalSaved} SKU(s) · Remaining in DB: ${res.remaining ?? 0}`;
                    return res;
                };

                while (!stopBatchRequested && totalAttempted < targetCount) {
                    let pendingRows = Array.from(document.querySelectorAll('#prodTableBody tr[data-id][data-status="pending"]'));
                    if (pendingRows.length === 0) {
                        const reloaded = await loadProductsTable(100);
                        pendingRows = Array.from(document.querySelectorAll('#prodTableBody tr[data-id][data-status="pending"]'));
                        if (!reloaded.length || pendingRows.length === 0) {
                            logEl.textContent += `All matching SKUs in "${filter}" are complete!\n`;
                            progBar.style.width = '100%';
                            progPct.textContent = '100%';
                            progText.textContent = `Complete! Saved ${totalSaved} SKU(s). Remaining in DB: 0`;
                            break;
                        }
                    }

                    const remainingNeeded = targetCount - totalAttempted;
                    const takeCount = Math.min(10, remainingNeeded, pendingRows.length);
                    const slice = pendingRows.slice(0, takeCount);
                    totalAttempted += slice.length;

                    // Split into up to 2 parallel 5-SKU chunks so Gemini processes 10 SKUs in ~7s
                    const chunks = [];
                    if (slice.length > 5) {
                        chunks.push(slice.slice(0, 5));
                        chunks.push(slice.slice(5, 10));
                    } else {
                        chunks.push(slice);
                    }

                    try {
                        const workerPromises = chunks.map(ch => runChunk(ch));
                        const settled = await Promise.allSettled(workerPromises);
                        let anyOk = false;
                        settled.forEach((s, idx) => {
                            if (s.status === 'fulfilled') {
                                anyOk = true;
                            } else {
                                chunks[idx].forEach(r => setRowStatus(r, 'error', s.reason?.message || 'Batch error'));
                                logEl.textContent += `  WORKER ERROR: ${s.reason?.message || 'Failed'}\n`;
                            }
                        });
                        if (!anyOk) {
                            consecutiveFailures++;
                            if (consecutiveFailures >= 3) {
                                logEl.textContent += 'Stopped after 3 consecutive worker failures.\n';
                                break;
                            }
                        } else {
                            consecutiveFailures = 0;
                        }
                    } catch (e) {
                        logEl.textContent += `  ERROR: ${e.message}\n`;
                        break;
                    }
                }

                if (stopBatchRequested) {
                    logEl.textContent += `Paused after ${totalSaved} saved SKU(s). Click any Batch button to continue.\n`;
                }
                document.querySelectorAll('.btn-batch-runner').forEach(b => b.disabled = false);
                stopBatchBtn.classList.add('hidden');
            });
        });

        // 4. Keyword Researcher (Category / Product / Custom + Multilingual)
        const kwScopeEl = document.getElementById('kwScope');
        const syncKwScope = () => {
            const s = kwScopeEl.value;
            document.getElementById('kwScopeCategoryWrap').classList.toggle('hidden', s !== 'category');
            document.getElementById('kwScopeProductWrap').classList.toggle('hidden', s !== 'product');
            document.getElementById('kwScopeCustomWrap').classList.toggle('hidden', s !== 'custom');
        };
        kwScopeEl.addEventListener('change', syncKwScope);

        const loadKwProducts = async () => {
            const btn = document.getElementById('btnKwFindProduct');
            const orig = btn.textContent; btn.disabled = true; btn.textContent = '...';
            try {
                const res = await postAction('fetchProducts', {
                    filter: 'all',
                    type: 'all',
                    search: document.getElementById('kwProdSearch').value.trim(),
                    limit: 40
                });
                const sel = document.getElementById('kwProdSelect');
                const list = res.products || [];
                if (list.length === 0) {
                    sel.innerHTML = '<option value="">No matching products found</option>';
                } else {
                    sel.innerHTML = list.map(p => `<option value="${escHtml(p.type)}#${p.id}">[${escHtml(p.code || '#' + p.id)}] ${escHtml((p.name || '').slice(0, 65))} (${escHtml(p.type)})</option>`).join('');
                }
            } catch (e) { alert(e.message); }
            finally { btn.disabled = false; btn.textContent = orig; }
        };
        document.getElementById('btnKwFindProduct').addEventListener('click', loadKwProducts);
        document.getElementById('kwProdSearch').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); loadKwProducts(); } });

        document.getElementById('btnGenKeywords').addEventListener('click', async function() {
            const orig = this.textContent; this.disabled = true; this.textContent = 'Researching...';
            try {
                const scope = kwScopeEl.value;
                let topic = document.getElementById('kwTopic').value;
                let productId = 0;
                let productType = 'jewellery';
                if (scope === 'category') {
                    topic = document.getElementById('kwCategorySel').value;
                } else if (scope === 'product') {
                    const val = document.getElementById('kwProdSelect').value;
                    if (!val || !val.includes('#')) throw new Error('Please find and select a product first.');
                    const parts = val.split('#');
                    productType = parts[0];
                    productId = parseInt(parts[1], 10) || 0;
                }

                const res = await postAction('generateKeywords', {
                    scope,
                    topic,
                    product_id: productId,
                    product_type: productType,
                    intent: document.getElementById('kwIntent').value,
                    city: document.getElementById('kwCity').value,
                    language: document.getElementById('kwLang').value,
                    save_to_db: document.getElementById('kwSaveDb').checked,
                    save_to_product: document.getElementById('kwSaveToProduct').checked
                });
                const st = res.strategy || {};
                const renderBucket = (title, items) => {
                    if (!items || !items.length) return '';
                    return `
                        <div class="p-3 rounded border border-slate-200 bg-slate-50">
                            <div class="font-semibold text-slate-900 mb-1.5">${title}</div>
                            <ul class="space-y-1">${items.map(k => `<li class="flex justify-between gap-2"><span>${escHtml(k.keyword)}${k.transliteration ? ` <span class="text-slate-400">(${escHtml(k.transliteration)})</span>` : ''}</span><span class="text-slate-500 shrink-0">${escHtml(k.language || k.priority || '')}</span></li>`).join('')}</ul>
                        </div>
                    `;
                };
                document.getElementById('kwResultBox').innerHTML = `
                    <div class="p-2.5 rounded border border-slate-200 bg-white text-slate-700">${escHtml(st.summary)} <span class="shadcn-badge ml-1">${escHtml(res.model)}${res.used_fallback ? ' fallback' : ''}</span>${res.saved_count ? ` <strong>(Saved ${res.saved_count} to seokeywords)</strong>` : ''}${res.saved_to_product ? ' <strong>(Saved to Product!)</strong>' : ''}</div>
                    ${renderBucket('Local Rental Keywords', st.rental_keywords)}
                    ${renderBucket('Purchase Keywords', st.purchase_keywords)}
                    ${renderBucket('Multilingual & Regional Search Terms', st.multilingual_keywords)}
                    ${renderBucket('Blog / Guide Keywords', st.informational_keywords)}
                `;
            } catch (e) { alert(e.message); }
            finally { this.disabled = false; this.textContent = orig; }
        });

        // 5. Category SEO + Batch Canonical Route Runner
        const catSeoSel = document.getElementById('catSeoSelect');
        const catSeoCustom = document.getElementById('catSeoCustomInput');
        catSeoSel.addEventListener('change', () => {
            const opt = catSeoSel.options[catSeoSel.selectedIndex];
            const isCustom = (catSeoSel.value === '__custom__');
            catSeoCustom.classList.toggle('hidden', !isCustom);
            if (!isCustom && opt && opt.dataset.type) {
                document.getElementById('catSeoType').value = opt.dataset.type;
            }
        });

        const syncCatRowInTable = (slug, d) => {
            const row = Array.from(document.querySelectorAll('#catRouteTableBody tr.cat-route-row')).find(r => r.dataset.slug === slug);
            if (!row) return;
            row.dataset.status = 'done';
            if (d.h1) row.querySelector('.cell-cat-h1').textContent = d.h1;
            if (d.meta_title) row.querySelector('.cell-cat-title').textContent = d.meta_title;
            if (d.meta_description) row.querySelector('.cell-cat-desc').textContent = d.meta_description;
            row.querySelector('.cell-cat-status').innerHTML = '<span class="shadcn-badge"><span class="status-dot status-dot-ok"></span>Done</span>';
            const actBtn = row.querySelector('.btn-run-single-route');
            if (actBtn) { actBtn.textContent = 'Re-run'; actBtn.disabled = false; }
            const allRows = Array.from(document.querySelectorAll('#catRouteTableBody tr.cat-route-row'));
            const doneCnt = allRows.filter(r => r.dataset.status === 'done').length;
            const badge = document.getElementById('catCoverageBadge');
            if (badge) badge.textContent = `${doneCnt} / ${allRows.length} Saved`;
        };

        document.getElementById('btnGenCatSeo').addEventListener('click', async function() {
            const orig = this.textContent; this.disabled = true; this.textContent = 'Generating...';
            try {
                const isCustom = (catSeoSel.value === '__custom__');
                const opt = catSeoSel.options[catSeoSel.selectedIndex];
                const catVal = isCustom ? catSeoCustom.value.trim() : (opt?.dataset.label || catSeoSel.value);
                const canonicalSlug = isCustom ? '' : catSeoSel.value;
                const pageType = isCustom ? 'page' : (opt?.dataset.pageType || 'category');
                if (!catVal) throw new Error('Please choose a category or enter a page title.');
                const res = await postAction('generateCategorySeo', {
                    category: catVal,
                    url_slug: canonicalSlug,
                    page_type: pageType,
                    type: document.getElementById('catSeoType').value,
                    city: document.getElementById('catSeoCity').value,
                    language: document.getElementById('catSeoLang').value,
                    save_to_db: document.getElementById('catSaveMeta').checked
                });
                const d = res.package || {};
                if (res.saved && d.url_slug) syncCatRowInTable(d.url_slug, d);
                document.getElementById('catSeoResultBox').innerHTML = `
                    <div class="p-3 rounded border border-slate-200 bg-slate-50 space-y-1.5">
                        <div><strong>Canonical URL:</strong> <code>${escHtml(d.url_slug)}</code> ${res.saved ? '<span class="shadcn-badge">Saved to seo_meta</span>' : ''}</div>
                        <div><strong>H1:</strong> ${escHtml(d.h1)}</div>
                        <div><strong>Meta Title:</strong> ${escHtml(d.meta_title)}</div>
                        <div><strong>Meta Desc:</strong> ${escHtml(d.meta_description)}</div>
                        <div><strong>Keywords:</strong> <span class="text-slate-600">${escHtml(d.meta_keywords || '')}</span></div>
                    </div>
                    <div class="p-3 rounded border border-slate-200 bg-white prose max-w-none">${d.intro_copy_html || ''}</div>
                    <div class="p-3 rounded border border-slate-200 bg-slate-50 space-y-1">
                        <strong>FAQs:</strong>
                        ${(d.faqs || []).map(f => `<div><strong>Q: ${escHtml(f.question)}</strong><div class="text-slate-600">${escHtml(f.answer)}</div></div>`).join('')}
                    </div>
                `;
            } catch (e) { alert(e.message); }
            finally { this.disabled = false; this.textContent = orig; }
        });

        const catFilterEl = document.getElementById('catRouteFilter');
        const applyCatRouteFilter = () => {
            const f = catFilterEl ? catFilterEl.value : 'all';
            document.querySelectorAll('#catRouteTableBody tr.cat-route-row').forEach(r => {
                const st = r.dataset.status || 'pending';
                const show = (f === 'all') || (f === 'pending' && st !== 'done') || (f === 'done' && st === 'done');
                r.classList.toggle('hidden', !show);
            });
        };
        if (catFilterEl) catFilterEl.addEventListener('change', applyCatRouteFilter);

        document.querySelectorAll('.btn-run-single-route').forEach(btn => {
            btn.addEventListener('click', async function() {
                const row = this.closest('tr.cat-route-row');
                if (!row) return;
                this.disabled = true; this.textContent = '...';
                row.querySelector('.cell-cat-status').innerHTML = '<span class="shadcn-badge"><span class="status-dot status-dot-warn"></span>Processing</span>';
                try {
                    const res = await postAction('generateCategorySeo', {
                        category: row.dataset.label,
                        url_slug: row.dataset.slug,
                        page_type: row.dataset.pageType,
                        type: row.dataset.type,
                        city: document.getElementById('catSeoCity').value,
                        language: document.getElementById('catSeoLang').value,
                        save_to_db: true
                    });
                    syncCatRowInTable(row.dataset.slug, res.package || {});
                } catch (e) {
                    row.querySelector('.cell-cat-status').innerHTML = '<span class="shadcn-badge">Error</span>';
                    this.disabled = false; this.textContent = 'Retry';
                    alert(e.message);
                }
            });
        });

        let stopCatBatchRequested = false;
        const stopCatBtn = document.getElementById('btnStopCatBatch');
        if (stopCatBtn) {
            stopCatBtn.addEventListener('click', () => {
                stopCatBatchRequested = true;
                stopCatBtn.textContent = 'Stopping...';
                stopCatBtn.disabled = true;
            });
        }

        document.querySelectorAll('.btn-cat-batch').forEach(btn => {
            btn.addEventListener('click', async function() {
                const targetRaw = this.dataset.target;
                const allPending = Array.from(document.querySelectorAll('#catRouteTableBody tr.cat-route-row[data-status="pending"]'));
                if (allPending.length === 0) {
                    alert('All canonical category and core page routes already have SEO saved! Use the filter dropdown to inspect or Re-run individual routes.');
                    return;
                }
                const targetCount = targetRaw === 'all' ? allPending.length : Math.min(allPending.length, parseInt(targetRaw, 10) || 5);
                const queue = allPending.slice(0, targetCount);

                const logEl = document.getElementById('catBatchLog');
                const progWrap = document.getElementById('catBatchProgressWrap');
                const progBar = document.getElementById('catBatchProgressBar');
                const progPct = document.getElementById('catBatchProgressPct');
                const progText = document.getElementById('catBatchProgressText');

                logEl.classList.remove('hidden');
                progWrap.classList.remove('hidden');
                logEl.textContent = `Starting parallel Gemini batch for ${queue.length} canonical route(s)...\n`;
                progBar.style.width = '0%';
                progPct.textContent = '0%';
                progText.textContent = `Queued ${queue.length} route(s)...`;

                stopCatBatchRequested = false;
                document.querySelectorAll('.btn-cat-batch').forEach(b => b.disabled = true);
                if (stopCatBtn) { stopCatBtn.classList.remove('hidden'); stopCatBtn.disabled = false; stopCatBtn.textContent = 'Stop'; }

                let savedCount = 0;
                let cursor = 0;
                const city = document.getElementById('catSeoCity').value;
                const language = document.getElementById('catSeoLang').value;

                const runRouteChunk = async (chunkRows) => {
                    const items = chunkRows.map(r => {
                        r.querySelector('.cell-cat-status').innerHTML = '<span class="shadcn-badge"><span class="status-dot status-dot-warn"></span>Processing</span>';
                        return { slug: r.dataset.slug, page_type: r.dataset.pageType, label: r.dataset.label, type: r.dataset.type };
                    });
                    const res = await postAction('optimizeCategoryRouteBatch', { items, city, language });
                    for (const itemRes of (res.results || [])) {
                        if (itemRes.ok) {
                            savedCount++;
                            syncCatRowInTable(itemRes.slug, itemRes);
                            logEl.textContent += `  DONE [${itemRes.slug}] (${res.model}) -> ${itemRes.meta_title}\n`;
                        } else {
                            const errRow = chunkRows.find(r => r.dataset.slug === itemRes.slug);
                            if (errRow) errRow.querySelector('.cell-cat-status').innerHTML = '<span class="shadcn-badge">Error</span>';
                            logEl.textContent += `  ERR  [${itemRes.slug}] -> ${itemRes.error}\n`;
                        }
                    }
                    logEl.scrollTop = logEl.scrollHeight;
                    const pct = Math.min(100, Math.round((savedCount / Math.max(1, queue.length)) * 100));
                    progBar.style.width = `${pct}%`;
                    progPct.textContent = `${pct}%`;
                    progText.textContent = `Saved ${savedCount} / ${queue.length} canonical route(s)`;
                };

                while (!stopCatBatchRequested && cursor < queue.length) {
                    const batchSlice = queue.slice(cursor, cursor + 8);
                    cursor += batchSlice.length;
                    const chunks = batchSlice.length > 4 ? [batchSlice.slice(0, 4), batchSlice.slice(4, 8)] : [batchSlice];
                    try {
                        await Promise.allSettled(chunks.map(c => runRouteChunk(c)));
                    } catch (e) {
                        logEl.textContent += `  ERROR: ${e.message}\n`;
                        break;
                    }
                }

                if (!stopCatBatchRequested && savedCount === queue.length) {
                    progBar.style.width = '100%';
                    progPct.textContent = '100%';
                    logEl.textContent += `Batch complete! Saved ${savedCount} canonical route SEO package(s).\n`;
                } else if (stopCatBatchRequested) {
                    logEl.textContent += `Stopped after ${savedCount} saved route(s).\n`;
                }
                document.querySelectorAll('.btn-cat-batch').forEach(b => b.disabled = false);
                if (stopCatBtn) stopCatBtn.classList.add('hidden');
            });
        });

        // 6. Live Technical URL Audit
        document.getElementById('btnRunAudit').addEventListener('click', async function() {
            const orig = this.textContent; this.disabled = true; this.textContent = 'Auditing...';
            try {
                const res = await postAction('auditUrl', { url: document.getElementById('auditUrlInput').value });
                const m = res.metrics || {};
                const a = res.analysis || {};
                const critHtml = (a.critical_issues || []).map(i => `<div class="p-2.5 rounded border border-slate-300 bg-slate-50"><strong>[Critical] ${escHtml(i.issue)}</strong><div class="text-slate-600 mt-0.5">Fix: ${escHtml(i.fix)}</div></div>`).join('');
                const warnHtml = (a.warnings || []).map(i => `<div class="p-2.5 rounded border border-slate-200 bg-white"><strong>[Warning] ${escHtml(i.issue)}</strong><div class="text-slate-600 mt-0.5">Fix: ${escHtml(i.fix)}</div></div>`).join('');
                document.getElementById('auditResultBox').innerHTML = `
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3 rounded border border-slate-200 bg-slate-50"><div class="text-slate-500">HTTP / TTFB</div><div class="font-mono font-semibold mt-0.5">${m.http_code} · ${m.load_time_ms}ms</div></div>
                        <div class="p-3 rounded border border-slate-200 bg-slate-50"><div class="text-slate-500">robots.txt / sitemap</div><div class="font-mono font-semibold mt-0.5">${m.robots_txt_status} / ${m.sitemap_xml_status}</div></div>
                        <div class="p-3 rounded border border-slate-200 bg-slate-50"><div class="text-slate-500">Rendered Text / JSON-LD</div><div class="font-mono font-semibold mt-0.5">${m.rendered_body_text_chars ?? 0} chars · ${m.json_ld_blocks ?? 0} blocks</div></div>
                        <div class="p-3 rounded border border-slate-200 bg-slate-50"><div class="text-slate-500">AI Tech Score</div><div class="font-mono font-semibold mt-0.5">${a.technical_score ?? '?'} / 100 (${escHtml(a.grade || '-')})</div></div>
                    </div>
                    ${a.quick_wins_summary ? `<div class="p-3 rounded border border-slate-200 bg-white text-xs text-slate-700">${escHtml(a.quick_wins_summary)}</div>` : ''}
                    <div class="space-y-2 text-xs">${critHtml}${warnHtml}</div>
                `;
            } catch (e) { alert(e.message); }
            finally { this.disabled = false; this.textContent = orig; }
        });

        // 7. Schema & GBP
        document.getElementById('btnGenSchema').addEventListener('click', async function() {
            this.disabled = true;
            try {
                const res = await postAction('generateSchema', {
                    schema_type: document.getElementById('schemaType').value,
                    product_id: document.getElementById('schemaProdId').value,
                    product_type: document.getElementById('schemaProdType').value
                });
                document.getElementById('schemaOutput').textContent = res.json_ld || '';
            } catch (e) { alert(e.message); }
            finally { this.disabled = false; }
        });

        document.getElementById('btnCopySchema').addEventListener('click', function() {
            navigator.clipboard.writeText(document.getElementById('schemaOutput').textContent);
            this.textContent = 'Copied';
            setTimeout(() => { this.textContent = 'Copy JSON-LD'; }, 1500);
        });

        document.getElementById('btnGenGbp').addEventListener('click', async function() {
            const orig = this.textContent; this.disabled = true; this.textContent = 'Generating...';
            try {
                const res = await postAction('generateGbp', {
                    mode: document.getElementById('gbpMode').value,
                    context: document.getElementById('gbpContext').value
                });
                const g = res.gbp || {};
                document.getElementById('gbpResultBox').innerHTML = `
                    <div class="p-3 rounded border border-slate-200 bg-slate-50">
                        <strong>${escHtml(g.gbp_post_title)} (${escHtml(g.cta_type)})</strong>
                        <p class="text-slate-700 mt-1 whitespace-pre-line">${escHtml(g.gbp_post_body)}</p>
                    </div>
                    <div class="p-3 rounded border border-slate-200 bg-white">
                        <strong>Review Reply Template:</strong>
                        <p class="text-slate-700 mt-1">${escHtml(g.review_reply_template)}</p>
                    </div>
                `;
            } catch (e) { alert(e.message); }
            finally { this.disabled = false; this.textContent = orig; }
        });

        // 8. Blog Studio
        document.querySelectorAll('.btn-gen-blog').forEach(btn => {
            btn.addEventListener('click', async function() {
                const orig = this.textContent;
                this.disabled = true; this.textContent = 'Writing...';
                try {
                    const res = await postAction('generateBlog', {
                        topic: document.getElementById('blogTopic').value,
                        focus_keyword: document.getElementById('blogFocusKw').value,
                        audience: document.getElementById('blogAudience').value,
                        save_mode: this.dataset.save
                    });
                    const b = res.blog || {};
                    const coverHtml = b.image_url ? `<img src="${escHtml(b.image_url)}" alt="" class="w-full h-44 object-cover rounded border border-slate-200 mb-2">` : '';
                    document.getElementById('blogResultBox').innerHTML = `
                        <div class="p-3 rounded border border-slate-200 bg-slate-50 text-xs space-y-1">
                            <div><strong>Title:</strong> ${escHtml(b.title)} ${res.blog_id ? `<span class="shadcn-badge">Saved Blog #${res.blog_id}</span> <a href="index.php?controller=blogs&edit=${res.blog_id}" class="underline ml-1">Edit in Blogs Manager</a>` : ''}</div>
                            <div><strong>Slug:</strong> <code>${escHtml(b.slug)}</code> · <strong>Meta Title:</strong> ${escHtml(b.meta_title)}</div>
                            <div><strong>Meta Desc:</strong> ${escHtml(b.meta_description)}</div>
                        </div>
                        <div class="p-4 rounded border border-slate-200 bg-white text-xs space-y-2 max-h-96 overflow-y-auto">${coverHtml}${b.content_html || ''}</div>
                    `;
                } catch (e) { alert(e.message); }
                finally { this.disabled = false; this.textContent = orig; }
            });
        });

        // 9. SEO Director Chat
        function formatDirectorMarkdown(raw) {
            const safe = escHtml(raw || '');
            const lines = safe.split(/\r?\n/);
            let html = '';
            let inList = false;
            const inlineFmt = (s) => s
                .replace(/\*\*\*([^*]+)\*\*\*/g, '<strong><em>$1</em></strong>')
                .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
                .replace(/\*([^*]+)\*/g, '<em>$1</em>')
                .replace(/`([^`]+)`/g, '<code class="px-1 py-0.5 rounded bg-slate-100 text-slate-800 text-[11px]">$1</code>');

            for (const line of lines) {
                const t = line.trim();
                if (/^(\*{3,}|-{3,})$/.test(t)) {
                    if (inList) { html += '</ul>'; inList = false; }
                    html += '<hr class="my-2 border-slate-200">';
                } else if (/^#{1,3}\s+/.test(t)) {
                    if (inList) { html += '</ul>'; inList = false; }
                    html += `<div class="font-semibold text-slate-900 mt-2 mb-1">${inlineFmt(t.replace(/^#{1,3}\s+/, ''))}</div>`;
                } else if (/^[*\-]\s+/.test(t)) {
                    if (!inList) { html += '<ul class="list-disc pl-5 space-y-1 my-1.5">'; inList = true; }
                    html += `<li>${inlineFmt(t.replace(/^[*\-]\s+/, ''))}</li>`;
                } else if (t === '') {
                    if (inList) { html += '</ul>'; inList = false; }
                    html += '<div class="h-1.5"></div>';
                } else {
                    if (inList) { html += '</ul>'; inList = false; }
                    html += `<p class="my-1 leading-relaxed">${inlineFmt(t)}</p>`;
                }
            }
            if (inList) html += '</ul>';
            return html;
        }

        const directorHistory = [];
        async function sendChat() {
            const input = document.getElementById('chatInput');
            const msg = input.value.trim();
            if (!msg) return;
            const box = document.getElementById('chatMessages');
            box.innerHTML += `<div class="p-3 rounded bg-slate-900 text-white ml-8"><strong>You:</strong> ${escHtml(msg)}</div>`;
            input.value = '';
            box.scrollTop = box.scrollHeight;
            const btn = document.getElementById('btnSendChat');
            btn.disabled = true;
            try {
                const res = await postAction('chat', { message: msg, history: directorHistory.slice(-6) });
                directorHistory.push({ role: 'user', text: msg });
                directorHistory.push({ role: 'assistant', text: res.reply || '' });
                box.innerHTML += `<div class="p-3 rounded bg-white border border-slate-200 text-slate-800 mr-8"><div class="text-[11px] font-semibold text-slate-500 mb-1">SEO Director (${escHtml(res.model)})</div><div class="text-xs text-slate-800">${formatDirectorMarkdown(res.reply)}</div></div>`;
            } catch (e) {
                box.innerHTML += `<div class="p-3 rounded bg-white border border-slate-300 text-slate-700">Error: ${escHtml(e.message)}</div>`;
            } finally {
                btn.disabled = false;
                box.scrollTop = box.scrollHeight;
            }
        }
        document.getElementById('btnSendChat').addEventListener('click', sendChat);
        document.getElementById('chatInput').addEventListener('keydown', e => { if (e.key === 'Enter') sendChat(); });

        // 10. Logs & Fallbacks Inspector
        function bindLogInspectors() {
            document.querySelectorAll('.btn-inspect-log').forEach(btn => {
                btn.onclick = function() {
                    const lg = JSON.parse(this.dataset.log || '{}');
                    document.getElementById('logInspectorTitle').textContent = `Log #${lg.id} — ${lg.action_type} (${lg.target_ref || '-'})`;
                    let fb = {
                        status: lg.status,
                        model_requested: lg.model_requested,
                        model_used: lg.model_used,
                        latency_ms: lg.latency_ms,
                        tokens_used: lg.tokens_used,
                        error_message: lg.error_message || null,
                        attempts: []
                    };
                    try { fb.attempts = JSON.parse(lg.fallback_chain || '[]'); } catch (e) {}
                    document.getElementById('logFallbackBox').textContent = JSON.stringify(fb, null, 2);
                    document.getElementById('logGeneratedBox').textContent = lg.generated_payload || '(none)';
                    document.getElementById('logSavedBox').textContent = (lg.saved_tables ? `Tables: ${lg.saved_tables}\n\n` : '') + (lg.saved_payload || '(preview only / not saved)');
                    const card = document.getElementById('logInspectorCard');
                    card.classList.remove('hidden');
                    card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                };
            });
        }
        bindLogInspectors();

        // 11. Autopilot Save & Test Run
        const btnSaveAp = document.getElementById('btnSaveAutopilot');
        if (btnSaveAp) {
            btnSaveAp.addEventListener('click', async function() {
                this.disabled = true;
                try {
                    const res = await postAction('saveAutopilot', {
                        enabled: document.getElementById('apEnabled').checked,
                        hourly_products: document.getElementById('apHourlyProducts').value,
                        blog_publish: document.getElementById('apBlogPublish').value === '1',
                        daily_blog: document.getElementById('apDailyBlog').checked,
                        write_sitemap: document.getElementById('apWriteSitemap').checked,
                        weekly_keywords: document.getElementById('apWeeklyKeywords').checked
                    });
                    document.getElementById('apStatusBadge').textContent = (res.autopilot?.seo_autopilot_enabled === '1') ? 'ENABLED' : 'PAUSED';
                    alert('Autopilot settings saved!');
                } catch (e) { alert(e.message); }
                finally { this.disabled = false; }
            });
        }

        document.querySelectorAll('.btn-run-autopilot').forEach(btn => {
            btn.addEventListener('click', async function() {
                const orig = this.textContent;
                this.disabled = true; this.textContent = 'Running...';
                const out = document.getElementById('apRunOutput');
                out.classList.remove('hidden');
                out.textContent = 'Running Autopilot task `' + this.dataset.task + '`...';
                try {
                    const res = await postAction('runAutopilotNow', {
                        task: this.dataset.task,
                        dry_run: this.dataset.dry === '1',
                        force: true
                    });
                    out.textContent = JSON.stringify(res, null, 2);
                } catch (e) {
                    out.textContent = 'Error: ' + e.message;
                } finally {
                    this.disabled = false; this.textContent = orig;
                }
            });
        });

        document.getElementById('btnRefreshLogs').addEventListener('click', async function() {
            this.disabled = true;
            try {
                const res = await postAction('fetchLogs', {
                    status: document.getElementById('logStatusFilter').value,
                    limit: 60
                });
                const tbody = document.getElementById('logsTableBody');
                tbody.innerHTML = (res.logs || []).map((lg, idx) => `
                    <tr>
                        <td class="text-xs font-mono text-slate-500">${idx + 1}</td>
                        <td class="text-xs font-mono text-slate-500">${escHtml(lg.created_at || '')}</td>
                        <td>
                            <div class="font-semibold text-slate-900 text-xs">${escHtml(lg.action_type || '')}</div>
                            <div class="text-[11px] font-mono text-slate-500 truncate">${escHtml(lg.target_ref || '')}</div>
                            <div class="text-xs text-slate-600 mt-0.5 clamp-2" title="${escHtml(lg.summary || '')}">${escHtml(lg.summary || '')}</div>
                        </td>
                        <td class="text-xs">
                            <span class="shadcn-badge">${escHtml(lg.status || 'success')}</span>
                            <div class="text-[11px] font-mono text-slate-600 mt-1 truncate">${escHtml(lg.model_used || lg.model_requested || '-')}</div>
                        </td>
                        <td class="text-xs font-mono text-slate-600">${escHtml(lg.saved_tables || '-')}</td>
                        <td class="text-xs font-mono text-slate-600">
                            <div>${lg.tokens_used || 0} tok</div>
                            <div class="text-slate-400">${lg.latency_ms || 0} ms</div>
                        </td>
                        <td style="text-align:right;">
                            <button type="button" class="shadcn-btn shadcn-btn-sm btn-inspect-log" data-log="${escHtml(JSON.stringify(lg))}">Inspect</button>
                        </td>
                    </tr>
                `).join('') || '<tr><td colspan="7" class="text-center text-slate-400 py-8">No logs found for this filter.</td></tr>';
                bindLogInspectors();
            } catch (e) { alert(e.message); }
            finally { this.disabled = false; }
        });
    })();
    </script>
</body>
</html>
