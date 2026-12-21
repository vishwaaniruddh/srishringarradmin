<?php
namespace Models;

use Core\Model;

class EmailModel extends Model {
    public function createTable() {
        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS email_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS smtp_configs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            config_name VARCHAR(255) NOT NULL,
            smtp_host VARCHAR(255) NOT NULL,
            smtp_port INT NOT NULL,
            smtp_user VARCHAR(255) NOT NULL,
            smtp_pass VARCHAR(255) NOT NULL,
            from_email VARCHAR(255) NOT NULL,
            from_name VARCHAR(255) NOT NULL,
            is_active TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS email_templates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            template_key VARCHAR(64) NOT NULL UNIQUE,
            name VARCHAR(150) NOT NULL,
            description VARCHAR(255) DEFAULT '',
            subject VARCHAR(255) NOT NULL,
            badge_text VARCHAR(120) DEFAULT '',
            headline VARCHAR(255) NOT NULL,
            subheading TEXT,
            footer_note TEXT,
            is_enabled TINYINT(1) DEFAULT 1,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->seedDefaultTemplates();
        return true;
    }

    public static function factoryDefaults(): array {
        return [
            'order_success' => [
                'name' => 'Order Confirmation / Payment Success',
                'description' => 'Sent automatically when payment is confirmed and order begins processing.',
                'subject' => 'Order Confirmed #{ORDER_NUMBER} | Sri Shringarr Fashion Studio',
                'badge_text' => 'PAYMENT CONFIRMED & PROCESSING',
                'headline' => 'Thank You for Your Booking & Order!',
                'subheading' => 'Your order <strong>#{ORDER_NUMBER}</strong> has been received and is being carefully prepared by our studio team.',
                'footer_note' => 'For alterations or showroom pickup assistance at Vile Parle East, Mumbai (open Tue-Sun 11 AM - 8 PM, closed Mondays), reply to this email or WhatsApp +91 74004 13163.',
                'is_enabled' => 1,
            ],
            'order_processing' => [
                'name' => 'Order Preparing / Fitting',
                'description' => 'Sent when tailoring, steaming, or quality inspection begins.',
                'subject' => 'Your Order #{ORDER_NUMBER} Is Being Prepared | Sri Shringarr',
                'badge_text' => 'TAILORING & QUALITY CHECK',
                'headline' => 'Preparing Your Sri Shringarr Look',
                'subheading' => 'Our stylists and tailors are inspecting, steaming, and packing your items for order <strong>#{ORDER_NUMBER}</strong>.',
                'footer_note' => 'We will share live courier tracking details as soon as your parcel is dispatched.',
                'is_enabled' => 1,
            ],
            'order_shipped' => [
                'name' => 'Order Shipped / Dispatched',
                'description' => 'Sent when handed to courier partner with live tracking details.',
                'subject' => 'Your Order #{ORDER_NUMBER} Has Been Shipped! | Sri Shringarr',
                'badge_text' => 'DISPATCHED & IN TRANSIT',
                'headline' => 'Great News! Your Order Is On Its Way',
                'subheading' => 'Order <strong>#{ORDER_NUMBER}</strong> has been dispatched. Tracking ID: <strong>{TRACKING_ID}</strong>.',
                'footer_note' => 'Please ensure someone is available at the delivery address to receive the package.',
                'is_enabled' => 1,
            ],
            'order_delivered' => [
                'name' => 'Order Delivered',
                'description' => 'Sent when shipment has been delivered to customer.',
                'subject' => 'Order Delivered #{ORDER_NUMBER} | Sri Shringarr',
                'badge_text' => 'DELIVERED',
                'headline' => 'Your Order Has Been Delivered!',
                'subheading' => 'Order <strong>#{ORDER_NUMBER}</strong> has been delivered safely. We hope you shine on your special occasion!',
                'footer_note' => 'For rental items, return dry-cleaning is handled by us — simply pack them cleanly on return date.',
                'is_enabled' => 1,
            ],
            'order_cancelled' => [
                'name' => 'Order Cancelled',
                'description' => 'Sent if an order or rental booking is cancelled.',
                'subject' => 'Order Cancellation Notice #{ORDER_NUMBER} | Sri Shringarr',
                'badge_text' => 'ORDER CANCELLED',
                'headline' => 'Order #{ORDER_NUMBER} Has Been Cancelled',
                'subheading' => 'Order <strong>#{ORDER_NUMBER}</strong> has been marked as cancelled. Any eligible refund will reflect within 5-7 business days.',
                'footer_note' => 'Need help rebooking? WhatsApp +91 74004 13163 or visit our Vile Parle East studio (Tue-Sun, closed Monday).',
                'is_enabled' => 1,
            ],
            'welcome' => [
                'name' => 'Welcome / Account Registration',
                'description' => 'Sent to newly registered storefront shoppers.',
                'subject' => 'Welcome to Sri Shringarr Fashion Studio',
                'badge_text' => 'WELCOME TO SRI SHRINGARR',
                'headline' => 'Your Bridal & Occasion Wardrobe Awaits',
                'subheading' => 'Hello <strong>{CUSTOMER_NAME}</strong>, welcome to Sri Shringarr — explore luxury bridal lehengas, Kundan jewellery & designer wear on rent or purchase.',
                'footer_note' => 'Visit us at Shyamkamal Building B, Vile Parle East, Mumbai or shop online anytime.',
                'is_enabled' => 1,
            ],
        ];
    }

    private function seedDefaultTemplates(): void {
        foreach (self::factoryDefaults() as $key => $tpl) {
            $stmt = mysqli_prepare($this->db, "INSERT IGNORE INTO email_templates (template_key, name, description, subject, badge_text, headline, subheading, footer_note, is_enabled) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssssssssi", $key, $tpl['name'], $tpl['description'], $tpl['subject'], $tpl['badge_text'], $tpl['headline'], $tpl['subheading'], $tpl['footer_note'], $tpl['is_enabled']);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
    }

    public function getSettings(): array {
        $sql = "SELECT * FROM email_settings";
        $result = $this->query($this->db, $sql);
        $settings = [];
        if ($result) {
            while ($row = $this->fetchOne($result)) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }
        return $settings;
    }

    public function updateSettings(array $data): bool {
        foreach ($data as $key => $value) {
            $stmt = mysqli_prepare($this->db, "INSERT INTO email_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            if ($stmt) {
                $valStr = (string)$value;
                mysqli_stmt_bind_param($stmt, "ss", $key, $valStr);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        return true;
    }

    public function getSmtpConfigs(): array {
        $rows = [];
        $res = @mysqli_query($this->db, "SELECT * FROM smtp_configs ORDER BY is_active DESC, id ASC");
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
        }
        return $rows;
    }

    public function getActiveSmtp(): ?array {
        $res = @mysqli_query($this->db, "SELECT * FROM smtp_configs WHERE is_active = 1 LIMIT 1");
        $row = ($res && mysqli_num_rows($res) > 0) ? mysqli_fetch_assoc($res) : null;
        if ($row) return $row;

        $s = $this->getSettings();
        if (!empty($s['smtp_host']) && !empty($s['smtp_user'])) {
            return [
                'id' => 0,
                'config_name' => 'Default Settings',
                'smtp_host' => $s['smtp_host'],
                'smtp_port' => (int)($s['smtp_port'] ?? 587),
                'smtp_user' => $s['smtp_user'],
                'smtp_pass' => $s['smtp_pass'] ?? '',
                'from_email' => $s['from_email'] ?? $s['smtp_user'],
                'from_name' => $s['from_name'] ?? 'Sri Shringarr',
                'is_active' => 1,
            ];
        }
        return null;
    }

    public function saveSmtpProfile(array $in): bool {
        $id = (int)($in['id'] ?? 0);
        $name = trim((string)($in['config_name'] ?? 'Primary SMTP'));
        $host = trim((string)($in['smtp_host'] ?? ''));
        $port = (int)($in['smtp_port'] ?? 587);
        $user = trim((string)($in['smtp_user'] ?? ''));
        $pass = (string)($in['smtp_pass'] ?? '');
        $fromEmail = trim((string)($in['from_email'] ?? $user));
        $fromName = trim((string)($in['from_name'] ?? 'Sri Shringarr Fashion Studio'));
        $makeActive = !empty($in['is_active']) ? 1 : 0;

        if ($host === '' || $user === '') return false;

        if ($makeActive) {
            @mysqli_query($this->db, "UPDATE smtp_configs SET is_active = 0");
        }

        if ($id > 0) {
            $stmt = mysqli_prepare($this->db, "UPDATE smtp_configs SET config_name=?, smtp_host=?, smtp_port=?, smtp_user=?, smtp_pass=?, from_email=?, from_name=?, is_active=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "ssissssii", $name, $host, $port, $user, $pass, $fromEmail, $fromName, $makeActive, $id);
        } else {
            $stmt = mysqli_prepare($this->db, "INSERT INTO smtp_configs (config_name, smtp_host, smtp_port, smtp_user, smtp_pass, from_email, from_name, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssissssi", $name, $host, $port, $user, $pass, $fromEmail, $fromName, $makeActive);
        }
        $ok = $stmt ? @mysqli_stmt_execute($stmt) : false;
        if ($stmt) mysqli_stmt_close($stmt);

        if ($ok && $makeActive) {
            $this->updateSettings([
                'smtp_host' => $host,
                'smtp_port' => (string)$port,
                'smtp_user' => $user,
                'smtp_pass' => $pass,
                'from_email' => $fromEmail,
                'from_name' => $fromName,
            ]);
        }
        return $ok;
    }

    public function getTemplates(): array {
        $rows = [];
        $res = @mysqli_query($this->db, "SELECT * FROM email_templates ORDER BY id ASC");
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) $rows[$r['template_key']] = $r;
        }
        return $rows;
    }

    public function saveTemplate(string $key, array $d): bool {
        $subject = trim((string)($d['subject'] ?? ''));
        $badge = trim((string)($d['badge_text'] ?? ''));
        $headline = trim((string)($d['headline'] ?? ''));
        $sub = (string)($d['subheading'] ?? '');
        $footer = (string)($d['footer_note'] ?? '');
        $enabled = !empty($d['is_enabled']) ? 1 : 0;

        $stmt = mysqli_prepare($this->db, "UPDATE email_templates SET subject=?, badge_text=?, headline=?, subheading=?, footer_note=?, is_enabled=? WHERE template_key=?");
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "sssssis", $subject, $badge, $headline, $sub, $footer, $enabled, $key);
        $ok = @mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }

    public function resetTemplate(string $key): bool {
        $defaults = self::factoryDefaults();
        if (!isset($defaults[$key])) return false;
        return $this->saveTemplate($key, $defaults[$key]);
    }

    public function renderEmailHtml(array $tpl, array $vars = []): string {
        $replace = function (string $s) use ($vars): string {
            return strtr($s, $vars);
        };
        $badge = htmlspecialchars($replace((string)($tpl['badge_text'] ?? '')));
        $headline = htmlspecialchars($replace((string)($tpl['headline'] ?? '')));
        $sub = $replace((string)($tpl['subheading'] ?? ''));
        $footer = htmlspecialchars($replace((string)($tpl['footer_note'] ?? '')));
        $trackHtml = '';
        if (!empty($vars['{TRACKING_URL}'])) {
            $u = htmlspecialchars($vars['{TRACKING_URL}']);
            $trackHtml = "<div style=\"margin-top:20px;\"><a href=\"{$u}\" style=\"display:inline-block;padding:10px 20px;background:#0f172a;color:#ffffff;text-decoration:none;border-radius:6px;font-size:13px;font-weight:600;\">Track Shipment</a></div>";
        }
        return "<!DOCTYPE html><html><body style=\"margin:0;padding:24px;background:#f8fafc;font-family:Arial,sans-serif;color:#0f172a;\">"
            . "<div style=\"max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;\">"
            . "<div style=\"background:#0f172a;padding:20px 24px;color:#ffffff;\">"
            . "<div style=\"font-size:16px;font-weight:700;letter-spacing:0.04em;\">SRI SHRINGARR FASHION STUDIO</div>"
            . ($badge !== '' ? "<div style=\"font-size:11px;color:#cbd5e1;margin-top:4px;letter-spacing:0.08em;\">{$badge}</div>" : '')
            . "</div>"
            . "<div style=\"padding:24px;\">"
            . "<h2 style=\"margin:0 0 10px 0;font-size:20px;color:#0f172a;\">{$headline}</h2>"
            . "<div style=\"font-size:14px;line-height:1.6;color:#334155;\">{$sub}</div>"
            . $trackHtml
            . ($footer !== '' ? "<hr style=\"border:none;border-top:1px solid #e2e8f0;margin:24px 0;\"><p style=\"font-size:12px;color:#64748b;margin:0;\">{$footer}</p>" : '')
            . "</div></div></body></html>";
    }

    public function sendSmtpMail(string $toEmail, string $toName, string $subject, string $htmlBody, string $ccList = ''): array {
        $smtp = $this->getActiveSmtp();
        if (!$smtp || empty($smtp['smtp_host']) || empty($smtp['smtp_user'])) {
            return ['ok' => false, 'error' => 'No active SMTP profile configured. Save SMTP settings first.'];
        }

        $mailerPath = __DIR__ . '/../../API/vendor/autoload.php';
        if (!file_exists($mailerPath)) {
            return ['ok' => false, 'error' => 'PHPMailer autoloader missing at API/vendor/autoload.php'];
        }
        require_once $mailerPath;
        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            return ['ok' => false, 'error' => 'PHPMailer class unavailable'];
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->CharSet = 'UTF-8';
            $mail->Host = $smtp['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $smtp['smtp_user'];
            $mail->Password = $smtp['smtp_pass'];
            $mail->Port = (int)$smtp['smtp_port'];
            $mail->SMTPSecure = ((int)$smtp['smtp_port'] === 465)
                ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->setFrom($smtp['from_email'] ?: $smtp['smtp_user'], $smtp['from_name'] ?: 'Sri Shringarr');
            $mail->addAddress($toEmail, $toName ?: $toEmail);

            if ($ccList !== '') {
                foreach (explode(',', $ccList) as $cc) {
                    $ccTrim = trim($cc);
                    if (filter_var($ccTrim, FILTER_VALIDATE_EMAIL)) {
                        $mail->addBCC($ccTrim);
                    }
                }
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = trim(strip_tags($htmlBody));
            $mail->send();
            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $mail->ErrorInfo ?: $e->getMessage()];
        }
    }

    public function sendOrderNotification(int $orderId, string $statusKey, string $trackingId = '', string $trackingUrl = ''): array {
        $orderRes = @mysqli_query($this->db, "SELECT * FROM orders WHERE id = " . (int)$orderId . " LIMIT 1");
        $order = $orderRes ? mysqli_fetch_assoc($orderRes) : null;
        if (!$order || empty($order['email'])) {
            return ['ok' => false, 'error' => 'Order or customer email not found'];
        }

        $prefs = $this->getSettings();
        if (($prefs['enable_order_emails'] ?? '1') !== '1') {
            return ['ok' => false, 'error' => 'Order emails are currently disabled in Email Settings.'];
        }

        $map = [
            'success' => 'order_success',
            'paid' => 'order_success',
            'pending' => 'order_success',
            'processing' => 'order_processing',
            'shipped' => 'order_shipped',
            'delivered' => 'order_delivered',
            'cancelled' => 'order_cancelled',
        ];
        $tplKey = $map[strtolower($statusKey)] ?? 'order_success';
        $templates = $this->getTemplates();
        $tpl = $templates[$tplKey] ?? (self::factoryDefaults()[$tplKey] ?? null);
        if (!$tpl) return ['ok' => false, 'error' => 'Template missing'];
        if (empty($tpl['is_enabled'])) return ['ok' => false, 'error' => 'Template is disabled'];

        $orderNum = 'SR-' . ($orderId + 5000);
        $custName = trim(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')) ?: 'Valued Customer';
        $vars = [
            '{ORDER_NUMBER}' => $orderNum,
            '{CUSTOMER_NAME}' => $custName,
            '{TRACKING_ID}' => $trackingId ?: 'Pending Dispatch',
            '{TRACKING_URL}' => $trackingUrl,
            '{STATUS}' => ucfirst($statusKey),
        ];

        $subject = strtr((string)$tpl['subject'], $vars);
        $html = $this->renderEmailHtml($tpl, $vars);
        return $this->sendSmtpMail((string)$order['email'], $custName, $subject, $html, (string)($prefs['admin_cc_emails'] ?? ''));
    }
}
