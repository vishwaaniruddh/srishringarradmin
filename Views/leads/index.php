<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($pageTitle); ?> - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php
        $kpis = $kpis ?? [];
        $leads = $leads ?? [];
        $contactHistory = $contactHistory ?? [];
        $abandonedLeads = $abandonedLeads ?? [];
        $statuses = $statuses ?? [];
        $sources = $sources ?? [];
        $channels = $channels ?? [];
        $tab = $tab ?? 'pipeline';
        $statusFilter = $statusFilter ?? 'all';
        $sourceFilter = $sourceFilter ?? 'all';
        $search = $search ?? '';
        $page = $page ?? 1;
        $totalPages = $totalPages ?? 1;
        $totalFilteredLeads = $totalFilteredLeads ?? count($leads);

        function leadWaUrl(string $phone, string $name = '', string $subject = ''): string {
            $digits = preg_replace('/\D+/', '', $phone);
            if ($digits === '') return '';
            if (strlen($digits) === 10) $digits = '91' . $digits;
            $text = 'Hi ' . ($name !== '' ? $name : 'there') . '! Thank you for contacting Sri Shringarr Fashion Studio'
                . ($subject !== '' ? " regarding {$subject}" : '')
                . '. How can our bridal concierge assist you today?';
            return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
        }
    ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <!-- Page Header -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-5">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight">AI Leads Management &amp; Bridal Sales Copilot</h1>
                            <p class="text-xs text-slate-500 mt-1">Manage enquiries, upload Excel/CSV lead &amp; response sheets, score intent with Gemini AI, and send personalized WhatsApp replies.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="shadcn-badge">
                                <span class="w-1.5 h-1.5 rounded-full <?php echo !empty($kpis['gemini_configured']) ? 'bg-slate-900' : 'bg-slate-400'; ?>"></span>
                                Gemini AI <?php echo !empty($kpis['gemini_configured']) ? 'Active' : 'Unconfigured'; ?>
                            </span>
                            <button type="button" onclick="openModal('excel-import-modal')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                <i class="fa-solid fa-file-excel"></i> Import Excel / CSV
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
                        <div class="shadcn-card border-slate-300 mb-5">
                            <div class="shadcn-card-body py-3 text-xs flex items-center gap-2.5 text-slate-800">
                                <span class="w-2 h-2 rounded-full bg-slate-900 shrink-0"></span>
                                <span><?php echo htmlspecialchars($flash); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Interactive AI Sales Director Bar -->
                    <div class="shadcn-card mb-5">
                        <div class="shadcn-card-header">
                            <div class="flex items-center gap-2.5">
                                <div class="shadcn-icon-box"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                                <div>
                                    <h2 class="text-sm font-semibold text-slate-900">Gemini Sales Director Copilot</h2>
                                    <p class="text-[11px] text-slate-500">Ask AI to prioritize callbacks, draft bridal follow-ups, or auto-score all active leads.</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" id="btn-score-all" onclick="runAiBatchScore()" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                    <i class="fa-solid fa-gauge-high"></i> AI Score All Leads
                                </button>
                                <button type="button" onclick="askAiCopilot('Review all active leads, latest responses, and pending checkout visitors and give us the top 5 priority callbacks and WhatsApp actions right now.')" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                                    <i class="fa-solid fa-sparkles"></i> Generate Today's Action Plan
                                </button>
                            </div>
                        </div>
                        <div class="shadcn-card-body">
                            <form onsubmit="event.preventDefault(); askAiCopilot(document.getElementById('ai-copilot-input').value);" class="flex flex-col sm:flex-row gap-2">
                                <input type="text" id="ai-copilot-input" placeholder="Ask Sales AI (e.g. 'Draft a weekend Vile Parle studio trial offer for uncontacted brides' or 'Summarize responses from Instagram leads')..." class="shadcn-input flex-1 text-xs">
                                <button type="submit" id="btn-ask-copilot" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Ask AI</button>
                            </form>
                            <div id="ai-copilot-output" class="hidden mt-3 p-3.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 whitespace-pre-wrap leading-relaxed"></div>
                        </div>
                    </div>

                    <!-- KPI Summary Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
                        <div class="shadcn-stat-card">
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Pipeline Leads</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo number_format((int)($kpis['total'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5"><?php echo number_format((int)($kpis['contactus_total'] ?? 0)); ?> legacy contact records</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-address-book"></i></div>
                        </div>
                        <div class="shadcn-stat-card">
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">New / Uncontacted</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo number_format((int)($kpis['new'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Needs immediate WhatsApp / Call</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-bell"></i></div>
                        </div>
                        <div class="shadcn-stat-card">
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Trials &amp; Follow-Ups</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo number_format((int)($kpis['trials'] ?? 0) + (int)($kpis['followup'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5"><?php echo number_format((int)($kpis['trials'] ?? 0)); ?> trials · <?php echo number_format((int)($kpis['followup'] ?? 0)); ?> follow-ups</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-calendar-check"></i></div>
                        </div>
                        <div class="shadcn-stat-card">
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Converted Orders</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo number_format((int)($kpis['converted'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5"><?php echo number_format((int)($kpis['abandoned_total'] ?? 0)); ?> checkout recovery rows</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-check-double"></i></div>
                        </div>
                    </div>

                    <!-- Collapsible Add Lead Panel -->
                    <div id="add-lead-panel" class="shadcn-card hidden mb-6">
                        <div class="shadcn-card-header">
                            <h2 class="text-sm font-semibold text-slate-900">Add Lead &amp; Initial Response</h2>
                            <button type="button" onclick="toggleSection('add-lead-panel')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Close</button>
                        </div>
                        <div class="shadcn-card-body">
                            <form method="POST" action="index.php?controller=leads&tab=pipeline" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                                <input type="hidden" name="act" value="add_lead">
                                <div>
                                    <label class="block text-slate-600 font-medium mb-1">Customer Name *</label>
                                    <input type="text" name="name" required placeholder="e.g. Riya Sharma" class="shadcn-input w-full">
                                </div>
                                <div>
                                    <label class="block text-slate-600 font-medium mb-1">Phone / WhatsApp *</label>
                                    <input type="text" name="phone" required placeholder="+91 98..." class="shadcn-input w-full">
                                </div>
                                <div>
                                    <label class="block text-slate-600 font-medium mb-1">Email &amp; City / Location</label>
                                    <div class="flex gap-2">
                                        <input type="email" name="email" placeholder="Email" class="shadcn-input w-1/2">
                                        <input type="text" name="location" placeholder="Andheri / Mumbai" class="shadcn-input w-1/2">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-slate-600 font-medium mb-1">Lead Source</label>
                                    <select name="source" class="shadcn-input w-full">
                                        <?php foreach ($sources as $sk => $sv): ?>
                                            <option value="<?php echo htmlspecialchars($sk); ?>"><?php echo htmlspecialchars($sv); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-slate-600 font-medium mb-1">Occasion / Subject</label>
                                    <input type="text" name="subject" value="Bridal Consultation" class="shadcn-input w-full">
                                </div>
                                <div>
                                    <label class="block text-slate-600 font-medium mb-1">Event Date</label>
                                    <input type="date" name="event_date" class="shadcn-input w-full">
                                </div>
                                <div>
                                    <label class="block text-slate-600 font-medium mb-1">Budget &amp; SKU</label>
                                    <div class="flex gap-2">
                                        <input type="text" name="budget" placeholder="₹15,000" class="shadcn-input w-1/2">
                                        <input type="text" name="product_sku" placeholder="SKU" class="shadcn-input w-1/2">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-slate-600 font-medium mb-1">Priority</label>
                                    <select name="priority" class="shadcn-input w-full">
                                        <option value="high">High (Urgent / Bridal)</option>
                                        <option value="normal" selected>Normal</option>
                                        <option value="low">Low</option>
                                    </select>
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-slate-600 font-medium mb-1">Customer Requirement / Message</label>
                                    <input type="text" name="message" placeholder="Red bridal lehenga + matching Kundan choker for wedding" class="shadcn-input w-full">
                                </div>
                                <div>
                                    <label class="block text-slate-600 font-medium mb-1">Latest Response (Optional)</label>
                                    <input type="text" name="first_response" placeholder="Called, wants Sat trial" class="shadcn-input w-full">
                                </div>
                                <div class="flex items-end">
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary w-full">Save Lead</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Navigation Tabs -->
                    <div class="shadcn-tabs mb-5">
                        <a href="index.php?controller=leads&tab=pipeline" class="shadcn-tab <?php echo $tab === 'pipeline' ? 'active' : ''; ?>">
                            Active Leads Pipeline (<?php echo number_format((int)($kpis['total'] ?? 0)); ?>)
                        </a>
                        <a href="index.php?controller=leads&tab=contactus" class="shadcn-tab <?php echo $tab === 'contactus' ? 'active' : ''; ?>">
                            Website Contact Inbox (<?php echo number_format((int)($kpis['contactus_total'] ?? 0)); ?>)
                        </a>
                        <a href="index.php?controller=leads&tab=abandoned" class="shadcn-tab <?php echo $tab === 'abandoned' ? 'active' : ''; ?>">
                            Checkout Recovery Leads (<?php echo number_format((int)($kpis['abandoned_total'] ?? 0)); ?>)
                        </a>
                    </div>

                    <!-- Filter Bar -->
                    <form method="GET" action="index.php" class="shadcn-card mb-5">
                        <div class="shadcn-card-body py-3 flex flex-wrap items-center gap-3">
                            <input type="hidden" name="controller" value="leads">
                            <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
                            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search name, phone, email, SKU, response, or message..." class="shadcn-input flex-1 min-w-[220px] text-xs">
                            <?php if ($tab === 'pipeline'): ?>
                                <select name="status" class="shadcn-input text-xs">
                                    <option value="all">All Statuses</option>
                                    <?php foreach ($statuses as $k => $lbl): ?>
                                        <option value="<?php echo htmlspecialchars($k); ?>" <?php echo $statusFilter === $k ? 'selected' : ''; ?>><?php echo htmlspecialchars($lbl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="source" class="shadcn-input text-xs">
                                    <option value="all">All Sources</option>
                                    <?php foreach ($sources as $sk => $sv): ?>
                                        <option value="<?php echo htmlspecialchars($sk); ?>" <?php echo $sourceFilter === $sk ? 'selected' : ''; ?>><?php echo htmlspecialchars($sv); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                            <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Filter</button>
                            <?php if ($search !== '' || $statusFilter !== 'all' || $sourceFilter !== 'all'): ?>
                                <a href="index.php?controller=leads&tab=<?php echo htmlspecialchars($tab); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Reset</a>
                            <?php endif; ?>
                        </div>
                    </form>

                    <!-- TAB 1: PIPELINE -->
                    <?php if ($tab === 'pipeline'): ?>
                        <div class="shadcn-card">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-4 py-3">Lead &amp; AI Score</th>
                                            <th class="px-4 py-3">Source &amp; Occasion</th>
                                            <th class="px-4 py-3">Enquiry &amp; Latest Response</th>
                                            <th class="px-4 py-3">Stage &amp; Follow-up</th>
                                            <th class="px-4 py-3 text-right">Actions &amp; AI</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php if (empty($leads)): ?>
                                            <tr>
                                                <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                                    No leads in pipeline yet. Click <strong>Import Excel / CSV</strong> to upload your sheet of leads &amp; responses, or add/promote a lead.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($leads as $ld): ?>
                                                <?php
                                                    $waHref = leadWaUrl((string)$ld['phone'], (string)$ld['name'], (string)$ld['subject']);
                                                    $aiScore = (int)($ld['ai_score'] ?? 0);
                                                    $respCount = (int)($ld['response_count'] ?? 0);
                                                ?>
                                                <tr class="hover:bg-slate-50 align-top">
                                                    <td class="px-4 py-3">
                                                        <div class="flex items-center gap-1.5 flex-wrap">
                                                            <span class="font-semibold text-slate-900"><?php echo htmlspecialchars((string)$ld['name']); ?></span>
                                                            <?php if ($aiScore > 0): ?>
                                                                <span class="shadcn-badge">AI <?php echo $aiScore; ?>/100</span>
                                                            <?php endif; ?>
                                                            <?php if ($ld['priority'] === 'high'): ?>
                                                                <span class="shadcn-badge">Priority</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if (!empty($ld['phone'])): ?>
                                                            <div class="text-slate-700 mt-0.5"><i class="fa-solid fa-phone text-[10px] text-slate-400 mr-1"></i><?php echo htmlspecialchars((string)$ld['phone']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($ld['location'])): ?>
                                                            <div class="text-slate-500 text-[11px]"><i class="fa-solid fa-location-dot text-[10px] text-slate-400 mr-1"></i><?php echo htmlspecialchars((string)$ld['location']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($ld['email'])): ?>
                                                            <div class="text-slate-500 text-[11px]"><?php echo htmlspecialchars((string)$ld['email']); ?></div>
                                                        <?php endif; ?>
                                                        <div class="text-[10px] text-slate-400 mt-1">
                                                            <?php echo htmlspecialchars(substr((string)$ld['created_at'], 0, 16)); ?>
                                                            <?php if (!empty($ld['assigned_to'])): ?> · Caller: <?php echo htmlspecialchars((string)$ld['assigned_to']); ?><?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        <span class="shadcn-badge"><?php echo htmlspecialchars($sources[$ld['source']] ?? $ld['source']); ?></span>
                                                        <?php if (!empty($ld['subject'])): ?>
                                                            <div class="text-slate-800 font-medium mt-1.5"><?php echo htmlspecialchars((string)$ld['subject']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($ld['event_date'])): ?>
                                                            <div class="text-[11px] text-slate-500 mt-0.5">Event: <?php echo htmlspecialchars((string)$ld['event_date']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($ld['budget'])): ?>
                                                            <div class="text-[11px] text-slate-500">Budget: <?php echo htmlspecialchars((string)$ld['budget']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($ld['product_sku'])): ?>
                                                            <div class="text-[11px] font-medium text-slate-700">SKU: <?php echo htmlspecialchars((string)$ld['product_sku']); ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="px-4 py-3 max-w-xs">
                                                        <p class="text-slate-700 leading-relaxed"><?php echo htmlspecialchars((string)($ld['message'] ?: '-')); ?></p>
                                                        <?php if (!empty($ld['last_response'])): ?>
                                                            <div class="mt-2 p-2 rounded bg-slate-100 border border-slate-200 text-[11px] text-slate-700">
                                                                <span class="font-semibold text-slate-900">Response<?php echo $respCount > 1 ? " ({$respCount})" : ''; ?>:</span>
                                                                <?php echo htmlspecialchars((string)$ld['last_response']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($ld['ai_summary'])): ?>
                                                            <div class="mt-1 text-[11px] text-slate-500">
                                                                <i class="fa-solid fa-sparkles mr-1"></i><?php echo htmlspecialchars((string)$ld['ai_summary']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="px-4 py-3 min-w-[250px]">
                                                        <form method="POST" action="index.php?controller=leads&tab=pipeline" class="space-y-1.5">
                                                            <input type="hidden" name="act" value="update_lead">
                                                            <input type="hidden" name="id" value="<?php echo (int)$ld['id']; ?>">
                                                            <div class="flex gap-1.5">
                                                                <select name="status" class="shadcn-input text-[11px] h-7 py-0 px-2 flex-1">
                                                                    <?php foreach ($statuses as $sk => $sv): ?>
                                                                        <option value="<?php echo htmlspecialchars($sk); ?>" <?php echo $ld['status'] === $sk ? 'selected' : ''; ?>><?php echo htmlspecialchars($sv); ?></option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                                <select name="priority" class="shadcn-input text-[11px] h-7 py-0 px-2 w-24">
                                                                    <option value="high" <?php echo $ld['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                                                                    <option value="normal" <?php echo $ld['priority'] === 'normal' ? 'selected' : ''; ?>>Normal</option>
                                                                    <option value="low" <?php echo $ld['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                                                                </select>
                                                            </div>
                                                            <div class="flex gap-1.5">
                                                                <input type="text" name="notes" value="<?php echo htmlspecialchars((string)($ld['notes'] ?? '')); ?>" placeholder="Internal note..." class="shadcn-input text-[11px] h-7 py-0 px-2 flex-1">
                                                                <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Save</button>
                                                            </div>
                                                            <?php if (!empty($ld['next_followup_at'])): ?>
                                                                <div class="text-[10px] text-slate-500">Next follow-up: <?php echo htmlspecialchars((string)$ld['next_followup_at']); ?></div>
                                                            <?php endif; ?>
                                                        </form>
                                                    </td>
                                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                                        <div class="flex flex-col items-end gap-1.5">
                                                            <button type="button" onclick="openLeadCopilot(<?php echo (int)$ld['id']; ?>)" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                                                                <i class="fa-solid fa-comments"></i> Responses &amp; AI
                                                            </button>
                                                            <div class="inline-flex items-center gap-1.5">
                                                                <?php if ($waHref !== ''): ?>
                                                                    <a href="<?php echo htmlspecialchars($waHref); ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm" title="WhatsApp">
                                                                        <i class="fa-brands fa-whatsapp"></i> Chat
                                                                    </a>
                                                                <?php endif; ?>
                                                                <?php if (!empty($ld['phone'])): ?>
                                                                    <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', (string)$ld['phone'])); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm" title="Call">
                                                                        <i class="fa-solid fa-phone"></i>
                                                                    </a>
                                                                <?php endif; ?>
                                                                <form method="POST" action="index.php?controller=leads&tab=pipeline" class="inline" onsubmit="return confirm('Delete this lead?');">
                                                                    <input type="hidden" name="act" value="delete_lead">
                                                                    <input type="hidden" name="id" value="<?php echo (int)$ld['id']; ?>">
                                                                    <button type="submit" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm" title="Delete"><i class="fa-solid fa-trash"></i></button>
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
                                    <span class="text-slate-500">Showing page <strong><?php echo $page; ?></strong> of <strong><?php echo $totalPages; ?></strong> (<?php echo number_format($totalFilteredLeads); ?> matching leads)</span>
                                    <div class="flex items-center gap-1.5">
                                        <?php $baseQs = 'index.php?controller=leads&tab=pipeline&status=' . rawurlencode($statusFilter) . '&source=' . rawurlencode($sourceFilter) . '&q=' . rawurlencode($search); ?>
                                        <?php if ($page > 1): ?>
                                            <a href="<?php echo $baseQs . '&page=' . ($page - 1); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">&larr; Prev</a>
                                        <?php endif; ?>
                                        <?php if ($page < $totalPages): ?>
                                            <a href="<?php echo $baseQs . '&page=' . ($page + 1); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Next &rarr;</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                    <!-- TAB 2: WEBSITE CONTACT INBOX (contactus) -->
                    <?php elseif ($tab === 'contactus'): ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-medium text-slate-600">Recent clean customer messages from <code>contactus</code> (automated spam filtered out by default)</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-4 py-3">Name &amp; Contact</th>
                                            <th class="px-4 py-3">Message</th>
                                            <th class="px-4 py-3">Date</th>
                                            <th class="px-4 py-3 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php if (empty($contactHistory)): ?>
                                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No matching contact messages found.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($contactHistory as $ch): ?>
                                                <?php $waHref = leadWaUrl((string)($ch['mobile'] ?? ''), (string)($ch['name'] ?? '')); ?>
                                                <tr class="hover:bg-slate-50">
                                                    <td class="px-4 py-3">
                                                        <div class="font-semibold text-slate-900"><?php echo htmlspecialchars((string)($ch['name'] ?? '-')); ?></div>
                                                        <div class="text-slate-600"><?php echo htmlspecialchars((string)($ch['mobile'] ?? '')); ?></div>
                                                        <div class="text-slate-400 text-[11px]"><?php echo htmlspecialchars((string)($ch['email'] ?? '')); ?></div>
                                                    </td>
                                                    <td class="px-4 py-3 max-w-md text-slate-700"><?php echo htmlspecialchars((string)($ch['msg'] ?? '')); ?></td>
                                                    <td class="px-4 py-3 text-slate-500 whitespace-nowrap"><?php echo htmlspecialchars((string)($ch['created_at'] ?? '')); ?></td>
                                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                                        <div class="inline-flex items-center gap-1.5">
                                                            <?php if ($waHref !== ''): ?>
                                                                <a href="<?php echo htmlspecialchars($waHref); ?>" target="_blank" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm"><i class="fa-brands fa-whatsapp"></i> Chat</a>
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
                            <?php if ($totalPages > 1): ?>
                                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="text-slate-500">Showing page <strong><?php echo $page; ?></strong> of <strong><?php echo $totalPages; ?></strong> (<?php echo number_format($totalFilteredLeads); ?> matching leads)</span>
                                    <div class="flex items-center gap-1.5">
                                        <?php $baseQs = 'index.php?controller=leads&tab=pipeline&status=' . rawurlencode($statusFilter) . '&source=' . rawurlencode($sourceFilter) . '&q=' . rawurlencode($search); ?>
                                        <?php if ($page > 1): ?>
                                            <a href="<?php echo $baseQs . '&page=' . ($page - 1); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">&larr; Prev</a>
                                        <?php endif; ?>
                                        <?php if ($page < $totalPages): ?>
                                            <a href="<?php echo $baseQs . '&page=' . ($page + 1); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Next &rarr;</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                    <!-- TAB 3: ABANDONED CHECKOUT RECOVERY -->
                    <?php else: ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-medium text-slate-600">All uncompleted Checkout sessions in <code>checkout_visitors</code> (including guest sessions before phone/email entry)</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-4 py-3">Shopper / Session</th>
                                            <th class="px-4 py-3">Cart Value &amp; Details</th>
                                            <th class="px-4 py-3">Stage</th>
                                            <th class="px-4 py-3">Last Active</th>
                                            <th class="px-4 py-3 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php if (empty($abandonedLeads)): ?>
                                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No uncompleted checkout visitors recorded yet.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($abandonedLeads as $ab): ?>
                                                <?php
                                                    $cPhone = trim((string)($ab['customer_phone'] ?? ''));
                                                    $cEmail = trim((string)($ab['customer_email'] ?? ''));
                                                    $cName  = trim((string)($ab['customer_name'] ?? ''));
                                                    $waHref = $cPhone !== '' ? leadWaUrl($cPhone, $cName, 'your Sri Shringarr checkout') : '';
                                                ?>
                                                <tr class="hover:bg-slate-50">
                                                    <td class="px-4 py-3">
                                                        <div class="font-semibold text-slate-900">
                                                            <?php echo htmlspecialchars($cName !== '' ? $cName : 'Guest Checkout Shopper'); ?>
                                                            <?php if ($cPhone === '' && $cEmail === ''): ?>
                                                                <span class="shadcn-badge ml-1">Guest Session</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($cPhone !== ''): ?>
                                                            <div class="text-slate-700"><?php echo htmlspecialchars($cPhone); ?></div>
                                                        <?php endif; ?>
                                                        <?php if ($cEmail !== ''): ?>
                                                            <div class="text-slate-500 text-[11px]"><?php echo htmlspecialchars($cEmail); ?></div>
                                                        <?php endif; ?>
                                                        <div class="text-[10px] text-slate-400">
                                                            Session: <?php echo htmlspecialchars(substr((string)($ab['session_token'] ?: ('CV-' . $ab['id'])), 0, 22)); ?>
                                                            <?php if (!empty($ab['ip_address'])): ?> · IP <?php echo htmlspecialchars((string)$ab['ip_address']); ?><?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        <div class="font-medium text-slate-900">₹<?php echo number_format((float)($ab['cart_total'] ?? 0)); ?> (<?php echo (int)($ab['cart_items_count'] ?? 0); ?> items)</div>
                                                        <?php if (!empty($ab['coupon_code'])): ?>
                                                            <div class="text-[11px] text-slate-500">Coupon: <?php echo htmlspecialchars((string)$ab['coupon_code']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($ab['shipping_address'])): ?>
                                                            <div class="text-[11px] text-slate-500 max-w-xs truncate" title="<?php echo htmlspecialchars((string)$ab['shipping_address']); ?>"><?php echo htmlspecialchars((string)$ab['shipping_address']); ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="px-4 py-3"><span class="shadcn-badge"><?php echo htmlspecialchars((string)($ab['status'] ?? 'visited')); ?></span></td>
                                                    <td class="px-4 py-3 text-slate-500 whitespace-nowrap"><?php echo htmlspecialchars((string)($ab['updated_at'] ?? $ab['created_at'] ?? '')); ?></td>
                                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                                        <div class="inline-flex items-center gap-1.5">
                                                            <?php if ($waHref !== ''): ?>
                                                                <a href="<?php echo htmlspecialchars($waHref); ?>" target="_blank" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm"><i class="fa-brands fa-whatsapp"></i> Recover</a>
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
                            <?php if ($totalPages > 1): ?>
                                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="text-slate-500">Showing page <strong><?php echo $page; ?></strong> of <strong><?php echo $totalPages; ?></strong> (<?php echo number_format($totalFilteredLeads); ?> matching leads)</span>
                                    <div class="flex items-center gap-1.5">
                                        <?php $baseQs = 'index.php?controller=leads&tab=pipeline&status=' . rawurlencode($statusFilter) . '&source=' . rawurlencode($sourceFilter) . '&q=' . rawurlencode($search); ?>
                                        <?php if ($page > 1): ?>
                                            <a href="<?php echo $baseQs . '&page=' . ($page - 1); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">&larr; Prev</a>
                                        <?php endif; ?>
                                        <?php if ($page < $totalPages): ?>
                                            <a href="<?php echo $baseQs . '&page=' . ($page + 1); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Next &rarr;</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                </div>
            </main>
        </div>
    </div>

    <!-- ====================================================================== -->
    <!-- MODAL: EXCEL / CSV LEADS & RESPONSES IMPORTER                          -->
    <!-- ====================================================================== -->
    <div id="excel-import-modal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white border border-slate-200 rounded-xl shadow-xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Import Excel / CSV Sheet (Leads &amp; Responses)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Supports <code>.xlsx</code>, <code>.xls</code>, and <code>.csv</code>. Auto-maps columns, merges duplicates, and records customer responses.</p>
                </div>
                <button type="button" onclick="closeModal('excel-import-modal')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Close</button>
            </div>
            <div class="p-5 overflow-y-auto flex-1 space-y-4 text-xs">
                <!-- Quick 1-Click Google Sheet URL Sync -->
                <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                    <div class="font-semibold text-slate-900"><i class="fa-brands fa-google-drive mr-1.5"></i>1-Click Import Directly from Google Sheet</div>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text" id="gsheet-url-input" value="https://docs.google.com/spreadsheets/d/1A_Fk7XvovTq9oFvlnAXEHGLZ8_RrYCiWxAQxGv20UVs/edit?gid=1851807477#gid=1851807477" placeholder="Paste Google Sheet URL (with ?gid=...)" class="shadcn-input flex-1 text-xs">
                        <button type="button" id="btn-sync-gsheet" onclick="importFromGoogleSheetUrl()" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Sync Google Sheet</button>
                    </div>
                    <p class="text-[11px] text-slate-500">Automatically reads Date, NAME, NUMBER, WHATSAPP NUMBER, LOCATION, via, Inquiry details, followup, OCASSION DATE, Call 1-3 dates &amp; Callers, and Email — skipping blank template rows.</p>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-4 rounded-lg bg-slate-50 border border-slate-200">
                    <input type="file" id="excel-file-input" accept=".xlsx,.xls,.csv,.ods" class="text-xs flex-1">
                    <button type="button" id="btn-parse-sheet" onclick="parseExcelFile()" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                        Or Upload .XLSX / .CSV
                    </button>
                </div>

                <div id="import-status-msg" class="hidden p-3 rounded-lg bg-slate-100 border border-slate-200 text-slate-800"></div>

                <div id="import-mapping-wrap" class="hidden space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-lg bg-slate-50 border border-slate-200">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Default Source (when column blank)</label>
                            <select id="import-default-source" class="shadcn-input w-full text-xs">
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
                        <p class="font-semibold text-slate-900 mb-2">Column Mapping &amp; Preview (<span id="import-row-count">0</span> rows detected)</p>
                        <div id="import-mapping-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 mb-3"></div>
                        <div class="overflow-x-auto border border-slate-200 rounded-lg max-h-60">
                            <table class="w-full text-left text-[11px]" id="import-preview-table"></table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-between">
                <a href="index.php?controller=leads&action=template" class="text-xs text-slate-600 underline hover:text-slate-900">Download Sample XLSX Template</a>
                <button type="button" id="btn-confirm-import" onclick="confirmExcelImport()" disabled class="shadcn-btn shadcn-btn-primary">
                    Import Leads &amp; Responses
                </button>
            </div>
        </div>
    </div>

    <!-- ====================================================================== -->
    <!-- DRAWER: LEAD TIMELINE & AI SMART REPLY COPILOT                         -->
    <!-- ====================================================================== -->
    <div id="lead-copilot-drawer" class="fixed inset-0 z-50 hidden bg-slate-900/40 backdrop-blur-xs flex justify-end">
        <div class="bg-white border-l border-slate-200 w-full max-w-xl h-full flex flex-col shadow-2xl">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 id="drawer-lead-name" class="text-base font-semibold text-slate-900">Lead Details &amp; Responses</h3>
                    <p id="drawer-lead-meta" class="text-xs text-slate-500 mt-0.5">-</p>
                </div>
                <button type="button" onclick="closeModal('lead-copilot-drawer')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Close</button>
            </div>

            <div class="p-5 overflow-y-auto flex-1 space-y-5 text-xs">
                <!-- Enquiry Card -->
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5">
                    <div class="font-semibold text-slate-800">Original Enquiry</div>
                    <p id="drawer-lead-msg" class="text-slate-700 leading-relaxed">-</p>
                </div>

                <!-- AI Smart Reply Box -->
                <div class="shadcn-card mb-0">
                    <div class="shadcn-card-header">
                        <span class="font-semibold text-slate-900"><i class="fa-solid fa-wand-magic-sparkles mr-1.5"></i>AI Smart Reply &amp; Next Step</span>
                        <button type="button" id="btn-ai-reply" onclick="generateAiReply()" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                            Generate AI Reply
                        </button>
                    </div>
                    <div id="drawer-ai-body" class="shadcn-card-body text-xs text-slate-600">
                        Click <strong>Generate AI Reply</strong> to score this lead and draft a personalized Vile Parle Studio trial / WhatsApp message using their full response history.
                    </div>
                </div>

                <!-- Log Customer Response / Call Form -->
                <form onsubmit="event.preventDefault(); submitLeadResponse();" class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-3">
                    <div class="font-semibold text-slate-900">Log Response / Follow-up</div>
                    <div class="grid grid-cols-2 gap-2">
                        <select id="resp-channel" class="shadcn-input text-xs">
                            <?php foreach ($channels as $ck => $cv): ?>
                                <option value="<?php echo htmlspecialchars($ck); ?>"><?php echo htmlspecialchars($cv); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="resp-direction" class="shadcn-input text-xs">
                            <option value="inbound">Customer Replied</option>
                            <option value="outbound">We Contacted / Sent</option>
                            <option value="internal">Internal Studio Note</option>
                        </select>
                    </div>
                    <textarea id="resp-message" rows="2" required placeholder="Type what the bride said, quoted price, or trial feedback..." class="shadcn-input w-full text-xs"></textarea>
                    <div class="grid grid-cols-2 gap-2">
                        <select id="resp-status" class="shadcn-input text-xs">
                            <option value="">Keep Current Status</option>
                            <?php foreach ($statuses as $sk => $sv): ?>
                                <option value="<?php echo htmlspecialchars($sk); ?>"><?php echo htmlspecialchars($sv); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="date" id="resp-followup" class="shadcn-input text-xs" title="Next follow-up date">
                    </div>
                    <button type="submit" id="btn-save-response" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm w-full">Save Response &amp; Update Timeline</button>
                </form>

                <!-- Response Timeline -->
                <div>
                    <div class="font-semibold text-slate-900 mb-2">Response &amp; Activity History</div>
                    <div id="drawer-timeline" class="space-y-2"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const LEADS_AJAX = 'index.php?controller=leads&action=ajax';
        let parsedImportData = null;
        let activeLeadId = 0;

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
                statusEl.innerHTML = `Google Sheet Synced: <strong>${data.inserted}</strong> new lead(s), updated <strong>${data.updated}</strong> existing, saved <strong>${data.responses_added}</strong> response entries. Reloading...`;
                setTimeout(() => window.location.href = 'index.php?controller=leads&tab=pipeline', 900);
            } catch (err) {
                statusEl.textContent = err.message;
                btn.disabled = false;
                btn.textContent = 'Sync Google Sheet';
            }
        }

        function toggleSection(id) {
            document.getElementById(id)?.classList.toggle('hidden');
        }
        function openModal(id) {
            document.getElementById(id)?.classList.remove('hidden');
        }
        function closeModal(id) {
            document.getElementById(id)?.classList.add('hidden');
        }
        function escHtml(s) {
            const d = document.createElement('div');
            d.textContent = s == null ? '' : String(s);
            return d.innerHTML;
        }

        async function parseExcelFile() {
            const fileEl = document.getElementById('excel-file-input');
            const statusEl = document.getElementById('import-status-msg');
            const btn = document.getElementById('btn-parse-sheet');
            if (!fileEl.files || !fileEl.files[0]) {
                alert('Please select an .xlsx, .xls, or .csv file first.');
                return;
            }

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
                btn.textContent = 'Upload & Preview Columns';
            }
        }

        async function confirmExcelImport() {
            if (!parsedImportData) return;
            const btn = document.getElementById('btn-confirm-import');
            const statusEl = document.getElementById('import-status-msg');
            btn.disabled = true;
            btn.textContent = 'Importing...';

            const mapping = {};
            document.querySelectorAll('.import-col-select').forEach(sel => {
                mapping[sel.dataset.idx] = sel.value;
            });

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
                statusEl.innerHTML = `Imported <strong>${data.inserted}</strong> new lead(s), updated <strong>${data.updated}</strong> existing lead(s), saved <strong>${data.responses_added}</strong> response(s). Reloading...`;
                statusEl.classList.remove('hidden');
                setTimeout(() => window.location.href = 'index.php?controller=leads&tab=pipeline', 900);
            } catch (err) {
                statusEl.textContent = err.message;
                statusEl.classList.remove('hidden');
                btn.disabled = false;
                btn.textContent = 'Import Leads & Responses';
            }
        }

        async function askAiCopilot(question) {
            const out = document.getElementById('ai-copilot-output');
            const btn = document.getElementById('btn-ask-copilot');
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
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Scoring Leads...';
            try {
                const res = await fetch(`${LEADS_AJAX}&act=ai_score_batch`, { method: 'POST' });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Scoring failed');
                out.classList.remove('hidden');
                out.textContent = `Scored ${data.scored} active lead(s) with Gemini AI. Refreshing view...`;
                setTimeout(() => window.location.reload(), 800);
            } catch (err) {
                out.classList.remove('hidden');
                out.textContent = 'AI Scoring Error: ' + err.message;
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-gauge-high"></i> AI Score All Leads';
            }
        }

        async function openLeadCopilot(leadId) {
            activeLeadId = leadId;
            openModal('lead-copilot-drawer');
            document.getElementById('drawer-lead-name').textContent = 'Loading Lead...';
            document.getElementById('drawer-timeline').innerHTML = '<p class="text-slate-400">Loading history...</p>';
            document.getElementById('drawer-ai-body').innerHTML = 'Click <strong>Generate AI Reply</strong> to score this lead and draft a personalized WhatsApp message using their full response history.';

            try {
                const res = await fetch(`${LEADS_AJAX}&act=lead_detail&id=${leadId}`);
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Could not load lead');
                renderDrawerLead(data.lead, data.responses || []);
            } catch (err) {
                document.getElementById('drawer-lead-name').textContent = 'Error: ' + err.message;
            }
        }

        function renderDrawerLead(lead, responses) {
            document.getElementById('drawer-lead-name').textContent = lead.name || 'Lead #' + lead.id;
            document.getElementById('drawer-lead-meta').textContent =
                `${lead.phone || 'No Phone'} · ${lead.email || 'No Email'} · Status: ${lead.status}` +
                (lead.ai_score > 0 ? ` · AI Score: ${lead.ai_score}/100` : '');
            document.getElementById('drawer-lead-msg').textContent =
                (lead.subject ? `[${lead.subject}] ` : '') + (lead.message || 'No enquiry text recorded.') +
                (lead.event_date ? ` (Event Date: ${lead.event_date})` : '');

            const tl = document.getElementById('drawer-timeline');
            if (!responses.length) {
                tl.innerHTML = '<p class="text-slate-400 italic">No responses logged yet. Add a WhatsApp/Call response above or import from Excel.</p>';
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
            } catch (err) {
                alert('Error: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.textContent = 'Save Response & Update Timeline';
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
                            <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('ai-wa-msg-text').textContent); this.textContent='Copied!';" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Copy Message</button>
                        </div>
                    </div>`;
            } catch (err) {
                body.innerHTML = `<span class="text-slate-700">AI Error: ${escHtml(err.message)}</span>`;
            } finally {
                btn.disabled = false;
                btn.textContent = 'Generate AI Reply';
            }
        }
    </script>
</body>
</html>
