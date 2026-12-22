<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($pageTitle); ?> - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <?php include __DIR__ . '/../partials/shadcn_styles.php'; ?>
</head>
<body class="bg-slate-50 font-sans text-slate-900">
    <?php
        $stats = $stats ?? [];
        $topSearches = $topSearches ?? [];
        $recentLogs = $recentLogs ?? [];
        $synonyms = $synonyms ?? [];
        $aiCache = $aiCache ?? [];
        $testQuery = $testQuery ?? '';
        $testResult = $testResult ?? null;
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
                            <h1 class="text-xl font-semibold text-slate-900 tracking-tight">Smart Search Engine &amp; Gemini Intent</h1>
                            <p class="text-xs text-slate-500 mt-1">Hybrid storefront search combining fast synonym/typo matching, query intent parsing, and cached Gemini AI rescue.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md text-xs font-medium bg-slate-100 border border-slate-200 text-slate-700">
                                <span class="w-2 h-2 rounded-full <?php echo !empty($stats['gemini_configured']) ? 'bg-slate-900' : 'bg-slate-400'; ?>"></span>
                                Gemini Flash: <?php echo !empty($stats['gemini_configured']) ? 'Configured' : 'Local Only'; ?>
                            </span>
                            <form method="POST" action="index.php?controller=search_engine" class="inline">
                                <input type="hidden" name="act" value="rebuild_catalog">
                                <button type="submit" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Rebuild Catalog Index</button>
                            </form>
                            <form method="POST" action="index.php?controller=search_engine" class="inline" onsubmit="return confirm('Clear all cached Gemini search intents?');">
                                <input type="hidden" name="act" value="clear_ai_cache">
                                <button type="submit" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Clear AI Cache</button>
                            </form>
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

                    <!-- KPI Summary Grid (Strict Shadcn Slate Palette) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
                        <div class="shadcn-card">
                            <div class="shadcn-card-body flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Storefront Searches</p>
                                    <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo number_format((int)($stats['total_legacy_searches'] ?? 0) + (int)($stats['total_engine_logs'] ?? 0)); ?></p>
                                    <p class="text-[11px] text-slate-500 mt-0.5"><?php echo number_format((int)($stats['total_engine_logs'] ?? 0)); ?> hybrid engine runs</p>
                                </div>
                                <div class="w-10 h-10 rounded-lg flex items-center justify-center bg-slate-100 border border-slate-200 text-slate-600 shrink-0">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </div>
                            </div>
                        </div>

                        <div class="shadcn-card">
                            <div class="shadcn-card-body flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Active Synonym Rules</p>
                                    <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo number_format((int)($stats['active_synonyms'] ?? 0)); ?></p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Bridal, stone &amp; regional terms</p>
                                </div>
                                <div class="w-10 h-10 rounded-lg flex items-center justify-center bg-slate-100 border border-slate-200 text-slate-600 shrink-0">
                                    <i class="fa-solid fa-diagram-project"></i>
                                </div>
                            </div>
                        </div>

                        <div class="shadcn-card">
                            <div class="shadcn-card-body flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Gemini Cached Intents</p>
                                    <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo number_format((int)($stats['gemini_cached_queries'] ?? 0)); ?></p>
                                    <p class="text-[11px] text-slate-500 mt-0.5"><?php echo number_format((int)($stats['gemini_cache_hits'] ?? 0)); ?> fast cache hits (&lt;5ms)</p>
                                </div>
                                <div class="w-10 h-10 rounded-lg flex items-center justify-center bg-slate-100 border border-slate-200 text-slate-600 shrink-0">
                                    <i class="fa-solid fa-microchip"></i>
                                </div>
                            </div>
                        </div>

                        <div class="shadcn-card">
                            <div class="shadcn-card-body flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Zero-Result Queries</p>
                                    <p class="text-2xl font-semibold text-slate-900 mt-1"><?php echo number_format((int)($stats['zero_result_queries'] ?? 0)); ?></p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Monitored for gaps &amp; synonyms</p>
                                </div>
                                <div class="w-10 h-10 rounded-lg flex items-center justify-center bg-slate-100 border border-slate-200 text-slate-600 shrink-0">
                                    <i class="fa-solid fa-filter-circle-xmark"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Interactive Live Search Simulator -->
                    <div class="shadcn-card mb-6">
                        <div class="shadcn-card-header flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">Live Hybrid Search Simulator</h2>
                                <p class="text-xs text-slate-500">Test messy, Hinglish, typo, color+stone, or budget queries (e.g., <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">green stone choker under 5000</code>, <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">lehnga</code>, <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">waist belt for saree</code>)</p>
                            </div>
                        </div>
                        <div class="shadcn-card-body">
                            <form method="POST" action="index.php?controller=search_engine" class="flex flex-col sm:flex-row gap-2.5 mb-4">
                                <input type="hidden" name="act" value="test_query">
                                <input type="text" name="test_query" value="<?php echo htmlspecialchars($testQuery); ?>" placeholder="Type a customer search query to inspect intent, synonyms & results..." class="shadcn-input flex-1">
                                <button type="submit" class="shadcn-btn shadcn-btn-primary">Run Smart Search</button>
                            </form>

                            <div class="flex flex-wrap gap-1.5 mb-4">
                                <?php foreach (['lehenga', 'green stone', 'lehnga under 15000', 'waist belt', 'gold neck', 'saree for sangeet under 8000', 'dulhan ka lal lehenga'] as $sampleQ): ?>
                                    <a href="index.php?controller=search_engine&q=<?php echo rawurlencode($sampleQ); ?>" class="px-2.5 py-1 rounded text-[11px] bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 transition-colors">
                                        <?php echo htmlspecialchars($sampleQ); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>

                            <?php if (is_array($testResult)): ?>
                                <?php
                                    $tMeta = $testResult['meta'] ?? [];
                                    $tPag = $testResult['pagination'] ?? [];
                                    $tProds = $testResult['products'] ?? [];
                                ?>
                                <div class="p-4 rounded-lg bg-slate-50 border border-slate-200">
                                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-slate-200">
                                        <div class="flex flex-wrap items-center gap-2 text-xs">
                                            <span class="font-semibold text-slate-900">Matched: <?php echo number_format((int)($tPag['total'] ?? 0)); ?> items</span>
                                            <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-800 font-medium">Source: <?php echo htmlspecialchars((string)($tMeta['source'] ?? 'local')); ?></span>
                                            <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600"><?php echo (int)($tMeta['latency_ms'] ?? 0); ?> ms</span>
                                            <?php if (!empty($tMeta['did_you_mean'])): ?>
                                                <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">Did you mean: <strong><?php echo htmlspecialchars($tMeta['did_you_mean']); ?></strong></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($tMeta['helper_note'])): ?>
                                            <span class="text-xs text-slate-600"><?php echo htmlspecialchars($tMeta['helper_note']); ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($tMeta['filter_chips']) || !empty($tMeta['matched_categories'])): ?>
                                        <div class="flex flex-wrap items-center gap-2 mb-3 text-xs">
                                            <?php foreach (($tMeta['filter_chips'] ?? []) as $chip): ?>
                                                <span class="px-2.5 py-1 rounded bg-slate-900 text-white text-[11px]"><?php echo htmlspecialchars($chip['label']); ?></span>
                                            <?php endforeach; ?>
                                            <?php foreach (($tMeta['matched_categories'] ?? []) as $mc): ?>
                                                <a href="https://srishringarr.com<?php echo htmlspecialchars($mc['path']); ?>" target="_blank" class="px-2.5 py-1 rounded bg-white border border-slate-200 text-slate-700 text-[11px] hover:bg-slate-100">
                                                    Category: <?php echo htmlspecialchars($mc['label']); ?> &rarr;
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (empty($tProds)): ?>
                                        <p class="text-xs text-slate-500">No products matched this query.</p>
                                    <?php else: ?>
                                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                                            <?php foreach ($tProds as $tp): ?>
                                                <div class="bg-white border border-slate-200 rounded-lg p-2.5 flex gap-2.5 items-center">
                                                    <img src="<?php echo htmlspecialchars((string)($tp['images'][0] ?? '')); ?>" alt="" class="w-14 h-16 object-cover rounded bg-slate-100 shrink-0">
                                                    <div class="min-w-0 flex-1">
                                                        <p class="text-[10px] uppercase tracking-wider text-slate-500"><?php echo htmlspecialchars((string)($tp['type'] ?? '')); ?> · <?php echo htmlspecialchars((string)($tp['code'] ?? '')); ?></p>
                                                        <p class="text-xs font-medium text-slate-900 truncate" title="<?php echo htmlspecialchars((string)($tp['name'] ?? '')); ?>"><?php echo htmlspecialchars((string)($tp['name'] ?? '')); ?></p>
                                                        <p class="text-[11px] text-slate-600 mt-0.5">
                                                            Rent ₹<?php echo number_format((float)($tp['details']['rent_price'] ?? 0)); ?>
                                                            · Buy ₹<?php echo number_format((float)($tp['details']['sale_price'] ?? 0)); ?>
                                                        </p>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 2-Column Workspace: Top Storefront Queries + Synonym Manager -->
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
                        <!-- Top Real Queries & Zero-Result Tracking -->
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <h2 class="text-sm font-semibold text-slate-900">Top Real Storefront Searches (`analytics_searches`)</h2>
                                <p class="text-xs text-slate-500">Click any query to test it in the Smart Search Simulator above.</p>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-4 py-2.5">Query</th>
                                            <th class="px-4 py-2.5 text-right">Searches</th>
                                            <th class="px-4 py-2.5 text-right">Results Range</th>
                                            <th class="px-4 py-2.5 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php if (empty($topSearches)): ?>
                                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No search logs recorded yet.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($topSearches as $row): ?>
                                                <tr class="hover:bg-slate-50">
                                                    <td class="px-4 py-2.5 font-medium text-slate-900"><?php echo htmlspecialchars((string)$row['q']); ?></td>
                                                    <td class="px-4 py-2.5 text-right text-slate-700"><?php echo number_format((int)$row['searches']); ?></td>
                                                    <td class="px-4 py-2.5 text-right text-slate-600"><?php echo number_format((int)$row['min_results']); ?> – <?php echo number_format((int)$row['max_results']); ?></td>
                                                    <td class="px-4 py-2.5 text-right">
                                                        <a href="index.php?controller=search_engine&q=<?php echo rawurlencode((string)$row['q']); ?>" class="shadcn-btn shadcn-btn-outline shadcn-btn-sm">Test</a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Bridal & Jewellery Synonym Manager -->
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <h2 class="text-sm font-semibold text-slate-900">Bridal &amp; Jewellery Synonym Rules (`search_synonyms`)</h2>
                                <p class="text-xs text-slate-500">Teach the search engine Indian regional terms, slang, stone colors &amp; Hinglish variants.</p>
                            </div>
                            <div class="shadcn-card-body">
                                <form method="POST" action="index.php?controller=search_engine" class="grid grid-cols-1 sm:grid-cols-12 gap-2 mb-4">
                                    <input type="hidden" name="act" value="save_synonym">
                                    <input type="text" name="term" placeholder="Search phrase (e.g. green stone)" required class="shadcn-input sm:col-span-4 text-xs">
                                    <input type="text" name="synonyms" placeholder="Matching synonyms (comma-separated: emerald, panna, green)" required class="shadcn-input sm:col-span-6 text-xs">
                                    <button type="submit" class="shadcn-btn shadcn-btn-primary sm:col-span-2 text-xs">Save</button>
                                </form>

                                <div class="max-h-96 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100">
                                    <?php foreach ($synonyms as $syn): ?>
                                        <div class="p-2.5 flex items-center justify-between gap-2 text-xs <?php echo empty($syn['is_active']) ? 'opacity-50 bg-slate-50' : 'bg-white'; ?>">
                                            <div class="min-w-0 flex-1">
                                                <span class="font-semibold text-slate-900"><?php echo htmlspecialchars((string)$syn['term']); ?></span>
                                                <span class="text-slate-400 mx-1">&rarr;</span>
                                                <span class="text-slate-600"><?php echo htmlspecialchars((string)$syn['synonyms']); ?></span>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <form method="POST" action="index.php?controller=search_engine" class="inline">
                                                    <input type="hidden" name="act" value="toggle_synonym">
                                                    <input type="hidden" name="id" value="<?php echo (int)$syn['id']; ?>">
                                                    <button type="submit" class="px-2 py-1 rounded border border-slate-200 bg-white hover:bg-slate-100 text-[11px] text-slate-700">
                                                        <?php echo !empty($syn['is_active']) ? 'Disable' : 'Enable'; ?>
                                                    </button>
                                                </form>
                                                <form method="POST" action="index.php?controller=search_engine" class="inline" onsubmit="return confirm('Delete this synonym rule?');">
                                                    <input type="hidden" name="act" value="delete_synonym">
                                                    <input type="hidden" name="id" value="<?php echo (int)$syn['id']; ?>">
                                                    <button type="submit" class="px-2 py-1 rounded border border-slate-200 bg-white hover:bg-slate-100 text-[11px] text-slate-600">Del</button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Hybrid Engine Logs & Cached Gemini Intents -->
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <h2 class="text-sm font-semibold text-slate-900">Recent Smart Search Engine Logs</h2>
                                <p class="text-xs text-slate-500">Live telemetry from `/API/v1/search.php` (source, matched count &amp; clicks).</p>
                            </div>
                            <div class="overflow-x-auto max-h-80 overflow-y-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-4 py-2.5">Query</th>
                                            <th class="px-4 py-2.5">Source</th>
                                            <th class="px-4 py-2.5 text-right">Results / Click</th>
                                            <th class="px-4 py-2.5 text-right">Time</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php if (empty($recentLogs)): ?>
                                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Run a search in the simulator or storefront to see live logs.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($recentLogs as $lg): ?>
                                                <tr class="hover:bg-slate-50">
                                                    <td class="px-4 py-2 font-medium text-slate-900"><?php echo htmlspecialchars((string)$lg['query_raw']); ?></td>
                                                    <td class="px-4 py-2"><span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[11px]"><?php echo htmlspecialchars((string)$lg['source']); ?></span></td>
                                                    <td class="px-4 py-2 text-right text-slate-700">
                                                        <?php if ($lg['source'] === 'click'): ?>
                                                            Clicked: <?php echo htmlspecialchars((string)($lg['clicked_sku'] ?: ('#' . $lg['clicked_product_id']))); ?>
                                                        <?php else: ?>
                                                            <?php echo number_format((int)$lg['results_count']); ?>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="px-4 py-2 text-right text-slate-500"><?php echo htmlspecialchars(substr((string)$lg['created_at'], 5, 11)); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="shadcn-card">
                            <div class="shadcn-card-header">
                                <h2 class="text-sm font-semibold text-slate-900">Cached Gemini Query Intents (`search_query_cache`)</h2>
                                <p class="text-xs text-slate-500">Complex queries parsed once by Gemini Flash and served instantaneously on repeat searches.</p>
                            </div>
                            <div class="overflow-x-auto max-h-80 overflow-y-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-4 py-2.5">Query</th>
                                            <th class="px-4 py-2.5">Parsed Intent / Helper</th>
                                            <th class="px-4 py-2.5 text-right">Hits</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <?php if (empty($aiCache)): ?>
                                            <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">No Gemini intents cached yet. Test a conversational query like "dulhan ka lal lehenga" above.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($aiCache as $ac): ?>
                                                <?php $aiDecoded = json_decode((string)$ac['intent_json'], true) ?: []; ?>
                                                <tr class="hover:bg-slate-50">
                                                    <td class="px-4 py-2 font-medium text-slate-900"><?php echo htmlspecialchars((string)$ac['query_text']); ?></td>
                                                    <td class="px-4 py-2 text-slate-600">
                                                        <?php echo htmlspecialchars((string)($aiDecoded['helper_note'] ?? implode(', ', (array)($aiDecoded['expanded_keywords'] ?? [])))); ?>
                                                    </td>
                                                    <td class="px-4 py-2 text-right font-medium text-slate-800"><?php echo number_format((int)$ac['hits_count']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>
</body>
</html>
