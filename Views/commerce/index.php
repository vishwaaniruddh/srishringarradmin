<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($pageTitle); ?> - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php $tab = $tab ?? 'shipping'; ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight"><?php echo htmlspecialchars($pageTitle); ?></h1>
                            <p class="text-xs text-slate-500 mt-1">Manage Sri Shringarr checkout shipping slabs, Razorpay live/test keys, offer popups, and WhatsApp storefront messaging.</p>
                        </div>
                    </div>

                    <div class="shadcn-tabs">
                        <a href="index.php?controller=commerce&action=shipping" class="shadcn-tab <?php echo $tab === 'shipping' ? 'active' : ''; ?>">Shipping Rules</a>
                        <a href="index.php?controller=commerce&action=payment" class="shadcn-tab <?php echo $tab === 'payment' ? 'active' : ''; ?>">Payment Gateway (Razorpay)</a>
                        <a href="index.php?controller=commerce&action=offers" class="shadcn-tab <?php echo $tab === 'offers' ? 'active' : ''; ?>">Offer Popups</a>
                        <a href="index.php?controller=commerce&action=storefront" class="shadcn-tab <?php echo $tab === 'storefront' ? 'active' : ''; ?>">WhatsApp &amp; Store Info</a>
                    </div>

                    <?php if (!empty($flash)): ?>
                        <div class="shadcn-card border-slate-300 mb-4">
                            <div class="shadcn-card-body py-3 text-xs flex items-center gap-2">
                                <span class="status-dot status-dot-ok"></span>
                                <span><?php echo htmlspecialchars($flash); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($tab === 'shipping'): ?>
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                            <div class="lg:col-span-4 shadcn-card">
                                <div class="shadcn-card-header">
                                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-900"><?php echo !empty($editRule) ? 'Edit Shipping Slab #' . (int)$editRule['id'] : 'Add Shipping Slab'; ?></h2>
                                </div>
                                <form method="POST" action="index.php?controller=commerce&action=shipping" class="shadcn-card-body space-y-3">
                                    <input type="hidden" name="act" value="save_rule">
                                    <input type="hidden" name="id" value="<?php echo (int)($editRule['id'] ?? 0); ?>">
                                    <div>
                                        <label class="shadcn-label">Min Cart Amount (&#8377;)</label>
                                        <input type="number" step="0.01" name="min_amount" class="shadcn-input" value="<?php echo htmlspecialchars((string)($editRule['min_amount'] ?? '0')); ?>" required>
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Max Cart Amount (&#8377;) — leave blank for Unlimited</label>
                                        <input type="number" step="0.01" name="max_amount" class="shadcn-input" value="<?php echo htmlspecialchars((string)($editRule['max_amount'] ?? '')); ?>" placeholder="Unlimited">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Shipping Charge (&#8377;)</label>
                                        <input type="number" step="0.01" name="charge" class="shadcn-input" value="<?php echo htmlspecialchars((string)($editRule['charge'] ?? '0')); ?>" required>
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Status</label>
                                        <select name="status" class="shadcn-select">
                                            <option value="active" <?php echo ($editRule['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="inactive" <?php echo ($editRule['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="flex gap-2">
                                        <button type="submit" class="shadcn-btn shadcn-btn-primary flex-1">Save &amp; Sync API</button>
                                        <?php if (!empty($editRule)): ?>
                                            <a href="index.php?controller=commerce&action=shipping" class="shadcn-btn">Cancel</a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>

                            <div class="lg:col-span-8 shadcn-card">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Cart Amount Shipping Slabs (Synced to `API/shipping-config.json`)</span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="shadcn-table">
                                        <thead>
                                            <tr>
                                                <th style="width:7%;">#</th>
                                                <th style="width:24%;">Min Amount</th>
                                                <th style="width:24%;">Max Amount</th>
                                                <th style="width:16%;">Charge</th>
                                                <th style="width:13%;">Status</th>
                                                <th style="width:16%; text-align:right;">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($rules as $idx => $r): ?>
                                                <tr>
                                                    <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                    <td class="font-mono">&#8377;<?php echo number_format((float)$r['min_amount']); ?></td>
                                                    <td class="font-mono"><?php echo $r['max_amount'] !== null ? '&#8377;' . number_format((float)$r['max_amount']) : 'Unlimited'; ?></td>
                                                    <td class="font-mono font-semibold">&#8377;<?php echo number_format((float)$r['charge']); ?></td>
                                                    <td>
                                                        <span class="shadcn-badge">
                                                            <span class="status-dot <?php echo $r['status'] === 'active' ? 'status-dot-ok' : 'status-dot-muted'; ?>"></span>
                                                            <?php echo htmlspecialchars(ucfirst($r['status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td style="text-align:right;">
                                                        <div class="inline-flex gap-1">
                                                            <a href="index.php?controller=commerce&action=shipping&edit=<?php echo (int)$r['id']; ?>" class="shadcn-btn shadcn-btn-sm">Edit</a>
                                                            <form method="POST" action="index.php?controller=commerce&action=shipping" class="inline" onsubmit="return confirm('Delete this shipping rule?');">
                                                                <input type="hidden" name="act" value="delete_rule">
                                                                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                                                <button type="submit" class="shadcn-btn shadcn-btn-sm">Delete</button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    <?php elseif ($tab === 'payment'): ?>
                        <div class="shadcn-card max-w-3xl">
                            <div class="shadcn-card-header">
                                <div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-900">Razorpay Gateway Mode &amp; API Credentials</h2>
                                    <p class="text-xs text-slate-500">Directly read by `API/config.php` (`RAZORPAY_KEY_ID` &amp; `RAZORPAY_KEY_SECRET`).</p>
                                </div>
                                <span class="shadcn-badge">
                                    <span class="status-dot <?php echo ($settings['razorpay_mode'] ?? 'test') === 'live' ? 'status-dot-ok' : 'status-dot-warn'; ?>"></span>
                                    Mode: <?php echo strtoupper((string)($settings['razorpay_mode'] ?? 'test')); ?>
                                </span>
                            </div>
                            <form method="POST" action="index.php?controller=commerce&action=payment" class="shadcn-card-body space-y-4">
                                <div>
                                    <label class="shadcn-label">Active Environment Mode</label>
                                    <select name="razorpay_mode" class="shadcn-select w-64">
                                        <option value="test" <?php echo ($settings['razorpay_mode'] ?? 'test') === 'test' ? 'selected' : ''; ?>>Test / Sandbox Mode</option>
                                        <option value="live" <?php echo ($settings['razorpay_mode'] ?? '') === 'live' ? 'selected' : ''; ?>>Live Production Mode</option>
                                    </select>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                                    <div>
                                        <label class="shadcn-label">Live Key ID</label>
                                        <input type="text" name="razorpay_live_key_id" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)($settings['razorpay_live_key_id'] ?? 'rzp_live_DW1px0XkHJ4tAv')); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Live Key Secret</label>
                                        <input type="password" name="razorpay_live_key_secret" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)($settings['razorpay_live_key_secret'] ?? '')); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Test Key ID</label>
                                        <input type="text" name="razorpay_test_key_id" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)($settings['razorpay_test_key_id'] ?? 'rzp_test_4gwWqpQ2mlWxfH')); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Test Key Secret</label>
                                        <input type="password" name="razorpay_test_key_secret" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)($settings['razorpay_test_key_secret'] ?? '')); ?>">
                                    </div>
                                </div>
                                <button type="submit" class="shadcn-btn shadcn-btn-primary">Save Payment Gateway Settings</button>
                            </form>
                        </div>

                    <?php elseif ($tab === 'offers'): ?>
                        <div class="flex justify-end mb-4">
                            <a href="index.php?controller=commerce&action=offers&new=1" class="shadcn-btn shadcn-btn-primary">+ Create Offer Popup</a>
                        </div>

                        <?php if (!empty($openEditor)): $eo = $editOffer ?? []; ?>
                            <div class="shadcn-card mb-5">
                                <div class="shadcn-card-header">
                                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-900"><?php echo !empty($eo['id']) ? 'Edit Offer Popup #' . (int)$eo['id'] : 'Create Offer Popup'; ?></span>
                                    <a href="index.php?controller=commerce&action=offers" class="shadcn-btn shadcn-btn-sm">Close</a>
                                </div>
                                <form method="POST" action="index.php?controller=commerce&action=offers" class="shadcn-card-body grid grid-cols-1 lg:grid-cols-12 gap-5">
                                    <input type="hidden" name="act" value="save_offer">
                                    <input type="hidden" name="id" value="<?php echo (int)($eo['id'] ?? 0); ?>">
                                    <div class="lg:col-span-7 space-y-3">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="shadcn-label">Internal Campaign Title</label>
                                                <input type="text" name="title" class="shadcn-input" value="<?php echo htmlspecialchars((string)($eo['title'] ?? '')); ?>" placeholder="e.g. Bridal Season Flat 10% Off">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">Layout Style</label>
                                                <select name="layout_type" class="shadcn-select">
                                                    <?php foreach (['top_banner' => 'Top Banner', 'split_left' => 'Split Left', 'split_right' => 'Split Right', 'hero_overlay' => 'Hero Overlay', 'text_card' => 'Minimal Text Card'] as $lk => $ll): ?>
                                                        <option value="<?php echo $lk; ?>" <?php echo ($eo['layout_type'] ?? '') === $lk ? 'selected' : ''; ?>><?php echo $ll; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="shadcn-label">Badge Text</label>
                                                <input type="text" name="badge_text" id="ofBadge" class="shadcn-input" value="<?php echo htmlspecialchars((string)($eo['badge_text'] ?? 'LIMITED BRIDAL OFFER')); ?>">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">Coupon Code</label>
                                                <input type="text" name="coupon_code" id="ofCoupon" class="shadcn-input font-mono uppercase" value="<?php echo htmlspecialchars((string)($eo['coupon_code'] ?? 'BRIDE10')); ?>">
                                            </div>
                                        </div>
                                        <div>
                                            <label class="shadcn-label">Headline</label>
                                            <input type="text" name="heading" id="ofHeading" class="shadcn-input" value="<?php echo htmlspecialchars((string)($eo['heading'] ?? 'Enjoy 10% Off Bridal Rentals')); ?>">
                                        </div>
                                        <div>
                                            <label class="shadcn-label">Subheading / Offer Copy</label>
                                            <textarea name="body_text" id="ofBody" rows="2" class="shadcn-textarea"><?php echo htmlspecialchars((string)($eo['body_text'] ?? 'Book your wedding lehenga or Kundan jewellery set this week and save instantly.')); ?></textarea>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="shadcn-label">CTA Button Label</label>
                                                <input type="text" name="cta_label" id="ofCta" class="shadcn-input" value="<?php echo htmlspecialchars((string)($eo['cta_label'] ?? 'Explore Bridal')); ?>">
                                            </div>
                                            <div>
                                                <label class="shadcn-label">CTA URL Path</label>
                                                <input type="text" name="cta_url" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars((string)($eo['cta_url'] ?? '/bridal')); ?>">
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-4 pt-1 text-xs">
                                            <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" <?php echo !empty($eo['is_active']) ? 'checked' : ''; ?>> Active on Storefront</label>
                                            <label class="flex items-center gap-1.5"><input type="checkbox" name="auto_apply_coupon" <?php echo !isset($eo['auto_apply_coupon']) || !empty($eo['auto_apply_coupon']) ? 'checked' : ''; ?>> Auto-Apply Coupon</label>
                                            <label class="flex items-center gap-1.5"><input type="checkbox" name="allow_dont_show_again" <?php echo !isset($eo['allow_dont_show_again']) || !empty($eo['allow_dont_show_again']) ? 'checked' : ''; ?>> Show Dismiss Option</label>
                                        </div>
                                        <button type="submit" class="shadcn-btn shadcn-btn-primary">Save Offer Popup</button>
                                    </div>

                                    <!-- Live Popup Preview -->
                                    <div class="lg:col-span-5 flex items-center justify-center p-5 rounded-lg border border-slate-200 bg-slate-100">
                                        <div class="w-full max-w-sm bg-white border border-slate-200 rounded-lg p-6 text-center shadow-sm space-y-3">
                                            <span class="shadcn-badge" id="prevBadge"><?php echo htmlspecialchars((string)($eo['badge_text'] ?? 'LIMITED BRIDAL OFFER')); ?></span>
                                            <h3 class="text-lg font-semibold text-slate-900" id="prevHeading"><?php echo htmlspecialchars((string)($eo['heading'] ?? 'Enjoy 10% Off Bridal Rentals')); ?></h3>
                                            <p class="text-xs text-slate-600" id="prevBody"><?php echo htmlspecialchars((string)($eo['body_text'] ?? 'Book your wedding lehenga or Kundan jewellery set this week and save instantly.')); ?></p>
                                            <div class="py-1.5 px-3 rounded border border-dashed border-slate-400 bg-slate-50 font-mono text-xs font-semibold inline-block" id="prevCoupon"><?php echo htmlspecialchars((string)($eo['coupon_code'] ?? 'BRIDE10')); ?></div>
                                            <div>
                                                <span class="shadcn-btn shadcn-btn-primary w-full" id="prevCta"><?php echo htmlspecialchars((string)($eo['cta_label'] ?? 'Explore Bridal')); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                                <script>
                                ['ofBadge','ofHeading','ofBody','ofCoupon','ofCta'].forEach((id, i) => {
                                    const targets = ['prevBadge','prevHeading','prevBody','prevCoupon','prevCta'];
                                    const el = document.getElementById(id);
                                    if (el) el.addEventListener('input', () => { document.getElementById(targets[i]).textContent = el.value; });
                                });
                                </script>
                            </div>
                        <?php endif; ?>

                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Configured Offer Popups</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="shadcn-table">
                                    <thead>
                                        <tr>
                                            <th style="width:6%;">#</th>
                                            <th style="width:32%;">Campaign &amp; Headline</th>
                                            <th style="width:16%;">Layout</th>
                                            <th style="width:14%;">Coupon</th>
                                            <th style="width:14%;">Status</th>
                                            <th style="width:18%; text-align:right;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($offers)): ?>
                                            <tr><td colspan="6" class="text-center text-slate-400 py-8">No offer popups created yet. Click <strong>+ Create Offer Popup</strong> above.</td></tr>
                                        <?php else: foreach ($offers as $idx => $of): ?>
                                            <tr>
                                                <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                <td>
                                                    <div class="font-semibold text-slate-900"><?php echo htmlspecialchars($of['title']); ?></div>
                                                    <div class="text-xs text-slate-500"><?php echo htmlspecialchars($of['heading']); ?></div>
                                                </td>
                                                <td class="text-xs text-slate-600"><?php echo htmlspecialchars($of['layout_type']); ?></td>
                                                <td class="font-mono text-xs"><?php echo htmlspecialchars($of['coupon_code'] ?: '-'); ?></td>
                                                <td>
                                                    <form method="POST" action="index.php?controller=commerce&action=offers" class="inline">
                                                        <input type="hidden" name="act" value="toggle_offer">
                                                        <input type="hidden" name="id" value="<?php echo (int)$of['id']; ?>">
                                                        <input type="hidden" name="is_active" value="<?php echo !empty($of['is_active']) ? 0 : 1; ?>">
                                                        <button type="submit" class="shadcn-badge cursor-pointer">
                                                            <span class="status-dot <?php echo !empty($of['is_active']) ? 'status-dot-ok' : 'status-dot-muted'; ?>"></span>
                                                            <?php echo !empty($of['is_active']) ? 'Active' : 'Paused'; ?>
                                                        </button>
                                                    </form>
                                                </td>
                                                <td style="text-align:right;">
                                                    <div class="inline-flex gap-1">
                                                        <a href="index.php?controller=commerce&action=offers&edit=<?php echo (int)$of['id']; ?>" class="shadcn-btn shadcn-btn-sm">Edit</a>
                                                        <form method="POST" action="index.php?controller=commerce&action=offers" class="inline" onsubmit="return confirm('Delete popup?');">
                                                            <input type="hidden" name="act" value="delete_offer">
                                                            <input type="hidden" name="id" value="<?php echo (int)$of['id']; ?>">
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

                    <?php elseif ($tab === 'storefront'): ?>
                        <div class="shadcn-card max-w-3xl">
                            <div class="shadcn-card-header">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Storefront Theme, WhatsApp Inquiries &amp; Showroom Info (`site_settings`)</span>
                            </div>
                            <form method="POST" action="index.php?controller=commerce&action=storefront" class="shadcn-card-body space-y-4">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="shadcn-label">Default Storefront Theme</label>
                                        <select name="theme_mode" class="shadcn-select">
                                            <option value="dark" <?php echo ($settings['theme_mode'] ?? 'dark') === 'dark' ? 'selected' : ''; ?>>Dark Luxury (Default)</option>
                                            <option value="light" <?php echo ($settings['theme_mode'] ?? '') === 'light' ? 'selected' : ''; ?>>Light Ivory</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="shadcn-label">WhatsApp Concierge Number (with 91 country code)</label>
                                        <input type="text" name="whatsapp_number" class="shadcn-input font-mono" value="<?php echo htmlspecialchars((string)($settings['whatsapp_number'] ?? '917400413163')); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">WhatsApp CTA Button Label</label>
                                        <input type="text" name="whatsapp_btn_label" class="shadcn-input" value="<?php echo htmlspecialchars((string)($settings['whatsapp_btn_label'] ?? 'Inquire on WhatsApp')); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Showroom Support Phone</label>
                                        <input type="text" name="store_phone" class="shadcn-input" value="<?php echo htmlspecialchars((string)($settings['store_phone'] ?? '+91-7400413163')); ?>">
                                    </div>
                                </div>
                                <div>
                                    <label class="shadcn-label">WhatsApp Product Inquiry Template (placeholders: <code>{product_name}</code>, <code>{sku}</code>, <code>{price}</code>, <code>{product_url}</code>)</label>
                                    <textarea name="whatsapp_product_message" rows="2" class="shadcn-textarea"><?php echo htmlspecialchars((string)($settings['whatsapp_product_message'] ?? 'Hello Sri Shringarr Fashion Studio, I am interested in "{product_name}" (SKU: {sku}, Price: {price}). Link: {product_url}')); ?></textarea>
                                </div>
                                <div>
                                    <label class="shadcn-label">WhatsApp Floating Chat Greeting</label>
                                    <input type="text" name="whatsapp_floating_message" class="shadcn-input" value="<?php echo htmlspecialchars((string)($settings['whatsapp_floating_message'] ?? 'Hi Sri Shringarr Studio! I would like to inquire about bridal outfits and jewellery.')); ?>">
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="shadcn-label">Store Contact Email</label>
                                        <input type="email" name="store_email" class="shadcn-input" value="<?php echo htmlspecialchars((string)($settings['store_email'] ?? 'rajanipodar@gmail.com')); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Showroom Opening Hours</label>
                                        <input type="text" name="store_hours" class="shadcn-input" value="<?php echo htmlspecialchars((string)($settings['store_hours'] ?? 'Tue-Sun 11:00 AM - 8:00 PM (Closed Monday)')); ?>">
                                    </div>
                                </div>
                                <div>
                                    <label class="shadcn-label">Showroom Full Address</label>
                                    <input type="text" name="store_address" class="shadcn-input" value="<?php echo htmlspecialchars((string)($settings['store_address'] ?? 'Shyamkamal Building B, Wing B-1, Flat 104, Agarwal Market, Vile Parle East, Mumbai - 400057')); ?>">
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                                    <div>
                                        <label class="shadcn-label">Meta (Facebook/Instagram) Pixel ID</label>
                                        <input type="text" name="meta_pixel_id" class="shadcn-input font-mono text-xs" placeholder="e.g. 123456789012345" value="<?php echo htmlspecialchars((string)($settings['meta_pixel_id'] ?? '')); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Google Ads Conversion ID (optional)</label>
                                        <input type="text" name="google_ads_id" class="shadcn-input font-mono text-xs" placeholder="e.g. AW-123456789" value="<?php echo htmlspecialchars((string)($settings['google_ads_id'] ?? '')); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Google Place ID (for Live Reviews)</label>
                                        <input type="text" name="google_place_id" autocomplete="off" spellcheck="false" class="shadcn-input font-mono text-xs" placeholder="e.g. ChIJ..." value="<?php echo htmlspecialchars((string)($settings['google_place_id'] ?? '')); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Google Places API Key</label>
                                        <input type="text" name="google_places_api_key" autocomplete="off" spellcheck="false" style="-webkit-text-security: disc;" class="shadcn-input font-mono text-xs" placeholder="AIza..." value="<?php echo htmlspecialchars((string)($settings['google_places_api_key'] ?? '')); ?>">
                                    </div>
                                </div>
                                <button type="submit" class="shadcn-btn shadcn-btn-primary">Save Storefront Settings</button>
                            </form>
                        </div>
                    <?php endif; ?>

                </div>
            </main>
        </div>
    </div>
</body>
</html>
