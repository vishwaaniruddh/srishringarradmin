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
        $tab = $tab ?? 'pipeline';
        $statusFilter = $statusFilter ?? 'all';
        $sourceFilter = $sourceFilter ?? 'all';
        $search = $search ?? '';

        function leadWaUrl(string $phone, string $name = '', string $subject = ''): string {
            $digits = preg_replace('/\D+/', '', $phone);
            if ($digits === '') return '';
            if (strlen($digits) === 10) $digits = '91' . $digits;
            $text = 'Hi ' . ($name !== '' ? $name : 'there') . '! Thank you for reaching out to Sri Shringarr Fashion Studio'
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

                    <!-- Header -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-5">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight">Leads Management &amp; Bridal Enquiries</h1>
                            <p class="text-xs text-slate-500 mt-1">Track website contact submissions, studio trial bookings, Instagram/Justdial/WedMeGood DMs, and checkout recoveries in one CRM pipeline.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="index.php?controller=leads&export=csv" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">
                                <i class="fa-solid fa-download"></i> Export CSV
                            </a>
                            <button type="button" onclick="document.getElementById('add-lead-panel').classList.toggle('hidden')" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">
                                <i class="fa-solid fa-plus"></i> Add Manual Lead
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

                    <!-- KPI Cards (Shadcn Slate Palette) -->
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
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Trials Scheduled</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo number_format((int)($kpis['trials'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Vile Parle Studio / Video Calls</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-calendar-check"></i></div>
                        </div>
                        <div class="shadcn-stat-card">
                            <div>
                                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Converted Orders</p>
                                <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo number_format((int)($kpis['converted'] ?? 0)); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5"><?php echo number_format((int)($kpis['abandoned_total'] ?? 0)); ?> checkout leads pending</p>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-check-double"></i></div>
                        </div>
                    </div>

                    <!-- Collapsible Add Lead Panel -->
                    <div id="add-lead-panel" class="shadcn-card hidden mb-6">
                        <div class="shadcn-card-header">
                            <h2 class="text-sm font-semibold text-slate-900">Add Lead (Instagram DM, WhatsApp, Justdial, WedMeGood, or Walk-in)</h2>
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
                                    <label class="block text-slate-600 font-medium mb-1">Email</label>
                                    <input type="email" name="email" placeholder="riya@example.com" class="shadcn-input w-full">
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
                                    <label class="block text-slate-600 font-medium mb-1">Budget / SKU</label>
                                    <div class="flex gap-2">
                                        <input type="text" name="budget" placeholder="e.g. ₹15,000" class="shadcn-input w-1/2">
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
                                <div class="md:col-span-3">
                                    <label class="block text-slate-600 font-medium mb-1">Requirements / Notes</label>
                                    <input type="text" name="message" placeholder="Red bridal lehenga + matching Kundan choker for Dec wedding" class="shadcn-input w-full">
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
                            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search name, phone, email, SKU or message..." class="shadcn-input flex-1 min-w-[220px] text-xs">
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
                                            <th class="px-4 py-3">Lead / Contact</th>
                                            <th class="px-4 py-3">Source &amp; Occasion</th>
                                            <th class="px-4 py-3">Enquiry &amp; SKU</th>
                                            <th class="px-4 py-3">Status &amp; Notes</th>
                                            <th class="px-4 py-3 text-right">Quick Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php if (empty($leads)): ?>
                                            <tr>
                                                <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                                    No leads in pipeline yet. Submissions from <strong>srishringarr.com/contact</strong> or promoted Checkout / Contact Inbox leads will appear here automatically.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($leads as $ld): ?>
                                                <?php $waHref = leadWaUrl((string)$ld['phone'], (string)$ld['name'], (string)$ld['subject']); ?>
                                                <tr class="hover:bg-slate-50 align-top">
                                                    <td class="px-4 py-3">
                                                        <div class="font-semibold text-slate-900">
                                                            <?php echo htmlspecialchars((string)$ld['name']); ?>
                                                            <?php if ($ld['priority'] === 'high'): ?>
                                                                <span class="shadcn-badge ml-1">Priority</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if (!empty($ld['phone'])): ?>
                                                            <div class="text-slate-700 mt-0.5"><i class="fa-solid fa-phone text-[10px] text-slate-400 mr-1"></i><?php echo htmlspecialchars((string)$ld['phone']); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($ld['email'])): ?>
                                                            <div class="text-slate-500 text-[11px]"><?php echo htmlspecialchars((string)$ld['email']); ?></div>
                                                        <?php endif; ?>
                                                        <div class="text-[10px] text-slate-400 mt-1"><?php echo htmlspecialchars(substr((string)$ld['created_at'], 0, 16)); ?></div>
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
                                                    </td>
                                                    <td class="px-4 py-3 max-w-xs">
                                                        <?php if (!empty($ld['product_sku'])): ?>
                                                            <div class="text-[11px] font-medium text-slate-800 mb-1">SKU: <?php echo htmlspecialchars((string)$ld['product_sku']); ?></div>
                                                        <?php endif; ?>
                                                        <p class="text-slate-600 leading-relaxed"><?php echo htmlspecialchars((string)($ld['message'] ?: '-')); ?></p>
                                                    </td>
                                                    <td class="px-4 py-3 min-w-[260px]">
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
                                                                <input type="text" name="notes" value="<?php echo htmlspecialchars((string)($ld['notes'] ?? '')); ?>" placeholder="Concierge follow-up note..." class="shadcn-input text-[11px] h-7 py-0 px-2 flex-1">
                                                                <button type="submit" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Save</button>
                                                            </div>
                                                        </form>
                                                    </td>
                                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                                        <div class="inline-flex items-center gap-1.5">
                                                            <?php if ($waHref !== ''): ?>
                                                                <a href="<?php echo htmlspecialchars($waHref); ?>" target="_blank" rel="noopener noreferrer" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm" title="WhatsApp Lead">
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
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <!-- TAB 2: WEBSITE CONTACT INBOX (contactus) -->
                    <?php elseif ($tab === 'contactus'): ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-medium text-slate-600">Recent clean customer messages from <code>contactus</code> (spam filtered out by default)</span>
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
                        </div>

                    <!-- TAB 3: ABANDONED CHECKOUT RECOVERY -->
                    <?php else: ?>
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-medium text-slate-600">Shoppers who entered phone/email at Checkout without completing payment</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-4 py-3">Shopper</th>
                                            <th class="px-4 py-3">Cart Value &amp; Coupon</th>
                                            <th class="px-4 py-3">Stage</th>
                                            <th class="px-4 py-3">Last Active</th>
                                            <th class="px-4 py-3 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php if (empty($abandonedLeads)): ?>
                                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No uncompleted checkout leads with contact details recorded yet.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($abandonedLeads as $ab): ?>
                                                <?php $waHref = leadWaUrl((string)($ab['customer_phone'] ?? ''), (string)($ab['customer_name'] ?? ''), 'your Sri Shringarr checkout'); ?>
                                                <tr class="hover:bg-slate-50">
                                                    <td class="px-4 py-3">
                                                        <div class="font-semibold text-slate-900"><?php echo htmlspecialchars((string)($ab['customer_name'] ?: 'Guest Shopper')); ?></div>
                                                        <div class="text-slate-600"><?php echo htmlspecialchars((string)($ab['customer_phone'] ?? '')); ?></div>
                                                        <div class="text-slate-400 text-[11px]"><?php echo htmlspecialchars((string)($ab['customer_email'] ?? '')); ?></div>
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        <div class="font-medium text-slate-900">₹<?php echo number_format((float)($ab['cart_total'] ?? 0)); ?> (<?php echo (int)($ab['cart_items_count'] ?? 0); ?> items)</div>
                                                        <?php if (!empty($ab['coupon_code'])): ?>
                                                            <div class="text-[11px] text-slate-500">Coupon: <?php echo htmlspecialchars((string)$ab['coupon_code']); ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="px-4 py-3"><span class="shadcn-badge"><?php echo htmlspecialchars((string)($ab['status'] ?? 'visited')); ?></span></td>
                                                    <td class="px-4 py-3 text-slate-500"><?php echo htmlspecialchars((string)($ab['updated_at'] ?? '')); ?></td>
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
                        </div>
                    <?php endif; ?>

                </div>
            </main>
        </div>
    </div>
</body>
</html>
