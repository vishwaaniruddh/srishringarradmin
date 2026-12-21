<?php
namespace Services;

/**
 * Gemini-powered SEO Agency Engine for Sri Shringarr (Sell & Rent + Mumbai Showroom).
 * Uses Gemini's smart Pro reasoning model for strategy/audits/blogs/chat and fast Flash
 * for bulk product optimization, with full automatic fallback and attempt logging.
 */
class SeoGeminiService
{
    private string $apiKey;

    /** Smart reasoning chain (strategy, technical audits, blogs, category copy, director chat) */
    private array $smartModels = [
        'gemini-3.1-pro-preview',
        'gemini-pro-latest',
        'gemini-3.5-flash',
        'gemini-flash-latest',
    ];

    /** Fast structured-output chain (bulk product metadata optimization) */
    private array $fastModels = [
        'gemini-3.5-flash',
        'gemini-flash-latest',
        'gemini-pro-latest',
    ];

    public function __construct(?string $apiKey = null)
    {
        if ($apiKey !== null && $apiKey !== '') {
            $this->apiKey = $apiKey;
            return;
        }
        $secretsPath = __DIR__ . '/../Config/secrets.php';
        $secrets = file_exists($secretsPath) ? include $secretsPath : [];
        $this->apiKey = (string)($secrets['GEMINI_API_KEY'] ?? '');
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    /**
     * Execute a Gemini prompt with automatic model fallback and detailed attempt telemetry.
     */
    public function generate(
        string $prompt,
        bool $expectJson = false,
        float $temperature = 0.4,
        int $timeout = 60,
        string $tier = 'smart'
    ): array {
        $models = ($tier === 'fast') ? $this->fastModels : $this->smartModels;
        $requestedModel = $models[0];
        $attempts = [];
        $tStartTotal = microtime(true);

        if (!$this->isConfigured()) {
            return [
                'ok' => false,
                'error' => 'Gemini API Key is not configured in new_admin/Config/secrets.php.',
                'model_requested' => $requestedModel,
                'model' => '',
                'attempts' => [],
                'latency_ms' => 0,
                'used_fallback' => false,
            ];
        }

        $generationConfig = [
            'temperature' => $temperature,
            'maxOutputTokens' => 4096,
        ];
        if ($expectJson) {
            $generationConfig['responseMimeType'] = 'application/json';
        }

        $lastError = 'Unknown Gemini API error';
        foreach ($models as $idx => $model) {
            $t0 = microtime(true);
            $modelGenConfig = $generationConfig;
            if ($tier === 'fast' && str_contains($model, 'flash') && !str_contains($model, 'lite')) {
                $modelGenConfig['thinkingConfig'] = ['thinkingBudget' => 0];
            }
            $modelPayload = json_encode([
                'contents' => [
                    [
                        'parts' => [['text' => $prompt]]
                    ]
                ],
                'generationConfig' => $modelGenConfig,
            ]);
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($this->apiKey);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => $modelPayload,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $response = curl_exec($ch);
            $curlErr = curl_error($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if (PHP_VERSION_ID < 80000) curl_close($ch);
            unset($ch);
            $attemptMs = (int)round((microtime(true) - $t0) * 1000);

            if ($curlErr) {
                $lastError = "cURL error ({$model}): {$curlErr}";
                $attempts[] = ['model' => $model, 'status' => 'curl_error', 'http_code' => 0, 'ms' => $attemptMs, 'error' => $curlErr];
                continue;
            }
            if ($httpCode !== 200) {
                $decodedErr = json_decode((string)$response, true);
                $msg = $decodedErr['error']['message'] ?? "HTTP {$httpCode}";
                $lastError = "{$model}: {$msg}";
                $attempts[] = ['model' => $model, 'status' => 'http_error', 'http_code' => $httpCode, 'ms' => $attemptMs, 'error' => $msg];
                continue;
            }

            $decoded = json_decode((string)$response, true);
            $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $usage = $decoded['usageMetadata'] ?? [];
            if ($text === '') {
                $lastError = "{$model}: Empty response from Gemini.";
                $attempts[] = ['model' => $model, 'status' => 'empty_response', 'http_code' => $httpCode, 'ms' => $attemptMs, 'error' => 'Empty text'];
                continue;
            }

            if ($expectJson) {
                $parsed = $this->parseJsonResponse($text);
                if ($parsed === null) {
                    $lastError = "{$model}: Could not parse JSON from Gemini response.";
                    $attempts[] = ['model' => $model, 'status' => 'json_parse_error', 'http_code' => $httpCode, 'ms' => $attemptMs, 'error' => 'Invalid JSON'];
                    continue;
                }
                $attempts[] = ['model' => $model, 'status' => 'ok', 'http_code' => 200, 'ms' => $attemptMs];
                return [
                    'ok' => true,
                    'model_requested' => $requestedModel,
                    'model' => $model,
                    'used_fallback' => ($idx > 0),
                    'attempts' => $attempts,
                    'data' => $parsed,
                    'raw' => $text,
                    'tokens' => (int)($usage['totalTokenCount'] ?? 0),
                    'latency_ms' => (int)round((microtime(true) - $tStartTotal) * 1000),
                ];
            }

            $attempts[] = ['model' => $model, 'status' => 'ok', 'http_code' => 200, 'ms' => $attemptMs];
            return [
                'ok' => true,
                'model_requested' => $requestedModel,
                'model' => $model,
                'used_fallback' => ($idx > 0),
                'attempts' => $attempts,
                'text' => $text,
                'tokens' => (int)($usage['totalTokenCount'] ?? 0),
                'latency_ms' => (int)round((microtime(true) - $tStartTotal) * 1000),
            ];
        }

        return [
            'ok' => false,
            'error' => $lastError,
            'model_requested' => $requestedModel,
            'model' => '',
            'used_fallback' => count($attempts) > 1,
            'attempts' => $attempts,
            'latency_ms' => (int)round((microtime(true) - $tStartTotal) * 1000),
        ];
    }

    private function parseJsonResponse(string $text): ?array
    {
        $clean = trim($text);
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*|\s*```$/s', '', $clean);
            $clean = trim((string)$clean);
        }
        $decoded = json_decode($clean, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }
        if (preg_match('/(\{.*\}|\[.*\])/s', $clean, $m)) {
            $decoded = json_decode($m[1], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }
        return null;
    }

    private function brandContext(): string
    {
        $today = date('F j, Y');
        $year = date('Y');
        return "Brand: Sri Shringarr Fashion Studio (https://srishringarr.com)\n"
            . "Current Date: {$today} (Current Year: {$year} — NEVER reference past years like 2024 as upcoming).\n"
            . "Business Model: Dual E-Commerce — BOTH Rent & Buy luxury Indian Bridal Jewellery, Kundan/Polki/AD Sets, Designer Lehenga Cholis, Evening Gowns, Trail Gowns, and Indo-Western Outfits.\n"
            . "Showroom Location: Shyamkamal Building B, Wing B-1, Flat 104, First Floor, Agarwal Market, Vile Parle East, Mumbai - 400057, India.\n"
            . "Audience: Indian brides, bridesmaids, wedding guests in Mumbai (local rental showroom) & across India (online buy/rent delivery).\n";
    }

    public function optimizeProductSeo(array $product): array
    {
        $typeLabel = ($product['type'] === 'garments') ? 'Designer Outfit / Garment' : 'Bridal / Fashion Jewellery';
        $rentPrice = $product['rent_price'] ?? '';
        $salePrice = $product['sales_price'] ?? '';
        $availability = $product['availability'] ?? 'both';
        $colors = $product['brand_color'] ?? '';
        $category = $product['category_name'] ?? '';
        $currentName = trim((string)($product['name'] ?? ''));
        $isPlaceholderName = ($currentName === '' || strlen($currentName) < 6 || is_numeric($currentName));

        $prompt = $this->brandContext() . "\n"
            . "Act as a Senior E-Commerce SEO Specialist. Optimize this product for Google Search (supporting BOTH Rent and Buy intent where applicable):\n"
            . "- Type: {$typeLabel}\n"
            . "- SKU: " . ($product['code'] ?? '') . "\n"
            . "- Current Name: {$currentName}" . ($isPlaceholderName ? " (PLACEHOLDER — needs a real descriptive SEO product name!)" : "") . "\n"
            . "- Category: {$category}\n"
            . "- Availability: {$availability}\n"
            . "- Rent Price (INR): {$rentPrice}\n"
            . "- Sale Price (INR): {$salePrice}\n"
            . "- Colors: {$colors}\n"
            . "- Current Description: " . substr(strip_tags((string)($product['description'] ?? '')), 0, 500) . "\n\n"
            . "Return ONLY a valid JSON object with these exact keys:\n"
            . "{\n"
            . "  \"suggested_name\": \"Clear 8-14 word descriptive product title (no SKU, simple natural English)\",\n"
            . "  \"meta_title\": \"SEO title <= 60 chars ending with | Sri Shringarr (include Rent/Buy hook if fits)\",\n"
            . "  \"meta_description\": \"Compelling 135-155 char description mentioning style, Rent/Buy, and Mumbai/online delivery\",\n"
            . "  \"focus_keyword\": \"Primary 3-5 word search keyword\",\n"
            . "  \"meta_keywords\": \"8-12 comma-separated high-intent rent & buy keywords\",\n"
            . "  \"short_desc\": \"1-2 crisp sentences (max 180 chars) highlighting craftsmanship, occasion, and rent/buy value\",\n"
            . "  \"product_desc\": \"Rich 80-120 word product description with Key Features (Fabric/Material, Color, Occasion, Rental & Purchase Availability)\",\n"
            . "  \"image_alt\": \"Descriptive alt text <= 110 chars for the main product image\",\n"
            . "  \"seo_score\": 88\n"
            . "}";

        return $this->generate($prompt, true, 0.35, 45, 'fast');
    }

    /**
     * Optimize a batch of up to 12 products in a single structured Gemini Flash call
     * so thousands of SKUs can be processed quickly without per-item latency.
     */
    public function optimizeProductsBatch(array $products): array
    {
        if (empty($products)) {
            return ['ok' => false, 'error' => 'Empty product batch.'];
        }

        $itemsInput = [];
        foreach ($products as $p) {
            $currentName = trim((string)($p['name'] ?? ''));
            $rawDesc = trim(strip_tags((string)($p['description'] ?? '')));
            $itemsInput[] = [
                'id' => (int)$p['id'],
                'type' => ($p['type'] === 'garments') ? 'garments' : 'jewellery',
                'sku' => (string)($p['code'] ?? ''),
                'name' => $currentName,
                'needs_name' => ($currentName === '' || strlen($currentName) < 6 || is_numeric($currentName)),
                'category' => (string)($p['category_name'] ?? ''),
                'availability' => (string)($p['availability'] ?? 'both'),
                'rent_inr' => (string)($p['rent_price'] ?? ''),
                'sale_inr' => (string)($p['sales_price'] ?? ''),
                'colors' => (string)($p['brand_color'] ?? ''),
                'needs_desc' => (mb_strlen($rawDesc) < 80),
                'desc_snippet' => mb_substr($rawDesc, 0, 260),
            ];
        }

        $prompt = $this->brandContext() . "\n"
            . "Act as a Senior E-Commerce SEO Specialist. Optimize EVERY item in this JSON array for Google Search (supporting BOTH Rent & Buy intent where applicable).\n"
            . "Input Products JSON:\n"
            . json_encode($itemsInput, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n"
            . "Rules:\n"
            . "- Return ONLY a valid JSON object: {\"items\": [ ... ]} containing one entry per input product matching its exact `id` and `type`.\n"
            . "- If `needs_name` is true, provide a clear 8-14 word descriptive `suggested_name` (no SKU); otherwise keep/lightly polish the existing name.\n"
            . "- `meta_title`: SEO title <= 60 chars ending with `| Sri Shringarr` (include Rent/Buy hook if fits).\n"
            . "- `meta_description`: Compelling 135-155 char description mentioning style, Rent/Buy, and Mumbai/pan-India delivery.\n"
            . "- `focus_keyword`: 3-5 word primary search phrase.\n"
            . "- `meta_keywords`: 8-12 comma-separated high-intent rent & buy keywords.\n"
            . "- `short_desc`: 1-2 crisp sentences <= 180 chars.\n"
            . "- `product_desc`: Rich 75-110 word product description with Key Features (Material/Craftsmanship, Color, Occasion, Rent & Buy Availability).\n"
            . "- `seo_score`: integer 85-95.\n"
            . "Schema per item: {\"id\":123,\"type\":\"jewellery\",\"suggested_name\":\"...\",\"meta_title\":\"...\",\"meta_description\":\"...\",\"focus_keyword\":\"...\",\"meta_keywords\":\"...\",\"short_desc\":\"...\",\"product_desc\":\"...\",\"seo_score\":90}";

        return $this->generate($prompt, true, 0.35, 75, 'fast');
    }

    private function languageInstruction(string $langMode): string
    {
        return match ($langMode) {
            'all_indian' => 'Include BOTH English search terms AND high-volume Indian wedding queries in Hinglish (Romanized Hindi e.g. "shadi ka lehenga rent mumbai", "dulhan jewellery kiraye par"), Hindi Devanagari ("शादी का लहंगा किराए पर मुंबई", "दुल्हन ज्वेलरी"), Marathi ("नवरीचा लेहेंगा भाड्याने मुंबई", "lagnasathi dagine rent"), and Gujarati ("લગ્ન માટે ચણિયા ચોळी ભાડે", "bridal chaniya choli rent mumbai").',
            'en_hindi' => 'Include BOTH English search terms AND Hindi Google search queries in BOTH Romanized Hinglish (e.g. "shadi ka lehenga kiraye par mumbai", "dulhan set rent") AND Devanagari script (e.g. "शादी का लहंगा किराए पर", "दुल्हन गहने किराए पर").',
            'en_marathi' => 'Include BOTH English search terms AND Marathi Mumbai-local Google search queries in BOTH Romanized Marathi (e.g. "lagnasathi lehenga bhadyane mumbai", "navriche dagine rent vile parle") AND Devanagari script (e.g. "नवरीचा लेहेंगा भाड्याने मुंबई", "लग्नाचे दागिने भाड्याने").',
            'en_gujarati' => 'Include BOTH English search terms AND Gujarati wedding Google search queries in BOTH Romanized Gujarati (e.g. "lagna mate chaniya choli rent mumbai", "bridal jewellery bhade") AND Gujarati script (e.g. "લગ્ન માટે ચણિયા ચોळी ભાડે", "બ્રાઇડલ જ્વેલરી ભાડે").',
            'en_hinglish' => 'Include BOTH English search terms AND everyday Hinglish / Romanized Indian wedding queries people type on Google India (e.g. "shadi ka lehenga rent mumbai", "dulhan jewellery kiraye par", "sangeet outfit bhade pe", "lagnasathi lehenga").',
            default => 'Focus on natural, high-intent English wedding & fashion Google searches.',
        };
    }

    public function generateKeywordStrategy(
        string $topic,
        string $intent = 'both',
        string $city = 'Mumbai',
        string $langMode = 'en_hinglish',
        string $scope = 'category',
        ?array $product = null
    ): array {
        $langNote = $this->languageInstruction($langMode);
        $targetBlock = "- Research Scope: {$scope}\n- Topic / Category: {$topic}\n";
        if ($scope === 'product' && !empty($product)) {
            $targetBlock .= "- Target Product ID: " . ($product['id'] ?? '') . " (" . ($product['type'] ?? '') . ")\n"
                . "- Product SKU: " . ($product['code'] ?? '') . "\n"
                . "- Product Name: " . ($product['name'] ?? '') . "\n"
                . "- Category: " . ($product['category_name'] ?? '') . "\n"
                . "- Rent INR: " . ($product['rent_price'] ?? '') . " | Buy INR: " . ($product['sales_price'] ?? '') . "\n"
                . "- Colors: " . ($product['brand_color'] ?? '') . "\n"
                . "- Snippet: " . mb_substr(strip_tags((string)($product['description'] ?? '')), 0, 220) . "\n";
        }

        $prompt = $this->brandContext() . "\n"
            . "Act as a Multilingual Indian E-Commerce SEO Keyword Strategist. Create a practical, high-converting Google Search keyword plan for:\n"
            . $targetBlock
            . "- Target Intent: {$intent} (rent, sell, or both)\n"
            . "- Primary City for Local SEO: {$city}\n"
            . "- Language & Script Target: {$langNote}\n\n"
            . "Return ONLY valid JSON with these exact keys:\n"
            . "{\n"
            . "  \"summary\": \"2-3 sentence plain-English strategic takeaway explaining how these keywords help rank on Google for {$city} and multi-language searches\",\n"
            . "  \"rental_keywords\": [{\"keyword\": \"...\", \"intent\": \"Local Rental\", \"priority\": \"High\", \"target_page\": \"Product / Category Page\"}],\n"
            . "  \"purchase_keywords\": [{\"keyword\": \"...\", \"intent\": \"Transactional Buy\", \"priority\": \"High\", \"target_page\": \"Product / Category Page\"}],\n"
            . "  \"informational_keywords\": [{\"keyword\": \"...\", \"intent\": \"Blog / Guide\", \"priority\": \"Medium\", \"target_page\": \"Blog Article\"}],\n"
            . "  \"multilingual_keywords\": [{\"keyword\": \"...\", \"language\": \"Hinglish / Hindi / Marathi / Gujarati\", \"transliteration\": \"Romanized version if non-Latin\", \"intent\": \"Local Rent / Buy\"}],\n"
            . "  \"flat_keywords\": [\"keyword1\", \"keyword2\", \"...\"]\n"
            . "}\n"
            . "Include 5-7 keywords per bucket (20-26 total across English + requested languages) and put ALL keywords combined into `flat_keywords`.";

        return $this->generate($prompt, true, 0.4, 60, 'smart');
    }

    public function generateCategorySeoPackage(string $categoryName, string $type, string $targetCity = 'Mumbai', string $langMode = 'en_hinglish', string $canonicalSlug = ''): array
    {
        $langNote = $this->languageInstruction($langMode);
        $slugRule = $canonicalSlug !== '' ? "Use exact URL slug '{$canonicalSlug}'." : 'lowercase-hyphen-slug';
        $prompt = $this->brandContext() . "\n"
            . "Act as an On-Page & Multilingual Local SEO Expert. Generate a complete SEO landing page package for '{$categoryName}' ({$type}, route: {$canonicalSlug}) targeting {$targetCity} + pan-India:\n"
            . "- Language Strategy for keywords & copy cues: {$langNote}\n\n"
            . "Return ONLY valid JSON with these exact keys:\n"
            . "{\n"
            . "  \"url_slug\": \"{$slugRule}\",\n"
            . "  \"h1\": \"Compelling H1 heading including Rent & Buy where commercial\",\n"
            . "  \"meta_title\": \"<= 60 chars SEO title ending with | Sri Shringarr\",\n"
            . "  \"meta_description\": \"135-155 chars CTA meta description\",\n"
            . "  \"focus_keyword\": \"Primary keyword\",\n"
            . "  \"meta_keywords\": \"12-18 comma-separated English + Hinglish/regional search keywords matching the language strategy\",\n"
            . "  \"intro_copy_html\": \"<p>...</p><p>...</p> (180-250 words helpful page/category copy mentioning occasions, styling, Vile Parle East Mumbai showroom Tue-Sun 11 AM-8 PM closed Monday, WhatsApp +91 74004 13163, and pan-India delivery)\",\n"
            . "  \"faqs\": [{\"question\": \"...\", \"answer\": \"...\"}]\n"
            . "}\n"
            . "Include 4 high-intent rental & purchase FAQs.";

        return $this->generate($prompt, true, 0.4, 60, 'smart');
    }

    /**
     * Optimize a batch of up to 5 canonical category/page routes in one Gemini call.
     */
    public function optimizeCategoriesBatch(array $routes, string $targetCity = 'Mumbai', string $langMode = 'en_hinglish'): array
    {
        if (empty($routes)) {
            return ['ok' => false, 'error' => 'Empty category batch.'];
        }
        $langNote = $this->languageInstruction($langMode);
        $routesJson = json_encode($routes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $prompt = $this->brandContext() . "\n"
            . "Act as a Senior E-Commerce SEO Specialist. Generate complete, unique on-page SEO packages for EVERY canonical route in this array.\n"
            . "Target City: {$targetCity} + Pan-India delivery. Studio closed Mondays (open Tue-Sun 11 AM - 8 PM), WhatsApp +91 74004 13163.\n"
            . "Language Strategy for `meta_keywords`: {$langNote}\n"
            . "Input Routes JSON:\n{$routesJson}\n\n"
            . "Rules:\n"
            . "- Return ONLY valid JSON: {\"items\": [ ... ]} with one object per input route keeping its EXACT `slug` and `page_type`.\n"
            . "- `meta_title`: <= 60 chars ending with `| Sri Shringarr` (include Rent & Buy on commercial pages).\n"
            . "- `meta_description`: 135-155 chars compelling CTA mentioning Rent & Buy + Mumbai/India.\n"
            . "- `h1`: Clear H1 matching Rent & Buy intent where applicable.\n"
            . "- `focus_keyword`: 3-5 word primary keyword.\n"
            . "- `meta_keywords`: 10-15 comma-separated keywords (English + requested languages).\n"
            . "- `intro_copy_html`: 2 crisp paragraphs (<p>...</p><p>...</p>, ~120-160 words) describing the page/collection naturally.\n"
            . "- `faqs`: 2 concise Q&A pairs [{\"question\":\"...\",\"answer\":\"...\"}].\n"
            . "Schema per item: {\"slug\":\"/bridal/lehenga-choli\",\"page_type\":\"category\",\"h1\":\"...\",\"meta_title\":\"...\",\"meta_description\":\"...\",\"focus_keyword\":\"...\",\"meta_keywords\":\"...\",\"intro_copy_html\":\"...\",\"faqs\":[{\"question\":\"...\",\"answer\":\"...\"}]}";

        return $this->generate($prompt, true, 0.35, 75, 'fast');
    }

    public function analyzeTechnicalCrawl(array $crawlMetrics): array
    {
        $metricsJson = json_encode($crawlMetrics, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $prompt = $this->brandContext() . "\n"
            . "Act as a Technical SEO Auditor. Analyze this live crawl snapshot and produce a clear, plain-English fix report.\n"
            . "Strictly base every finding on the extracted snapshot fields below (including og_title, og_description, og_image, og_url, twitter_card, json_ld_types, has_local_business_schema, local_business_has_address, local_business_has_phone_hours). Do NOT flag any tag or schema as 'potentially missing' or 'needs verification' if its snapshot field is populated/true.\n"
            . "Crawl Snapshot:\n{$metricsJson}\n\n"
            . "Return ONLY valid JSON:\n"
            . "{\n"
            . "  \"technical_score\": 72,\n"
            . "  \"grade\": \"B\",\n"
            . "  \"critical_issues\": [{\"issue\": \"...\", \"impact\": \"High\", \"fix\": \"Exact actionable fix in plain English\"}],\n"
            . "  \"warnings\": [{\"issue\": \"...\", \"impact\": \"Medium\", \"fix\": \"Exact actionable fix in plain English\"}],\n"
            . "  \"passed_checks\": [\"...\"],\n"
            . "  \"quick_wins_summary\": \"2-3 sentence executive summary explaining what to do next\"\n"
            . "}";

        return $this->generate($prompt, true, 0.25, 60, 'smart');
    }

    public function generateBlogPost(
        string $topic,
        string $focusKeyword,
        string $targetAudience = 'Brides & Wedding Shoppers in Mumbai and India',
        array $featuredProducts = []
    ): array {
        $productContext = '';
        if (!empty($featuredProducts)) {
            $productLines = [];
            foreach ($featuredProducts as $idx => $p) {
                $num = $idx + 1;
                $rent = (float)($p['rent_price'] ?? 0) > 0 ? 'Rent INR ' . number_format((float)$p['rent_price']) : '';
                $buy = (float)($p['sales_price'] ?? 0) > 0 ? 'Buy INR ' . number_format((float)$p['sales_price']) : '';
                $priceStr = implode(' | ', array_filter([$rent, $buy]));
                $productLines[] = "{$num}. {$p['name']} ({$p['category_name']}) — {$priceStr} | URL: {$p['product_url']}";
            }
            $productContext = "\nFeatured Live Sri Shringarr Catalog Pieces to weave into the article:\n"
                . implode("\n", $productLines) . "\n"
                . "Include the exact placeholder marker [[PRODUCT_SHOWCASE]] once inside the body (after the 2nd or 3rd section) so visual product photo cards render right there.\n";
        }

        $prompt = $this->brandContext() . "\n"
            . "Act as a Luxury Indian Bridal Fashion Magazine Editor & SEO Strategist.\n"
            . "Write an engaging, vivid, human-sounding editorial blog guide (never dry, robotic, or repetitive) that inspires both Rentals and Purchases:\n"
            . "- Topic: {$topic}\n"
            . "- Focus Keyword: {$focusKeyword}\n"
            . "- Target Readers: {$targetAudience}\n"
            . $productContext . "\n"
            . "Editorial & Formatting Rules:\n"
            . "1. Open with a relatable wedding-planning hook that captures emotions, lighting, photos, or budget reality.\n"
            . "2. Use short readable paragraphs (2-3 sentences max), compelling <h2> & <h3> section headings, and scannable bullet points (<ul><li>).\n"
            . "3. Include ONE highlight box <div class=\"blog-callout\"><strong>Stylist Pro Tip:</strong> ...</div> with insider styling/fitting advice.\n"
            . "4. Include ONE clean HTML <table> (e.g., Occasion / Outfit / Jewellery Pairing / Rent vs. Buy Value) to make the post genuinely visual and practical.\n"
            . "5. Naturally weave in Vile Parle East Mumbai showroom trials, 3-day hygiene-assured rentals, and pan-India delivery.\n\n"
            . "Return ONLY valid JSON:\n"
            . "{\n"
            . "  \"title\": \"Intriguing magazine-worthy SEO title <= 70 chars\",\n"
            . "  \"slug\": \"url-friendly-slug\",\n"
            . "  \"meta_title\": \"<= 60 chars\",\n"
            . "  \"meta_description\": \"140-155 chars\",\n"
            . "  \"keywords\": \"comma-separated keywords\",\n"
            . "  \"content_html\": \"Full structured rich HTML article (750-1000 words with <h2>, <h3>, <p>, <div class='blog-callout'>, <table>, <ul><li>, and [[PRODUCT_SHOWCASE]] token)\",\n"
            . "  \"image_prompt\": \"Visual editorial photography prompt (16:9 luxury Indian bridal aesthetic, no text/words)\",\n"
            . "  \"internal_links_suggestions\": [\"/bridal\", \"/jewellery\", \"/shop\"]\n"
            . "}";

        return $this->generate($prompt, true, 0.6, 80, 'smart');
    }

    /**
     * Generate a luxury editorial blog cover image using Gemini Image generation and save to yn/uploads/blogs/YYYY/MM/.
     */
    public function generateBlogCoverImage(string $topic, string $customPrompt = ''): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Gemini API key missing'];
        }

        $visualPrompt = trim($customPrompt) !== ''
            ? trim($customPrompt)
            : "Ultra-realistic editorial luxury Indian bridal fashion magazine photograph capturing: {$topic}. Ornate Kundan jewellery, rich embroidered couture silhouette, warm candlelight and palace backdrop, shallow depth of field, crisp natural textures. Zero text, zero typography, zero watermarks, 16:9 hero banner composition.";

        $imageModels = ['gemini-3.1-flash-image', 'gemini-2.5-flash-image'];
        $lastErr = '';

        foreach ($imageModels as $model) {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . urlencode($this->apiKey);
            $payload = json_encode([
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $visualPrompt]
                        ]
                    ]
                ]
            ]);

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_TIMEOUT => 45,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $response = (string)curl_exec($ch);
            $curlErr = curl_error($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            @curl_close($ch);

            if ($curlErr || $httpCode !== 200) {
                $errObj = json_decode($response, true);
                $lastErr = $curlErr ?: ($errObj['error']['message'] ?? "HTTP {$httpCode}");
                continue;
            }

            $decoded = json_decode($response, true);
            $parts = $decoded['candidates'][0]['content']['parts'] ?? [];
            $b64 = '';
            $mime = 'image/jpeg';
            foreach ($parts as $part) {
                if (!empty($part['inlineData']['data'])) {
                    $b64 = (string)$part['inlineData']['data'];
                    $mime = (string)($part['inlineData']['mimeType'] ?? 'image/jpeg');
                    break;
                }
            }

            if ($b64 === '') {
                $lastErr = 'No image payload returned from ' . $model;
                continue;
            }

            $binary = base64_decode($b64);
            if ($binary === false || strlen($binary) < 512) {
                $lastErr = 'Corrupt image payload from ' . $model;
                continue;
            }

            $ext = str_contains(strtolower($mime), 'png') ? 'png' : (str_contains(strtolower($mime), 'webp') ? 'webp' : 'jpg');
            $year = date('Y');
            $month = date('m');
            $uploadDir = __DIR__ . "/../../yn/uploads/blogs/{$year}/{$month}";
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }
            $fileName = uniqid('blog_cover_') . '.' . $ext;
            $fullPath = $uploadDir . '/' . $fileName;
            if (@file_put_contents($fullPath, $binary) === false) {
                return ['ok' => false, 'error' => 'Failed writing image file to disk'];
            }

            $relPath = "uploads/blogs/{$year}/{$month}/{$fileName}";
            return [
                'ok' => true,
                'relative_path' => $relPath,
                'image_url' => 'https://srishringarr.com/yn/' . $relPath,
                'model' => $model,
            ];
        }

        return ['ok' => false, 'error' => $lastErr ?: 'All image models failed'];
    }

    /**
     * Build attractive visual HTML cards for featured catalog products inside blog articles.
     */
    public static function enrichBlogHtmlWithProducts(string $html, array $featuredProducts): string
    {
        if (empty($featuredProducts)) {
            return str_replace('[[PRODUCT_SHOWCASE]]', '', $html);
        }

        $cardsHtml = "<div class=\"blog-product-showcase\">"
            . "<h3>Shop &amp; Rent These Featured Looks from Sri Shringarr</h3>"
            . "<div class=\"blog-product-grid\">";

        foreach (array_slice($featuredProducts, 0, 3) as $p) {
            $name = htmlspecialchars((string)($p['name'] ?? ''), ENT_QUOTES, 'UTF-8');
            $cat = htmlspecialchars((string)($p['category_name'] ?? 'Collection'), ENT_QUOTES, 'UTF-8');
            $imgUrl = htmlspecialchars((string)($p['image_url'] ?? ''), ENT_QUOTES, 'UTF-8');
            $prodUrl = htmlspecialchars((string)($p['product_url'] ?? 'https://www.srishringarr.com/shop'), ENT_QUOTES, 'UTF-8');
            $rent = (float)($p['rent_price'] ?? 0);
            $sale = (float)($p['sales_price'] ?? 0);

            $priceBadges = [];
            if ($rent > 0) $priceBadges[] = 'Rent &#8377;' . number_format($rent);
            if ($sale > 0) $priceBadges[] = 'Buy &#8377;' . number_format($sale);
            $priceText = !empty($priceBadges) ? implode(' &bull; ', $priceBadges) : 'Available Online &amp; In-Store';

            $cardsHtml .= "<a href=\"{$prodUrl}\" class=\"blog-product-card\" target=\"_blank\" rel=\"noopener\">"
                . ($imgUrl !== '' ? "<div class=\"blog-product-thumb\"><img src=\"{$imgUrl}\" alt=\"{$name}\" loading=\"lazy\" /></div>" : '')
                . "<div class=\"blog-product-info\">"
                . "<span class=\"blog-product-cat\">{$cat}</span>"
                . "<strong class=\"blog-product-name\">{$name}</strong>"
                . "<span class=\"blog-product-price\">{$priceText}</span>"
                . "<span class=\"blog-product-cta\">View Look &rarr;</span>"
                . "</div>"
                . "</a>";
        }
        $cardsHtml .= "</div></div>";

        if (str_contains($html, '[[PRODUCT_SHOWCASE]]')) {
            return str_replace('[[PRODUCT_SHOWCASE]]', $cardsHtml, $html);
        }

        // If Gemini omitted token and article has no catalog images yet, inject before final heading or at bottom
        if (!str_contains($html, 'blog-product-showcase') && !str_contains($html, '<img')) {
            $pos = strrpos($html, '<h2');
            if ($pos !== false && $pos > 300) {
                return substr($html, 0, $pos) . $cardsHtml . "\n" . substr($html, $pos);
            }
            return $html . "\n" . $cardsHtml;
        }

        return $html;
    }

    public function generateGbpContent(string $mode, string $context): array
    {
        $prompt = $this->brandContext() . "\n"
            . "Act as a Local SEO Specialist for Google Business Profile (Vile Parle East, Mumbai showroom).\n"
            . "Task Mode: {$mode}\n"
            . "Context / Details: {$context}\n\n"
            . "Return ONLY valid JSON:\n"
            . "{\n"
            . "  \"gbp_post_title\": \"Short update headline\",\n"
            . "  \"gbp_post_body\": \"120-180 word Google Business Profile update with local Mumbai/Vile Parle keywords and clear Call/Visit/Book CTA\",\n"
            . "  \"cta_type\": \"BOOK | LEARN_MORE | CALL\",\n"
            . "  \"review_reply_template\": \"Warm, keyword-rich reply to customer review\",\n"
            . "  \"qa_pairs\": [{\"question\": \"...\", \"answer\": \"...\"}]\n"
            . "}";

        return $this->generate($prompt, true, 0.45, 60, 'smart');
    }

    public function generateAgencyActionPlan(array $healthStats, array $pendingChecklist, array $liveDbContext = []): array
    {
        $statsJson = json_encode($healthStats, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $liveJson = json_encode($liveDbContext, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $tasksList = implode("\n", array_map(fn($t) => "- [{$t['phase']}] {$t['title']} ({$t['status']})", array_slice($pendingChecklist, 0, 25)));

        $prompt = $this->brandContext() . "\n"
            . "Platform Architecture: Custom PHP/React storefront (https://srishringarr.com) + Custom PHP Admin (/new_admin). NEVER mention Shopify or WordPress.\n"
            . "Act as a Senior Growth & Technical SEO Strategist. Analyze BOTH the catalog health AND the deep live DB telemetry (duplicate-name cannibalization, >60-char truncating meta titles, 30-day high-view zero-cart product leaks, internal search gaps, high-ticket bridal lehengas, and previously completed AI SEO Agent runs).\n"
            . "CRITICAL RULE: Check `completed_work_history` and `healthStats` first. Do NOT repeat basic beginner advice for metrics already at 0 or completed! Give ADVANCED, data-backed next-level actions citing exact SKU IDs, product counts, search queries, and conversion leaks.\n\n"
            . "Live Catalog & SEO Stats:\n{$statsJson}\n\n"
            . "Deep Store Telemetry (Analytics, Cannibalization, Title Lengths, History):\n{$liveJson}\n\n"
            . "Checklist Items:\n{$tasksList}\n\n"
            . "Return ONLY valid JSON:\n"
            . "{\n"
            . "  \"executive_summary\": \"3-4 crisp sentences summarizing what is already optimized and the highest-ROI advanced bottlenecks (cannibalization, SERP CTR, funnel drop-offs, Merchant/Reviews)\",\n"
            . "  \"priority_score_estimate\": 85,\n"
            . "  \"top_5_actions_this_week\": [{\"action\": \"Advanced data-backed step citing real IDs/counts\", \"reason\": \"Measurable revenue/ranking impact\", \"expected_impact\": \"High | Medium\", \"module_tab\": \"products | keywords | technical | schema | blogs | director\"}],\n"
            . "  \"30_60_90_plan\": {\"day_30\": \"...\", \"day_60\": \"...\", \"day_90\": \"...\"}\n"
            . "}";

        return $this->generate($prompt, true, 0.3, 60, 'smart');
    }

    public function chatWithDirector(
        string $userMessage,
        array $healthStats,
        array $liveDbContext = [],
        array $history = []
    ): array {
        $statsJson = json_encode($healthStats, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $liveDbJson = json_encode($liveDbContext, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $historyText = '';
        if (!empty($history)) {
            $hLines = [];
            foreach ($history as $turn) {
                if (!is_array($turn)) continue;
                $role = ($turn['role'] ?? 'user') === 'assistant' ? 'SEO Director' : 'Store Owner';
                $txt = trim(substr((string)($turn['text'] ?? ''), 0, 600));
                if ($txt !== '') $hLines[] = "{$role}: {$txt}";
            }
            if (!empty($hLines)) {
                $historyText = "\nRecent Conversation:\n" . implode("\n", $hLines) . "\n";
            }
        }

        $prompt = $this->brandContext() . "\n"
            . "Platform Architecture: Custom PHP/React e-commerce storefront (https://srishringarr.com) + Custom PHP MVC Admin (/new_admin). It is NOT Shopify, WooCommerce, or WordPress — never mention Shopify/WordPress.\n"
            . "Admin Controls Available: 'AI SEO Agency Agent' -> Overview, Product Auto-SEO (filters: needs_seo, missing_keywords, missing_images, weak_names, missing_desc, missing_meta), Keyword Researcher (Category-wise, Product-wise, Multi-Language EN/Hinglish/Hindi/Marathi/Gujarati), Live Technical Audit, Schema & Google Maps, AI Blog Writer; plus 'Google' menu -> Analytics, Merchant, Console.\n\n"
            . "CRITICAL ANALYSIS & DATA ACCESS RULES:\n"
            . "1. You HAVE direct read access to the live store MySQL database via Live DB Records JSON below (exact SKUs, IDs, duplicate names, >60-char titles, 30d analytics product views vs cart adds, search queries, draft blogs, POS stock, and `completed_work_history`). NEVER claim you lack database access.\n"
            . "2. Check `completed_work_history` and `healthStats` FIRST. The owner has ALREADY run AI SEO Director multiple times and fixed most basics (`health_score`, `missing_meta_title`, `missing_meta_desc`). DO NOT repeat basic checklists if those are done or `0`.\n"
            . "3. Deliver **ADVANCED, data-backed growth strategies** from the live telemetry: (a) fixing `duplicate_product_names` keyword cannibalization (cite exact duplicate names & counts!), (b) trimming `overlong_meta_titles` (>60 chars) for higher Google CTR, (c) diagnosing `analytics_top_viewed_no_cart` high-view zero-cart CRO leaks (cite exact viewed SKUs & view counts!), (d) capturing `analytics_searches_top` / `analytics_searches_zero` demand + multilingual Hinglish/Marathi/Gujarati keywords, (e) GBP + Star Ratings (`aggregateRating`) + high-ticket lehenga internal links (`high_ticket_lehengas`).\n\n"
            . "Live Store SEO Snapshot:\n{$statsJson}\n\n"
            . "Live DB Records (Gaps, Cannibalization, Analytics Drop-Offs, Search Demand, History, POS Stock):\n{$liveDbJson}\n"
            . $historyText . "\n"
            . "Store Owner Question: {$userMessage}\n\n"
            . "Give clear, direct, data-backed guidance citing exact SKUs/IDs/names from the Live DB Records where relevant, tailored to Sri Shringarr's Rent + Buy business and Vile Parle East Mumbai showroom. "
            . "End with a short 'What to do next' 2-step recommendation.";

        return $this->generate($prompt, false, 0.35, 60, 'smart');
    }
}
