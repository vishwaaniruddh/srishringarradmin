<?php
namespace Controllers;

use Core\Controller;
use Core\Database;

class CommerceController extends Controller {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection('con');
        $this->ensureTables();
    }

    private function ensureTables(): void {
        if (!$this->db) return;

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS shipping_rules (
            id INT AUTO_INCREMENT PRIMARY KEY,
            min_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            max_amount DECIMAL(10,2) DEFAULT NULL,
            charge DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            status ENUM('active','inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Seed from API/shipping-config.json if shipping_rules is currently empty
        $cntRes = @mysqli_query($this->db, "SELECT COUNT(*) FROM shipping_rules");
        $cnt = $cntRes ? (int)mysqli_fetch_row($cntRes)[0] : 0;
        if ($cnt === 0) {
            $jsonPath = __DIR__ . '/../../API/shipping-config.json';
            if (file_exists($jsonPath)) {
                $cfg = json_decode((string)file_get_contents($jsonPath), true);
                if (!empty($cfg['shipping_charges']) && is_array($cfg['shipping_charges'])) {
                    foreach ($cfg['shipping_charges'] as $r) {
                        $min = (float)($r['min'] ?? 0);
                        $max = isset($r['max']) && $r['max'] !== null ? (float)$r['max'] : null;
                        $charge = (float)($r['charge'] ?? 0);
                        $stmt = mysqli_prepare($this->db, "INSERT INTO shipping_rules (min_amount, max_amount, charge, status) VALUES (?, ?, ?, 'active')");
                        if ($stmt) {
                            mysqli_stmt_bind_param($stmt, "ddd", $min, $max, $charge);
                            @mysqli_stmt_execute($stmt);
                            mysqli_stmt_close($stmt);
                        }
                    }
                }
            }
        }

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS offer_popups (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            is_active TINYINT(1) DEFAULT 0,
            layout_type VARCHAR(40) DEFAULT 'top_banner',
            card_style VARCHAR(40) DEFAULT 'classic',
            badge_text VARCHAR(120) DEFAULT '',
            heading VARCHAR(255) DEFAULT '',
            subheading VARCHAR(255) DEFAULT '',
            body_text TEXT,
            coupon_code VARCHAR(60) DEFAULT '',
            coupon_note VARCHAR(200) DEFAULT '',
            auto_apply_coupon TINYINT(1) DEFAULT 1,
            allow_dont_show_again TINYINT(1) DEFAULT 1,
            cta_label VARCHAR(80) DEFAULT 'Shop Collection',
            cta_url VARCHAR(255) DEFAULT '/shop',
            bg_color VARCHAR(20) DEFAULT '#ffffff',
            secondary_color VARCHAR(20) DEFAULT '#f8fafc',
            text_color VARCHAR(20) DEFAULT '#0f172a',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS site_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $defaultSiteSettings = [
            'theme_mode' => 'dark',
            'whatsapp_number' => '917400413163',
            'whatsapp_btn_label' => 'Inquire on WhatsApp',
            'whatsapp_product_message' => 'Hello Sri Shringarr Fashion Studio, I am interested in "{product_name}" (SKU: {sku}, {price}). Link: {product_url}',
            'whatsapp_floating_message' => 'Hi Sri Shringarr Studio! I would like to inquire about bridal outfits, jewellery rentals, or booking a studio trial.',
            'store_phone' => '+91-7400413163',
            'store_email' => 'support@srishringarr.com',
            'store_hours' => 'Tue-Sun 11:00 AM - 8:00 PM (Closed Monday)',
            'store_address' => 'Shyamkamal Building B/1, Office No. 104, 1st Floor, Agarwal Market, Vile Parle East, Mumbai - 400057',
        ];
        $seedStmt = @mysqli_prepare($this->db, "INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
        if ($seedStmt) {
            foreach ($defaultSiteSettings as $sk => $sv) {
                mysqli_stmt_bind_param($seedStmt, "ss", $sk, $sv);
                @mysqli_stmt_execute($seedStmt);
            }
            mysqli_stmt_close($seedStmt);
        }
    }

    private function syncShippingConfigJson(): void {
        $res = @mysqli_query($this->db, "SELECT min_amount, max_amount, charge FROM shipping_rules WHERE status = 'active' ORDER BY min_amount ASC");
        $ranges = [];
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $ranges[] = [
                    'min' => (float)$r['min_amount'],
                    'max' => $r['max_amount'] !== null ? (float)$r['max_amount'] : null,
                    'charge' => (float)$r['charge'],
                ];
            }
        }
        $jsonPath = __DIR__ . '/../../API/shipping-config.json';
        if (is_dir(dirname($jsonPath)) && !empty($ranges)) {
            @file_put_contents($jsonPath, json_encode(['shipping_charges' => $ranges], JSON_PRETTY_PRINT));
        }
    }

    private function getSiteSettings(): array {
        $out = [];
        $res = @mysqli_query($this->db, "SELECT setting_key, setting_value FROM site_settings");
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) $out[$r['setting_key']] = $r['setting_value'];
        }
        return $out;
    }

    private function saveSiteSettings(array $pairs): void {
        $stmt = mysqli_prepare($this->db, "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        if (!$stmt) return;
        foreach ($pairs as $k => $v) {
            $ks = (string)$k;
            $vs = (string)$v;
            mysqli_stmt_bind_param($stmt, "ss", $ks, $vs);
            @mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);
    }

    public function index() { $this->shipping(); }

    public function shipping() {
        $flash = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['act'] ?? '';
            if ($act === 'save_rule') {
                $id = (int)($_POST['id'] ?? 0);
                $min = (float)($_POST['min_amount'] ?? 0);
                $maxRaw = trim((string)($_POST['max_amount'] ?? ''));
                $max = ($maxRaw === '') ? null : (float)$maxRaw;
                $charge = (float)($_POST['charge'] ?? 0);
                $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

                if ($id > 0) {
                    $stmt = mysqli_prepare($this->db, "UPDATE shipping_rules SET min_amount=?, max_amount=?, charge=?, status=? WHERE id=?");
                    mysqli_stmt_bind_param($stmt, "dddsi", $min, $max, $charge, $status, $id);
                } else {
                    $stmt = mysqli_prepare($this->db, "INSERT INTO shipping_rules (min_amount, max_amount, charge, status) VALUES (?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "ddds", $min, $max, $charge, $status);
                }
                if ($stmt) {
                    @mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
                $this->syncShippingConfigJson();
                $flash = 'Shipping slab saved & synced with API/shipping-config.json.';
            } elseif ($act === 'delete_rule') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    @mysqli_query($this->db, "DELETE FROM shipping_rules WHERE id = $id LIMIT 1");
                    $this->syncShippingConfigJson();
                    $flash = "Shipping rule #{$id} removed.";
                }
            }
        }

        $editId = (int)($_GET['edit'] ?? 0);
        $editRule = null;
        $rules = [];
        $res = @mysqli_query($this->db, "SELECT * FROM shipping_rules ORDER BY min_amount ASC, id ASC");
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $rules[] = $r;
                if ((int)$r['id'] === $editId) $editRule = $r;
            }
        }

        $this->view('commerce/index', [
            'tab' => 'shipping',
            'pageTitle' => 'Shipping Rules Manager',
            'rules' => $rules,
            'editRule' => $editRule,
            'flash' => $flash,
        ]);
    }

    public function payment() {
        $flash = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $mode = ($_POST['razorpay_mode'] ?? 'test') === 'live' ? 'live' : 'test';
            $this->saveSiteSettings([
                'razorpay_mode' => $mode,
                'razorpay_live_key_id' => trim((string)($_POST['razorpay_live_key_id'] ?? '')),
                'razorpay_live_key_secret' => trim((string)($_POST['razorpay_live_key_secret'] ?? '')),
                'razorpay_test_key_id' => trim((string)($_POST['razorpay_test_key_id'] ?? '')),
                'razorpay_test_key_secret' => trim((string)($_POST['razorpay_test_key_secret'] ?? '')),
            ]);
            $flash = 'Payment gateway settings saved directly to `site_settings` (live on checkout API).';
        }

        $s = $this->getSiteSettings();
        $this->view('commerce/index', [
            'tab' => 'payment',
            'pageTitle' => 'Payment Gateways (Razorpay)',
            'settings' => $s,
            'flash' => $flash,
        ]);
    }

    public function offers() {
        $flash = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $act = $_POST['act'] ?? '';
            if ($act === 'toggle_offer') {
                $id = (int)($_POST['id'] ?? 0);
                $newState = (int)($_POST['is_active'] ?? 0) ? 1 : 0;
                @mysqli_query($this->db, "UPDATE offer_popups SET is_active = $newState WHERE id = $id");
                $flash = $newState ? "Offer popup #{$id} activated." : "Offer popup #{$id} paused.";
            } elseif ($act === 'delete_offer') {
                $id = (int)($_POST['id'] ?? 0);
                @mysqli_query($this->db, "DELETE FROM offer_popups WHERE id = $id LIMIT 1");
                $flash = "Offer popup #{$id} deleted.";
            } elseif ($act === 'save_offer') {
                $id = (int)($_POST['id'] ?? 0);
                $title = trim((string)($_POST['title'] ?? ''));
                $heading = trim((string)($_POST['heading'] ?? ''));
                if ($title === '') $title = $heading ?: ('Offer #' . date('His'));
                $isActive = isset($_POST['is_active']) ? 1 : 0;
                $layout = (string)($_POST['layout_type'] ?? 'top_banner');
                $style = (string)($_POST['card_style'] ?? 'classic');
                $badge = trim((string)($_POST['badge_text'] ?? ''));
                $sub = trim((string)($_POST['subheading'] ?? ''));
                $body = trim((string)($_POST['body_text'] ?? ''));
                $coupon = strtoupper(trim((string)($_POST['coupon_code'] ?? '')));
                $couponNote = trim((string)($_POST['coupon_note'] ?? ''));
                $autoApply = isset($_POST['auto_apply_coupon']) ? 1 : 0;
                $dontShow = isset($_POST['allow_dont_show_again']) ? 1 : 0;
                $ctaLabel = trim((string)($_POST['cta_label'] ?? 'Explore Now'));
                $ctaUrl = trim((string)($_POST['cta_url'] ?? '/shop'));
                $bg = trim((string)($_POST['bg_color'] ?? '#ffffff'));
                $sec = trim((string)($_POST['secondary_color'] ?? '#f8fafc'));
                $txt = trim((string)($_POST['text_color'] ?? '#0f172a'));

                if ($id > 0) {
                    $stmt = mysqli_prepare($this->db, "UPDATE offer_popups SET title=?, is_active=?, layout_type=?, card_style=?, badge_text=?, heading=?, subheading=?, body_text=?, coupon_code=?, coupon_note=?, auto_apply_coupon=?, allow_dont_show_again=?, cta_label=?, cta_url=?, bg_color=?, secondary_color=?, text_color=? WHERE id=?");
                    mysqli_stmt_bind_param($stmt, "sissssssssiisssssi", $title, $isActive, $layout, $style, $badge, $heading, $sub, $body, $coupon, $couponNote, $autoApply, $dontShow, $ctaLabel, $ctaUrl, $bg, $sec, $txt, $id);
                } else {
                    $stmt = mysqli_prepare($this->db, "INSERT INTO offer_popups (title, is_active, layout_type, card_style, badge_text, heading, subheading, body_text, coupon_code, coupon_note, auto_apply_coupon, allow_dont_show_again, cta_label, cta_url, bg_color, secondary_color, text_color) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "sissssssssiisssss", $title, $isActive, $layout, $style, $badge, $heading, $sub, $body, $coupon, $couponNote, $autoApply, $dontShow, $ctaLabel, $ctaUrl, $bg, $sec, $txt);
                }
                if ($stmt) {
                    @mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
                $flash = 'Offer popup saved.';
            }
        }

        $editId = (int)($_GET['edit'] ?? 0);
        $editOffer = null;
        $offers = [];
        $res = @mysqli_query($this->db, "SELECT * FROM offer_popups ORDER BY is_active DESC, id DESC");
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $offers[] = $r;
                if ((int)$r['id'] === $editId) $editOffer = $r;
            }
        }

        $this->view('commerce/index', [
            'tab' => 'offers',
            'pageTitle' => 'Offer Popups & Banners',
            'offers' => $offers,
            'editOffer' => $editOffer,
            'openEditor' => ($editOffer !== null || !empty($_GET['new'])),
            'flash' => $flash,
        ]);
    }

    public function storefront() {
        $flash = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $theme = ($_POST['theme_mode'] ?? 'dark') === 'light' ? 'light' : 'dark';
            $waNum = preg_replace('/[^0-9]/', '', (string)($_POST['whatsapp_number'] ?? '917400413163')) ?: '917400413163';
            $this->saveSiteSettings([
                'theme_mode' => $theme,
                'whatsapp_number' => $waNum,
                'whatsapp_btn_label' => trim((string)($_POST['whatsapp_btn_label'] ?? 'Inquire on WhatsApp')),
                'whatsapp_product_message' => trim((string)($_POST['whatsapp_product_message'] ?? '')),
                'whatsapp_floating_message' => trim((string)($_POST['whatsapp_floating_message'] ?? '')),
                'store_phone' => trim((string)($_POST['store_phone'] ?? '+91-7400413163')),
                'store_email' => trim((string)($_POST['store_email'] ?? 'support@srishringarr.com')),
                'store_hours' => trim((string)($_POST['store_hours'] ?? 'Tue-Sun 11:00 AM - 8:00 PM (Closed Monday)')),
                'store_address' => trim((string)($_POST['store_address'] ?? '')),
                'meta_pixel_id' => preg_replace('/[^0-9]/', '', (string)($_POST['meta_pixel_id'] ?? '')),
                'google_ads_id' => trim((string)($_POST['google_ads_id'] ?? '')),
                'google_place_id' => trim((string)($_POST['google_place_id'] ?? '')),
                'google_places_api_key' => trim((string)($_POST['google_places_api_key'] ?? '')),
            ]);
            $reviewsCache = __DIR__ . '/../../API/cache/google_reviews.json';
            if (is_file($reviewsCache)) @unlink($reviewsCache);
            $flash = 'Storefront & WhatsApp settings saved to `site_settings`.';
        }

        $s = $this->getSiteSettings();
        $this->view('commerce/index', [
            'tab' => 'storefront',
            'pageTitle' => 'Storefront & WhatsApp Settings',
            'settings' => $s,
            'flash' => $flash,
        ]);
    }
}
