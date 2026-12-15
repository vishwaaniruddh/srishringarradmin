<!DOCTYPE html>
<html lang="en">
<head>
    <title>Email Center &amp; Templates - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php
    $tab = $tab ?? 'smtp';
    $activeTpl = $templates[$selectedTpl] ?? (reset($templates) ?: []);
    ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php $pageTitle = 'Email Center & Templates'; include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight">Email Center, SMTP &amp; Templates</h1>
                            <p class="text-xs text-slate-500 mt-1">Manage active SMTP server (`smtp_configs`), automated customer alerts, and editable transactional email templates.</p>
                        </div>
                        <div class="shadcn-tabs mb-0">
                            <a href="index.php?controller=email&tab=smtp" class="shadcn-tab <?php echo $tab === 'smtp' ? 'active' : ''; ?>">SMTP &amp; Alerts</a>
                            <a href="index.php?controller=email&tab=templates" class="shadcn-tab <?php echo $tab === 'templates' ? 'active' : ''; ?>">Email Templates</a>
                        </div>
                    </div>

                    <?php if (!empty($flashMsg)): ?>
                        <div class="shadcn-card border-slate-300 mb-4">
                            <div class="shadcn-card-body py-3 text-xs flex items-center gap-2 text-slate-800">
                                <span class="status-dot <?php echo $flashType === 'error' ? 'status-dot-warn' : 'status-dot-ok'; ?>"></span>
                                <span><?php echo htmlspecialchars($flashMsg); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($tab === 'smtp'): ?>
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                            <!-- Left 7 Cols: Active SMTP Profile Form -->
                            <div class="lg:col-span-7 shadcn-card">
                                <div class="shadcn-card-header">
                                    <div>
                                        <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-900">Active SMTP Profile (`smtp_configs`)</h2>
                                        <p class="text-xs text-slate-500">Used automatically by storefront order confirmations and admin status notifications.</p>
                                    </div>
                                    <span class="shadcn-badge">
                                        <span class="status-dot <?php echo !empty($activeSmtp['smtp_host']) ? 'status-dot-ok' : 'status-dot-warn'; ?>"></span>
                                        <?php echo !empty($activeSmtp['smtp_host']) ? 'Configured' : 'Not Set'; ?>
                                    </span>
                                </div>
                                <form method="POST" action="index.php?controller=email&action=save" class="shadcn-card-body space-y-4">
                                    <input type="hidden" name="form_action" value="save_smtp">
                                    <input type="hidden" name="smtp_id" value="<?php echo (int)($activeSmtp['id'] ?? 0); ?>">

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                        <div>
                                            <label class="shadcn-label">Profile Name</label>
                                            <input type="text" name="config_name" class="shadcn-input" value="<?php echo htmlspecialchars((string)($activeSmtp['config_name'] ?? 'Primary Store SMTP')); ?>">
                                        </div>
                                        <div>
                                            <label class="shadcn-label">SMTP Host</label>
                                            <input type="text" name="smtp_host" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)($activeSmtp['smtp_host'] ?? 'smtp.gmail.com')); ?>" required>
                                        </div>
                                        <div>
                                            <label class="shadcn-label">SMTP Port (587 TLS / 465 SSL)</label>
                                            <input type="number" name="smtp_port" class="shadcn-input font-mono text-xs" value="<?php echo (int)($activeSmtp['smtp_port'] ?? 587); ?>" required>
                                        </div>
                                        <div>
                                            <label class="shadcn-label">SMTP Username</label>
                                            <input type="text" name="smtp_user" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)($activeSmtp['smtp_user'] ?? '')); ?>" required>
                                        </div>
                                        <div>
                                            <label class="shadcn-label">SMTP Password / App Password</label>
                                            <input type="password" name="smtp_pass" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)($activeSmtp['smtp_pass'] ?? '')); ?>">
                                        </div>
                                        <div>
                                            <label class="shadcn-label">From Email</label>
                                            <input type="email" name="from_email" class="shadcn-input" value="<?php echo htmlspecialchars((string)($activeSmtp['from_email'] ?? 'orders@srishringarr.com')); ?>">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="shadcn-label">From Display Name</label>
                                        <input type="text" name="from_name" class="shadcn-input" value="<?php echo htmlspecialchars((string)($activeSmtp['from_name'] ?? 'Sri Shringarr Fashion Studio')); ?>">
                                    </div>
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary">Save &amp; Activate SMTP</button>
                                </form>
                            </div>

                            <!-- Right 5 Cols: Notification Toggles & Test Sender -->
                            <div class="lg:col-span-5 space-y-5">
                                <div class="shadcn-card">
                                    <div class="shadcn-card-header">
                                        <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-900">Automated Email Alerts &amp; BCC</h2>
                                    </div>
                                    <form method="POST" action="index.php?controller=email&action=save" class="shadcn-card-body space-y-3">
                                        <input type="hidden" name="form_action" value="save_prefs">
                                        <label class="flex items-center justify-between p-3 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                            <span class="text-xs font-medium text-slate-800">Send Order Confirmation &amp; Status Emails</span>
                                            <input type="checkbox" name="enable_order_emails" <?php echo ($settings['enable_order_emails'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                        </label>
                                        <label class="flex items-center justify-between p-3 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                            <span class="text-xs font-medium text-slate-800">Send Welcome Emails on Registration</span>
                                            <input type="checkbox" name="enable_welcome_emails" <?php echo ($settings['enable_welcome_emails'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                        </label>
                                        <div>
                                            <label class="shadcn-label">Admin BCC Copy Emails (comma-separated)</label>
                                            <input type="text" name="settings[admin_cc_emails]" class="shadcn-input" value="<?php echo htmlspecialchars((string)($settings['admin_cc_emails'] ?? 'rajanipodar@gmail.com')); ?>">
                                        </div>
                                        <button type="submit" class="shadcn-btn shadcn-btn-primary">Save Alert Preferences</button>
                                    </form>
                                </div>

                                <div class="shadcn-card">
                                    <div class="shadcn-card-header">
                                        <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-900">Send Test Email</h2>
                                    </div>
                                    <form method="POST" action="index.php?controller=email&action=save" class="shadcn-card-body flex items-end gap-2">
                                        <input type="hidden" name="form_action" value="test_email">
                                        <div class="flex-1">
                                            <label class="shadcn-label">Recipient Email</label>
                                            <input type="email" name="test_to" required class="shadcn-input" placeholder="you@example.com">
                                        </div>
                                        <button type="submit" class="shadcn-btn shadcn-btn-primary">Send Test</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                    <?php else: ?>
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                            <!-- Template Switcher List -->
                            <div class="lg:col-span-4 shadcn-card">
                                <div class="shadcn-card-header">
                                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-900">Email Templates</h2>
                                </div>
                                <div class="p-3 space-y-1.5">
                                    <?php foreach ($templates as $tk => $tv): ?>
                                        <a href="index.php?controller=email&tab=templates&tpl=<?php echo urlencode($tk); ?>"
                                           class="block p-3 rounded-md border text-xs <?php echo $tk === $selectedTpl ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-800 border-slate-200 hover:bg-slate-50'; ?>">
                                            <div class="flex items-center justify-between gap-2 font-semibold">
                                                <span><?php echo htmlspecialchars($tv['name']); ?></span>
                                                <span class="text-[10px] opacity-75"><?php echo !empty($tv['is_enabled']) ? 'ON' : 'OFF'; ?></span>
                                            </div>
                                            <div class="text-[11px] opacity-75 mt-0.5"><?php echo htmlspecialchars($tv['description']); ?></div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Template Editor & Live Preview -->
                            <div class="lg:col-span-8 space-y-5">
                                <?php if (!empty($activeTpl)): ?>
                                    <div class="shadcn-card">
                                        <div class="shadcn-card-header">
                                            <div>
                                                <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-900">Editing: <?php echo htmlspecialchars($activeTpl['name']); ?></h2>
                                                <p class="text-[11px] text-slate-500">Available variables: <code>{ORDER_NUMBER}</code>, <code>{CUSTOMER_NAME}</code>, <code>{TRACKING_ID}</code>, <code>{STATUS}</code></p>
                                            </div>
                                        </div>
                                        <form method="POST" action="index.php?controller=email&action=save" class="shadcn-card-body space-y-3.5">
                                            <input type="hidden" name="form_action" value="save_template">
                                            <input type="hidden" name="template_key" value="<?php echo htmlspecialchars($selectedTpl); ?>">

                                            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-800">
                                                <input type="checkbox" name="is_enabled" <?php echo !empty($activeTpl['is_enabled']) ? 'checked' : ''; ?>>
                                                <span>Enable this email notification</span>
                                            </label>
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                <div>
                                                    <label class="shadcn-label">Email Subject</label>
                                                    <input type="text" name="subject" class="shadcn-input" value="<?php echo htmlspecialchars((string)$activeTpl['subject']); ?>">
                                                </div>
                                                <div>
                                                    <label class="shadcn-label">Header Badge Text</label>
                                                    <input type="text" name="badge_text" class="shadcn-input" value="<?php echo htmlspecialchars((string)$activeTpl['badge_text']); ?>">
                                                </div>
                                            </div>
                                            <div>
                                                <label class="shadcn-label">Headline</label>
                                                <input type="text" name="headline" class="shadcn-input" value="<?php echo htmlspecialchars((string)$activeTpl['headline']); ?>">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">Message Body HTML</label>
                                                <textarea name="subheading" rows="3" class="shadcn-textarea"><?php echo htmlspecialchars((string)$activeTpl['subheading']); ?></textarea>
                                            </div>
                                            <div>
                                                <label class="shadcn-label">Footer Note</label>
                                                <textarea name="footer_note" rows="2" class="shadcn-textarea"><?php echo htmlspecialchars((string)$activeTpl['footer_note']); ?></textarea>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <button type="submit" class="shadcn-btn shadcn-btn-primary">Save Template</button>
                                                <button type="submit" name="reset_default" value="1" class="shadcn-btn" onclick="return confirm('Reset template to default?');">Reset Default</button>
                                            </div>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </main>
        </div>
    </div>
</body>
</html>
