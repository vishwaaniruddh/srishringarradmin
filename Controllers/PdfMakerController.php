<?php
namespace Controllers;

use Core\Controller;
use Core\Database;

class PdfMakerController extends Controller {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection('con');
    }

    public function index() {
        $cats = [];
        $r1 = @mysqli_query($this->db, "SELECT subcat_id AS id, categories_name AS name, 'jewellery' AS type FROM jewel_subcat ORDER BY categories_name ASC");
        if ($r1) while ($row = mysqli_fetch_assoc($r1)) $cats[] = $row;
        $r2 = @mysqli_query($this->db, "SELECT garment_id AS id, name, 'garments' AS type FROM garments ORDER BY name ASC");
        if ($r2) while ($row = mysqli_fetch_assoc($r2)) $cats[] = $row;

        $this->view('pdf_maker/index', [
            'pageTitle' => 'Digital PDF Catalog Maker',
            'categories' => $cats,
        ]);
    }

    public function searchProducts() {
        $q = trim((string)($_GET['q'] ?? ''));
        $type = trim((string)($_GET['type'] ?? 'all'));
        $catId = (int)($_GET['category_id'] ?? 0);
        $esc = mysqli_real_escape_string($this->db, $q);

        $queries = [];
        if ($type === 'all' || $type === 'jewellery') {
            $wj = "TRIM(IFNULL(p.product_name,'')) <> ''";
            if ($esc !== '') $wj .= " AND (p.product_name LIKE '%$esc%' OR p.product_code LIKE '%$esc%')";
            if ($catId > 0 && $type === 'jewellery') $wj .= " AND p.categories_id = $catId";
            $queries[] = "SELECT CONVERT('jewellery' USING utf8mb4) AS type, p.product_id AS id,
                CONVERT(IFNULL(p.product_code,'') USING utf8mb4) AS sku,
                CONVERT(IFNULL(NULLIF(p.ss_product_name,''), p.product_name) USING utf8mb4) AS name,
                CONVERT(IFNULL(js.categories_name,'Jewellery') USING utf8mb4) AS category_name,
                CONVERT(IFNULL(p.rent_price,'0') USING utf8mb4) AS rent_price,
                CONVERT(IFNULL(p.sales_price,'0') USING utf8mb4) AS sales_price
                FROM product p LEFT JOIN jewel_subcat js ON p.categories_id = js.subcat_id WHERE {$wj}";
        }
        if ($type === 'all' || $type === 'garments') {
            $wg = "TRIM(IFNULL(gp.gproduct_name,'')) <> ''";
            if ($esc !== '') $wg .= " AND (gp.gproduct_name LIKE '%$esc%' OR gp.gproduct_code LIKE '%$esc%')";
            if ($catId > 0 && $type === 'garments') $wg .= " AND gp.garment_id = $catId";
            $queries[] = "SELECT CONVERT('garments' USING utf8mb4) AS type, gp.gproduct_id AS id,
                CONVERT(IFNULL(gp.gproduct_code,'') USING utf8mb4) AS sku,
                CONVERT(IFNULL(NULLIF(gp.ss_product_name,''), gp.gproduct_name) USING utf8mb4) AS name,
                CONVERT(IFNULL(g.name,'Designer Wear') USING utf8mb4) AS category_name,
                CONVERT(IFNULL(gp.rent_price,'0') USING utf8mb4) AS rent_price,
                CONVERT(IFNULL(gp.sales_price,'0') USING utf8mb4) AS sales_price
                FROM garment_product gp LEFT JOIN garments g ON gp.garment_id = g.garment_id WHERE {$wg}";
        }

        $items = [];
        if (!empty($queries)) {
            $sql = implode(' UNION ALL ', $queries) . " ORDER BY id DESC LIMIT 40";
            $res = @mysqli_query($this->db, $sql);
            if ($res) {
                while ($r = mysqli_fetch_assoc($res)) {
                    $pid = (int)$r['id'];
                    $col = $r['type'] === 'garments' ? 'gproduct_id' : 'product_id';
                    $imgs = [];
                    $ir = @mysqli_query($this->db, "SELECT img_name FROM product_images_new WHERE {$col} = {$pid} AND img_name <> '' ORDER BY rank ASC, id ASC LIMIT 6");
                    if ($ir) {
                        while ($im = mysqli_fetch_assoc($ir)) {
                            $imgs[] = 'https://srishringarr.com/yn/uploads/' . ltrim((string)$im['img_name'], '/');
                        }
                    }
                    $r['images'] = $imgs;
                    $r['selected_image'] = $imgs[0] ?? '';
                    $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', (string)$r['name']), '-')) . '-' . $pid;
                    $r['url'] = 'https://www.srishringarr.com/product/' . $slug;
                    $items[] = $r;
                }
            }
        }

        $this->json(['ok' => true, 'products' => $items]);
    }

    public function generate() {
        $raw = (string)($_POST['pdf_payload'] ?? file_get_contents('php://input') ?: '{}');
        $in = json_decode($raw, true) ?: [];

        $brandTitle = trim((string)($in['brand_title'] ?? 'Sri Shringarr Fashion Studio'));
        $brandSubtitle = trim((string)($in['brand_subtitle'] ?? 'Luxury Bridal Outfits & Heritage Jewellery • Rent & Buy'));
        $catalogueTitle = trim((string)($in['catalogue_title'] ?? 'Curated Bridal & Festive Lookbook'));
        $clientName = trim((string)($in['client_name'] ?? ''));
        $layout = in_array($in['layout'] ?? 'grid', ['showcase', 'hero', 'grid'], true) ? $in['layout'] : 'grid';
        $showPrice = !isset($in['show_price']) || !empty($in['show_price']);
        $showSku = !isset($in['show_sku']) || !empty($in['show_sku']);
        $showLink = !isset($in['show_product_link']) || !empty($in['show_product_link']);
        $customNotes = trim((string)($in['custom_notes'] ?? ''));
        $products = is_array($in['products'] ?? null) ? $in['products'] : [];

        $this->view('pdf_maker/print', [
            'brandTitle' => $brandTitle,
            'brandSubtitle' => $brandSubtitle,
            'catalogueTitle' => $catalogueTitle,
            'clientName' => $clientName,
            'layout' => $layout,
            'showPrice' => $showPrice,
            'showSku' => $showSku,
            'showLink' => $showLink,
            'customNotes' => $customNotes,
            'products' => $products,
        ]);
    }
}
