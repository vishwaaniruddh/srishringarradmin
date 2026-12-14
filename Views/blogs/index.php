<!DOCTYPE html>
<html lang="en">
<head>
    <title>Blogs Manager - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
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
            font-size: 11px;
            font-weight: 500;
            border-radius: 9999px;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .status-dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
        .status-dot-ok { background: #16a34a; }
        .status-dot-muted { background: #94a3b8; }
        .shadcn-input, .shadcn-select, .shadcn-textarea {
            width: 100%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 7px 11px;
            font-size: 13px;
            color: #0f172a;
            outline: none;
            transition: border-color 0.15s;
        }
        .shadcn-input:focus, .shadcn-select:focus, .shadcn-textarea:focus {
            border-color: #0f172a;
            box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.06);
        }
        .shadcn-label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: #334155;
            margin-bottom: 5px;
        }
        /* Override global vercel.css nowrap rules */
        .shadcn-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .shadcn-table th, .shadcn-table td {
            white-space: normal !important;
            word-break: break-word;
            vertical-align: middle !important;
            height: auto !important;
        }
        .shadcn-table th {
            text-align: left;
            padding: 10px 14px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .shadcn-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12.5px;
            color: #0f172a;
        }
        .shadcn-table tr:hover td { background: #f8fafc; }
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .editor-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            padding: 8px 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-bottom: none;
            border-radius: 6px 6px 0 0;
        }
        .editor-textarea {
            border-top-left-radius: 0 !important;
            border-top-right-radius: 0 !important;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12px !important;
            line-height: 1.55;
        }
        .blog-live-preview {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            background: #ffffff;
            max-height: 520px;
            overflow-y: auto;
        }
        .blog-live-preview h2 { font-size: 17px; font-weight: 600; margin: 16px 0 8px; color: #0f172a; }
        .blog-live-preview h3 { font-size: 14px; font-weight: 600; margin: 12px 0 6px; color: #1e293b; }
        .blog-live-preview p { margin-bottom: 10px; color: #334155; font-size: 13px; line-height: 1.65; }
        .blog-live-preview ul { list-style: disc; padding-left: 20px; margin-bottom: 12px; color: #334155; }
        .blog-live-preview table { width: 100%; border-collapse: collapse; margin: 12px 0; font-size: 12px; }
        .blog-live-preview th, .blog-live-preview td { border: 1px solid #e2e8f0; padding: 7px 10px; text-align: left; }
        .blog-live-preview th { background: #f8fafc; font-weight: 600; }
        .blog-live-preview .blog-callout {
            background: #f8fafc;
            border-left: 3px solid #0f172a;
            padding: 10px 14px;
            border-radius: 4px;
            margin: 12px 0;
            font-size: 12.5px;
        }
        .blog-live-preview .blog-product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        .blog-live-preview .blog-product-card {
            display: block;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            overflow: hidden;
            text-decoration: none;
            color: #0f172a;
            background: #ffffff;
        }
        .blog-live-preview .blog-product-thumb img {
            width: 100%;
            height: 130px;
            object-fit: cover;
            display: block;
        }
        .blog-live-preview .blog-product-info { padding: 8px 10px; font-size: 11.5px; display: flex; flex-direction: column; gap: 3px; }
        .blog-live-preview .blog-product-cat { color: #64748b; font-size: 10px; text-transform: uppercase; }
        .blog-live-preview .blog-product-price { color: #334155; font-weight: 600; }
    </style>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php
    $edit = $editBlog ?? null;
    $editId = (int)($edit['id'] ?? 0);
    $editTitle = (string)($edit['title'] ?? '');
    $editSlug = (string)($edit['link'] ?? '');
    $editImage = (string)($edit['image'] ?? '');
    $editContent = (string)($edit['content'] ?? '');
    $editPublished = isset($edit['isPublished']) ? (int)$edit['isPublished'] : 1;
    $editMetaTitle = (string)($edit['meta_title'] ?? '');
    $editMetaDesc = (string)($edit['meta_description'] ?? '');
    $editMetaKw = (string)($edit['meta_keywords'] ?? '');
    $editFocusKw = (string)($edit['focus_keyword'] ?? '');
    $isEditorVisible = !empty($openEditor);
    ?>

    <div class="flex min-h-screen">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php
            $pageTitle = 'Blogs Manager';
            include __DIR__ . '/../partials/topbar.php';
            ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="page-container">

                    <!-- Header -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5">
                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h1 class="text-xl font-semibold text-slate-900 tracking-tight">Blogs Manager</h1>
                                <span class="shadcn-badge">
                                    <span class="status-dot status-dot-ok"></span>
                                    IST (+05:30) Synced
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Create, edit, and publish visual editorial blogs with cover photography, styling callouts, comparison tables, and live catalog cards.</p>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap">
                            <a href="index.php?controller=seo_agent" class="shadcn-btn">
                                <i class="fa-solid fa-robot text-slate-400 text-xs"></i>
                                <span>SEO Agency Agent</span>
                            </a>
                            <button type="button" id="btnNewBlog" class="shadcn-btn shadcn-btn-primary">
                                <i class="fa-solid fa-plus text-xs"></i>
                                <span>Create New Blog</span>
                            </button>
                        </div>
                    </div>

                    <!-- KPI Strip -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 mb-5">
                        <div class="shadcn-stat-card">
                            <div>
                                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider block">Total Blogs</span>
                                <span class="text-xl font-semibold text-slate-900 font-mono mt-1 block"><?php echo (int)$totalCount; ?></span>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-newspaper"></i></div>
                        </div>
                        <div class="shadcn-stat-card">
                            <div>
                                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider block">Published Live</span>
                                <span class="text-xl font-semibold text-slate-900 font-mono mt-1 block"><?php echo (int)$publishedCount; ?></span>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-globe"></i></div>
                        </div>
                        <div class="shadcn-stat-card">
                            <div>
                                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider block">Drafts</span>
                                <span class="text-xl font-semibold text-slate-900 font-mono mt-1 block"><?php echo (int)$draftCount; ?></span>
                            </div>
                            <div class="shadcn-icon-box"><i class="fa-solid fa-pen-to-square"></i></div>
                        </div>
                    </div>

                    <!-- Composer Card (Create / Edit) -->
                    <div id="blogEditorCard" class="shadcn-card <?php echo $isEditorVisible ? '' : 'hidden'; ?>">
                        <div class="shadcn-card-header">
                            <div>
                                <h2 id="editorHeading" class="text-sm font-semibold text-slate-900">
                                    <?php echo $editId > 0 ? 'Edit Blog #' . $editId : 'Create Engaging Visual Blog'; ?>
                                </h2>
                                <p class="text-xs text-slate-500">Combine a crisp hero image, clean scannable HTML, and shoppable product cards.</p>
                            </div>
                            <button type="button" id="btnCloseEditor" class="shadcn-btn shadcn-btn-sm">
                                <i class="fa-solid fa-xmark"></i> Close Editor
                            </button>
                        </div>
                        <div class="shadcn-card-body">
                            <input type="hidden" id="blogId" value="<?php echo $editId; ?>">

                            <!-- AI Quick Draft Assistant Bar -->
                            <div class="p-3.5 rounded-md bg-slate-50 border border-slate-200 mb-4">
                                <div class="flex flex-col lg:flex-row lg:items-end gap-3">
                                    <div class="flex-1">
                                        <label class="shadcn-label">Optional: AI Blog Topic &amp; Keyword (fills title, rich story, table &amp; product cards automatically)</label>
                                        <input type="text" id="aiTopicInput" class="shadcn-input" placeholder="e.g. Pastel Bridal Lehenga Styling & Jewellery Pairing Guide for Mumbai Weddings">
                                    </div>
                                    <div class="w-full lg:w-64">
                                        <label class="shadcn-label">Focus Keyword</label>
                                        <input type="text" id="aiKeywordInput" class="shadcn-input" placeholder="e.g. pastel bridal lehenga on rent">
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                                            <input type="checkbox" id="aiWithCover" checked> AI Cover
                                        </label>
                                        <button type="button" id="btnAiWriteDraft" class="shadcn-btn shadcn-btn-primary">
                                            <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                                            <span>Write with AI</span>
                                        </button>
                                    </div>
                                </div>
                                <div id="aiDraftMsg" class="text-xs text-slate-500 mt-2 hidden"></div>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                                <!-- Left 8 Cols: Title, Slug, Content & Preview -->
                                <div class="lg:col-span-8 space-y-4">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                                        <div>
                                            <label class="shadcn-label">Blog Headline *</label>
                                            <input type="text" id="blogTitle" class="shadcn-input" value="<?php echo htmlspecialchars($editTitle); ?>" placeholder="Enter an intriguing headline...">
                                        </div>
                                        <div>
                                            <label class="shadcn-label">URL Slug (e.g. pastel-bridal-lehenga-guide)</label>
                                            <input type="text" id="blogSlug" class="shadcn-input font-mono text-xs" value="<?php echo htmlspecialchars($editSlug); ?>" placeholder="auto-generated-from-title">
                                        </div>
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between mb-1.5 flex-wrap gap-2">
                                            <label class="shadcn-label mb-0">Article Content (Visual HTML + Images + Tables)</label>
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" id="btnModeCode" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary">Edit HTML</button>
                                                <button type="button" id="btnModePreview" class="shadcn-btn shadcn-btn-sm">Live Magazine Preview</button>
                                            </div>
                                        </div>

                                        <div id="htmlEditorWrap">
                                            <div class="editor-toolbar">
                                                <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="insertTag('h2')"><i class="fa-solid fa-heading"></i> H2 Section</button>
                                                <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="insertTag('h3')">H3 Subheading</button>
                                                <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="insertTag('p')">Paragraph</button>
                                                <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="insertTag('ul')"><i class="fa-solid fa-list-ul"></i> Bullet List</button>
                                                <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="insertTag('callout')"><i class="fa-regular fa-lightbulb"></i> Stylist Tip Box</button>
                                                <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="insertTag('table')"><i class="fa-solid fa-table"></i> Rent vs Buy Table</button>
                                                <button type="button" class="shadcn-btn shadcn-btn-sm" onclick="openProductPicker('insert')"><i class="fa-solid fa-bag-shopping"></i> Insert Product Card</button>
                                            </div>
                                            <textarea id="blogContent" rows="16" class="shadcn-textarea editor-textarea" placeholder="Write engaging paragraphs, headings, tips, or click 'Write with AI' above..."><?php echo htmlspecialchars($editContent); ?></textarea>
                                        </div>

                                        <div id="livePreviewWrap" class="blog-live-preview hidden"></div>
                                    </div>
                                </div>

                                <!-- Right 4 Cols: Cover Image Studio & SEO Meta -->
                                <div class="lg:col-span-4 space-y-4">
                                    <div class="border border-slate-200 rounded-lg p-3.5 bg-slate-50">
                                        <label class="shadcn-label">Cover Image (Hero Banner)</label>
                                        <div class="w-full h-44 rounded-md border border-slate-200 bg-white overflow-hidden flex items-center justify-center mb-3 relative">
                                            <img id="coverPreviewImg" src="<?php echo !empty($editImage) ? htmlspecialchars(Models\SeoAgentModel::resolveImageUrl($editImage)) : ''; ?>" alt="Cover Preview" class="w-full h-full object-cover <?php echo empty($editImage) ? 'hidden' : ''; ?>">
                                            <div id="coverPlaceholder" class="text-center text-slate-400 px-4 <?php echo !empty($editImage) ? 'hidden' : ''; ?>">
                                                <i class="fa-regular fa-image text-2xl mb-1 block"></i>
                                                <span class="text-xs">No cover image selected yet</span>
                                            </div>
                                        </div>

                                        <input type="text" id="blogImage" class="shadcn-input font-mono text-xs mb-2.5" value="<?php echo htmlspecialchars($editImage); ?>" placeholder="uploads/blogs/...">

                                        <div class="grid grid-cols-3 gap-1.5">
                                            <label class="shadcn-btn shadcn-btn-sm cursor-pointer mb-0">
                                                <i class="fa-solid fa-upload text-[10px]"></i>
                                                <span>Upload</span>
                                                <input type="file" id="coverFileInput" accept="image/*" class="hidden">
                                            </label>
                                            <button type="button" id="btnPickProductCover" class="shadcn-btn shadcn-btn-sm" onclick="openProductPicker('cover')">
                                                <i class="fa-solid fa-images text-[10px]"></i> Catalog
                                            </button>
                                            <button type="button" id="btnAiGenCover" class="shadcn-btn shadcn-btn-sm">
                                                <i class="fa-solid fa-wand-magic-sparkles text-[10px]"></i> AI Photo
                                            </button>
                                        </div>
                                        <div id="coverMsg" class="text-[11px] text-slate-500 mt-1.5"></div>
                                    </div>

                                    <div class="border border-slate-200 rounded-lg p-3.5 bg-white space-y-3">
                                        <div class="text-xs font-semibold text-slate-800">Publishing &amp; SEO Meta</div>
                                        <div>
                                            <label class="shadcn-label">Visibility Status</label>
                                            <select id="blogPublished" class="shadcn-select">
                                                <option value="1" <?php echo $editPublished === 1 ? 'selected' : ''; ?>>Published Live on Website</option>
                                                <option value="0" <?php echo $editPublished === 0 ? 'selected' : ''; ?>>Draft (Hidden from Storefront)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="shadcn-label">Focus Keyword</label>
                                            <input type="text" id="blogFocusKw" class="shadcn-input" value="<?php echo htmlspecialchars($editFocusKw); ?>" placeholder="e.g. bridal lehenga on rent">
                                        </div>
                                        <div>
                                            <label class="shadcn-label">SEO Meta Title</label>
                                            <input type="text" id="blogMetaTitle" class="shadcn-input" value="<?php echo htmlspecialchars($editMetaTitle); ?>" placeholder="<= 60 characters">
                                        </div>
                                        <div>
                                            <label class="shadcn-label">SEO Meta Description</label>
                                            <textarea id="blogMetaDesc" rows="2" class="shadcn-textarea" placeholder="140-155 chars search snippet"><?php echo htmlspecialchars($editMetaDesc); ?></textarea>
                                        </div>
                                        <div>
                                            <label class="shadcn-label">SEO Keywords</label>
                                            <input type="text" id="blogMetaKw" class="shadcn-input" value="<?php echo htmlspecialchars($editMetaKw); ?>" placeholder="comma-separated terms">
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button type="button" id="btnSaveBlog" class="shadcn-btn shadcn-btn-primary flex-1 h-10">
                                            <i class="fa-solid fa-floppy-disk"></i>
                                            <span>Save Blog Post</span>
                                        </button>
                                    </div>
                                    <div id="saveBlogStatus" class="text-xs text-slate-600"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Blogs List Table -->
                    <div class="shadcn-card">
                        <div class="shadcn-card-header">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">All Blogs</h2>
                                <p class="text-xs text-slate-500">Created manually or by 24/7 SEO Autopilot (timestamps in IST +05:30).</p>
                            </div>
                            <form method="GET" action="index.php" class="flex items-center gap-2">
                                <input type="hidden" name="controller" value="blogs">
                                <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search title or slug..." class="shadcn-input w-56 h-8 text-xs">
                                <button type="submit" class="shadcn-btn shadcn-btn-sm">Search</button>
                                <?php if ($search !== ''): ?>
                                    <a href="index.php?controller=blogs" class="shadcn-btn shadcn-btn-sm">Reset</a>
                                <?php endif; ?>
                            </form>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="shadcn-table">
                                <thead>
                                    <tr>
                                        <th style="width: 5%;">#</th>
                                        <th style="width: 11%;">Cover</th>
                                        <th style="width: 34%;">Title &amp; Slug</th>
                                        <th style="width: 14%;">Status</th>
                                        <th style="width: 16%;">Created (IST)</th>
                                        <th style="width: 20%; text-align:right;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($blogs)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-slate-500 py-8">No blog posts found yet. Click <strong>Create New Blog</strong> above to write your first visual article.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($blogs as $idx => $b):
                                            $bId = (int)$b['id'];
                                            $isPub = ((int)($b['isPublished'] ?? 0) === 1);
                                            $imgUrl = (string)($b['image_url'] ?? '');
                                            $slugRaw = trim((string)($b['link'] ?? ''), '/');
                                            $liveSlug = ($slugRaw !== '' && !str_starts_with($slugRaw, 'http'))
                                                ? ($slugRaw . '-' . $bId)
                                                : (strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', (string)$b['title']), '-')) . '-' . $bId);
                                            $previewPlain = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string)($b['content'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
                                        ?>
                                            <tr id="blogRow-<?php echo $bId; ?>">
                                                <td class="font-mono text-xs text-slate-500"><?php echo $idx + 1; ?></td>
                                                <td>
                                                    <?php if ($imgUrl !== ''): ?>
                                                        <img src="<?php echo htmlspecialchars($imgUrl); ?>" alt="" class="w-16 h-11 rounded object-cover border border-slate-200 bg-slate-100" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                        <div style="display:none;" class="w-16 h-11 rounded border border-slate-200 bg-slate-100 items-center justify-center text-slate-400 text-[10px]">No Photo</div>
                                                    <?php else: ?>
                                                        <div class="w-16 h-11 rounded border border-slate-200 bg-slate-100 flex items-center justify-center text-slate-400 text-[10px]">No Photo</div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="font-semibold text-slate-900 line-clamp-2"><?php echo htmlspecialchars((string)$b['title']); ?></div>
                                                    <div class="text-[11px] text-slate-500 font-mono truncate mt-0.5">/blogs/<?php echo htmlspecialchars($liveSlug); ?></div>
                                                    <?php if ($previewPlain !== ''): ?>
                                                        <div class="text-[11px] text-slate-500 line-clamp-2 mt-1"><?php echo htmlspecialchars(mb_substr($previewPlain, 0, 130)); ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <button type="button" onclick="togglePublishBlog(<?php echo $bId; ?>, <?php echo $isPub ? 0 : 1; ?>)" class="shadcn-badge cursor-pointer hover:border-slate-400" title="Click to toggle publish status">
                                                        <span class="status-dot <?php echo $isPub ? 'status-dot-ok' : 'status-dot-muted'; ?>"></span>
                                                        <span><?php echo $isPub ? 'Published' : 'Draft'; ?></span>
                                                    </button>
                                                </td>
                                                <td class="font-mono text-xs text-slate-600"><?php echo htmlspecialchars((string)($b['created_at'] ?? '')); ?></td>
                                                <td style="text-align:right;">
                                                    <div class="inline-flex items-center gap-1.5 flex-wrap justify-end">
                                                        <a href="index.php?controller=blogs&edit=<?php echo $bId; ?>" class="shadcn-btn shadcn-btn-sm">Edit</a>
                                                        <a href="https://www.srishringarr.com/blogs/<?php echo htmlspecialchars($liveSlug); ?>" target="_blank" class="shadcn-btn shadcn-btn-sm">View</a>
                                                        <button type="button" onclick="deleteBlog(<?php echo $bId; ?>)" class="shadcn-btn shadcn-btn-sm text-slate-600">Delete</button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <!-- Catalog Product Image / Card Picker Modal -->
    <div id="productPickerModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg border border-slate-200 max-w-3xl w-full max-h-[85vh] flex flex-col overflow-hidden shadow-xl">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900" id="pickerModalTitle">Choose Catalog Product</h3>
                    <p class="text-xs text-slate-500">Pick a live jewellery item or designer outfit photo from Sri Shringarr catalog.</p>
                </div>
                <button type="button" onclick="closeProductPicker()" class="shadcn-btn shadcn-btn-sm">Close</button>
            </div>
            <div class="px-5 py-3 border-b border-slate-100 flex items-center gap-2 bg-slate-50">
                <input type="text" id="pickerSearchInput" class="shadcn-input h-8 text-xs flex-1" placeholder="Search lehenga, kundan, choker, earrings, SKU...">
                <select id="pickerTypeSelect" class="shadcn-select w-36 h-8 text-xs">
                    <option value="all">All Products</option>
                    <option value="jewellery">Jewellery</option>
                    <option value="garments">Outfits / Garments</option>
                </select>
                <button type="button" id="btnPickerSearch" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary">Find</button>
            </div>
            <div id="pickerGrid" class="p-4 overflow-y-auto grid grid-cols-2 sm:grid-cols-3 gap-3"></div>
        </div>
    </div>

    <script>
    (function () {
        const editorCard = document.getElementById('blogEditorCard');
        const blogIdEl = document.getElementById('blogId');
        const titleEl = document.getElementById('blogTitle');
        const slugEl = document.getElementById('blogSlug');
        const imageEl = document.getElementById('blogImage');
        const contentEl = document.getElementById('blogContent');
        const publishedEl = document.getElementById('blogPublished');
        const focusKwEl = document.getElementById('blogFocusKw');
        const metaTitleEl = document.getElementById('blogMetaTitle');
        const metaDescEl = document.getElementById('blogMetaDesc');
        const metaKwEl = document.getElementById('blogMetaKw');
        const coverPreviewImg = document.getElementById('coverPreviewImg');
        const coverPlaceholder = document.getElementById('coverPlaceholder');
        const saveStatusEl = document.getElementById('saveBlogStatus');

        let slugManuallyEdited = slugEl.value.trim() !== '';
        let pickerMode = 'cover';

        function resolvePreviewUrl(val) {
            val = (val || '').trim();
            if (!val) return '';
            if (/^https?:\/\//i.test(val)) return val;
            let clean = val.replace(/^\/+/, '');
            if (clean.startsWith('yn/')) clean = clean.slice(3);
            if (clean.startsWith('uploads/blogs/')) return '../yn/' + clean;
            if (clean.startsWith('uploads/')) return 'https://srishringarr.com/yn/' + clean;
            return 'https://srishringarr.com/yn/uploads/' + clean;
        }

        function refreshCoverPreview() {
            const url = resolvePreviewUrl(imageEl.value);
            if (url) {
                coverPreviewImg.src = url;
                coverPreviewImg.classList.remove('hidden');
                coverPlaceholder.classList.add('hidden');
            } else {
                coverPreviewImg.classList.add('hidden');
                coverPlaceholder.classList.remove('hidden');
            }
        }

        imageEl.addEventListener('input', refreshCoverPreview);

        titleEl.addEventListener('input', () => {
            if (!slugManuallyEdited) {
                slugEl.value = titleEl.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
            }
        });
        slugEl.addEventListener('input', () => { slugManuallyEdited = true; });

        document.getElementById('btnNewBlog').addEventListener('click', () => {
            blogIdEl.value = '0';
            titleEl.value = '';
            slugEl.value = '';
            slugManuallyEdited = false;
            imageEl.value = '';
            contentEl.value = '';
            publishedEl.value = '1';
            focusKwEl.value = '';
            metaTitleEl.value = '';
            metaDescEl.value = '';
            metaKwEl.value = '';
            saveStatusEl.textContent = '';
            document.getElementById('editorHeading').textContent = 'Create Engaging Visual Blog';
            refreshCoverPreview();
            editorCard.classList.remove('hidden');
            editorCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        document.getElementById('btnCloseEditor').addEventListener('click', () => {
            editorCard.classList.add('hidden');
        });

        // HTML / Live Preview Switch
        const htmlWrap = document.getElementById('htmlEditorWrap');
        const previewWrap = document.getElementById('livePreviewWrap');
        const btnCode = document.getElementById('btnModeCode');
        const btnPreview = document.getElementById('btnModePreview');

        btnCode.addEventListener('click', () => {
            htmlWrap.classList.remove('hidden');
            previewWrap.classList.add('hidden');
            btnCode.classList.add('shadcn-btn-primary');
            btnPreview.classList.remove('shadcn-btn-primary');
        });

        btnPreview.addEventListener('click', () => {
            previewWrap.innerHTML = contentEl.value || '<p class="text-slate-400">Nothing written yet.</p>';
            htmlWrap.classList.add('hidden');
            previewWrap.classList.remove('hidden');
            btnPreview.classList.add('shadcn-btn-primary');
            btnCode.classList.remove('shadcn-btn-primary');
        });

        window.insertTag = function (kind) {
            let snippet = '';
            if (kind === 'h2') snippet = '\n<h2>Compelling Section Heading</h2>\n';
            else if (kind === 'h3') snippet = '\n<h3>Subheading Detail</h3>\n';
            else if (kind === 'p') snippet = '\n<p>Write a crisp 2-3 sentence editorial paragraph here.</p>\n';
            else if (kind === 'ul') snippet = '\n<ul>\n  <li><strong>Point 1:</strong> Clear styling or rental insight</li>\n  <li><strong>Point 2:</strong> Matching jewellery tip</li>\n</ul>\n';
            else if (kind === 'callout') snippet = '\n<div class="blog-callout"><strong>Stylist Pro Tip:</strong> Pair champagne or pastel lehengas with layered Polki chokers so neckline shimmer balances photography lighting.</div>\n';
            else if (kind === 'table') snippet = '\n<table>\n  <thead><tr><th>Option</th><th>Rent (3 Days)</th><th>Buy Forever</th><th>Best For</th></tr></thead>\n  <tbody><tr><td>Bridal Lehenga Set</td><td>Save up to 75%</td><td>Full Couture Ownership</td><td>Pheras &amp; Reception</td></tr></tbody>\n</table>\n';

            const start = contentEl.selectionStart || contentEl.value.length;
            contentEl.value = contentEl.value.slice(0, start) + snippet + contentEl.value.slice(contentEl.selectionEnd || start);
            contentEl.focus();
        };

        // Upload Cover Image
        document.getElementById('coverFileInput').addEventListener('change', async (e) => {
            const file = e.target.files[0];
            if (!file) return;
            const msgEl = document.getElementById('coverMsg');
            msgEl.textContent = 'Uploading image...';
            const fd = new FormData();
            fd.append('image', file);
            try {
                const res = await fetch('index.php?controller=blogs&action=uploadImage', { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Upload failed');
                imageEl.value = data.relative_path;
                refreshCoverPreview();
                msgEl.textContent = 'Uploaded: ' + data.relative_path;
            } catch (err) {
                msgEl.textContent = 'Error: ' + err.message;
            }
        });

        // AI Cover Generator
        document.getElementById('btnAiGenCover').addEventListener('click', async () => {
            const btn = document.getElementById('btnAiGenCover');
            const msgEl = document.getElementById('coverMsg');
            const topic = titleEl.value.trim() || document.getElementById('aiTopicInput').value.trim() || 'Indian Bridal Lehenga & Kundan Jewellery Lookbook';
            btn.disabled = true;
            msgEl.textContent = 'Generating AI cover photo via Gemini...';
            try {
                const res = await fetch('index.php?controller=blogs&action=aiGenerateCover', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ topic })
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'AI cover generation failed');
                imageEl.value = data.relative_path;
                refreshCoverPreview();
                msgEl.textContent = 'Generated cover via ' + data.model;
            } catch (err) {
                msgEl.textContent = 'Error: ' + err.message;
            } finally {
                btn.disabled = false;
            }
        });

        // AI Write Full Rich Draft
        document.getElementById('btnAiWriteDraft').addEventListener('click', async () => {
            const btn = document.getElementById('btnAiWriteDraft');
            const msgEl = document.getElementById('aiDraftMsg');
            const topic = document.getElementById('aiTopicInput').value.trim() || titleEl.value.trim();
            const kw = document.getElementById('aiKeywordInput').value.trim() || focusKwEl.value.trim() || topic;
            if (!topic) {
                alert('Enter a topic or blog headline first.');
                return;
            }
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i> <span>Writing...</span>';
            msgEl.classList.remove('hidden');
            msgEl.textContent = 'Generating rich article, comparison table, featured catalog cards, and cover photo...';
            try {
                const res = await fetch('index.php?controller=blogs&action=aiGenerateContent', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        topic,
                        focus_keyword: kw,
                        include_products: true,
                        generate_cover: document.getElementById('aiWithCover').checked
                    })
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Generation failed');
                const b = data.blog || {};
                if (b.title) titleEl.value = b.title;
                if (b.slug) { slugEl.value = b.slug; slugManuallyEdited = true; }
                if (b.content_html) contentEl.value = b.content_html;
                if (b.image) { imageEl.value = b.image; refreshCoverPreview(); }
                if (b.meta_title) metaTitleEl.value = b.meta_title;
                if (b.meta_description) metaDescEl.value = b.meta_description;
                if (b.keywords) metaKwEl.value = b.keywords;
                if (kw) focusKwEl.value = kw;
                msgEl.textContent = 'Draft ready (' + (data.model || 'Gemini') + ', ' + (data.tokens || 0) + ' tokens). Review or click Save Blog Post!';
            } catch (err) {
                msgEl.textContent = 'Error: ' + err.message;
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles text-xs"></i> <span>Write with AI</span>';
            }
        });

        // Save Blog
        document.getElementById('btnSaveBlog').addEventListener('click', async () => {
            const btn = document.getElementById('btnSaveBlog');
            btn.disabled = true;
            saveStatusEl.textContent = 'Saving blog post...';
            try {
                const res = await fetch('index.php?controller=blogs&action=save', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: parseInt(blogIdEl.value || '0', 10),
                        title: titleEl.value.trim(),
                        slug: slugEl.value.trim(),
                        image: imageEl.value.trim(),
                        content: contentEl.value,
                        is_published: parseInt(publishedEl.value || '1', 10),
                        focus_keyword: focusKwEl.value.trim(),
                        meta_title: metaTitleEl.value.trim(),
                        meta_description: metaDescEl.value.trim(),
                        meta_keywords: metaKwEl.value.trim()
                    })
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Save failed');
                saveStatusEl.textContent = 'Saved Blog #' + data.blog_id + '! Refreshing...';
                setTimeout(() => { window.location.href = 'index.php?controller=blogs'; }, 700);
            } catch (err) {
                saveStatusEl.textContent = 'Error: ' + err.message;
                btn.disabled = false;
            }
        });

        // Product Picker Modal
        window.openProductPicker = async function (mode) {
            pickerMode = mode;
            document.getElementById('pickerModalTitle').textContent = mode === 'cover'
                ? 'Select Catalog Photo as Blog Cover'
                : 'Insert Shop & Rent Product Card into Article';
            document.getElementById('productPickerModal').classList.remove('hidden');
            loadPickerProducts();
        };
        window.closeProductPicker = function () {
            document.getElementById('productPickerModal').classList.add('hidden');
        };
        async function loadPickerProducts() {
            const q = document.getElementById('pickerSearchInput').value.trim();
            const type = document.getElementById('pickerTypeSelect').value;
            const grid = document.getElementById('pickerGrid');
            grid.innerHTML = '<div class="col-span-3 text-center text-slate-400 py-6">Loading live catalog products...</div>';
            try {
                const res = await fetch('index.php?controller=blogs&action=searchProducts&q=' + encodeURIComponent(q) + '&type=' + encodeURIComponent(type));
                const data = await res.json();
                const items = data.products || [];
                if (!items.length) {
                    grid.innerHTML = '<div class="col-span-3 text-center text-slate-400 py-6">No matching products found.</div>';
                    return;
                }
                window._pickerItems = items;
                grid.innerHTML = items.map((p, idx) => {
                    const priceParts = [];
                    if (parseFloat(p.rent_price) > 0) priceParts.push('Rent ₹' + Number(p.rent_price).toLocaleString('en-IN'));
                    if (parseFloat(p.sales_price) > 0) priceParts.push('Buy ₹' + Number(p.sales_price).toLocaleString('en-IN'));
                    return `<div class="border border-slate-200 rounded-md overflow-hidden bg-white flex flex-col">
                        <img src="${p.image_url}" alt="" class="w-full h-36 object-cover bg-slate-100">
                        <div class="p-2.5 flex-1 flex flex-col justify-between gap-1.5">
                            <div>
                                <div class="text-[10px] uppercase text-slate-500">${escHtml(p.code)} &bull; ${escHtml(p.category_name)}</div>
                                <div class="text-xs font-medium text-slate-900 line-clamp-2">${escHtml(p.name)}</div>
                                <div class="text-[11px] text-slate-600 mt-0.5">${priceParts.join(' | ')}</div>
                            </div>
                            <button type="button" class="shadcn-btn shadcn-btn-sm shadcn-btn-primary w-full" onclick="selectPickerItemByIndex(${idx})">
                                ${pickerMode === 'cover' ? 'Use as Cover Image' : 'Insert Product Card'}
                            </button>
                        </div>
                    </div>`;
                }).join('');
            } catch (err) {
                grid.innerHTML = '<div class="col-span-3 text-center text-slate-500 py-6">Failed to load products: ' + err.message + '</div>';
            }
        }
        function escHtml(s) {
            return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }
        window.selectPickerItemByIndex = function (idx) {
            const p = (window._pickerItems || [])[idx];
            if (p) selectPickerItem(p);
        };
        document.getElementById('btnPickerSearch').addEventListener('click', loadPickerProducts);
        document.getElementById('pickerSearchInput').addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); loadPickerProducts(); }
        });

        window.selectPickerItem = function (p) {
            if (pickerMode === 'cover') {
                imageEl.value = p.image_rel;
                refreshCoverPreview();
            } else {
                const prices = [];
                if (parseFloat(p.rent_price) > 0) prices.push('Rent &#8377;' + Number(p.rent_price).toLocaleString('en-IN'));
                if (parseFloat(p.sales_price) > 0) prices.push('Buy &#8377;' + Number(p.sales_price).toLocaleString('en-IN'));
                const cardHtml = `\n<div class="blog-product-showcase"><div class="blog-product-grid"><a href="${p.product_url}" class="blog-product-card" target="_blank" rel="noopener"><div class="blog-product-thumb"><img src="${p.image_url}" alt="${p.name}" loading="lazy" /></div><div class="blog-product-info"><span class="blog-product-cat">${p.category_name}</span><strong class="blog-product-name">${p.name}</strong><span class="blog-product-price">${prices.join(' &bull; ')}</span><span class="blog-product-cta">View Look &rarr;</span></div></a></div></div>\n`;
                const start = contentEl.selectionStart || contentEl.value.length;
                contentEl.value = contentEl.value.slice(0, start) + cardHtml + contentEl.value.slice(contentEl.selectionEnd || start);
            }
            closeProductPicker();
        };

        window.togglePublishBlog = async function (id, newState) {
            const res = await fetch('index.php?controller=blogs&action=togglePublish', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, is_published: newState })
            });
            const data = await res.json();
            if (data.ok) window.location.reload();
        };

        window.deleteBlog = async function (id) {
            if (!confirm('Delete Blog #' + id + ' permanently?')) return;
            const res = await fetch('index.php?controller=blogs&action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            });
            const data = await res.json();
            if (data.ok) {
                const row = document.getElementById('blogRow-' + id);
                if (row) {
                    const tbody = row.parentElement;
                    row.remove();
                    if (tbody) {
                        Array.from(tbody.querySelectorAll('tr')).forEach((tr, i) => {
                            if (tr.children[0]) tr.children[0].textContent = String(i + 1);
                        });
                    }
                }
            }
        };
    })();
    </script>
</body>
</html>
