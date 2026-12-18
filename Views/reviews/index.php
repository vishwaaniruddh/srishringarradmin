<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($pageTitle); ?> - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php
        $statusFilter = $statusFilter ?? 'all';
        $ratingFilter = (int)($ratingFilter ?? 0);
        $search = (string)($search ?? '');
        $counts = $counts ?? ['all' => 0, 'pending' => 0, 'approved' => 0, 'hidden' => 0, 'with_photos' => 0];
        $settings = $settings ?? [];
        $openEditor = !empty($openEditor);
        $editReview = $editReview ?? null;

        $displayRating = trim((string)($settings['google_rating_override'] ?? ''));
        if ($displayRating === '') $displayRating = trim((string)($settings['google_place_rating'] ?? '4.7'));
        $displayTotal = trim((string)($settings['google_total_reviews_override'] ?? ''));
        if ($displayTotal === '') $displayTotal = trim((string)($settings['google_place_total_ratings'] ?? '326'));
        $displayUrl = trim((string)($settings['google_reviews_url'] ?? ''));
        if ($displayUrl === '') $displayUrl = trim((string)($settings['google_place_url'] ?? ''));
    ?>
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <!-- Page Header -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5">
                        <div>
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight">Client Reviews &amp; Photo Moderation</h1>
                            <p class="text-xs text-slate-500 mt-1">Only <strong>Approved</strong> reviews appear on <code>/client-diary</code>. Sync from Google Places, import Google Takeout JSON, and attach bride photos.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="index.php?controller=reviews&action=syncGoogle" class="shadcn-btn shadcn-btn-outline">
                                <i class="fa-solid fa-rotate mr-1.5 text-slate-600"></i>Sync Google Places
                            </a>
                            <button type="button" onclick="document.getElementById('takeoutBox').classList.toggle('hidden')" class="shadcn-btn shadcn-btn-outline">
                                <i class="fa-solid fa-file-import mr-1.5 text-slate-600"></i>Import JSON
                            </button>
                            <button type="button" onclick="document.getElementById('settingsBox').classList.toggle('hidden')" class="shadcn-btn shadcn-btn-outline">
                                <i class="fa-solid fa-sliders mr-1.5 text-slate-600"></i>API &amp; Summary
                            </button>
                            <a href="index.php?controller=reviews&new=1&status=<?php echo urlencode($statusFilter); ?>" class="shadcn-btn shadcn-btn-primary">
                                <i class="fa-solid fa-plus mr-1.5"></i>Add Review + Photos
                            </a>
                        </div>
                    </div>

                    <?php if (!empty($flash)): ?>
                        <div class="shadcn-card border-slate-300 mb-5">
                            <div class="shadcn-card-body py-3 text-xs flex items-center gap-2.5 text-slate-800">
                                <span class="status-dot <?php echo ($flash['type'] ?? 'ok') === 'error' ? 'status-dot-err' : 'status-dot-ok'; ?>"></span>
                                <span><?php echo htmlspecialchars((string)($flash['msg'] ?? '')); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Unified Neutral KPI Row (Shadcn Standard) -->
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
                        <div class="shadcn-card">
                            <div class="shadcn-card-body flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Pending Review</p>
                                    <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo (int)$counts['pending']; ?></p>
                                </div>
                                <div class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-600">
                                    <i class="fa-regular fa-clock"></i>
                                </div>
                            </div>
                        </div>
                        <div class="shadcn-card">
                            <div class="shadcn-card-body flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Approved &amp; Live</p>
                                    <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo (int)$counts['approved']; ?></p>
                                </div>
                                <div class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-600">
                                    <i class="fa-solid fa-check"></i>
                                </div>
                            </div>
                        </div>
                        <div class="shadcn-card">
                            <div class="shadcn-card-body flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">With Client Photos</p>
                                    <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo (int)$counts['with_photos']; ?></p>
                                </div>
                                <div class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-600">
                                    <i class="fa-regular fa-images"></i>
                                </div>
                            </div>
                        </div>
                        <div class="shadcn-card">
                            <div class="shadcn-card-body flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Storefront Summary</p>
                                    <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo htmlspecialchars($displayRating); ?> <span class="text-xs font-normal text-slate-500">/ <?php echo htmlspecialchars($displayTotal); ?></span></p>
                                </div>
                                <div class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-600">
                                    <i class="fa-solid fa-star"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- API & Google Summary Settings (Collapsible) -->
                    <div id="settingsBox" class="shadcn-card mb-5 <?php echo (empty($settings['google_place_id']) || empty($settings['google_places_api_key'])) ? '' : 'hidden'; ?>">
                        <div class="shadcn-card-header flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Google Places API &amp; Storefront Rating Summary</span>
                            <button type="button" onclick="document.getElementById('settingsBox').classList.add('hidden')" class="text-xs text-slate-500 hover:text-slate-800">Close</button>
                        </div>
                        <form method="POST" action="index.php?controller=reviews&action=moderate" autocomplete="off" class="shadcn-card-body space-y-4">
                            <input type="hidden" name="act" value="save_settings">
                            <input type="hidden" name="return_status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                            <div class="rounded-md bg-slate-50 border border-slate-200 p-3 text-xs text-slate-600 leading-relaxed">
                                <strong class="text-slate-900">Google API Note:</strong> Google Places API only returns up to <strong>5 text reviews</strong> and does not return customer-uploaded review photos. To show your full 326+ review count &amp; client photos: (1) set your Rating &amp; Total Count below, (2) sync Places API or import Google Takeout JSON, and (3) attach client photos to approved reviews.
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                <div>
                                    <label class="shadcn-label">Google Place ID</label>
                                    <input type="text" name="google_place_id" autocomplete="off" spellcheck="false" class="shadcn-input font-mono text-xs" placeholder="ChIJ..." value="<?php echo htmlspecialchars((string)($settings['google_place_id'] ?? '')); ?>">
                                </div>
                                <div>
                                    <label class="shadcn-label">Google Places API Key</label>
                                    <div class="relative">
                                        <input type="text" id="placesApiKeyInput" name="google_places_api_key" autocomplete="off" spellcheck="false" style="-webkit-text-security: disc;" class="shadcn-input font-mono text-xs pr-14" placeholder="AIza..." value="<?php echo htmlspecialchars((string)($settings['google_places_api_key'] ?? '')); ?>">
                                        <button type="button" onclick="const i=document.getElementById('placesApiKeyInput'); const hidden=i.style.webkitTextSecurity!=='none'; i.style.webkitTextSecurity=hidden?'none':'disc'; this.textContent=hidden?'Hide':'Show';" class="absolute right-2 top-1/2 -translate-y-1/2 text-[11px] text-slate-500 hover:text-slate-900 px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200">Show</button>
                                    </div>
                                </div>
                                <div>
                                    <label class="shadcn-label">Google Maps Review Link</label>
                                    <input type="url" name="google_reviews_url" autocomplete="off" class="shadcn-input text-xs" placeholder="https://www.google.com/maps/place/..." value="<?php echo htmlspecialchars((string)($settings['google_reviews_url'] ?? $displayUrl)); ?>">
                                </div>
                                <div>
                                    <label class="shadcn-label">Rating Display (e.g. 4.7)</label>
                                    <input type="text" name="google_rating_override" autocomplete="off" class="shadcn-input text-xs" placeholder="4.7" value="<?php echo htmlspecialchars((string)($settings['google_rating_override'] ?? '')); ?>">
                                </div>
                                <div>
                                    <label class="shadcn-label">Total Reviews Count (e.g. 326)</label>
                                    <input type="number" name="google_total_reviews_override" autocomplete="off" class="shadcn-input text-xs" placeholder="326" value="<?php echo htmlspecialchars((string)($settings['google_total_reviews_override'] ?? '')); ?>">
                                </div>
                            </div>
                            <button type="submit" class="shadcn-btn shadcn-btn-primary">Save Settings</button>
                        </form>
                    </div>

                    <!-- Bulk JSON / Google Takeout Import (Collapsible) -->
                    <div id="takeoutBox" class="shadcn-card mb-5 hidden">
                        <div class="shadcn-card-header flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">Import Reviews from Google Takeout / JSON</span>
                            <button type="button" onclick="document.getElementById('takeoutBox').classList.add('hidden')" class="text-xs text-slate-500 hover:text-slate-800">Close</button>
                        </div>
                        <form method="POST" action="index.php?controller=reviews&action=moderate" enctype="multipart/form-data" class="shadcn-card-body space-y-4">
                            <input type="hidden" name="act" value="import_takeout">
                            <input type="hidden" name="return_status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                            <p class="text-xs text-slate-600">Upload <code>Reviews.json</code> exported from Google Takeout (or Google Business Profile API JSON). All imported reviews start in <strong>Pending</strong> so you can attach photos and approve individually.</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="shadcn-label">Upload JSON File</label>
                                    <input type="file" name="takeout_file" accept=".json,application/json" class="shadcn-input text-xs">
                                </div>
                                <div>
                                    <label class="shadcn-label">Or Paste JSON</label>
                                    <textarea name="takeout_json" rows="3" class="shadcn-textarea font-mono text-xs" placeholder='{"reviews": [{"reviewer":{"displayName":"Priya S"},"starRating":"FIVE","comment":"Loved the bridal lehenga!"}]}'></textarea>
                                </div>
                            </div>
                            <button type="submit" class="shadcn-btn shadcn-btn-primary">Import Into Pending Queue</button>
                        </form>
                    </div>

                    <!-- Add / Edit Review + Photos Form -->
                    <?php if ($openEditor): ?>
                        <div class="shadcn-card mb-5">
                            <div class="shadcn-card-header flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-900">
                                    <?php echo $editReview ? 'Edit Review #' . (int)$editReview['id'] : 'Add Client Review with Photos'; ?>
                                </span>
                                <a href="index.php?controller=reviews&status=<?php echo urlencode($statusFilter); ?>" class="text-xs text-slate-500 hover:text-slate-800">Cancel</a>
                            </div>
                            <form method="POST" action="index.php?controller=reviews&action=save" enctype="multipart/form-data" class="shadcn-card-body space-y-4">
                                <input type="hidden" name="id" value="<?php echo (int)($editReview['id'] ?? 0); ?>">
                                <input type="hidden" name="return_status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                                <input type="hidden" name="review_time" value="<?php echo (int)($editReview['review_time'] ?? time()); ?>">
                                <input type="hidden" name="source" value="<?php echo htmlspecialchars((string)($editReview['source'] ?? 'manual')); ?>">

                                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                    <div class="md:col-span-2">
                                        <label class="shadcn-label">Client / Reviewer Name *</label>
                                        <input type="text" name="author_name" required class="shadcn-input" placeholder="e.g. Riya Shah" value="<?php echo htmlspecialchars((string)($editReview['author_name'] ?? '')); ?>">
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Star Rating</label>
                                        <?php $curRating = (int)round((float)($editReview['rating'] ?? 5)); ?>
                                        <select name="rating" class="shadcn-select">
                                            <?php for ($r = 5; $r >= 1; $r--): ?>
                                                <option value="<?php echo $r; ?>" <?php echo $curRating === $r ? 'selected' : ''; ?>><?php echo $r; ?> Star<?php echo $r > 1 ? 's' : ''; ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Date / Time Label</label>
                                        <input type="text" name="relative_time" class="shadcn-input" placeholder="e.g. a month ago" value="<?php echo htmlspecialchars((string)($editReview['relative_time'] ?? 'Verified Client')); ?>">
                                    </div>
                                </div>

                                <div>
                                    <label class="shadcn-label">Review Text</label>
                                    <textarea name="review_text" rows="3" class="shadcn-textarea" placeholder="Paste customer's Google review text here..."><?php echo htmlspecialchars((string)($editReview['review_text'] ?? '')); ?></textarea>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="shadcn-label">Upload Customer Photos (Multiple JPG/PNG/WEBP)</label>
                                        <input type="file" name="photo_files[]" multiple accept="image/*" class="shadcn-input text-xs">
                                        <p class="text-[11px] text-slate-400 mt-1">Uploaded to <code>/yn/uploads/reviews/</code> and displayed below the review on <code>/client-diary</code>.</p>
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Or Paste Photo URLs (one URL per line)</label>
                                        <textarea name="photo_urls" rows="2" class="shadcn-textarea text-xs font-mono" placeholder="https://lh3.googleusercontent.com/..."></textarea>
                                    </div>
                                </div>

                                <?php if (!empty($editReview['photos'])): ?>
                                    <div>
                                        <label class="shadcn-label">Currently Attached Photos (uncheck to remove)</label>
                                        <div class="flex flex-wrap gap-3 mt-1">
                                            <?php foreach ($editReview['photos'] as $p): ?>
                                                <?php
                                                    $previewUrl = $p;
                                                    if (str_starts_with($p, '/yn/') && isset($_SERVER['HTTP_HOST']) && str_contains($_SERVER['HTTP_HOST'], 'localhost')) {
                                                        $previewUrl = '/ss' . $p;
                                                    }
                                                ?>
                                                <label class="flex flex-col items-center gap-1 p-1.5 border border-slate-200 rounded-md bg-slate-50 cursor-pointer">
                                                    <img src="<?php echo htmlspecialchars($previewUrl); ?>" alt="" class="w-16 h-16 object-cover rounded">
                                                    <span class="text-[10px] text-slate-600 flex items-center gap-1">
                                                        <input type="checkbox" name="existing_photos[]" value="<?php echo htmlspecialchars($p); ?>" checked>
                                                        Keep
                                                    </span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end pt-2 border-t border-slate-100">
                                    <div>
                                        <label class="shadcn-label">Moderation Status</label>
                                        <?php $curStatus = (int)($editReview['is_approved'] ?? 0); ?>
                                        <select name="is_approved" class="shadcn-select">
                                            <option value="0" <?php echo $curStatus === 0 ? 'selected' : ''; ?>>Pending Moderation</option>
                                            <option value="1" <?php echo $curStatus === 1 ? 'selected' : ''; ?>>Approved (Show on Storefront)</option>
                                            <option value="2" <?php echo $curStatus === 2 ? 'selected' : ''; ?>>Hidden</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="shadcn-label">Reviewer Avatar URL (Optional)</label>
                                        <input type="text" name="profile_photo_url" class="shadcn-input text-xs" placeholder="https://..." value="<?php echo htmlspecialchars((string)($editReview['profile_photo_url'] ?? '')); ?>">
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                            <input type="checkbox" name="is_featured" value="1" <?php echo !empty($editReview['is_featured']) ? 'checked' : ''; ?>>
                                            <span>Pin as Featured</span>
                                        </label>
                                        <button type="submit" class="shadcn-btn shadcn-btn-primary">Save Review</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>

                    <!-- Status Tabs & Filters -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-4">
                        <div class="shadcn-tabs mb-0">
                            <a href="index.php?controller=reviews&status=all" class="shadcn-tab <?php echo $statusFilter === 'all' ? 'active' : ''; ?>">All (<?php echo (int)$counts['all']; ?>)</a>
                            <a href="index.php?controller=reviews&status=pending" class="shadcn-tab <?php echo $statusFilter === 'pending' ? 'active' : ''; ?>">Pending (<?php echo (int)$counts['pending']; ?>)</a>
                            <a href="index.php?controller=reviews&status=approved" class="shadcn-tab <?php echo $statusFilter === 'approved' ? 'active' : ''; ?>">Approved (<?php echo (int)$counts['approved']; ?>)</a>
                            <a href="index.php?controller=reviews&status=hidden" class="shadcn-tab <?php echo $statusFilter === 'hidden' ? 'active' : ''; ?>">Hidden (<?php echo (int)$counts['hidden']; ?>)</a>
                        </div>

                        <form method="GET" action="index.php" class="flex flex-wrap items-center gap-2">
                            <input type="hidden" name="controller" value="reviews">
                            <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                            <select name="rating" class="shadcn-select w-auto text-xs" onchange="this.form.submit()">
                                <option value="0" <?php echo $ratingFilter === 0 ? 'selected' : ''; ?>>All Stars</option>
                                <?php for ($r = 5; $r >= 1; $r--): ?>
                                    <option value="<?php echo $r; ?>" <?php echo $ratingFilter === $r ? 'selected' : ''; ?>><?php echo $r; ?> Stars</option>
                                <?php endfor; ?>
                            </select>
                            <input type="text" name="s" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search reviewer or text..." class="shadcn-input w-52 text-xs">
                            <button type="submit" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Filter</button>
                        </form>
                    </div>

                    <!-- Reviews List + Bulk Actions -->
                    <form method="POST" action="index.php?controller=reviews&action=moderate" id="bulkReviewsForm">
                        <input type="hidden" name="return_status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                        <input type="hidden" name="act" id="bulkActInput" value="">

                        <div class="shadcn-card">
                            <div class="shadcn-card-header flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                                        <input type="checkbox" id="selectAllReviews" onclick="document.querySelectorAll('.rev-check').forEach(c => c.checked = this.checked)">
                                        <span>Select All</span>
                                    </label>
                                    <span class="text-xs text-slate-400">|</span>
                                    <button type="button" onclick="submitBulk('bulk_approve')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Approve Selected</button>
                                    <button type="button" onclick="submitBulk('bulk_hide')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Hide Selected</button>
                                    <button type="button" onclick="if(confirm('Delete selected reviews?')) submitBulk('bulk_delete')" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Delete Selected</button>
                                </div>
                                <span class="text-xs text-slate-500"><?php echo count($reviews); ?> shown</span>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="shadcn-table">
                                    <thead>
                                        <tr>
                                            <th class="w-8"></th>
                                            <th>Client</th>
                                            <th>Review &amp; Client Photos</th>
                                            <th>Source</th>
                                            <th>Status</th>
                                            <th class="text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($reviews)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-10 text-xs text-slate-500">
                                                    No reviews found in this view. Click <strong>Sync Google Places</strong> or <strong>Add Review + Photos</strong> to begin moderating.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($reviews as $rev): ?>
                                                <?php
                                                    $st = (int)$rev['is_approved'];
                                                    $stLabel = $st === 1 ? 'Approved' : ($st === 2 ? 'Hidden' : 'Pending');
                                                    $dotClass = $st === 1 ? 'status-dot-ok' : ($st === 2 ? 'status-dot-err' : 'status-dot-warn');
                                                ?>
                                                <tr>
                                                    <td class="align-top pt-3.5">
                                                        <input type="checkbox" name="selected_ids[]" value="<?php echo (int)$rev['id']; ?>" class="rev-check">
                                                    </td>
                                                    <td class="align-top pt-3 whitespace-nowrap">
                                                        <div class="flex items-center gap-2.5">
                                                            <?php if (!empty($rev['profile_photo_url'])): ?>
                                                                <img src="<?php echo htmlspecialchars((string)$rev['profile_photo_url']); ?>" alt="" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                                                            <?php else: ?>
                                                                <div class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-xs font-semibold text-slate-600">
                                                                    <?php echo htmlspecialchars(strtoupper(mb_substr((string)$rev['author_name'], 0, 1))); ?>
                                                                </div>
                                                            <?php endif; ?>
                                                            <div>
                                                                <div class="text-xs font-semibold text-slate-900">
                                                                    <?php echo htmlspecialchars((string)$rev['author_name']); ?>
                                                                    <?php if (!empty($rev['is_featured'])): ?>
                                                                        <span class="ml-1 px-1.5 py-0.5 text-[10px] rounded bg-slate-100 border border-slate-200 text-slate-700 font-normal">Pinned</span>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="text-[11px] text-slate-500 flex items-center gap-1.5 mt-0.5">
                                                                    <span class="text-slate-800 font-medium"><?php echo number_format((float)$rev['rating'], 1); ?> ★</span>
                                                                    <span>·</span>
                                                                    <span><?php echo htmlspecialchars((string)$rev['relative_time']); ?></span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="align-top pt-3 max-w-md">
                                                        <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line"><?php echo htmlspecialchars((string)$rev['review_text']); ?></p>
                                                        <?php if (!empty($rev['photos'])): ?>
                                                            <div class="flex flex-wrap gap-1.5 mt-2">
                                                                <?php foreach ($rev['photos'] as $p): ?>
                                                                    <?php
                                                                        $thumb = $p;
                                                                        if (str_starts_with($p, '/yn/') && isset($_SERVER['HTTP_HOST']) && str_contains($_SERVER['HTTP_HOST'], 'localhost')) {
                                                                            $thumb = '/ss' . $p;
                                                                        }
                                                                    ?>
                                                                    <a href="<?php echo htmlspecialchars($thumb); ?>" target="_blank" rel="noopener noreferrer">
                                                                        <img src="<?php echo htmlspecialchars($thumb); ?>" alt="Client photo" class="w-12 h-12 rounded object-cover border border-slate-200 hover:opacity-85">
                                                                    </a>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="align-top pt-3 whitespace-nowrap">
                                                        <span class="shadcn-badge">
                                                            <?php echo htmlspecialchars(str_replace('_', ' ', (string)$rev['source'])); ?>
                                                        </span>
                                                    </td>
                                                    <td class="align-top pt-3 whitespace-nowrap">
                                                        <span class="shadcn-badge">
                                                            <span class="status-dot <?php echo $dotClass; ?>"></span>
                                                            <span><?php echo $stLabel; ?></span>
                                                        </span>
                                                    </td>
                                                    <td class="align-top pt-3 text-right whitespace-nowrap">
                                                        <div class="inline-flex items-center gap-1.5">
                                                            <?php if ($st !== 1): ?>
                                                                <button type="button" onclick="submitSingle('approve', <?php echo (int)$rev['id']; ?>)" class="shadcn-btn shadcn-btn-primary shadcn-btn-sm">Approve</button>
                                                            <?php else: ?>
                                                                <button type="button" onclick="submitSingle('hide', <?php echo (int)$rev['id']; ?>)" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Hide</button>
                                                            <?php endif; ?>
                                                            <a href="index.php?controller=reviews&edit=<?php echo (int)$rev['id']; ?>&status=<?php echo urlencode($statusFilter); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm" title="Edit or Add Photos">
                                                                Edit / Photos
                                                            </a>
                                                            <button type="button" onclick="submitSingle('toggle_featured', <?php echo (int)$rev['id']; ?>, <?php echo empty($rev['is_featured']) ? 1 : 0; ?>)" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm" title="Toggle Featured">
                                                                <?php echo !empty($rev['is_featured']) ? 'Unpin' : 'Pin'; ?>
                                                            </button>
                                                            <button type="button" onclick="if(confirm('Delete this review?')) submitSingle('delete', <?php echo (int)$rev['id']; ?>)" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm text-slate-600" title="Delete">
                                                                <i class="fa-regular fa-trash-can"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </form>

                    <!-- Single Row Moderation Hidden Form -->
                    <form method="POST" action="index.php?controller=reviews&action=moderate" id="singleModForm" class="hidden">
                        <input type="hidden" name="return_status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                        <input type="hidden" name="act" id="singleAct" value="">
                        <input type="hidden" name="id" id="singleId" value="">
                        <input type="hidden" name="featured" id="singleFeatured" value="">
                    </form>

                </div>
            </main>
        </div>
    </div>

    <script>
        function submitBulk(act) {
            document.getElementById('bulkActInput').value = act;
            document.getElementById('bulkReviewsForm').submit();
        }
        function submitSingle(act, id, featured) {
            document.getElementById('singleAct').value = act;
            document.getElementById('singleId').value = id;
            if (typeof featured !== 'undefined') {
                document.getElementById('singleFeatured').value = featured;
            }
            document.getElementById('singleModForm').submit();
        }
    </script>
</body>
</html>
