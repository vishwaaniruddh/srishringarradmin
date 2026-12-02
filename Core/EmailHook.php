<?php
namespace Core;

use Models\EmailModel;

class EmailHook {
    /**
     * Trigger an email hook
     * Usage: EmailHook::trigger('new_order', ['order_id' => 123, 'email' => 'user@example.com'])
     */
    public static function trigger($hookName, $data) {
        $model = new EmailModel();
        $settings = $model->getSettings();

        // Check if hook is enabled
        $enabledKey = "hook_{$hookName}_enabled";
        if (!isset($settings[$enabledKey]) || $settings[$enabledKey] !== '1') {
            return false;
        }

        $subjectKey = "hook_{$hookName}_subject";
        $subject = $settings[$subjectKey] ?? 'Notification from Srishringarr';

        // Replace placeholders in subject
        foreach ($data as $key => $value) {
            $subject = str_replace('{' . $key . '}', (string)$value, $subject);
        }

        $to = $data['email'] ?? '';
        if (!$to) return false;

        $body = $data['body'] ?? "<p>$subject</p>";
        return self::sendEmail($to, $subject, $body, $settings);
    }

    /**
     * Send an email alert whenever an admin logs into new_admin.
     */
    public static function sendAdminLoginAlert(array $user, array $meta = []): bool {
        $username = $user['username'] ?? 'admin';
        $ip       = $meta['ip'] ?? Auth::getClientIp();
        $device   = $meta['device'] ?? Auth::getDeviceSummary();
        $time     = date('d M Y, h:i:s A') . ' IST';

        $settings = [];
        try {
            $model = new EmailModel();
            $settings = $model->getSettings();
        } catch (\Throwable $e) {
            // email_settings table may not exist yet; continue with smtp_configs
        }

        // Collect recipient addresses
        $recipients = [];
        if (!empty($settings['admin_login_alert_email'])) {
            foreach (explode(',', $settings['admin_login_alert_email']) as $addr) {
                $addr = trim($addr);
                if (filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                    $recipients[] = $addr;
                }
            }
        }
        $userEmail = trim((string)($user['email'] ?? ''));
        if ($userEmail && filter_var($userEmail, FILTER_VALIDATE_EMAIL) && !str_ends_with(strtolower($userEmail), '@example.com')) {
            $recipients[] = $userEmail;
        }

        // Fallback to active SMTP sender or studio owner emails if no valid recipient configured
        $smtpConfig = self::getActiveSmtpConfig($settings);
        if (empty($recipients) && !empty($smtpConfig['from_email']) && filter_var($smtpConfig['from_email'], FILTER_VALIDATE_EMAIL)) {
            $recipients[] = $smtpConfig['from_email'];
        }
        $recipients = array_values(array_unique($recipients));

        if (empty($recipients)) {
            self::logAlert("Skipped login alert for [$username]: no valid recipient email configured.");
            return false;
        }

        $subject = "Security Alert: Admin Login ($username) - Sri Shringarr";
        $safeUser   = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
        $safeIp     = htmlspecialchars($ip, ENT_QUOTES, 'UTF-8');
        $safeDevice = htmlspecialchars($device, ENT_QUOTES, 'UTF-8');
        $safeTime   = htmlspecialchars($time, ENT_QUOTES, 'UTF-8');

        $htmlBody = "
        <div style=\"font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; max-width: 560px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: #ffffff;\">
            <div style=\"background: #0f172a; color: #ffffff; padding: 20px 24px;\">
                <h2 style=\"margin: 0; font-size: 18px; font-weight: 700;\">Admin Login Notification</h2>
                <p style=\"margin: 4px 0 0; font-size: 12px; color: #94a3b8;\">Sri Shringarr Fashion Studio — Admin Security</p>
            </div>
            <div style=\"padding: 24px; color: #1e293b; font-size: 14px; line-height: 1.6;\">
                <p style=\"margin-top: 0;\">A new sign-in to the <strong>new_admin</strong> panel was detected for account <strong>{$safeUser}</strong>.</p>
                <table style=\"width: 100%; border-collapse: collapse; margin: 16px 0; background: #f8fafc; border-radius: 8px; overflow: hidden;\">
                    <tr><td style=\"padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0; width: 130px;\">Account</td><td style=\"padding: 10px 14px; border-bottom: 1px solid #e2e8f0;\">{$safeUser}</td></tr>
                    <tr><td style=\"padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;\">Time</td><td style=\"padding: 10px 14px; border-bottom: 1px solid #e2e8f0;\">{$safeTime}</td></tr>
                    <tr><td style=\"padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;\">IP Address</td><td style=\"padding: 10px 14px; border-bottom: 1px solid #e2e8f0;\">{$safeIp}</td></tr>
                    <tr><td style=\"padding: 10px 14px; font-weight: 600; color: #475569;\">Device / Browser</td><td style=\"padding: 10px 14px; font-size: 12px; color: #475569; word-break: break-word;\">{$safeDevice}</td></tr>
                </table>
                <p style=\"margin-bottom: 0; font-size: 12px; color: #64748b;\">Note: Single-device security is active — any previous active session on another device for this account has been automatically signed out.</p>
            </div>
        </div>";

        $sentAny = false;
        foreach ($recipients as $to) {
            if (self::sendEmail($to, $subject, $htmlBody, $settings, $smtpConfig)) {
                $sentAny = true;
            }
        }
        return $sentAny;
    }

    /**
     * Send email verification (6-digit OTP + one-click link) when a new admin user is created.
     */
    public static function sendUserVerificationEmail(array $user, string $otp, string $verifyUrl): bool {
        $to = trim((string)($user['email'] ?? ''));
        if (!$to || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $settings = [];
        try {
            $model = new EmailModel();
            $settings = $model->getSettings();
        } catch (\Throwable $e) {}

        $username = htmlspecialchars((string)($user['username'] ?? ''), ENT_QUOTES, 'UTF-8');
        $roleLabel = htmlspecialchars(Permissions::getRoleLabel((string)($user['role'] ?? 'editor')), ENT_QUOTES, 'UTF-8');
        $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');

        $subject = 'Verify Your Admin Account - Sri Shringarr';
        $htmlBody = "
        <div style=\"font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; max-width: 560px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: #ffffff;\">
            <div style=\"background: #0f172a; color: #ffffff; padding: 20px 24px;\">
                <h2 style=\"margin: 0; font-size: 18px; font-weight: 700;\">Verify Your Admin Email</h2>
                <p style=\"margin: 4px 0 0; font-size: 12px; color: #94a3b8;\">Sri Shringarr Fashion Studio — Admin Access</p>
            </div>
            <div style=\"padding: 24px; color: #1e293b; font-size: 14px; line-height: 1.6;\">
                <p style=\"margin-top: 0;\">Hello <strong>{$username}</strong>,</p>
                <p>An admin account has been created for you with the role <strong>{$roleLabel}</strong>. Before you can sign in, please verify your email address using either the OTP code or the verification button below:</p>
                <div style=\"margin: 20px 0; padding: 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; text-align: center;\">
                    <div style=\"font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; color: #64748b; font-weight: 700;\">Verification OTP</div>
                    <div style=\"font-size: 28px; font-weight: 800; letter-spacing: 6px; color: #0f172a; margin-top: 6px; font-family: monospace;\">{$safeOtp}</div>
                </div>
                <div style=\"text-align: center; margin: 22px 0;\">
                    <a href=\"{$safeUrl}\" style=\"display: inline-block; background: #0f172a; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; font-size: 13px;\">Verify Email &amp; Activate Account</a>
                </div>
                <p style=\"margin-bottom: 0; font-size: 12px; color: #64748b;\">This OTP and verification link will expire in 24 hours.</p>
            </div>
        </div>";

        return self::sendEmail($to, $subject, $htmlBody, $settings);
    }

    private static function getActiveSmtpConfig(array $settings = []): array {
        if (!empty($settings['smtp_host']) && !empty($settings['smtp_user'])) {
            return [
                'smtp_host'  => $settings['smtp_host'],
                'smtp_port'  => (int)($settings['smtp_port'] ?? 587),
                'smtp_user'  => $settings['smtp_user'],
                'smtp_pass'  => $settings['smtp_pass'] ?? '',
                'smtp_enc'   => $settings['smtp_enc'] ?? 'tls',
                'from_email' => $settings['smtp_user'],
                'from_name'  => $settings['from_name'] ?? 'Sri Shringarr Admin',
            ];
        }

        $db = Database::getConnection('con');
        if ($db) {
            $res = @mysqli_query($db, "SELECT * FROM smtp_configs WHERE is_active = 1 LIMIT 1");
            if ($res && $row = mysqli_fetch_assoc($res)) {
                return [
                    'smtp_host'  => $row['smtp_host'],
                    'smtp_port'  => (int)($row['smtp_port'] ?? 587),
                    'smtp_user'  => $row['smtp_user'],
                    'smtp_pass'  => $row['smtp_pass'],
                    'smtp_enc'   => ((int)$row['smtp_port'] === 465) ? 'ssl' : 'tls',
                    'from_email' => $row['from_email'] ?? $row['smtp_user'],
                    'from_name'  => $row['from_name'] ?? 'Sri Shringarr Admin',
                ];
            }
        }

        return [];
    }

    private static function sendEmail(string $to, string $subject, string $htmlBody, array $settings = [], array $smtpConfig = []): bool {
        if (empty($smtpConfig)) {
            $smtpConfig = self::getActiveSmtpConfig($settings);
        }

        $apiAutoload = __DIR__ . '/../../API/vendor/autoload.php';
        if (file_exists($apiAutoload) && !empty($smtpConfig['smtp_host'])) {
            require_once $apiAutoload;
            if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
                try {
                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                    $mail->isSMTP();
                    $mail->CharSet    = 'UTF-8';
                    $mail->Timeout    = 5;
                    $mail->Host       = $smtpConfig['smtp_host'];
                    $mail->SMTPAuth   = true;
                    $mail->Username   = $smtpConfig['smtp_user'];
                    $mail->Password   = $smtpConfig['smtp_pass'];
                    $port             = (int)($smtpConfig['smtp_port'] ?? 587);
                    $enc              = strtolower((string)($smtpConfig['smtp_enc'] ?? 'tls'));
                    if ($enc === 'ssl' || $port === 465) {
                        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                    } elseif ($enc === 'tls') {
                        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    }
                    $mail->Port = $port;
                    $mail->setFrom($smtpConfig['from_email'], $smtpConfig['from_name'] ?? 'Sri Shringarr Admin');
                    $mail->addAddress($to);
                    $mail->isHTML(true);
                    $mail->Subject = $subject;
                    $mail->Body    = $htmlBody;
                    $mail->AltBody = strip_tags($htmlBody);
                    $mail->send();
                    self::logAlert("Sent login alert to [$to]");
                    return true;
                } catch (\Throwable $e) {
                    self::logAlert("PHPMailer failed for [$to]: " . $e->getMessage());
                    return false;
                }
            }
        }

        self::logAlert("PHPMailer/SMTP unavailable for [$to]");
        return false;
    }

    private static function logAlert(string $message): void {
        $logDir = __DIR__ . '/../Logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
        @file_put_contents($logDir . '/login_alerts.log', $line, FILE_APPEND);
    }
}
