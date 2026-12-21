<!DOCTYPE html>
<html lang="en">
<head>
    <title>Chatbot &amp; Knowledge Base - Srishringarr</title>
    <?php include __DIR__ . '/partials/head.php'; ?>
    <?php include __DIR__ . '/partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php $tab = $tab ?? 'config'; $ss = $siteSettings ?? []; ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php $pageTitle = 'Chatbot & Knowledge Base'; include __DIR__ . '/partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container max-w-5xl">

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight">AI Chatbot &amp; Concierge Knowledge Base</h1>
                            <p class="text-xs text-slate-500 mt-1">Configure AI provider keys, showroom welcome prompts, and custom store FAQ answers.</p>
                        </div>
                        <div class="shadcn-tabs mb-0">
                            <a href="index.php?controller=chatbot&action=settings&tab=config" class="shadcn-tab <?php echo $tab === 'config' ? 'active' : ''; ?>">AI Keys</a>
                            <a href="index.php?controller=chatbot&action=settings&tab=concierge" class="shadcn-tab <?php echo $tab === 'concierge' ? 'active' : ''; ?>">Concierge &amp; Info</a>
                            <a href="index.php?controller=chatbot&action=settings&tab=qna" class="shadcn-tab <?php echo $tab === 'qna' ? 'active' : ''; ?>">Q&amp;A Knowledge Base</a>
                        </div>
                    </div>

                    <?php if (!empty($success)): ?>
                        <div class="shadcn-card border-slate-300 mb-4"><div class="shadcn-card-body py-3 text-xs flex items-center gap-2"><span class="status-dot status-dot-ok"></span><span>Settings saved successfully.</span></div></div>
                    <?php endif; ?>

                    <?php if ($tab === 'config'): ?>
                        <form action="index.php?controller=chatbot&action=saveSettings" method="POST" class="space-y-5">
                            <input type="hidden" name="form_mode" value="provider">
                            <div class="shadcn-card">
                                <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Active AI Provider</span></div>
                                <div class="shadcn-card-body grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <label class="p-3.5 rounded-md border border-slate-200 cursor-pointer hover:bg-slate-50">
                                        <div class="flex items-center justify-between font-semibold text-sm"><span>Google Gemini</span><input type="radio" name="provider" value="gemini" <?php echo $provider === 'gemini' ? 'checked' : ''; ?>></div>
                                        <div class="text-xs text-slate-500 mt-1">Gemini Flash / Pro reasoning</div>
                                    </label>
                                    <label class="p-3.5 rounded-md border border-slate-200 cursor-pointer hover:bg-slate-50">
                                        <div class="flex items-center justify-between font-semibold text-sm"><span>Groq (Llama 3.3 70B)</span><input type="radio" name="provider" value="groq" <?php echo $provider === 'groq' ? 'checked' : ''; ?>></div>
                                        <div class="text-xs text-slate-500 mt-1">Ultra-low latency inference</div>
                                    </label>
                                    <label class="p-3.5 rounded-md border border-slate-200 cursor-pointer hover:bg-slate-50">
                                        <div class="flex items-center justify-between font-semibold text-sm"><span>OpenRouter</span><input type="radio" name="provider" value="openrouter" <?php echo $provider === 'openrouter' ? 'checked' : ''; ?>></div>
                                        <div class="text-xs text-slate-500 mt-1">DeepSeek / multi-model routing</div>
                                    </label>
                                </div>
                            </div>

                            <div class="shadcn-card">
                                <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Provider API Keys</span></div>
                                <div class="shadcn-card-body space-y-3.5">
                                    <div><label class="shadcn-label">Gemini API Key</label><input type="password" name="gemini_key" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars($geminiKey); ?>"></div>
                                    <div><label class="shadcn-label">Groq API Key</label><input type="password" name="groq_key" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars($groqKey); ?>"></div>
                                    <div><label class="shadcn-label">OpenRouter API Key</label><input type="password" name="openrouter_key" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars($openrouterKey); ?>"></div>
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary">Save Provider Configuration</button>
                                </div>
                            </div>
                        </form>

                    <?php elseif ($tab === 'concierge'): ?>
                        <form action="index.php?controller=chatbot&action=saveSettings" method="POST" class="shadcn-card">
                            <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Concierge Identity, Welcome Message &amp; Contact Info (`site_settings`)</span></div>
                            <div class="shadcn-card-body space-y-3.5">
                                <input type="hidden" name="form_mode" value="concierge">
                                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-800">
                                    <input type="checkbox" name="chatbot_enabled" <?php echo ($ss['chatbot_enabled'] ?? '1') === '1' ? 'checked' : ''; ?>> Enable Chatbot Widget on Storefront
                                </label>
                                <div>
                                    <label class="shadcn-label">Welcome Greeting</label>
                                    <input type="text" name="chatbot_welcome_message" class="shadcn-input" value="<?php echo htmlspecialchars((string)($ss['chatbot_welcome_message'] ?? 'Namaste! Welcome to Sri Shringarr Fashion Studio. Ask me about renting or buying bridal lehengas & Kundan jewellery.')); ?>">
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                                    <div><label class="shadcn-label">Primary Phone / WhatsApp</label><input type="text" name="chatbot_phone_1" class="shadcn-input" value="<?php echo htmlspecialchars((string)($ss['chatbot_phone_1'] ?? '+91-7400413163')); ?>"></div>
                                    <div><label class="shadcn-label">Secondary Phone</label><input type="text" name="chatbot_phone_2" class="shadcn-input" value="<?php echo htmlspecialchars((string)($ss['chatbot_phone_2'] ?? '+91-9324243011')); ?>"></div>
                                    <div><label class="shadcn-label">Concierge Email</label><input type="email" name="chatbot_email" class="shadcn-input" value="<?php echo htmlspecialchars((string)($ss['chatbot_email'] ?? 'support@srishringarr.com')); ?>"></div>
                                    <div><label class="shadcn-label">Studio Timings</label><input type="text" name="chatbot_hours" class="shadcn-input" value="<?php echo htmlspecialchars((string)($ss['chatbot_hours'] ?? 'Tue-Sun 11:00 AM - 8:00 PM (Closed Monday)')); ?>"></div>
                                </div>
                                <div>
                                    <label class="shadcn-label">Showroom Address</label>
                                    <input type="text" name="chatbot_address" class="shadcn-input" value="<?php echo htmlspecialchars((string)($ss['chatbot_address'] ?? 'Shyamkamal Building B, Wing B-1, Flat 104, Agarwal Market, Vile Parle East, Mumbai - 400057')); ?>">
                                </div>
                                <div>
                                    <label class="shadcn-label">System Prompt Instructions</label>
                                    <textarea name="chatbot_system_prompt" rows="4" class="shadcn-textarea"><?php echo htmlspecialchars((string)($ss['chatbot_system_prompt'] ?? 'You are the polite, luxury bridal stylist assistant for Sri Shringarr Fashion Studio (Rent + Buy designer outfits and bridal jewellery in Vile Parle East, Mumbai).')); ?></textarea>
                                </div>
                                <button type="submit" class="shadcn-btn shadcn-btn-primary">Save Concierge Settings</button>
                            </div>
                        </form>

                    <?php elseif ($tab === 'qna'): ?>
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                            <div class="lg:col-span-4 shadcn-card">
                                <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Add Knowledge Q&amp;A</span></div>
                                <form action="index.php?controller=chatbot&action=saveSettings" method="POST" class="shadcn-card-body space-y-3">
                                    <input type="hidden" name="form_mode" value="qna_add">
                                    <div>
                                        <label class="shadcn-label">Category</label>
                                        <select name="category" class="shadcn-select">
                                            <option value="Rental Policy">Rental Policy</option>
                                            <option value="Shipping &amp; Delivery">Shipping &amp; Delivery</option>
                                            <option value="Fittings &amp; Alterations">Fittings &amp; Alterations</option>
                                            <option value="General">General</option>
                                        </select>
                                    </div>
                                    <div><label class="shadcn-label">Customer Question *</label><input type="text" name="question" required class="shadcn-input" placeholder="e.g. How many days is a rental valid?"></div>
                                    <div><label class="shadcn-label">Bot Answer *</label><textarea name="answer" required rows="3" class="shadcn-textarea" placeholder="Standard rental is 3 days with refundable deposit..."></textarea></div>
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary w-full">Add FAQ Entry</button>
                                </form>
                            </div>

                            <div class="lg:col-span-8 shadcn-card">
                                <div class="shadcn-card-header"><span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Stored Q&amp;A Entries (<?php echo count($qnas ?? []); ?>)</span></div>
                                <div class="overflow-x-auto">
                                    <table class="shadcn-table">
                                        <thead>
                                            <tr>
                                                <th style="width:6%;">#</th>
                                                <th style="width:18%;">Category</th>
                                                <th style="width:64%;">Question &amp; Answer</th>
                                                <th style="width:12%; text-align:right;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($qnas)): ?>
                                                <tr><td colspan="4" class="text-center text-slate-400 py-8">No Q&amp;A entries added yet.</td></tr>
                                            <?php else: foreach ($qnas as $idx => $q): ?>
                                                <tr>
                                                    <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                    <td><span class="shadcn-badge"><?php echo htmlspecialchars($q['category']); ?></span></td>
                                                    <td>
                                                        <div class="font-semibold text-slate-900"><?php echo htmlspecialchars($q['question']); ?></div>
                                                        <div class="text-xs text-slate-600 mt-0.5"><?php echo htmlspecialchars($q['answer']); ?></div>
                                                    </td>
                                                    <td style="text-align:right;">
                                                        <form action="index.php?controller=chatbot&action=saveSettings" method="POST" class="inline">
                                                            <input type="hidden" name="form_mode" value="qna_delete">
                                                            <input type="hidden" name="id" value="<?php echo (int)$q['id']; ?>">
                                                            <button type="submit" class="shadcn-btn shadcn-btn-sm">Delete</button>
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
