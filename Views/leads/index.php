<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($pageTitle); ?> - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
    <style>
        .leads-table { table-layout: fixed; width: 100%; }
        .leads-table th, .leads-table td { vertical-align: top !important; padding: 10px 10px !important; }
        .leads-inline-input, .leads-inline-select {
            width: auto !important;
            max-width: 100%;
            height: 30px;
            padding: 0 9px;
            font-size: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: #ffffff;
            color: #0f172a;
            outline: none;
        }
        .leads-inline-select:focus, .leads-inline-input:focus {
            border-color: #0f172a;
            box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.06);
        }
        .kanban-col {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            min-height: 460px;
            display: flex;
            flex-direction: column;
        }
        .kanban-col.drag-over {
            border-color: #0f172a;
            background: #f1f5f9;
        }
        .kanban-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 7px;
            padding: 10px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            cursor: grab;
            transition: border-color 0.12s ease, box-shadow 0.12s ease;
        }
        .kanban-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
        }
        .pill-filter {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            font-size: 11.5px;
            font-weight: 500;
            border-radius: 9999px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #475569;
            text-decoration: none;
            transition: all 0.12s ease;
            white-space: nowrap;
        }
        .pill-filter:hover { background: #f8fafc; border-color: #cbd5e1; color: #0f172a; }
        .pill-filter.active { background: #0f172a; border-color: #0f172a; color: #ffffff; }
        .pill-count {
            font-size: 10px;
            padding: 0 6px;
            border-radius: 9999px;
            background: rgba(15, 23, 42, 0.06);
            color: inherit;
        }
        .pill-filter.active .pill-count { background: rgba(255, 255, 255, 0.18); }
        .icon-btn-sm {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 5px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            font-size: 11.5px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.12s ease;
        }
        .icon-btn-sm:hover { background: #f8fafc; border-color: #cbd5e1; color: #0f172a; }
        .view-switch-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 10px; border-radius: 5px; font-size: 12px; font-weight: 500;
            text-decoration: none !important; color: #475569 !important; transition: all 0.12s ease;
        }
        .view-switch-btn:hover { color: #0f172a !important; background: #f8fafc; }
        .view-switch-btn.active { background: #0f172a !important; color: #ffffff !important; }
    </style>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php
        $kpis = $kpis ?? [];
        $stageCounts = $stageCounts ?? [];
        $topSources = $topSources ?? [];
        $callerStats = $callerStats ?? [];
        $leads = $leads ?? [];
        $kanbanColumns = $kanbanColumns ?? [];
        $contactHistory = $contactHistory ?? [];
        $abandonedLeads = $abandonedLeads ?? [];
        $statuses = $statuses ?? [];
        $sources = $sources ?? [];
        $channels = $channels ?? [];
        $tab = $tab ?? 'pipeline';
        $statusFilter = $statusFilter ?? 'all';
        $sourceFilter = $sourceFilter ?? 'all';
        $callerFilter = $callerFilter ?? 'all';
        $quickFilter = $quickFilter ?? '';
        $viewMode = $viewMode ?? 'table';
        $search = $search ?? '';
        $page = $page ?? 1;
        $perPage = $perPage ?? 25;
        $totalPages = $totalPages ?? 1;
        $totalFilteredLeads = $totalFilteredLeads ?? count($leads);

        if (!function_exists('leadWaUrl')) {
            function leadWaUrl(string $phone, string $name = '', string $subject = ''): string {
                $digits = preg_replace('/\D+/', '', $phone);
                if ($digits === '') return '';
                if (strlen($digits) === 10) $digits = '91' . $digits;
                $text = 'Hi ' . ($name !== '' ? $name : 'there') . '! Thank you for contacting Sri Shringarr Fashion Studio'
                    . ($subject !== '' ? " regarding {$subject}" : '')
                    . '. How can our bridal concierge assist you today?';
                return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
            }
        }

        $leadsUrl = function(array $overrides = []) use ($tab, $statusFilter, $sourceFilter, $callerFilter, $quickFilter, $viewMode, $search, $perPage): string {
            $params = [
                'controller' => 'leads',
                'tab'        => $overrides['tab'] ?? $tab,
                'view'       => $overrides['view'] ?? $viewMode,
                'status'     => $overrides['status'] ?? $statusFilter,
                'source'     => $overrides['source'] ?? $sourceFilter,
                'caller'     => $overrides['caller'] ?? $callerFilter,
                'quick'      => $overrides['quick'] ?? $quickFilter,
                'q'          => $overrides['q'] ?? $search,
                'per_page'   => $overrides['per_page'] ?? $perPage,
                'page'       => $overrides['page'] ?? 1,
            ];
            $clean = [];
            foreach ($params as $k => $v) {
                if ($v === '' || ($k === 'status' && $v === 'all') || ($k === 'source' && $v === 'all') || ($k === 'caller' && $v === 'all') || ($k === 'page' && (int)$v === 1) || ($k === 'per_page' && (int)$v === 25) || ($k === 'view' && $v === 'table')) {
                    if ($k !== 'controller' && $k !== 'tab') continue;
                }
                $clean[$k] = $v;
            }
            return 'index.php?' . http_build_query($clean);
        };

        $totalPipeline = max(1, (int)($kpis['total'] ?? 0));
        $convRate = $kpis['total'] > 0 ? round(($kpis['converted'] / $totalPipeline) * 100, 1) : 0;
        $trialRate = $kpis['total'] > 0 ? round(($kpis['trials'] / $totalPipeline) * 100, 1) : 0;
    ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-5 lg:p-6">
                <div class="page-container">

                    <!-- Executive Header & Toolbar -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h1 class="text-xl font-semibold text-slate-900 tracking-tight">Leads &amp; Bridal Concierge CRM</h1>
                                <span class="shadcn-badge">
                                    <span class="status-dot <?php echo !empty($kpis['gemini_configured']) ? 'status-dot-ok' : 'status-dot-muted'; ?>"></span>
                                    Gemini AI <?php echo !empty($kpis['gemini_configured']) ? 'Connected' : 'Offline'; ?>
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Track trials, Instagram/Flyrobe/Justdial enquiries, SKU lookups, caller follow-ups, and Gemini WhatsApp replies in one workspace.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a href="index.php?controller=voice_ai" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                <i class="fa-solid fa-microphone-lines"></i> Voice AI Studio
                                <?php if (!empty($voiceStats['calls_total']) || !empty($voiceStats['appts_upcoming'])): ?>
                                    <span class="pill-count"><?php echo (int)($voiceStats['calls_total'] ?? 0); ?></span>
                                <?php endif; ?>
                            </a>
                            <button type="button" onclick="toggleSection('ai-copilot-card')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                <i class="fa-solid fa-wand-magic-sparkles"></i> AI Copilot
                            </button>
                            <button type="button" onclick="openModal('excel-import-modal')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                <i class="fa-solid fa-file-excel"></i> Sync Sheet / Excel
                            </button>
                            <a href="index.php?controller=leads&action=template" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm" title="Download sample XLSX template">
                                <i class="fa-solid fa-file-arrow-down"></i> Template
                            </a>
                            <a href="index.php?controller=leads&export=csv" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                <i class="fa-solid fa-download"></i> Export CSV
                            </a>
                            <button type="button" onclick="toggleSection('add-lead-panel')" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                                <i class="fa-solid fa-plus"></i> Add Lead
                            </button>
                        </div>
                    </div>

                    <?php if (!empty($flash)): ?>
                        <div class="shadcn-card mb-4 border-slate-300">
                            <div class="shadcn-card-body py-2.5 px-4 text-xs flex items-center justify-between gap-2 text-slate-800">
                                <div class="flex items-center gap-2">
                                    <span class="status-dot status-dot-ok"></span>
                                    <span><?php echo htmlspecialchars($flash); ?></span>
                                </div>
                                <button type="button" onclick="this.closest('.shadcn-card').remove()" class="text-slate-400 hover:text-slate-700 text-[11px]">Dismiss</button>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- 5 Executive KPI Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 mb-5">
                        <a href="<?php echo htmlspecialchars($leadsUrl(['tab' => 'pipeline', 'status' => 'all', 'quick' => ''])); ?>" class="shadcn-stat-card hover:border-slate-300 transition-colors no-underline">
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Total Pipeline</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-0.5"><?php echo number_format((int)($kpis['total'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate"><?php echo number_format((int)($kpis['new'] ?? 0)); ?> uncontacted new</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-users"></i></div>
                        </a>

                        <a href="<?php echo htmlspecialchars($leadsUrl(['tab' => 'pipeline', 'status' => 'trial_scheduled', 'quick' => ''])); ?>" class="shadcn-stat-card hover:border-slate-300 transition-colors no-underline">
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Trials &amp; Visits</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-0.5"><?php echo number_format((int)($kpis['trials'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate"><?php echo $trialRate; ?>% of pipeline</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-calendar-check"></i></div>
                        </a>

                        <a href="<?php echo htmlspecialchars($leadsUrl(['tab' => 'pipeline', 'status' => 'follow_up', 'quick' => ''])); ?>" class="shadcn-stat-card hover:border-slate-300 transition-colors no-underline">
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Follow-Ups</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-0.5"><?php echo number_format((int)($kpis['followup'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate"><?php echo number_format((int)($kpis['has_event_cnt'] ?? 0)); ?> have event dates</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-clock-rotate-left"></i></div>
                        </a>

                        <a href="<?php echo htmlspecialchars($leadsUrl(['tab' => 'pipeline', 'status' => 'all', 'quick' => 'dna'])); ?>" class="shadcn-stat-card hover:border-slate-300 transition-colors no-underline">
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">DNA / Unanswered</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-0.5"><?php echo number_format((int)($kpis['dna_cnt'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate">Ready for WhatsApp revival</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-phone-slash"></i></div>
                        </a>

                        <a href="<?php echo htmlspecialchars($leadsUrl(['tab' => 'abandoned', 'status' => 'all', 'quick' => ''])); ?>" class="shadcn-stat-card hover:border-slate-300 transition-colors no-underline">
                            <div class="min-w-0">
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Converted / Carts</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-0.5"><?php echo number_format((int)($kpis['converted'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate"><?php echo $convRate; ?>% won · <?php echo number_format((int)($kpis['abandoned_total'] ?? 0)); ?> cart drops</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-bag-shopping"></i></div>
                        </a>
                    </div>

                    <!-- Collapsible Gemini AI Sales Director Copilot -->
                    <div id="ai-copilot-card" class="shadcn-card hidden mb-5">
                        <div class="shadcn-card-header py-3">
                            <div class="flex items-center gap-2.5">
                                <div class="shadcn-icon-box"><i class="fa-solid fa-sparkles"></i></div>
                                <div>
                                    <h2 class="text-sm font-semibold text-slate-900">Gemini Sales Director Copilot</h2>
                                    <p class="text-[11px] text-slate-500">Prioritize warm bridal leads, analyze caller notes, or batch-score unscored enquiries.</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" id="btn-score-all" onclick="runAiBatchScore()" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                    <i class="fa-solid fa-gauge-high"></i> AI Score Unscored (20)
                                </button>
                                <button type="button" onclick="askAiCopilot('Review recent active leads, responses, and pending checkout visitors. Give the top 5 priority callbacks and exact WhatsApp actions for Nancy and Ragini today.')" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                                    <i class="fa-solid fa-bolt"></i> Today's Priority Plan
                                </button>
                                <button type="button" onclick="toggleSection('ai-copilot-card')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Hide</button>
                            </div>
                        </div>
                        <div class="shadcn-card-body py-3.5 space-y-3">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" onclick="askAiCopilot('Which leads with upcoming wedding/event dates haven\'t been converted yet? List top 8 with suggested follow-ups.')" class="pill-filter">Upcoming Event Dates</button>
                                <button type="button" onclick="askAiCopilot('Draft a polite, high-converting WhatsApp revival template for DNA (Did Not Answer) bridal lehenga leads from Vile Parle showroom.')" class="pill-filter">DNA WhatsApp Revival Template</button>
                                <button type="button" onclick="askAiCopilot('Summarize performance across lead sources (Instagram, Flyrobe, Facebook, Google) based on pipeline snapshot.')" class="pill-filter">Channel Quality Breakdown</button>
                            </div>
                            <form onsubmit="event.preventDefault(); askAiCopilot(document.getElementById('ai-copilot-input').value);" class="flex flex-col sm:flex-row gap-2">
                                <input type="text" id="ai-copilot-input" placeholder="Ask Sales AI (e.g. 'Identify high-budget bridal trials to call before 5 PM')..." class="shadcn-input flex-1 text-xs">
                                <button type="submit" id="btn-ask-copilot" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Ask AI</button>
                            </form>
                            <div id="ai-copilot-output" class="hidden p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 whitespace-pre-wrap leading-relaxed"></div>
                        </div>
                    </div>

                    <!-- Collapsible Add Lead Panel -->
                    <div id="add-lead-panel" class="shadcn-card hidden mb-5">
                        <div class="shadcn-card-header py-3">
                            <h2 class="text-sm font-semibold text-slate-900">Add New Lead &amp; Initial Note</h2>
                            <button type="button" onclick="toggleSection('add-lead-panel')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Close</button>
                        </div>
                        <div class="shadcn-card-body">
                            <form method="POST" action="index.php?controller=leads&tab=pipeline" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                                <input type="hidden" name="act" value="add_lead">
                                <div>
                                    <label class="shadcn-label">Customer Name *</label>
                                    <input type="text" name="name" required placeholder="e.g. Riya Sharma" class="shadcn-input">
                                </div>
                                <div>
                                    <label class="shadcn-label">Phone / WhatsApp *</label>
                                    <input type="text" name="phone" required placeholder="+91 98..." class="shadcn-input">
                                </div>
                                <div>
                                    <label class="shadcn-label">Email &amp; City</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="email" name="email" placeholder="Email" class="shadcn-input">
                                        <input type="text" name="location" placeholder="Andheri / Mumbai" class="shadcn-input">
                                    </div>
                                </div>
                                <div>
                                    <label class="shadcn-label">Lead Source &amp; Caller</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <select name="source" class="shadcn-input">
                                            <?php foreach ($sources as $sk => $sv): ?>
                                                <option value="<?php echo htmlspecialchars($sk); ?>"><?php echo htmlspecialchars($sv); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="text" name="assigned_to" placeholder="Caller (e.g. Nancy)" list="callers-datalist" class="shadcn-input">
                                    </div>
                                </div>
                                <div>
                                    <label class="shadcn-label">Occasion / Subject</label>
                                    <input type="text" name="subject" value="Bridal Lehenga Enquiry" class="shadcn-input">
                                </div>
                                <div>
                                    <label class="shadcn-label">Event Date</label>
                                    <input type="text" name="event_date" placeholder="e.g. 24 Jan 2027" class="shadcn-input">
                                </div>
                                <div>
                                    <label class="shadcn-label">Budget &amp; SKU</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="text" name="budget" placeholder="₹15,000" class="shadcn-input">
                                        <input type="text" name="product_sku" placeholder="FM48013/3" class="shadcn-input">
                                    </div>
                                </div>
                                <div>
                                    <label class="shadcn-label">Priority</label>
                                    <select name="priority" class="shadcn-input">
                                        <option value="high">High (Urgent / Bridal)</option>
                                        <option value="normal" selected>Normal</option>
                                        <option value="low">Low</option>
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="shadcn-label">Customer Requirement / Enquiry</label>
                                    <input type="text" name="message" placeholder="Red bridal lehenga + matching Kundan set for wedding" class="shadcn-input">
                                </div>
                                <div>
                                    <label class="shadcn-label">Initial Response (Optional)</label>
                                    <input type="text" name="first_response" placeholder="Called, wants Sat trial" class="shadcn-input">
                                </div>
                                <div class="flex items-end">
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary w-full">Save Lead</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <datalist id="callers-datalist">
                        <?php foreach ($callerStats as $cs): ?>
                            <option value="<?php echo htmlspecialchars((string)$cs['assigned_to']); ?>">
                        <?php endforeach; ?>
                        <option value="Nancy">
                        <option value="Ragini">
                    </datalist>

                    <!-- Primary Navigation Tabs + View Mode Switcher -->
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div class="shadcn-tabs mb-0">
                            <a href="<?php echo htmlspecialchars($leadsUrl(['tab' => 'pipeline', 'page' => 1])); ?>" class="shadcn-tab <?php echo $tab === 'pipeline' ? 'active' : ''; ?>">
                                Active Pipeline <span class="pill-count"><?php echo number_format((int)($kpis['total'] ?? 0)); ?></span>
                            </a>
                            <a href="<?php echo htmlspecialchars($leadsUrl(['tab' => 'contactus', 'page' => 1])); ?>" class="shadcn-tab <?php echo $tab === 'contactus' ? 'active' : ''; ?>">
                                Website Contact Inbox <span class="pill-count"><?php echo number_format((int)($kpis['contactus_total'] ?? 0)); ?></span>
                            </a>
                            <a href="<?php echo htmlspecialchars($leadsUrl(['tab' => 'abandoned', 'page' => 1])); ?>" class="shadcn-tab <?php echo $tab === 'abandoned' ? 'active' : ''; ?>">
                                Checkout Recovery <span class="pill-count"><?php echo number_format((int)($kpis['abandoned_total'] ?? 0)); ?></span>
                            </a>
                        </div>

                        <?php if ($tab === 'pipeline'): ?>
                            <div class="inline-flex items-center rounded-md border border-slate-200 bg-white p-0.5 gap-0.5">
                                <a href="<?php echo htmlspecialchars($leadsUrl(['view' => 'table', 'page' => 1])); ?>" class="view-switch-btn <?php echo $viewMode === 'table' ? 'active' : ''; ?>">
                                    <i class="fa-solid fa-table-list"></i> Table
                                </a>
                                <a href="<?php echo htmlspecialchars($leadsUrl(['view' => 'kanban', 'page' => 1])); ?>" class="view-switch-btn <?php echo $viewMode === 'kanban' ? 'active' : ''; ?>">
                                    <i class="fa-solid fa-columns"></i> Kanban Board
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($tab === 'pipeline'): ?>
                        <!-- Stage Funnel Strip & Smart Quick Filters -->
                        <div class="shadcn-card mb-4">
                            <div class="shadcn-card-body py-3 px-4 space-y-2.5">
                                <?php if ($viewMode === 'table'): ?>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mr-1">Stage:</span>
                                        <a href="<?php echo htmlspecialchars($leadsUrl(['status' => 'all', 'page' => 1])); ?>" class="pill-filter <?php echo $statusFilter === 'all' ? 'active' : ''; ?>">
                                            All <span class="pill-count"><?php echo number_format((int)($stageCounts['all'] ?? 0)); ?></span>
                                        </a>
                                        <?php foreach ($statuses as $sk => $sv): ?>
                                            <a href="<?php echo htmlspecialchars($leadsUrl(['status' => $sk, 'page' => 1])); ?>" class="pill-filter <?php echo $statusFilter === $sk ? 'active' : ''; ?>">
                                                <?php echo htmlspecialchars($sv); ?>
                                                <span class="pill-count"><?php echo number_format((int)($stageCounts[$sk] ?? 0)); ?></span>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="flex flex-wrap items-center gap-1.5 pt-1 border-t border-slate-100">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mr-1">Smart Views:</span>
                                    <?php
                                        $quickChips = [
                                            'high_priority' => ['High Priority', (int)($kpis['high_priority_cnt'] ?? 0)],
                                            'has_event'     => ['With Event Date', (int)($kpis['has_event_cnt'] ?? 0)],
                                            'has_sku'       => ['Has Product SKU', (int)($kpis['has_sku_cnt'] ?? 0)],
                                            'dna'           => ['DNA / Unanswered', (int)($kpis['dna_cnt'] ?? 0)],
                                            'unscored'      => ['Unscored by AI', (int)($kpis['unscored_cnt'] ?? 0)],
                                        ];
                                    ?>
                                    <?php foreach ($quickChips as $qk => [$qLabel, $qCnt]): ?>
                                        <a href="<?php echo htmlspecialchars($leadsUrl(['quick' => ($quickFilter === $qk ? '' : $qk), 'page' => 1])); ?>" class="pill-filter <?php echo $quickFilter === $qk ? 'active' : ''; ?>">
                                            <?php echo htmlspecialchars($qLabel); ?>
                                            <span class="pill-count"><?php echo number_format($qCnt); ?></span>
                                        </a>
                                    <?php endforeach; ?>

                                    <?php if (!empty($topSources)): ?>
                                        <span class="text-slate-300 mx-1">|</span>
                                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mr-1">Top Sources:</span>
                                        <?php foreach (array_slice($topSources, 0, 5) as $ts): ?>
                                            <?php $srcKey = (string)$ts['source']; ?>
                                            <a href="<?php echo htmlspecialchars($leadsUrl(['source' => ($sourceFilter === $srcKey ? 'all' : $srcKey), 'page' => 1])); ?>" class="pill-filter <?php echo $sourceFilter === $srcKey ? 'active' : ''; ?>">
                                                <?php echo htmlspecialchars($sources[$srcKey] ?? $srcKey); ?>
                                                <span class="pill-count"><?php echo number_format((int)$ts['cnt']); ?></span>
                                            </a>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Unified Search & Filter Bar -->
                    <form method="GET" action="index.php" class="shadcn-card mb-4">
                        <div class="shadcn-card-body py-2.5 px-4 flex flex-wrap items-center gap-2.5">
                            <input type="hidden" name="controller" value="leads">
                            <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
                            <input type="hidden" name="view" value="<?php echo htmlspecialchars($viewMode); ?>">
                            <?php if ($quickFilter !== ''): ?>
                                <input type="hidden" name="quick" value="<?php echo htmlspecialchars($quickFilter); ?>">
                            <?php endif; ?>
                            <div class="flex-1 min-w-[200px] relative">
                                <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search customer name, phone, city, SKU (e.g. FM48013), response, or caller..." class="shadcn-input h-8 text-xs">
                            </div>
                            <?php if ($tab === 'pipeline'): ?>
                                <?php if ($viewMode === 'table'): ?>
                                    <select name="status" class="leads-inline-select">
                                        <option value="all">All Stages</option>
                                        <?php foreach ($statuses as $k => $lbl): ?>
                                            <option value="<?php echo htmlspecialchars($k); ?>" <?php echo $statusFilter === $k ? 'selected' : ''; ?>><?php echo htmlspecialchars($lbl); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                                <select name="source" class="leads-inline-select">
                                    <option value="all">All Sources</option>
                                    <?php foreach ($sources as $sk => $sv): ?>
                                        <option value="<?php echo htmlspecialchars($sk); ?>" <?php echo $sourceFilter === $sk ? 'selected' : ''; ?>><?php echo htmlspecialchars($sv); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="caller" class="leads-inline-select">
                                    <option value="all">All Callers</option>
                                    <?php foreach ($callerStats as $cs): ?>
                                        <?php $cName = (string)$cs['assigned_to']; ?>
                                        <option value="<?php echo htmlspecialchars($cName); ?>" <?php echo $callerFilter === $cName ? 'selected' : ''; ?>><?php echo htmlspecialchars($cName); ?> (<?php echo (int)$cs['cnt']; ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($viewMode === 'table'): ?>
                                    <select name="per_page" class="leads-inline-select" title="Rows per page">
                                        <?php foreach ([25, 50, 100] as $pp): ?>
                                            <option value="<?php echo $pp; ?>" <?php echo $perPage === $pp ? 'selected' : ''; ?>><?php echo $pp; ?> / page</option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                            <?php endif; ?>
                            <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Apply</button>
                            <?php if ($search !== '' || $statusFilter !== 'all' || $sourceFilter !== 'all' || $callerFilter !== 'all' || $quickFilter !== ''): ?>
                                <a href="index.php?controller=leads&tab=<?php echo htmlspecialchars($tab); ?>&view=<?php echo htmlspecialchars($viewMode); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Reset</a>
                            <?php endif; ?>
                        </div>
                    </form>

                    <!-- Contextual Multi-Select Bulk Action Bar -->
                    <?php if ($tab === 'pipeline' && $viewMode === 'table'): ?>
                        <div id="bulk-action-bar" class="hidden shadcn-card mb-4 border-slate-900 bg-slate-900 text-white">
                            <div class="px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold"><span id="bulk-selected-count">0</span> lead(s) selected</span>
                                    <button type="button" onclick="clearBulkSelection()" class="text-slate-300 hover:text-white underline text-[11px]">Clear</button>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <select id="bulk-status-val" class="leads-inline-select">
                                        <option value="">Set Stage...</option>
                                        <?php foreach ($statuses as $sk => $sv): ?>
                                            <option value="<?php echo htmlspecialchars($sk); ?>"><?php echo htmlspecialchars($sv); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" onclick="applyBulkAction('set_status', document.getElementById('bulk-status-val').value)" class="shadcn-btn shadcn-btn-sm">Move Stage</button>

                                    <input type="text" id="bulk-caller-val" placeholder="Caller name" list="callers-datalist" class="leads-inline-input w-28">
                                    <button type="button" onclick="applyBulkAction('assign_caller', document.getElementById('bulk-caller-val').value)" class="shadcn-btn shadcn-btn-sm">Assign</button>

                                    <button type="button" onclick="applyBulkAction('ai_score', '')" class="shadcn-btn shadcn-btn-sm"><i class="fa-solid fa-sparkles"></i> AI Score</button>
                                    <button type="button" onclick="if(confirm('Delete selected leads permanently?')) applyBulkAction('delete', '')" class="shadcn-btn shadcn-btn-sm text-slate-700"><i class="fa-solid fa-trash"></i> Delete</button>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- ====================================================== -->
                    <!-- TAB 1: ACTIVE PIPELINE (TABLE OR KANBAN VIEW)          -->
                    <!-- ====================================================== -->
                    <?php if ($tab === 'pipeline'): ?>
                        <?php if ($viewMode === 'kanban'): ?>
                            <div class="mb-2 flex items-center justify-between text-xs text-slate-500">
                                <span>Showing up to 15 top leads per stage (drag &amp; drop cards across stages to update automatically).</span>
                                <span>Matching pipeline total: <strong><?php echo number_format($totalFilteredLeads); ?></strong></span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-5 gap-3">
                                <?php foreach (['new', 'contacted', 'trial_scheduled', 'follow_up', 'converted'] as $colStage): ?>
                                    <?php $colCards = $kanbanColumns[$colStage] ?? []; ?>
                                    <div class="kanban-col" data-stage="<?php echo htmlspecialchars($colStage); ?>"
                                         ondragover="event.preventDefault(); this.classList.add('drag-over');"
                                         ondragleave="this.classList.remove('drag-over');"
                                         ondrop="onKanbanDrop(event, '<?php echo htmlspecialchars($colStage); ?>', this)">
                                        <div class="px-3 py-2.5 border-b border-slate-200 bg-white rounded-t-lg flex items-center justify-between">
                                            <span class="text-xs font-semibold text-slate-900"><?php echo htmlspecialchars($statuses[$colStage] ?? $colStage); ?></span>
                                            <span class="shadcn-badge"><?php echo number_format((int)($stageCounts[$colStage] ?? count($colCards))); ?></span>
                                        </div>
                                        <div class="kanban-col-body p-2.5 space-y-2.5 flex-1 overflow-y-auto max-h-[680px]">
                                            <?php if (empty($colCards)): ?>
                                                <div class="text-center py-8 text-[11px] text-slate-400">No leads in this stage</div>
                                            <?php else: ?>
                                                <?php foreach ($colCards as $kc): ?>
                                                    <?php $kWa = leadWaUrl((string)$kc['phone'], (string)$kc['name'], (string)$kc['subject']); ?>
                                                    <div class="kanban-card" draggable="true" data-lead-id="<?php echo (int)$kc['id']; ?>" ondragstart="onKanbanDragStart(event, <?php echo (int)$kc['id']; ?>)">
                                                        <div class="flex items-start justify-between gap-2">
                                                            <button type="button" onclick="openLeadCopilot(<?php echo (int)$kc['id']; ?>)" class="text-left font-semibold text-xs text-slate-900 hover:underline leading-snug">
                                                                <?php echo htmlspecialchars((string)$kc['name']); ?>
                                                            </button>
                                                            <?php if ((int)($kc['ai_score'] ?? 0) > 0): ?>
                                                                <span class="shadcn-badge shrink-0"><?php echo (int)$kc['ai_score']; ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="text-[11px] text-slate-500 mt-1 flex flex-wrap gap-x-2 gap-y-0.5">
                                                            <?php if (!empty($kc['phone'])): ?>
                                                                <span><?php echo htmlspecialchars((string)$kc['phone']); ?></span>
                                                            <?php endif; ?>
                                                            <?php if (!empty($kc['location'])): ?>
                                                                <span>· <?php echo htmlspecialchars((string)$kc['location']); ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if (!empty($kc['message']) || !empty($kc['last_response'])): ?>
                                                            <p class="text-[11px] text-slate-600 mt-1.5 clamp-2 leading-snug">
                                                                <?php echo htmlspecialchars((string)($kc['last_response'] ?: $kc['message'])); ?>
                                                            </p>
                                                        <?php endif; ?>
                                                        <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between gap-1 text-[10.5px]">
                                                            <span class="text-slate-500 truncate">
                                                                <?php echo htmlspecialchars($sources[$kc['source']] ?? $kc['source']); ?>
                                                                <?php if (!empty($kc['event_date'])): ?> · <?php echo htmlspecialchars((string)$kc['event_date']); ?><?php endif; ?>
                                                            </span>
                                                            <div class="flex items-center gap-1 shrink-0">
                                                                <?php if ($kWa !== ''): ?>
                                                                    <a href="<?php echo htmlspecialchars($kWa); ?>" target="_blank" rel="noopener noreferrer" class="icon-btn-sm" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                                                                <?php endif; ?>
                                                                <button type="button" onclick="openLeadCopilot(<?php echo (int)$kc['id']; ?>)" class="icon-btn-sm" title="Open CRM Drawer"><i class="fa-solid fa-up-right-from-square"></i></button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                        <?php else: ?>
                            <!-- Clean Shadcn Table View -->
                            <div class="shadcn-card">
                                <div class="px-4 py-2.5 border-b border-slate-100 bg-white flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                    <span>Showing <strong><?php echo count($leads); ?></strong> of <strong><?php echo number_format($totalFilteredLeads); ?></strong> matching leads</span>
                                    <span>Click customer name or <strong>Open CRM</strong> to edit, look up SKU pricing, or draft Gemini WhatsApp reply</span>
                                </div>
                                <div class="w-full overflow-x-auto">
                                    <table class="shadcn-table leads-table">
                                        <colgroup>
                                            <col style="width: 36px;">
                                            <col style="width: 21%;">
                                            <col style="width: 18%;">
                                            <col style="width: 27%;">
                                            <col style="width: 18%;">
                                            <col style="width: 13%;">
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th class="text-center">
                                                    <input type="checkbox" id="select-all-leads" onchange="toggleSelectAll(this.checked)" title="Select all rows">
                                                </th>
                                                <th>Customer &amp; Contact</th>
                                                <th>Source &amp; Occasion</th>
                                                <th>Enquiry &amp; Latest Response</th>
                                                <th>Stage &amp; AI</th>
                                                <th class="text-right">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($leads)): ?>
                                                <tr>
                                                    <td colspan="6" class="py-10 text-center text-slate-500">
                                                        No matching leads found. Try clearing filters or click <strong>Sync Sheet / Excel</strong> to import leads.
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($leads as $ld): ?>
                                                    <?php
                                                        $lid = (int)$ld['id'];
                                                        $waHref = leadWaUrl((string)$ld['phone'], (string)$ld['name'], (string)$ld['subject']);
                                                        $aiScore = (int)($ld['ai_score'] ?? 0);
                                                        $respCount = (int)($ld['response_count'] ?? 0);
                                                        $stageDotClass = match ($ld['status']) {
                                                            'converted', 'trial_scheduled' => 'status-dot-ok',
                                                            'follow_up', 'new' => 'status-dot-warn',
                                                            default => 'status-dot-muted',
                                                        };
                                                    ?>
                                                    <tr id="lead-row-<?php echo $lid; ?>" data-lead-id="<?php echo $lid; ?>">
                                                        <td class="text-center">
                                                            <input type="checkbox" class="lead-row-check" value="<?php echo $lid; ?>" onchange="refreshBulkBar()">
                                                        </td>
                                                        <td>
                                                            <div class="flex items-start justify-between gap-1.5">
                                                                <button type="button" onclick="openLeadCopilot(<?php echo $lid; ?>)" class="text-left font-semibold text-slate-900 hover:underline leading-snug">
                                                                    <?php echo htmlspecialchars((string)$ld['name']); ?>
                                                                </button>
                                                                <?php if ($ld['priority'] === 'high'): ?>
                                                                    <span class="shadcn-badge shrink-0" title="High Priority"><span class="status-dot status-dot-warn"></span>Priority</span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <?php if (!empty($ld['phone'])): ?>
                                                                <div class="mt-1 flex items-center gap-1.5 text-[11.5px] text-slate-700">
                                                                    <i class="fa-solid fa-phone text-[10px] text-slate-400"></i>
                                                                    <span><?php echo htmlspecialchars((string)$ld['phone']); ?></span>
                                                                    <button type="button" onclick="copyText('<?php echo htmlspecialchars((string)$ld['phone'], ENT_QUOTES); ?>', 'Phone copied')" class="text-slate-400 hover:text-slate-800" title="Copy phone"><i class="fa-regular fa-copy text-[10px]"></i></button>
                                                                </div>
                                                            <?php endif; ?>
                                                            <?php if (!empty($ld['wa_number']) && trim((string)$ld['wa_number']) !== trim((string)$ld['phone'])): ?>
                                                                <div class="mt-0.5 flex items-center gap-1.5 text-[11px] text-slate-600">
                                                                    <i class="fa-brands fa-whatsapp text-[10px] text-slate-400"></i>
                                                                    <span><?php echo htmlspecialchars((string)$ld['wa_number']); ?></span>
                                                                    <button type="button" onclick="copyText('<?php echo htmlspecialchars((string)$ld['wa_number'], ENT_QUOTES); ?>', 'Secondary number copied')" class="text-slate-400 hover:text-slate-800" title="Copy secondary number"><i class="fa-regular fa-copy text-[10px]"></i></button>
                                                                </div>
                                                            <?php endif; ?>
                                                            <div class="mt-0.5 text-[11px] text-slate-500 flex flex-wrap items-center gap-x-2">
                                                                <?php if (!empty($ld['location'])): ?>
                                                                    <span><i class="fa-solid fa-location-dot text-[10px] text-slate-400 mr-0.5"></i><?php echo htmlspecialchars((string)$ld['location']); ?></span>
                                                                <?php endif; ?>
                                                                <?php if (!empty($ld['assigned_to'])): ?>
                                                                    <span>· Caller: <strong class="font-medium text-slate-700"><?php echo htmlspecialchars((string)$ld['assigned_to']); ?></strong></span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="text-[10px] text-slate-400 mt-1">
                                                                <?php echo htmlspecialchars(substr((string)$ld['created_at'], 0, 10)); ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="shadcn-badge"><?php echo htmlspecialchars($sources[$ld['source']] ?? $ld['source']); ?></span>
                                                            <?php if (!empty($ld['subject'])): ?>
                                                                <div class="text-slate-800 font-medium text-[11.5px] mt-1.5 clamp-2"><?php echo htmlspecialchars((string)$ld['subject']); ?></div>
                                                            <?php endif; ?>
                                                            <div class="mt-1 space-y-0.5 text-[11px] text-slate-500">
                                                                <?php if (!empty($ld['event_date'])): ?>
                                                                    <div>Event: <span class="text-slate-700 font-medium"><?php echo htmlspecialchars((string)$ld['event_date']); ?></span></div>
                                                                <?php endif; ?>
                                                                <?php if (!empty($ld['budget'])): ?>
                                                                    <div>Budget: <span class="text-slate-700 font-medium"><?php echo htmlspecialchars((string)$ld['budget']); ?></span></div>
                                                                <?php endif; ?>
                                                                <?php if (!empty($ld['product_sku'])): ?>
                                                                    <div>
                                                                        <button type="button" onclick="openLeadCopilot(<?php echo $lid; ?>)" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10.5px] font-medium text-slate-800 hover:bg-slate-200" title="Inspect product availability & pricing">
                                                                            <i class="fa-solid fa-tag text-[9px] text-slate-500"></i><?php echo htmlspecialchars((string)$ld['product_sku']); ?>
                                                                        </button>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div class="text-slate-800 text-[12px] leading-snug clamp-2" title="<?php echo htmlspecialchars((string)($ld['message'] ?: '-')); ?>">
                                                                <?php echo htmlspecialchars((string)($ld['message'] ?: '-')); ?>
                                                            </div>
                                                            <?php if (!empty($ld['last_response'])): ?>
                                                                <div class="mt-1.5 px-2.5 py-1.5 rounded bg-slate-50 border border-slate-200 text-[11px] text-slate-700 clamp-2" title="<?php echo htmlspecialchars((string)$ld['last_response']); ?>">
                                                                    <span class="font-semibold text-slate-900">Reply<?php echo $respCount > 1 ? " ({$respCount})" : ''; ?>:</span>
                                                                    <?php echo htmlspecialchars((string)$ld['last_response']); ?>
                                                                </div>
                                                            <?php endif; ?>
                                                            <?php if (!empty($ld['ai_summary'])): ?>
                                                                <div class="mt-1 text-[10.5px] text-slate-500 clamp-2">
                                                                    <i class="fa-solid fa-sparkles mr-1"></i><?php echo htmlspecialchars((string)$ld['ai_summary']); ?>
                                                                </div>
                                                            <?php endif; ?>
                                                            <?php if (!empty($ld['notes'])): ?>
                                                                <div class="mt-1 text-[10.5px] text-slate-500 italic clamp-2">Note: <?php echo htmlspecialchars((string)$ld['notes']); ?></div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <div class="space-y-1.5">
                                                                <div class="flex items-center gap-1.5">
                                                                    <span id="stage-dot-<?php echo $lid; ?>" class="status-dot <?php echo $stageDotClass; ?>"></span>
                                                                    <select onchange="quickUpdateLead(<?php echo $lid; ?>, {status: this.value}, this)" class="shadcn-select h-7 py-0 px-1.5 text-[11px]">
                                                                        <?php foreach ($statuses as $sk => $sv): ?>
                                                                            <option value="<?php echo htmlspecialchars($sk); ?>" <?php echo $ld['status'] === $sk ? 'selected' : ''; ?>><?php echo htmlspecialchars($sv); ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                                <div class="flex items-center justify-between gap-1 text-[10.5px] text-slate-500">
                                                                    <?php if ($aiScore > 0): ?>
                                                                        <span class="shadcn-badge">AI <?php echo $aiScore; ?>/100</span>
                                                                    <?php else: ?>
                                                                        <span>AI unscored</span>
                                                                    <?php endif; ?>
                                                                    <?php if (!empty($ld['next_followup_at'])): ?>
                                                                        <span class="truncate" title="<?php echo htmlspecialchars((string)$ld['next_followup_at']); ?>">FU: <?php echo htmlspecialchars((string)$ld['next_followup_at']); ?></span>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="text-right">
                                                            <div class="flex flex-col items-end gap-1.5">
                                                                <button type="button" onclick="openLeadCopilot(<?php echo $lid; ?>)" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                                                                    <i class="fa-solid fa-sliders"></i> Open CRM
                                                                </button>
                                                                <div class="inline-flex items-center gap-1">
                                                                    <?php if ($waHref !== ''): ?>
                                                                        <a href="<?php echo htmlspecialchars($waHref); ?>" target="_blank" rel="noopener noreferrer" class="icon-btn-sm" title="Chat on WhatsApp">
                                                                            <i class="fa-brands fa-whatsapp"></i>
                                                                        </a>
                                                                    <?php endif; ?>
                                                                    <?php if (!empty($ld['phone'])): ?>
                                                                        <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', (string)$ld['phone'])); ?>" class="icon-btn-sm" title="Call customer">
                                                                            <i class="fa-solid fa-phone"></i>
                                                                        </a>
                                                                    <?php endif; ?>
                                                                    <form method="POST" action="index.php?controller=leads&tab=pipeline" class="inline" onsubmit="return confirm('Delete this lead?');">
                                                                        <input type="hidden" name="act" value="delete_lead">
                                                                        <input type="hidden" name="id" value="<?php echo $lid; ?>">
                                                                        <button type="submit" class="icon-btn-sm" title="Delete lead"><i class="fa-solid fa-trash"></i></button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php if ($totalPages > 1): ?>
                                    <div class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="text-slate-500">Page <strong><?php echo $page; ?></strong> of <strong><?php echo $totalPages; ?></strong> (<?php echo number_format($totalFilteredLeads); ?> leads)</span>
                                        <div class="flex items-center gap-1">
                                            <?php if ($page > 1): ?>
                                                <a href="<?php echo htmlspecialchars($leadsUrl(['page' => $page - 1])); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">&larr; Prev</a>
                                            <?php endif; ?>
                                            <?php
                                                $startP = max(1, $page - 2);
                                                $endP   = min($totalPages, $page + 2);
                                                for ($p = $startP; $p <= $endP; $p++):
                                            ?>
                                                <a href="<?php echo htmlspecialchars($leadsUrl(['page' => $p])); ?>" class="shadcn-btn shadcn-btn-sm <?php echo $p === $page ? 'shadcn-btn-primary' : 'shadcn-btn-outline'; ?>"><?php echo $p; ?></a>
                                            <?php endfor; ?>
                                            <?php if ($page < $totalPages): ?>
                                                <a href="<?php echo htmlspecialchars($leadsUrl(['page' => $page + 1])); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Next &rarr;</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                    <!-- ====================================================== -->
                    <!-- TAB 2: WEBSITE CONTACT INBOX (contactus)               -->
                    <!-- ====================================================== -->
                    <?php elseif ($tab === 'contactus'): ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header py-3">
                                <span class="text-xs font-medium text-slate-600">Clean customer enquiries from <code>contactus</code> (spam filtered out by default)</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="shadcn-table leads-table">
                                    <colgroup>
                                        <col style="width: 24%;">
                                        <col style="width: 44%;">
                                        <col style="width: 14%;">
                                        <col style="width: 18%;">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th>Name &amp; Contact</th>
                                            <th>Message</th>
                                            <th>Date</th>
                                            <th class="text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($contactHistory)): ?>
                                            <tr><td colspan="4" class="py-8 text-center text-slate-500">No matching contact messages found.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($contactHistory as $ch): ?>
                                                <?php $waHref = leadWaUrl((string)($ch['mobile'] ?? ''), (string)($ch['name'] ?? '')); ?>
                                                <tr>
                                                    <td>
                                                        <div class="font-semibold text-slate-900"><?php echo htmlspecialchars((string)($ch['name'] ?? '-')); ?></div>
                                                        <div class="text-slate-600 text-[11.5px]"><?php echo htmlspecialchars((string)($ch['mobile'] ?? '')); ?></div>
                                                        <div class="text-slate-400 text-[11px]"><?php echo htmlspecialchars((string)($ch['email'] ?? '')); ?></div>
                                                    </td>
                                                    <td class="text-slate-700"><?php echo htmlspecialchars((string)($ch['msg'] ?? '')); ?></td>
                                                    <td class="text-slate-500 text-[11.5px]"><?php echo htmlspecialchars((string)($ch['created_at'] ?? '')); ?></td>
                                                    <td class="text-right">
                                                        <div class="inline-flex items-center gap-1.5">
                                                            <?php if ($waHref !== ''): ?>
                                                                <a href="<?php echo htmlspecialchars($waHref); ?>" target="_blank" class="icon-btn-sm" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                                                            <?php endif; ?>
                                                            <form method="POST" action="index.php?controller=leads&tab=contactus" class="inline">
                                                                <input type="hidden" name="act" value="promote_contactus">
                                                                <input type="hidden" name="contact_id" value="<?php echo (int)$ch['id']; ?>">
                                                                <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Move to Pipeline</button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <!-- ====================================================== -->
                    <!-- TAB 3: ABANDONED CHECKOUT RECOVERY                     -->
                    <!-- ====================================================== -->
                    <?php else: ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header py-3">
                                <span class="text-xs font-medium text-slate-600">Uncompleted checkout sessions from <code>checkout_visitors</code></span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="shadcn-table leads-table">
                                    <colgroup>
                                        <col style="width: 26%;">
                                        <col style="width: 30%;">
                                        <col style="width: 12%;">
                                        <col style="width: 14%;">
                                        <col style="width: 18%;">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th>Shopper / Session</th>
                                            <th>Cart Value &amp; Details</th>
                                            <th>Stage</th>
                                            <th>Last Active</th>
                                            <th class="text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($abandonedLeads)): ?>
                                            <tr><td colspan="5" class="py-8 text-center text-slate-500">No uncompleted checkout visitors recorded yet.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($abandonedLeads as $ab): ?>
                                                <?php
                                                    $cPhone = trim((string)($ab['customer_phone'] ?? ''));
                                                    $cEmail = trim((string)($ab['customer_email'] ?? ''));
                                                    $cName  = trim((string)($ab['customer_name'] ?? ''));
                                                    $waHref = $cPhone !== '' ? leadWaUrl($cPhone, $cName, 'your Sri Shringarr checkout') : '';
                                                ?>
                                                <tr>
                                                    <td>
                                                        <div class="font-semibold text-slate-900">
                                                            <?php echo htmlspecialchars($cName !== '' ? $cName : 'Guest Checkout Shopper'); ?>
                                                            <?php if ($cPhone === '' && $cEmail === ''): ?>
                                                                <span class="shadcn-badge ml-1">Guest</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($cPhone !== ''): ?><div class="text-slate-700 text-[11.5px]"><?php echo htmlspecialchars($cPhone); ?></div><?php endif; ?>
                                                        <?php if ($cEmail !== ''): ?><div class="text-slate-500 text-[11px]"><?php echo htmlspecialchars($cEmail); ?></div><?php endif; ?>
                                                        <div class="text-[10px] text-slate-400">Session: <?php echo htmlspecialchars(substr((string)($ab['session_token'] ?: ('CV-' . $ab['id'])), 0, 22)); ?></div>
                                                    </td>
                                                    <td>
                                                        <div class="font-medium text-slate-900">₹<?php echo number_format((float)($ab['cart_total'] ?? 0)); ?> (<?php echo (int)($ab['cart_items_count'] ?? 0); ?> items)</div>
                                                        <?php if (!empty($ab['coupon_code'])): ?>
                                                            <div class="text-[11px] text-slate-500">Coupon: <?php echo htmlspecialchars((string)$ab['coupon_code']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($ab['shipping_address'])): ?>
                                                            <div class="text-[11px] text-slate-500 clamp-2"><?php echo htmlspecialchars((string)$ab['shipping_address']); ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><span class="shadcn-badge"><?php echo htmlspecialchars((string)($ab['status'] ?? 'visited')); ?></span></td>
                                                    <td class="text-slate-500 text-[11.5px]"><?php echo htmlspecialchars((string)($ab['updated_at'] ?? $ab['created_at'] ?? '')); ?></td>
                                                    <td class="text-right">
                                                        <div class="inline-flex items-center gap-1.5">
                                                            <?php if ($waHref !== ''): ?>
                                                                <a href="<?php echo htmlspecialchars($waHref); ?>" target="_blank" class="icon-btn-sm" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                                                            <?php endif; ?>
                                                            <form method="POST" action="index.php?controller=leads&tab=abandoned" class="inline">
                                                                <input type="hidden" name="act" value="promote_visitor">
                                                                <input type="hidden" name="visitor_id" value="<?php echo (int)$ab['id']; ?>">
                                                                <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Move to Pipeline</button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </main>
        </div>
    </div>

    <!-- ====================================================================== -->
    <!-- MODAL: EXCEL / GOOGLE SHEET LEADS & RESPONSES IMPORTER                 -->
    <!-- ====================================================================== -->
    <div id="excel-import-modal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white border border-slate-200 rounded-xl shadow-xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Import Google Sheet / Excel / CSV (Leads &amp; Responses)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Auto-maps columns, merges duplicates by phone, and appends Call 1-3 &amp; follow-ups into timelines.</p>
                </div>
                <button type="button" onclick="closeModal('excel-import-modal')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Close</button>
            </div>
            <div class="p-5 overflow-y-auto flex-1 space-y-4 text-xs">
                <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                    <div class="font-semibold text-slate-900"><i class="fa-brands fa-google-drive mr-1.5"></i>1-Click Sync Directly from Google Sheet</div>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text" id="gsheet-url-input" value="https://docs.google.com/spreadsheets/d/1A_Fk7XvovTq9oFvlnAXEHGLZ8_RrYCiWxAQxGv20UVs/edit?gid=1851807477#gid=1851807477" placeholder="Paste Google Sheet URL (with ?gid=...)" class="shadcn-input flex-1 text-xs">
                        <button type="button" id="btn-sync-gsheet" onclick="importFromGoogleSheetUrl()" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Sync Google Sheet</button>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-4 rounded-lg bg-slate-50 border border-slate-200">
                    <input type="file" id="excel-file-input" accept=".xlsx,.xls,.csv,.ods" class="text-xs flex-1">
                    <button type="button" id="btn-parse-sheet" onclick="parseExcelFile()" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                        Upload &amp; Preview File
                    </button>
                </div>

                <div id="import-status-msg" class="hidden p-3 rounded-lg bg-slate-100 border border-slate-200 text-slate-800"></div>

                <div id="import-mapping-wrap" class="hidden space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div>
                            <label class="shadcn-label">Default Source (when blank)</label>
                            <select id="import-default-source" class="shadcn-input text-xs">
                                <?php foreach ($sources as $sk => $sv): ?>
                                    <option value="<?php echo htmlspecialchars($sk); ?>" <?php echo $sk === 'excel_import' ? 'selected' : ''; ?>><?php echo htmlspecialchars($sv); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex items-end pb-1.5">
                            <label class="inline-flex items-center gap-2 text-slate-700 cursor-pointer">
                                <input type="checkbox" id="import-merge-dup" checked>
                                <span>Merge duplicate Phone / Email &amp; append Response to timeline</span>
                            </label>
                        </div>
                    </div>
                    <div>
                        <p class="font-semibold text-slate-900 mb-2">Column Mapping &amp; Preview (<span id="import-row-count">0</span> rows)</p>
                        <div id="import-mapping-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 mb-3"></div>
                        <div class="overflow-x-auto border border-slate-200 rounded-lg max-h-60">
                            <table class="w-full text-left text-[11px]" id="import-preview-table"></table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-between">
                <a href="index.php?controller=leads&action=template" class="text-xs text-slate-600 underline hover:text-slate-900">Download Sample XLSX Template</a>
                <button type="button" id="btn-confirm-import" onclick="confirmExcelImport()" disabled class="shadcn-btn shadcn-btn-primary">Import Leads &amp; Responses</button>
            </div>
        </div>
    </div>

    <!-- ====================================================================== -->
    <!-- SLIDE-OVER CRM DRAWER: EDIT + LIVE SKU MATCHER + AI REPLY + TIMELINE   -->
    <!-- ====================================================================== -->
    <div id="lead-copilot-drawer" class="fixed inset-0 z-50 hidden bg-slate-900/40 backdrop-blur-xs flex justify-end">
        <div class="bg-white border-l border-slate-200 w-full max-w-2xl h-full flex flex-col shadow-2xl">
            <div class="px-5 py-4 border-b border-slate-200 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 id="drawer-lead-name" class="text-base font-semibold text-slate-900 truncate">Lead Profile</h3>
                        <span id="drawer-ai-badge" class="shadcn-badge hidden"></span>
                    </div>
                    <p id="drawer-lead-meta" class="text-xs text-slate-500 mt-0.5">-</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a id="drawer-wa-direct" href="#" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm hidden"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                    <button type="button" onclick="closeModal('lead-copilot-drawer')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Close</button>
                </div>
            </div>

            <div class="p-5 overflow-y-auto flex-1 space-y-4 text-xs">
                <!-- Enquiry Box -->
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-900">Enquiry Details</span>
                        <span id="drawer-source-pill" class="shadcn-badge">-</span>
                    </div>
                    <p id="drawer-lead-msg" class="text-slate-700 leading-relaxed">-</p>
                </div>

                <!-- Quick Edit CRM Fields (Instant AJAX Save) -->
                <div class="shadcn-card mb-0">
                    <div class="shadcn-card-header py-2.5 px-4">
                        <span class="font-semibold text-slate-900">Lead Pipeline &amp; Profile Details</span>
                        <button type="button" id="btn-drawer-save-profile" onclick="saveDrawerProfile()" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Save Changes</button>
                    </div>
                    <div class="shadcn-card-body p-4 grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="shadcn-label text-[11px]">Customer Name</label>
                            <input type="text" id="d-name" placeholder="Full Name" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div>
                            <label class="shadcn-label text-[11px]">Primary Phone</label>
                            <input type="text" id="d-phone" placeholder="10-digit mobile" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div>
                            <label class="shadcn-label text-[11px]">Secondary / WhatsApp No.</label>
                            <input type="text" id="d-wa-number" placeholder="Alternate / WhatsApp #" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div class="col-span-2 sm:col-span-2">
                            <label class="shadcn-label text-[11px]">Email Address</label>
                            <input type="email" id="d-email" placeholder="customer@example.com" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div>
                            <label class="shadcn-label text-[11px]">Source</label>
                            <select id="d-source" class="shadcn-select h-8 py-0 text-xs">
                                <?php foreach ($sources as $sk => $sv): ?>
                                    <option value="<?php echo htmlspecialchars($sk); ?>"><?php echo htmlspecialchars($sv); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="shadcn-label text-[11px]">Stage</label>
                            <select id="d-status" class="shadcn-select h-8 py-0 text-xs">
                                <?php foreach ($statuses as $sk => $sv): ?>
                                    <option value="<?php echo htmlspecialchars($sk); ?>"><?php echo htmlspecialchars($sv); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="shadcn-label text-[11px]">Priority</label>
                            <select id="d-priority" class="shadcn-select h-8 py-0 text-xs">
                                <option value="high">High Priority</option>
                                <option value="normal">Normal</option>
                                <option value="low">Low</option>
                            </select>
                        </div>
                        <div>
                            <label class="shadcn-label text-[11px]">Assigned Caller</label>
                            <input type="text" id="d-caller" list="callers-datalist" placeholder="e.g. Nancy" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div>
                            <label class="shadcn-label text-[11px]">Location / City</label>
                            <input type="text" id="d-location" placeholder="City / Area" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div>
                            <label class="shadcn-label text-[11px]">Event / Wedding Date</label>
                            <input type="text" id="d-event-date" placeholder="e.g. 28 Jan 2027" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div>
                            <label class="shadcn-label text-[11px]">Budget</label>
                            <input type="text" id="d-budget" placeholder="e.g. ₹12,000" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div class="col-span-2 sm:col-span-1">
                            <label class="shadcn-label text-[11px]">Product SKU(s)</label>
                            <input type="text" id="d-sku" placeholder="FM48013/3" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div class="col-span-2">
                            <label class="shadcn-label text-[11px]">Occasion / Subject</label>
                            <input type="text" id="d-subject" placeholder="Bridal Lehenga / Sangeet / Reception" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div class="col-span-2 sm:col-span-3">
                            <label class="shadcn-label text-[11px]">Requirement / Enquiry Message</label>
                            <textarea id="d-message" rows="2" placeholder="Customer requirement details..." class="shadcn-textarea text-xs"></textarea>
                        </div>
                        <div class="col-span-2 sm:col-span-3">
                            <label class="shadcn-label text-[11px]">Internal Studio Note</label>
                            <input type="text" id="d-notes" placeholder="Sizing, alteration request, discount approval..." class="shadcn-input h-8 py-1 text-xs">
                        </div>
                    </div>
                </div>

                <!-- Live Catalog & SKU Lookup -->
                <div class="shadcn-card mb-0">
                    <div class="shadcn-card-header py-2.5 px-4">
                        <span class="font-semibold text-slate-900"><i class="fa-solid fa-shirt mr-1.5 text-slate-500"></i>Matched Storefront Product / SKU</span>
                        <div class="flex items-center gap-1.5">
                            <input type="text" id="drawer-sku-search" placeholder="Search SKU / name..." class="leads-inline-input w-36">
                            <button type="button" onclick="lookupLeadSku(document.getElementById('drawer-sku-search').value)" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Lookup</button>
                        </div>
                    </div>
                    <div id="drawer-sku-results" class="shadcn-card-body p-3 space-y-2 text-xs text-slate-500">
                        Enter a SKU or click Lookup to inspect live Rent / Buy price &amp; photo.
                    </div>
                </div>

                <!-- AI Smart Reply Box -->
                <div class="shadcn-card mb-0">
                    <div class="shadcn-card-header py-2.5 px-4">
                        <span class="font-semibold text-slate-900"><i class="fa-solid fa-wand-magic-sparkles mr-1.5"></i>Gemini AI Smart Reply &amp; Scoring</span>
                        <button type="button" id="btn-ai-reply" onclick="generateAiReply()" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Generate AI Reply</button>
                    </div>
                    <div id="drawer-ai-body" class="shadcn-card-body p-4 text-xs text-slate-600">
                        Click <strong>Generate AI Reply</strong> to score this lead and draft a personalized Vile Parle trial / WhatsApp message.
                    </div>
                </div>

                <!-- Log Customer Response / Call -->
                <form onsubmit="event.preventDefault(); submitLeadResponse();" class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-2.5">
                    <div class="font-semibold text-slate-900">Log Call / WhatsApp / Trial Response</div>
                    <div class="grid grid-cols-2 gap-2">
                        <select id="resp-channel" class="shadcn-select h-8 py-0 text-xs">
                            <?php foreach ($channels as $ck => $cv): ?>
                                <option value="<?php echo htmlspecialchars($ck); ?>"><?php echo htmlspecialchars($cv); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="resp-direction" class="shadcn-select h-8 py-0 text-xs">
                            <option value="inbound">Customer Replied</option>
                            <option value="outbound">We Contacted / Sent</option>
                            <option value="internal">Internal Studio Note</option>
                        </select>
                    </div>
                    <textarea id="resp-message" rows="2" required placeholder="Type what the bride said, quoted price, or trial outcome..." class="shadcn-textarea text-xs"></textarea>
                    <div class="grid grid-cols-2 gap-2">
                        <select id="resp-status" class="shadcn-select h-8 py-0 text-xs">
                            <option value="">Keep Current Stage</option>
                            <?php foreach ($statuses as $sk => $sv): ?>
                                <option value="<?php echo htmlspecialchars($sk); ?>"><?php echo htmlspecialchars($sv); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="date" id="resp-followup" class="shadcn-input h-8 py-1 text-xs" title="Next follow-up date">
                    </div>
                    <button type="submit" id="btn-save-response" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm w-full">Save Response to Timeline</button>
                </form>

                <!-- AI Voice Calls, Recordings & Booked Trials -->
                <div class="shadcn-card mb-0">
                    <div class="shadcn-card-header py-2.5 px-4">
                        <span class="font-semibold text-slate-900"><i class="fa-solid fa-headphones mr-1.5 text-slate-500"></i>AI Voice Calls, Recordings &amp; Trials</span>
                        <div class="flex gap-1.5">
                            <button type="button" onclick="if(activeLeadId) window.location.href='index.php?controller=voice_ai&tab=console&lead_id=' + activeLeadId;" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm"><i class="fa-solid fa-microphone"></i> Test Call</button>
                            <a href="index.php?controller=voice_ai&tab=calls" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">All Calls</a>
                        </div>
                    </div>
                    <div class="shadcn-card-body p-3 space-y-3 text-xs">
                        <div id="drawer-todos-box" class="hidden space-y-1.5"></div>
                        <div id="drawer-appointments-box" class="hidden space-y-1.5"></div>
                        <div id="drawer-calls-box" class="text-slate-500">No AI voice calls recorded for this lead yet.</div>
                    </div>
                </div>

                <!-- Response Timeline -->
                <div>
                    <div class="font-semibold text-slate-900 mb-2">Timeline &amp; Call Log</div>
                    <div id="drawer-timeline" class="space-y-2"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- ====================================================================== -->
    <!-- MODAL: ELEVENLABS VOICE AI SETUP, RECENT RECORDINGS & TRIAL BOOKINGS   -->
    <!-- ====================================================================== -->
    <div id="voice-ai-modal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white border border-slate-200 rounded-xl shadow-xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">ElevenLabs Voice AI Studio &amp; Call Recordings</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Live SKU pricing, Vile Parle trial booking (closed Mondays), transcripts &amp; MP3 recordings inside CRM.</p>
                </div>
                <button type="button" onclick="closeModal('voice-ai-modal')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Close</button>
            </div>
            <div class="p-5 overflow-y-auto flex-1 space-y-5 text-xs">
                <!-- Credentials Form -->
                <form onsubmit="event.preventDefault(); saveVoiceAiSettings();" class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-3">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <span class="font-semibold text-slate-900">ElevenLabs Connection &amp; Security</span>
                        <span id="voice-security-status" class="shadcn-badge">Loading...</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="shadcn-label text-[11px]">ElevenLabs Agent ID</label>
                            <input type="text" id="v-agent-id" placeholder="agent_..." class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div>
                            <label class="shadcn-label text-[11px]">Post-Call Webhook Secret (HMAC)</label>
                            <input type="password" id="v-webhook-secret" placeholder="wsec_... (leave blank to keep)" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                        <div>
                            <label class="shadcn-label text-[11px]">ElevenLabs API Key (Audio Backup)</label>
                            <input type="password" id="v-api-key" placeholder="xi-... (leave blank to keep)" class="shadcn-input h-8 py-1 text-xs">
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-end gap-2">
                        <div class="flex-1">
                            <label class="shadcn-label text-[11px]">Custom Tool Header Token (<code>X-Voice-Token</code>)</label>
                            <input type="text" id="v-tool-token" readonly class="shadcn-input h-8 py-1 text-xs bg-white font-mono">
                        </div>
                        <button type="button" onclick="copyText(document.getElementById('v-tool-token').value, 'Tool token copied!')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Copy Token</button>
                        <button type="button" onclick="if(confirm('Regenerate token? Existing ElevenLabs tools will need the new token.')) saveVoiceAiSettings(true)" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Regenerate</button>
                        <button type="submit" id="btn-save-voice" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Save Settings</button>
                    </div>
                </form>

                <!-- Webhook URLs to paste into ElevenLabs -->
                <div class="space-y-2">
                    <div class="font-semibold text-slate-900">Webhook &amp; Custom Tool URLs (Copy into ElevenLabs Dashboard)</div>
                    <div id="voice-urls-list" class="grid grid-cols-1 md:grid-cols-2 gap-2"></div>
                </div>

                <!-- Recent AI Calls with inline audio players -->
                <div class="space-y-2">
                    <div class="font-semibold text-slate-900">Recent AI Voice Calls &amp; Recordings</div>
                    <div id="voice-recent-calls" class="space-y-2 text-slate-500">Loading calls...</div>
                </div>

                <!-- Upcoming Booked Trials -->
                <div class="space-y-2">
                    <div class="font-semibold text-slate-900">Upcoming Booked Trials (Vile Parle Studio &amp; Video Calls)</div>
                    <div id="voice-upcoming-appts" class="space-y-2 text-slate-500">Loading appointments...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Subtle Shadcn Toast -->
    <div id="crm-toast" class="fixed bottom-5 right-5 z-[60] hidden px-4 py-2.5 rounded-lg bg-slate-900 text-white text-xs font-medium shadow-lg"></div>

    <script>
        const LEADS_AJAX = 'index.php?controller=leads&action=ajax';
        let parsedImportData = null;
        let activeLeadId = 0;
        let activeLeadPhone = '';
        let dragLeadId = 0;
        let toastTimer = null;

        const FIELD_OPTIONS = [
            ['ignore', '-- Ignore Column --'],
            ['created_at', 'Lead Date'],
            ['name', 'Name'],
            ['phone', 'Phone / Number'],
            ['wa_number', 'WhatsApp Number'],
            ['email', 'Email'],
            ['location', 'Location / City'],
            ['source', 'Via / Source / Channel'],
            ['subject', 'Occasion / Subject'],
            ['message', 'Inquiry Details / Message'],
            ['last_response', 'Customer Response / Reply'],
            ['status', 'Status / Stage'],
            ['event_date', 'Occasion / Event Date'],
            ['budget', 'Budget'],
            ['product_sku', 'Product SKU'],
            ['next_followup_at', 'Follow-up Note / Date'],
            ['priority', 'Priority'],
            ['notes', 'Internal Notes'],
            ['call_1_date', 'Call 1 Date'],
            ['caller_1', 'Caller 1'],
            ['call_2_date', 'Call 2 Date'],
            ['caller_2', 'Caller 2'],
            ['call_3_date', 'Call 3 Date'],
            ['caller_3', 'Caller 3'],
        ];

        function showToast(msg) {
            const el = document.getElementById('crm-toast');
            if (!el) return;
            el.textContent = msg;
            el.classList.remove('hidden');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => el.classList.add('hidden'), 2600);
        }

        function copyText(txt, toastMsg) {
            navigator.clipboard?.writeText(txt).then(() => showToast(toastMsg || 'Copied!'));
        }

        function toggleSection(id) { document.getElementById(id)?.classList.toggle('hidden'); }
        function openModal(id) { document.getElementById(id)?.classList.remove('hidden'); }
        function closeModal(id) { document.getElementById(id)?.classList.add('hidden'); }
        function escHtml(s) {
            const d = document.createElement('div');
            d.textContent = s == null ? '' : String(s);
            return d.innerHTML;
        }

        // --- Inline Table & Kanban Quick Stage / Field Updates ---
        async function quickUpdateLead(leadId, fields, el = null) {
            if (el) el.disabled = true;
            try {
                const res = await fetch(`${LEADS_AJAX}&act=quick_update`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(Object.assign({ id: leadId }, fields)),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Update failed');
                const dot = document.getElementById(`stage-dot-${leadId}`);
                if (dot && fields.status) {
                    dot.className = 'status-dot ' + ((fields.status === 'converted' || fields.status === 'trial_scheduled') ? 'status-dot-ok' : ((fields.status === 'follow_up' || fields.status === 'new') ? 'status-dot-warn' : 'status-dot-muted'));
                }
                showToast('Lead updated');
                return data.lead;
            } catch (err) {
                showToast('Error: ' + err.message);
            } finally {
                if (el) el.disabled = false;
            }
        }

        // --- Multi-Select Bulk Action Bar ---
        function getSelectedLeadIds() {
            return Array.from(document.querySelectorAll('.lead-row-check:checked')).map(c => parseInt(c.value, 10)).filter(Boolean);
        }
        function toggleSelectAll(checked) {
            document.querySelectorAll('.lead-row-check').forEach(c => { c.checked = checked; });
            refreshBulkBar();
        }
        function clearBulkSelection() {
            const master = document.getElementById('select-all-leads');
            if (master) master.checked = false;
            toggleSelectAll(false);
        }
        function refreshBulkBar() {
            const ids = getSelectedLeadIds();
            const bar = document.getElementById('bulk-action-bar');
            const cnt = document.getElementById('bulk-selected-count');
            if (!bar || !cnt) return;
            cnt.textContent = ids.length;
            if (ids.length > 0) bar.classList.remove('hidden');
            else bar.classList.add('hidden');
        }
        async function applyBulkAction(operation, value) {
            const ids = getSelectedLeadIds();
            if (!ids.length) return showToast('Select at least one lead first');
            if ((operation === 'set_status' || operation === 'assign_caller') && !String(value || '').trim()) {
                return showToast('Choose a value before applying');
            }
            showToast('Applying bulk action...');
            try {
                const res = await fetch(`${LEADS_AJAX}&act=bulk_action`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ids, operation, value }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Bulk action failed');
                showToast(data.message || 'Done');
                setTimeout(() => window.location.reload(), 650);
            } catch (err) {
                showToast('Bulk Error: ' + err.message);
            }
        }

        // --- Kanban Drag & Drop ---
        function onKanbanDragStart(ev, leadId) {
            dragLeadId = leadId;
            ev.dataTransfer.setData('text/plain', String(leadId));
        }
        async function onKanbanDrop(ev, newStage, colEl) {
            ev.preventDefault();
            colEl.classList.remove('drag-over');
            const leadId = parseInt(ev.dataTransfer.getData('text/plain') || dragLeadId, 10);
            if (!leadId) return;
            const card = document.querySelector(`.kanban-card[data-lead-id="${leadId}"]`);
            const body = colEl.querySelector('.kanban-col-body');
            if (card && body) {
                const emptyHint = body.querySelector('.text-center');
                if (emptyHint) emptyHint.remove();
                body.prepend(card);
            }
            await quickUpdateLead(leadId, { status: newStage });
        }

        // --- Slide-Over CRM Drawer ---
        async function openLeadCopilot(leadId) {
            activeLeadId = leadId;
            openModal('lead-copilot-drawer');
            document.getElementById('drawer-lead-name').textContent = 'Loading Lead...';
            document.getElementById('drawer-timeline').innerHTML = '<p class="text-slate-400">Loading timeline...</p>';
            document.getElementById('drawer-sku-results').innerHTML = '<span class="text-slate-400">Checking catalog...</span>';
            document.getElementById('drawer-ai-body').innerHTML = 'Click <strong>Generate AI Reply</strong> to score this lead and draft a personalized Vile Parle trial / WhatsApp message.';

            try {
                const res = await fetch(`${LEADS_AJAX}&act=lead_detail&id=${leadId}`);
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Could not load lead');
                renderDrawerLead(data.lead, data.responses || [], data.calls || [], data.appointments || [], data.todos || []);
                const skuQ = (data.lead.product_sku || '').trim();
                document.getElementById('drawer-sku-search').value = skuQ;
                if (skuQ) {
                    lookupLeadSku(skuQ);
                } else {
                    document.getElementById('drawer-sku-results').textContent = 'No SKU attached to this lead yet. Search any product code or title above.';
                }
            } catch (err) {
                document.getElementById('drawer-lead-name').textContent = 'Error: ' + err.message;
            }
        }

        function formatCallDuration(secs) {
            const s = parseInt(secs || 0, 10);
            if (!s) return '0s';
            return s >= 60 ? `${Math.floor(s / 60)}m ${String(s % 60).padStart(2, '0')}s` : `${s}s`;
        }

        function renderCallsHtml(calls) {
            if (!calls || !calls.length) {
                return '<p class="text-slate-400 italic">No AI voice calls recorded for this lead yet.</p>';
            }
            return calls.map(c => {
                const audioBlock = c.has_audio
                    ? `<audio controls preload="none" src="${escHtml(c.audio_url)}" class="w-full h-8 mt-2"></audio>`
                    : (c.status === 'completed'
                        ? `<div class="mt-2 flex items-center justify-between gap-2 text-[11px] text-slate-500"><span>No MP3 saved yet.</span><button type="button" onclick="fetchMissingCallAudio(${c.id}, this)" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Fetch Audio from ElevenLabs</button></div>`
                        : '');
                const transcriptBlock = c.transcript_text
                    ? `<details class="mt-2"><summary class="cursor-pointer text-[11px] font-medium text-slate-700 hover:text-slate-900">View Full Transcript</summary><pre class="mt-1.5 p-2.5 rounded bg-slate-50 border border-slate-200 text-[11px] text-slate-700 whitespace-pre-wrap font-sans leading-relaxed max-h-48 overflow-y-auto">${escHtml(c.transcript_text)}</pre></details>`
                    : '';
                return `
                    <div class="p-3 rounded-lg bg-white border border-slate-200">
                        <div class="flex items-center justify-between flex-wrap gap-1.5 text-[10.5px] text-slate-500">
                            <div class="flex items-center gap-1.5">
                                <span class="shadcn-badge">${escHtml(c.status)}</span>
                                <span class="font-medium text-slate-800 uppercase">${escHtml(c.direction || 'call')}</span>
                                <span>· ${formatCallDuration(c.duration_secs)}</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span>${escHtml((c.created_at || '').slice(0, 16))}</span>
                                <button type="button" onclick="refineCallWithGemini(${c.id}, this)" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm h-6 px-2 text-[10px]">Refine w/ Gemini</button>
                            </div>
                        </div>
                        ${c.summary ? `<p class="text-slate-800 mt-1.5 leading-snug">${escHtml(c.summary)}</p>` : ''}
                        ${c.failure_reason ? `<p class="text-slate-600 mt-1 italic">Reason: ${escHtml(c.failure_reason)}</p>` : ''}
                        ${audioBlock}
                        ${transcriptBlock}
                    </div>`;
            }).join('');
        }

        function renderDrawerLead(lead, responses, calls = null, appointments = null, todos = null) {
            activeLeadPhone = String(lead.phone || '');
            document.getElementById('drawer-lead-name').textContent = lead.name || ('Lead #' + lead.id);
            document.getElementById('drawer-lead-meta').textContent =
                `${lead.phone || 'No Phone'} · ${lead.email || 'No Email'} · Created ${(lead.created_at || '').slice(0, 10)}`;
            document.getElementById('drawer-source-pill').textContent = lead.source || 'lead';

            const aiBadge = document.getElementById('drawer-ai-badge');
            if ((lead.ai_score || 0) > 0) {
                aiBadge.textContent = `AI ${lead.ai_score}/100`;
                aiBadge.classList.remove('hidden');
            } else {
                aiBadge.classList.add('hidden');
            }

            const waDigitsRaw = String(lead.wa_number || lead.phone || '').replace(/\D+/g, '');
            const waBtn = document.getElementById('drawer-wa-direct');
            if (waDigitsRaw) {
                const norm = waDigitsRaw.length === 10 ? ('91' + waDigitsRaw) : waDigitsRaw;
                waBtn.href = `https://wa.me/${norm}`;
                waBtn.classList.remove('hidden');
            } else {
                waBtn.classList.add('hidden');
            }

            document.getElementById('drawer-lead-meta').textContent =
                `${lead.phone || 'No Phone'}` + (lead.wa_number && lead.wa_number !== lead.phone ? ` / WA: ${lead.wa_number}` : '') + ` · ${lead.email || 'No Email'} · Created ${(lead.created_at || '').slice(0, 10)}`;

            document.getElementById('drawer-lead-msg').textContent =
                (lead.subject ? `[${lead.subject}] ` : '') + (lead.message || 'No enquiry text recorded.');

            document.getElementById('d-name').value       = lead.name || '';
            document.getElementById('d-phone').value      = lead.phone || '';
            document.getElementById('d-wa-number').value  = lead.wa_number || '';
            document.getElementById('d-email').value      = lead.email || '';
            document.getElementById('d-source').value     = lead.source || 'manual';
            document.getElementById('d-status').value     = lead.status || 'new';
            document.getElementById('d-priority').value   = lead.priority || 'normal';
            document.getElementById('d-caller').value     = lead.assigned_to || '';
            document.getElementById('d-location').value   = lead.location || '';
            document.getElementById('d-event-date').value = lead.event_date || '';
            document.getElementById('d-budget').value     = lead.budget || '';
            document.getElementById('d-sku').value        = lead.product_sku || '';
            document.getElementById('d-subject').value    = lead.subject || '';
            document.getElementById('d-message').value    = lead.message || '';
            document.getElementById('d-notes').value      = lead.notes || '';

            if (todos !== null) {
                const tBox = document.getElementById('drawer-todos-box');
                if (todos.length) {
                    const normPhone = activeLeadPhone.replace(/\D+/g, '');
                    const waDigits = normPhone.length === 10 ? ('91' + normPhone) : normPhone;
                    tBox.classList.remove('hidden');
                    tBox.innerHTML = `<div class="text-[10.5px] font-semibold uppercase text-slate-500 mb-1">AI Next Steps &amp; To-Dos</div>` + todos.map(td => {
                        const isDone = td.status === 'done';
                        const waHref = (waDigits && td.whatsapp_draft) ? `https://wa.me/${waDigits}?text=${encodeURIComponent(td.whatsapp_draft)}` : '';
                        return `
                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex items-start justify-between gap-2 text-[11px] ${isDone ? 'opacity-60' : ''}">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-900 ${isDone ? 'line-through' : ''}">[${escHtml(td.action_type)}] ${escHtml(td.title)}</div>
                                    ${td.due_date ? `<div class="text-[10px] text-slate-500 mt-0.5">Due: ${escHtml(td.due_date)} · ${escHtml(td.priority)}</div>` : ''}
                                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                                        ${td.suggested_sku_query ? `<a href="index.php?controller=product&action=index&search=${encodeURIComponent(td.suggested_sku_query)}" target="_blank" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm h-6 px-2 text-[10px]">Find ${escHtml(td.suggested_sku_query)}</a>` : ''}
                                        ${waHref ? `<a href="${escHtml(waHref)}" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm h-6 px-2 text-[10px]"><i class="fa-brands fa-whatsapp"></i> WhatsApp Draft</a>` : ''}
                                    </div>
                                </div>
                                <button type="button" onclick="toggleDrawerTodo(${td.id}, '${isDone ? 'open' : 'done'}')" class="shadcn-btn ${isDone ? 'shadcn-btn-outline' : 'shadcn-btn-primary'} shadcn-btn-sm h-6 px-2 text-[10px] shrink-0">${isDone ? 'Reopen' : 'Done'}</button>
                            </div>`;
                    }).join('');
                } else {
                    tBox.classList.add('hidden');
                    tBox.innerHTML = '';
                }
            }
            if (appointments !== null) {
                const apptBox = document.getElementById('drawer-appointments-box');
                if (appointments.length) {
                    apptBox.classList.remove('hidden');
                    apptBox.innerHTML = appointments.map(a => `
                        <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between gap-2 text-[11px]">
                            <div>
                                <span class="font-semibold text-slate-900">${escHtml(a.appointment_type === 'video_call' ? 'Video Call' : 'Studio Trial')}</span>
                                · ${escHtml(a.appointment_date)} at <strong>${escHtml(a.slot_time)}</strong>
                                ${a.product_sku ? `<span class="text-slate-500"> · SKU: ${escHtml(a.product_sku)}</span>` : ''}
                            </div>
                            <span class="shadcn-badge">${escHtml(a.status)}</span>
                        </div>`).join('');
                } else {
                    apptBox.classList.add('hidden');
                    apptBox.innerHTML = '';
                }
            }
            if (calls !== null) {
                document.getElementById('drawer-calls-box').innerHTML = renderCallsHtml(calls);
            }

            const tl = document.getElementById('drawer-timeline');
            if (!responses.length) {
                tl.innerHTML = '<p class="text-slate-400 italic">No responses logged yet. Add a WhatsApp or call update above.</p>';
            } else {
                tl.innerHTML = responses.map(r => `
                    <div class="p-3 rounded-lg bg-white border border-slate-200">
                        <div class="flex items-center justify-between text-[10px] text-slate-500 mb-1">
                            <span class="font-semibold uppercase text-slate-700">${escHtml(r.channel)} · ${escHtml(r.direction)}</span>
                            <span>${escHtml((r.created_at || '').slice(0, 16))} by ${escHtml(r.recorded_by || 'Admin')}</span>
                        </div>
                        <p class="text-slate-800">${escHtml(r.message)}</p>
                    </div>`).join('');
            }
        }

        async function saveDrawerProfile() {
            if (!activeLeadId) return;
            const btn = document.getElementById('btn-drawer-save-profile');
            const updated = await quickUpdateLead(activeLeadId, {
                name: document.getElementById('d-name').value.trim(),
                phone: document.getElementById('d-phone').value.trim(),
                wa_number: document.getElementById('d-wa-number').value.trim(),
                email: document.getElementById('d-email').value.trim(),
                source: document.getElementById('d-source').value,
                status: document.getElementById('d-status').value,
                priority: document.getElementById('d-priority').value,
                assigned_to: document.getElementById('d-caller').value.trim(),
                location: document.getElementById('d-location').value.trim(),
                event_date: document.getElementById('d-event-date').value.trim(),
                budget: document.getElementById('d-budget').value.trim(),
                product_sku: document.getElementById('d-sku').value.trim(),
                subject: document.getElementById('d-subject').value.trim(),
                message: document.getElementById('d-message').value.trim(),
                notes: document.getElementById('d-notes').value.trim(),
            }, btn);
            if (updated) {
                activeLeadPhone = String(updated.wa_number || updated.phone || '');
                document.getElementById('drawer-lead-name').textContent = updated.name || ('Lead #' + updated.id);
                document.getElementById('drawer-lead-meta').textContent =
                    `${updated.phone || 'No Phone'}` + (updated.wa_number && updated.wa_number !== updated.phone ? ` / WA: ${updated.wa_number}` : '') + ` · ${updated.email || 'No Email'} · Created ${(updated.created_at || '').slice(0, 10)}`;
                document.getElementById('drawer-source-pill').textContent = updated.source || 'lead';
                document.getElementById('drawer-lead-msg').textContent = (updated.subject ? `[${updated.subject}] ` : '') + (updated.message || 'No enquiry text recorded.');
                const waDigitsRaw = String(updated.wa_number || updated.phone || '').replace(/\D+/g, '');
                const waBtn = document.getElementById('drawer-wa-direct');
                if (waDigitsRaw) {
                    waBtn.href = `https://wa.me/${waDigitsRaw.length === 10 ? ('91' + waDigitsRaw) : waDigitsRaw}`;
                    waBtn.classList.remove('hidden');
                }
                showToast('Lead profile & contact numbers saved!');
            }
        }

        async function lookupLeadSku(q) {
            const box = document.getElementById('drawer-sku-results');
            if (!q || !q.trim()) {
                box.textContent = 'Enter a SKU (e.g. FM48013) or keyword to search catalog.';
                return;
            }
            box.innerHTML = '<span class="text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-1"></i>Searching catalog &amp; POS pricing...</span>';
            try {
                const res = await fetch(`${LEADS_AJAX}&act=lookup_sku&q=${encodeURIComponent(q.trim())}`);
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Lookup failed');
                const items = data.items || [];
                if (!items.length) {
                    box.innerHTML = `<span class="text-slate-500">No catalog items matched <strong>${escHtml(q)}</strong>.</span>`;
                    return;
                }
                box.innerHTML = items.map(it => {
                    const waSnippet = `${it.name} (${it.code}) — Rent ₹${Math.round(it.rent_price).toLocaleString('en-IN')}: ${it.url}`;
                    return `
                        <div class="flex items-center gap-3 p-2.5 rounded-lg border border-slate-200 bg-slate-50">
                            ${it.image ? `<img src="${escHtml(it.image)}" alt="" class="w-12 h-14 object-cover rounded border border-slate-200 shrink-0 bg-white">` : '<div class="w-12 h-14 rounded bg-slate-200 shrink-0 flex items-center justify-center text-slate-400"><i class="fa-solid fa-image"></i></div>'}
                            <div class="flex-1 min-w-0">
                                <div class="font-semibold text-slate-900 truncate">${escHtml(it.name)}</div>
                                <div class="text-[11px] text-slate-500">SKU: <strong>${escHtml(it.code)}</strong> · Stock: ${it.quantity} · ${escHtml(it.category || it.type)}</div>
                                <div class="text-[11px] text-slate-800 mt-0.5">
                                    Rent: <strong>₹${Math.round(it.rent_price).toLocaleString('en-IN')}</strong> · Buy: <strong>₹${Math.round(it.sale_price).toLocaleString('en-IN')}</strong> · Deposit: ₹${Math.round(it.deposit).toLocaleString('en-IN')}
                                </div>
                            </div>
                            <div class="flex flex-col gap-1 shrink-0">
                                <button type="button" onclick="copyText(${JSON.stringify(waSnippet)}, 'Product link copied for WhatsApp')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Copy Link</button>
                                <a href="${escHtml(it.url)}" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">View</a>
                            </div>
                        </div>`;
                }).join('');
            } catch (err) {
                box.innerHTML = `<span class="text-slate-600">Lookup Error: ${escHtml(err.message)}</span>`;
            }
        }

        async function submitLeadResponse() {
            if (!activeLeadId) return;
            const msgEl = document.getElementById('resp-message');
            const btn = document.getElementById('btn-save-response');
            if (!msgEl.value.trim()) return;
            btn.disabled = true;
            btn.textContent = 'Saving...';

            try {
                const res = await fetch(`${LEADS_AJAX}&act=add_response`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        lead_id: activeLeadId,
                        channel: document.getElementById('resp-channel').value,
                        direction: document.getElementById('resp-direction').value,
                        message: msgEl.value.trim(),
                        status: document.getElementById('resp-status').value,
                        next_followup_at: document.getElementById('resp-followup').value,
                    }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Save failed');
                msgEl.value = '';
                renderDrawerLead(data.lead, data.responses || []);
                showToast('Response logged');
            } catch (err) {
                showToast('Error: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.textContent = 'Save Response to Timeline';
            }
        }

        async function generateAiReply() {
            if (!activeLeadId) return;
            const btn = document.getElementById('btn-ai-reply');
            const body = document.getElementById('drawer-ai-body');
            btn.disabled = true;
            btn.textContent = 'Drafting...';
            body.innerHTML = '<span class="text-slate-500">Gemini is reading enquiry &amp; responses...</span>';

            try {
                const res = await fetch(`${LEADS_AJAX}&act=ai_draft_reply`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ lead_id: activeLeadId }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'AI generation failed');

                const ai = data.ai || {};
                const waBtn = data.wa_url
                    ? `<a href="${escHtml(data.wa_url)}" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm"><i class="fa-brands fa-whatsapp"></i> Open in WhatsApp</a>`
                    : '';

                body.innerHTML = `
                    <div class="space-y-3">
                        <div class="flex flex-wrap gap-1.5">
                            <span class="shadcn-badge">AI Score: ${escHtml(ai.score)}/100</span>
                            <span class="shadcn-badge">Priority: ${escHtml(ai.recommended_priority || 'normal')}</span>
                            <span class="shadcn-badge">Suggested Stage: ${escHtml(ai.suggested_status || 'contacted')}</span>
                        </div>
                        <div><strong>Intent:</strong> ${escHtml(ai.intent_summary || '')}</div>
                        <div><strong>Next Action:</strong> ${escHtml(ai.next_best_action || '')}</div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-slate-900">
                            <div class="text-[10px] uppercase font-semibold text-slate-500 mb-1">Ready-to-Send WhatsApp Message</div>
                            <p id="ai-wa-msg-text" class="leading-relaxed">${escHtml(ai.whatsapp_reply || '')}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            ${waBtn}
                            <button type="button" onclick="copyText(document.getElementById('ai-wa-msg-text').textContent, 'WhatsApp reply copied!')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Copy Message</button>
                        </div>
                    </div>`;
            } catch (err) {
                body.innerHTML = `<span class="text-slate-700">AI Error: ${escHtml(err.message)}</span>`;
            } finally {
                btn.disabled = false;
                btn.textContent = 'Generate AI Reply';
            }
        }

        // --- Google Sheet & Excel Importer ---
        async function importFromGoogleSheetUrl() {
            const urlEl = document.getElementById('gsheet-url-input');
            const statusEl = document.getElementById('import-status-msg');
            const btn = document.getElementById('btn-sync-gsheet');
            if (!urlEl.value.trim()) return;
            btn.disabled = true;
            btn.textContent = 'Syncing Sheet...';
            statusEl.classList.remove('hidden');
            statusEl.textContent = 'Fetching Google Sheet tab & importing leads/responses...';

            try {
                const res = await fetch(`${LEADS_AJAX}&act=import_google_sheet`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ sheet_url: urlEl.value.trim(), merge_duplicates: true }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Google Sheet sync failed');
                statusEl.innerHTML = `Google Sheet Synced: <strong>${data.inserted}</strong> new, updated <strong>${data.updated}</strong> existing, saved <strong>${data.responses_added}</strong> responses. Reloading...`;
                setTimeout(() => window.location.href = 'index.php?controller=leads&tab=pipeline', 900);
            } catch (err) {
                statusEl.textContent = err.message;
                btn.disabled = false;
                btn.textContent = 'Sync Google Sheet';
            }
        }

        async function parseExcelFile() {
            const fileEl = document.getElementById('excel-file-input');
            const statusEl = document.getElementById('import-status-msg');
            const btn = document.getElementById('btn-parse-sheet');
            if (!fileEl.files || !fileEl.files[0]) return showToast('Select an .xlsx or .csv file first');

            btn.disabled = true;
            btn.textContent = 'Reading Sheet...';
            statusEl.classList.add('hidden');

            const fd = new FormData();
            fd.append('sheet', fileEl.files[0]);

            try {
                const res = await fetch(`${LEADS_AJAX}&act=parse_sheet`, { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Failed to parse file');

                parsedImportData = data;
                document.getElementById('import-row-count').textContent = data.total_rows;
                document.getElementById('import-mapping-wrap').classList.remove('hidden');
                document.getElementById('btn-confirm-import').disabled = false;

                const mapGrid = document.getElementById('import-mapping-grid');
                mapGrid.innerHTML = data.headers.map((h, idx) => {
                    const guessed = data.auto_map[String(idx)] || 'ignore';
                    const opts = FIELD_OPTIONS.map(([val, lbl]) =>
                        `<option value="${val}" ${guessed === val ? 'selected' : ''}>${escHtml(lbl)}</option>`
                    ).join('');
                    return `
                        <div class="p-2 rounded bg-slate-50 border border-slate-200">
                            <div class="text-[10px] font-semibold text-slate-600 truncate mb-1" title="${escHtml(h)}">Col ${idx + 1}: ${escHtml(h || '(Blank)')}</div>
                            <select class="shadcn-input w-full text-[11px] h-7 py-0 px-1.5 import-col-select" data-idx="${idx}">${opts}</select>
                        </div>`;
                }).join('');

                const tbl = document.getElementById('import-preview-table');
                const th = `<thead class="bg-slate-100 border-b border-slate-200 text-slate-600"><tr>${data.headers.map(h => `<th class="px-2.5 py-1.5 whitespace-nowrap">${escHtml(h)}</th>`).join('')}</tr></thead>`;
                const tb = `<tbody class="divide-y divide-slate-100">${data.rows.slice(0, 10).map(r => `<tr>${data.headers.map((_, i) => `<td class="px-2.5 py-1.5 whitespace-nowrap max-w-[180px] truncate">${escHtml(r[i] || '')}</td>`).join('')}</tr>`).join('')}</tbody>`;
                tbl.innerHTML = th + tb;
            } catch (err) {
                statusEl.textContent = err.message;
                statusEl.classList.remove('hidden');
            } finally {
                btn.disabled = false;
                btn.textContent = 'Upload & Preview File';
            }
        }

        async function confirmExcelImport() {
            if (!parsedImportData) return;
            const btn = document.getElementById('btn-confirm-import');
            const statusEl = document.getElementById('import-status-msg');
            btn.disabled = true;
            btn.textContent = 'Importing...';

            const mapping = {};
            document.querySelectorAll('.import-col-select').forEach(sel => { mapping[sel.dataset.idx] = sel.value; });

            try {
                const res = await fetch(`${LEADS_AJAX}&act=confirm_import`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        rows: parsedImportData.rows,
                        mapping,
                        merge_duplicates: document.getElementById('import-merge-dup').checked,
                        default_source: document.getElementById('import-default-source').value,
                    }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Import failed');
                statusEl.innerHTML = `Imported <strong>${data.inserted}</strong> new, updated <strong>${data.updated}</strong> existing, saved <strong>${data.responses_added}</strong> response(s). Reloading...`;
                statusEl.classList.remove('hidden');
                setTimeout(() => window.location.href = 'index.php?controller=leads&tab=pipeline', 900);
            } catch (err) {
                statusEl.textContent = err.message;
                statusEl.classList.remove('hidden');
                btn.disabled = false;
                btn.textContent = 'Import Leads & Responses';
            }
        }

        // --- Gemini Sales Director Copilot ---
        async function askAiCopilot(question) {
            const out = document.getElementById('ai-copilot-output');
            const btn = document.getElementById('btn-ask-copilot');
            if (!question || !question.trim()) return;
            out.classList.remove('hidden');
            out.textContent = 'Gemini Sales Director is analyzing your leads, responses, and checkout funnel...';
            btn.disabled = true;

            try {
                const res = await fetch(`${LEADS_AJAX}&act=ai_copilot`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ question }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'AI Copilot failed');
                out.textContent = `${data.answer}\n\n[Model: ${data.model || 'Gemini'} · ${data.latency || 0}ms]`;
            } catch (err) {
                out.textContent = 'AI Copilot Error: ' + err.message;
            } finally {
                btn.disabled = false;
            }
        }

        async function runAiBatchScore() {
            const btn = document.getElementById('btn-score-all');
            const out = document.getElementById('ai-copilot-output');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Scoring...';
            try {
                const res = await fetch(`${LEADS_AJAX}&act=ai_score_batch`, { method: 'POST' });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Scoring failed');
                out.classList.remove('hidden');
                out.textContent = `Scored ${data.scored} active lead(s) with Gemini AI. Refreshing...`;
                setTimeout(() => window.location.reload(), 800);
            } catch (err) {
                out.classList.remove('hidden');
                out.textContent = 'AI Scoring Error: ' + err.message;
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-gauge-high"></i> AI Score Unscored (20)';
            }
        }

        // --- ElevenLabs Voice AI Setup Modal & Recording Helpers ---
        async function openVoiceAiModal() {
            openModal('voice-ai-modal');
            const urlsBox = document.getElementById('voice-urls-list');
            const callsBox = document.getElementById('voice-recent-calls');
            const apptsBox = document.getElementById('voice-upcoming-appts');
            callsBox.textContent = 'Loading recent AI calls...';
            apptsBox.textContent = 'Loading upcoming trials...';

            try {
                const res = await fetch(`${LEADS_AJAX}&act=voice_setup`);
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Could not load Voice AI setup');

                const s = data.settings || {};
                document.getElementById('v-agent-id').value = s.elevenlabs_agent_id || '';
                document.getElementById('v-tool-token').value = s.voice_tool_token || '';
                document.getElementById('v-webhook-secret').value = '';
                document.getElementById('v-api-key').value = '';
                document.getElementById('voice-security-status').textContent =
                    `HMAC Secret: ${s.webhook_secret_set ? 'Set' : 'Missing'} · API Key: ${s.api_key_configured ? 'Set' : 'Missing'}`;

                const urlLabels = [
                    ['Post-Call Webhook (Transcription & Audio)', data.urls.post_call],
                    ['Tool: lead_context', data.urls.lead_context],
                    ['Tool: lookup_product (Live SKU/Rent/Buy)', data.urls.lookup_product],
                    ['Tool: check_slots (Blocks Mondays)', data.urls.check_slots],
                    ['Tool: book_trial (Studio / Video)', data.urls.book_trial],
                    ['Tool: send_whatsapp_link', data.urls.send_whatsapp_link],
                ];
                urlsBox.innerHTML = urlLabels.map(([lbl, u]) => `
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[10.5px] font-semibold text-slate-700">${escHtml(lbl)}</div>
                            <div class="text-[10.5px] font-mono text-slate-500 truncate" title="${escHtml(u)}">${escHtml(u)}</div>
                        </div>
                        <button type="button" onclick="copyText(${JSON.stringify(u)}, 'URL copied!')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm shrink-0">Copy</button>
                    </div>`).join('');

                const calls = data.recent_calls || [];
                callsBox.innerHTML = calls.length ? calls.map(c => `
                    <div class="p-3 rounded-lg bg-white border border-slate-200">
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <div class="flex items-center gap-2">
                                <strong class="text-slate-900">${escHtml(c.lead_name || c.caller_phone || 'Caller')}</strong>
                                <span class="shadcn-badge">${escHtml(c.status)}</span>
                                <span class="text-slate-500">${formatCallDuration(c.duration_secs)}</span>
                            </div>
                            <span class="text-slate-400">${escHtml((c.created_at || '').slice(0, 16))}</span>
                        </div>
                        ${c.summary ? `<p class="text-slate-700 mt-1">${escHtml(c.summary)}</p>` : ''}
                        ${c.has_audio ? `<audio controls preload="none" src="${escHtml(c.audio_url)}" class="w-full h-8 mt-2"></audio>` : ''}
                    </div>`).join('') : '<p class="text-slate-400 italic">No AI voice calls logged yet. Connect the webhook URLs above inside ElevenLabs.</p>';

                const appts = data.upcoming_appointments || [];
                apptsBox.innerHTML = appts.length ? appts.map(a => `
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between gap-2 text-[11.5px]">
                        <div>
                            <strong class="text-slate-900">${escHtml(a.customer_name)}</strong> (${escHtml(a.customer_phone)})
                            · ${escHtml(a.appointment_type === 'video_call' ? 'Video Call' : 'Studio Trial')}
                            on <strong>${escHtml(a.appointment_date)}</strong> at <strong>${escHtml(a.slot_time)}</strong>
                            ${a.product_sku ? `<span class="text-slate-500"> · ${escHtml(a.product_sku)}</span>` : ''}
                        </div>
                        <span class="shadcn-badge">${escHtml(a.source)}</span>
                    </div>`).join('') : '<p class="text-slate-400 italic">No upcoming AI-booked trials yet.</p>';
            } catch (err) {
                callsBox.textContent = 'Error: ' + err.message;
            }
        }

        async function saveVoiceAiSettings(regenerateToken = false) {
            const btn = document.getElementById('btn-save-voice');
            if (btn) btn.disabled = true;
            try {
                const res = await fetch(`${LEADS_AJAX}&act=save_voice_settings`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        elevenlabs_agent_id: document.getElementById('v-agent-id').value.trim(),
                        elevenlabs_webhook_secret: document.getElementById('v-webhook-secret').value.trim(),
                        elevenlabs_api_key: document.getElementById('v-api-key').value.trim(),
                        regenerate_token: !!regenerateToken,
                    }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Save failed');
                showToast(data.message || 'Voice AI settings saved');
                openVoiceAiModal();
            } catch (err) {
                showToast('Error: ' + err.message);
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        async function toggleDrawerTodo(todoId, status) {
            try {
                const res = await fetch('index.php?controller=voice_ai&action=ajax&act=update_todo', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: todoId, status }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Failed');
                showToast(data.message);
                if (activeLeadId) openLeadCopilot(activeLeadId);
            } catch (err) { showToast('Error: ' + err.message); }
        }

        async function refineCallWithGemini(callId, btn) {
            if (btn) { btn.disabled = true; btn.textContent = 'Analyzing...'; }
            try {
                const res = await fetch('index.php?controller=voice_ai&action=ajax&act=analyze_call', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ call_id: callId, force: true }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Gemini failed');
                showToast(`Created ${data.todos_created} To-Do(s) & refined lead!`);
                if (activeLeadId) openLeadCopilot(activeLeadId);
            } catch (err) {
                showToast('Error: ' + err.message);
                if (btn) { btn.disabled = false; btn.textContent = 'Refine w/ Gemini'; }
            }
        }

        async function fetchMissingCallAudio(callId, btn) {
            if (btn) { btn.disabled = true; btn.textContent = 'Fetching...'; }
            try {
                const res = await fetch(`${LEADS_AJAX}&act=fetch_call_audio`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ call_id: callId }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Fetch failed');
                showToast('Audio recording saved!');
                if (activeLeadId) openLeadCopilot(activeLeadId);
            } catch (err) {
                showToast('Error: ' + err.message);
                if (btn) { btn.disabled = false; btn.textContent = 'Fetch Audio from ElevenLabs'; }
            }
        }
    </script>
</body>
</html>
