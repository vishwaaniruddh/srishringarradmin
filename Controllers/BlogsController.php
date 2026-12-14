<?php
namespace Controllers;

use Core\Controller;
use Models\SeoAgentModel;
use Services\SeoGeminiService;

class BlogsController extends Controller
{
    private SeoAgentModel $model;
    private SeoGeminiService $gemini;

    public function __construct()
    {
        $this->model = new SeoAgentModel();
        $this->gemini = new SeoGeminiService();
    }

    private function getJsonInput(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return $_POST ?? [];
    }

    public function index(): void
    {
        $search = trim((string)($_GET['q'] ?? ''));
        $editId = (int)($_GET['edit'] ?? 0);
        $editBlog = $editId > 0 ? $this->model->getBlogById($editId) : null;
        $blogs = $this->model->getBlogs(120, $search);

        $publishedCount = 0;
        foreach ($blogs as $b) {
            if ((int)($b['isPublished'] ?? 0) === 1) {
                $publishedCount++;
            }
        }

        $this->view('blogs/index', [
            'blogs' => $blogs,
            'search' => $search,
            'editBlog' => $editBlog,
            'openEditor' => ($editBlog !== null || !empty($_GET['new'])),
            'totalCount' => count($blogs),
            'publishedCount' => $publishedCount,
            'draftCount' => max(0, count($blogs) - $publishedCount),
            'geminiConfigured' => $this->gemini->isConfigured(),
        ]);
    }

    public function edit(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            $this->redirect('index.php?controller=blogs');
        }
        $this->redirect('index.php?controller=blogs&edit=' . $id);
    }

    public function save(): void
    {
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $title = trim((string)($in['title'] ?? ''));
        $slug = trim((string)($in['slug'] ?? ''));
        $image = trim((string)($in['image'] ?? ''));
        $content = (string)($in['content'] ?? '');
        $publish = !empty($in['is_published']) ? 1 : 0;

        if ($title === '') {
            $this->json(['ok' => false, 'error' => 'Blog title is required.'], 400);
        }
        if (trim(strip_tags($content)) === '') {
            $this->json(['ok' => false, 'error' => 'Blog content cannot be empty.'], 400);
        }

        if ($slug === '') {
            $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
        } else {
            $slug = strtolower(trim((string)preg_replace('/[^a-z0-9\-]+/i', '-', $slug), '-'));
        }

        if ($id > 0) {
            $ok = $this->model->updateBlogPost($id, $title, $content, $slug, $image, $publish);
            $blogId = $ok ? $id : 0;
        } else {
            $blogId = $this->model->saveBlogPost($title, $content, $slug, $publish, $image);
            $ok = ($blogId > 0);
        }

        if ($ok && $blogId > 0) {
            $metaTitle = trim((string)($in['meta_title'] ?? ''));
            $metaDesc = trim((string)($in['meta_description'] ?? ''));
            $metaKw = trim((string)($in['meta_keywords'] ?? ''));
            $focusKw = trim((string)($in['focus_keyword'] ?? ''));
            if ($metaTitle !== '' || $metaDesc !== '' || $focusKw !== '') {
                $this->model->savePageMeta(
                    'blog',
                    $slug !== '' ? $slug : ('blog-' . $blogId),
                    $metaTitle !== '' ? $metaTitle : substr($title, 0, 60),
                    $metaDesc,
                    $metaKw,
                    $focusKw,
                    90
                );
            }
        }

        $this->json([
            'ok' => $ok,
            'blog_id' => $blogId,
            'slug' => $slug,
            'error' => $ok ? null : 'Database write failed.',
        ], $ok ? 200 : 500);
    }

    public function togglePublish(): void
    {
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $publish = !empty($in['is_published']) ? 1 : 0;
        if ($id <= 0) {
            $this->json(['ok' => false, 'error' => 'Invalid blog ID'], 400);
        }
        $ok = $this->model->toggleBlogPublish($id, $publish);
        $this->json(['ok' => $ok, 'is_published' => $publish]);
    }

    public function delete(): void
    {
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) {
            $this->json(['ok' => false, 'error' => 'Invalid blog ID'], 400);
        }
        $ok = $this->model->deleteBlogPost($id);
        $this->json(['ok' => $ok]);
    }

    public function uploadImage(): void
    {
        if (empty($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->json(['ok' => false, 'error' => 'No valid image uploaded.'], 400);
        }

        $file = $_FILES['image'];
        if (($file['size'] ?? 0) > 6 * 1024 * 1024) {
            $this->json(['ok' => false, 'error' => 'Image size must be under 6 MB.'], 400);
        }

        $info = @getimagesize($file['tmp_name']);
        if (!$info || empty($info['mime'])) {
            $this->json(['ok' => false, 'error' => 'File is not a valid image.'], 400);
        }

        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        $ext = $mimeMap[strtolower((string)$info['mime'])] ?? '';
        if ($ext === '') {
            $this->json(['ok' => false, 'error' => 'Unsupported image format. Use JPG, PNG, or WebP.'], 400);
        }

        $year = date('Y');
        $month = date('m');
        $uploadDir = __DIR__ . "/../../yn/uploads/blogs/{$year}/{$month}";
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        $fileName = uniqid('blog_img_') . '.' . $ext;
        $destPath = $uploadDir . '/' . $fileName;
        if (!@move_uploaded_file($file['tmp_name'], $destPath)) {
            $this->json(['ok' => false, 'error' => 'Failed saving uploaded image.'], 500);
        }

        $relPath = "uploads/blogs/{$year}/{$month}/{$fileName}";
        $this->json([
            'ok' => true,
            'relative_path' => $relPath,
            'local_url' => "../yn/{$relPath}",
            'image_url' => SeoAgentModel::resolveImageUrl($relPath),
        ]);
    }

    public function aiGenerateCover(): void
    {
        $in = $this->getJsonInput();
        $topic = trim((string)($in['topic'] ?? 'Indian Bridal Lehenga & Kundan Jewellery Editorial'));
        $customPrompt = trim((string)($in['prompt'] ?? ''));

        $res = $this->gemini->generateBlogCoverImage($topic, $customPrompt);
        if (empty($res['ok'])) {
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Failed to generate image'], 500);
        }

        $this->json([
            'ok' => true,
            'relative_path' => $res['relative_path'],
            'local_url' => '../yn/' . $res['relative_path'],
            'image_url' => $res['image_url'],
            'model' => $res['model'] ?? 'gemini-3.1-flash-image',
        ]);
    }

    public function aiGenerateContent(): void
    {
        $in = $this->getJsonInput();
        $topic = trim((string)($in['topic'] ?? 'How to Style Bridal Jewellery & Lehenga on Rent in Mumbai'));
        $focusKeyword = trim((string)($in['focus_keyword'] ?? $topic));
        $audience = trim((string)($in['audience'] ?? 'Brides & Wedding Shoppers in Mumbai and India'));
        $withProducts = !isset($in['include_products']) || !empty($in['include_products']);
        $withCover = !empty($in['generate_cover']);

        $featuredProducts = $withProducts ? $this->model->getBlogShowcaseProducts($focusKeyword ?: $topic, 3) : [];
        $res = $this->gemini->generateBlogPost($topic, $focusKeyword, $audience, $featuredProducts);
        if (empty($res['ok'])) {
            $this->json(['ok' => false, 'error' => $res['error'] ?? 'Gemini error'], 500);
        }

        $d = $res['data'];
        $d['content_html'] = SeoGeminiService::enrichBlogHtmlWithProducts((string)($d['content_html'] ?? ''), $featuredProducts);

        $coverPath = '';
        if ($withCover) {
            $imgRes = $this->gemini->generateBlogCoverImage((string)($d['title'] ?? $topic), (string)($d['image_prompt'] ?? ''));
            if (!empty($imgRes['ok'])) {
                $coverPath = (string)$imgRes['relative_path'];
            }
        }
        if ($coverPath === '' && !empty($featuredProducts[0]['image_rel'])) {
            $coverPath = (string)$featuredProducts[0]['image_rel'];
        }
        $d['image'] = $coverPath;
        $d['image_url'] = SeoAgentModel::resolveImageUrl($coverPath);

        $this->model->logAction([
            'action_type' => 'blogs_manager_ai_draft',
            'target_ref' => substr($focusKeyword, 0, 120),
            'summary' => (string)($d['title'] ?? $topic),
            'model_requested' => $res['model_requested'] ?? '',
            'model_used' => $res['model'] ?? '',
            'fallback_chain' => $res['attempts'] ?? [],
            'status' => !empty($res['used_fallback']) ? 'fallback_success' : 'success',
            'generated_payload' => $d,
            'tokens_used' => (int)($res['tokens'] ?? 0),
            'latency_ms' => (int)($res['latency_ms'] ?? 0),
        ]);

        $this->json([
            'ok' => true,
            'blog' => $d,
            'featured_products' => $featuredProducts,
            'model' => $res['model'] ?? '',
            'tokens' => (int)($res['tokens'] ?? 0),
        ]);
    }

    public function searchProducts(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $type = trim((string)($_GET['type'] ?? 'all'));
        $items = $this->model->searchCatalogProductsForBlog($q, $type, 24);
        $this->json(['ok' => true, 'products' => $items]);
    }
}
