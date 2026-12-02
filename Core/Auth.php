<?php
namespace Core;

class Auth {
    public const COOKIE_NAME = 'ss_admin_jwt';
    public const TOKEN_TTL = 86400; // 24 hours

    private static bool $columnsChecked = false;
    private static ?string $logoutReason = null;

    /**
     * Start session if not already started.
     */
    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Ensure single-device & JWT tracking columns exist on admin_users.
     */
    public static function ensureSecurityColumns(\mysqli $db): void {
        if (self::$columnsChecked) {
            return;
        }
        self::$columnsChecked = true;

        $check = @mysqli_query($db, "SHOW COLUMNS FROM admin_users LIKE 'active_jti'");
        if ($check && mysqli_num_rows($check) === 0) {
            @mysqli_query(
                $db,
                "ALTER TABLE admin_users
                 ADD COLUMN active_jti VARCHAR(64) NULL AFTER last_login,
                 ADD COLUMN active_session_id VARCHAR(128) NULL AFTER active_jti,
                 ADD COLUMN active_ip VARCHAR(45) NULL AFTER active_session_id,
                 ADD COLUMN active_device VARCHAR(255) NULL AFTER active_ip,
                 ADD COLUMN active_login_at DATETIME NULL AFTER active_device"
            );
        }
    }

    public static function getClientIp(): string {
        $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
        foreach ($headers as $key) {
            if (!empty($_SERVER[$key])) {
                $val = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($val, FILTER_VALIDATE_IP)) {
                    return $val;
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    public static function getDeviceSummary(): string {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Device';
        return substr(trim($ua), 0, 250);
    }

    public static function getLogoutReason(): ?string {
        return self::$logoutReason;
    }

    /**
     * Extract JWT from Authorization header, cookie, or session.
     */
    public static function getTokenFromRequest(): ?string {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!$authHeader && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }
        if ($authHeader && preg_match('/^Bearer\s+(.+)$/i', trim($authHeader), $m)) {
            return trim($m[1]);
        }
        if (!empty($_COOKIE[self::COOKIE_NAME])) {
            return trim($_COOKIE[self::COOKIE_NAME]);
        }
        self::startSession();
        if (!empty($_SESSION['admin_jwt'])) {
            return trim($_SESSION['admin_jwt']);
        }
        return null;
    }

    private static function setJwtCookie(string $jwt, int $expiresAt): void {
        if (headers_sent()) {
            return;
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443)
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        setcookie(self::COOKIE_NAME, $jwt, [
            'expires'  => $expiresAt,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function clearLocalSessionAndCookie(): void {
        self::startSession();
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            if (!headers_sent()) {
                setcookie(session_name(), '', time() - 42000,
                    $params["path"], $params["domain"],
                    $params["secure"], $params["httponly"]
                );
            }
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::setJwtCookie('', time() - 42000);
    }

    /**
     * Check if user is logged in with valid JWT AND active single-device session.
     */
    public static function isLoggedIn(): bool {
        self::startSession();
        $token = self::getTokenFromRequest();
        if (!$token) {
            return false;
        }

        $payload = JwtService::decode($token);
        if (!$payload || empty($payload['sub']) || empty($payload['jti'])) {
            self::clearLocalSessionAndCookie();
            return false;
        }

        $db = Database::getConnection('con');
        if ($db) {
            self::ensureSecurityColumns($db);
            $userId = (int)$payload['sub'];
            $stmt = $db->prepare("SELECT id, username, email, status, active_jti FROM admin_users WHERE id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res ? $res->fetch_assoc() : null;
                $stmt->close();

                if (!$row || $row['status'] !== 'active') {
                    self::clearLocalSessionAndCookie();
                    return false;
                }

                if (empty($row['active_jti']) || !hash_equals((string)$row['active_jti'], (string)$payload['jti'])) {
                    self::$logoutReason = 'session_replaced';
                    self::clearLocalSessionAndCookie();
                    return false;
                }
            }
        }

        // Hydrate PHP session if missing (e.g. valid JWT cookie)
        if (empty($_SESSION['admin_logged_in'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id']        = (int)$payload['sub'];
            $_SESSION['admin_username']  = $payload['username'] ?? '';
            $_SESSION['admin_email']     = $payload['email'] ?? '';
            $_SESSION['admin_jti']       = $payload['jti'];
            $_SESSION['admin_jwt']       = $token;
            $_SESSION['admin_login_at']  = $payload['iat'] ?? time();
        }

        return true;
    }

    /**
     * Get the logged-in admin user data.
     */
    public static function user(): ?array {
        self::startSession();
        if (!self::isLoggedIn()) return null;
        return [
            'id'       => $_SESSION['admin_id'] ?? null,
            'username' => $_SESSION['admin_username'] ?? null,
            'email'    => $_SESSION['admin_email'] ?? null,
            'jti'      => $_SESSION['admin_jti'] ?? null,
        ];
    }

    /**
     * Set single-device session & issue JWT after successful login.
     * Any previously logged-in device on the same account is immediately invalidated.
     */
    public static function login(array $user, ?\mysqli $db = null): string {
        self::startSession();
        session_regenerate_id(true);

        $jti       = bin2hex(random_bytes(16));
        $sessionId = session_id();
        $ip        = self::getClientIp();
        $device    = self::getDeviceSummary();
        $now       = time();

        $jwt = JwtService::encode([
            'sub'      => (int)$user['id'],
            'username' => $user['username'],
            'email'    => $user['email'] ?? '',
            'role'     => 'admin',
            'jti'      => $jti,
            'iat'      => $now,
            'exp'      => $now + self::TOKEN_TTL,
        ], self::TOKEN_TTL);

        $dbConn = $db ?: Database::getConnection('con');
        if ($dbConn) {
            self::ensureSecurityColumns($dbConn);
            $stmt = $dbConn->prepare(
                "UPDATE admin_users
                 SET last_login = NOW(), active_jti = ?, active_session_id = ?, active_ip = ?, active_device = ?, active_login_at = NOW()
                 WHERE id = ?"
            );
            if ($stmt) {
                $uid = (int)$user['id'];
                $stmt->bind_param('ssssi', $jti, $sessionId, $ip, $device, $uid);
                $stmt->execute();
                $stmt->close();
            }
        }

        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id']        = (int)$user['id'];
        $_SESSION['admin_username']  = $user['username'];
        $_SESSION['admin_email']     = $user['email'] ?? '';
        $_SESSION['admin_jti']       = $jti;
        $_SESSION['admin_jwt']       = $jwt;
        $_SESSION['admin_login_at']  = $now;

        self::setJwtCookie($jwt, $now + self::TOKEN_TTL);

        return $jwt;
    }

    /**
     * Destroy session, clear DB active_jti, and expire JWT cookie.
     */
    public static function logout(): void {
        self::startSession();
        $userId = (int)($_SESSION['admin_id'] ?? 0);
        if (!$userId) {
            $token = self::getTokenFromRequest();
            if ($token) {
                $payload = JwtService::decode($token);
                if ($payload && !empty($payload['sub'])) {
                    $userId = (int)$payload['sub'];
                }
            }
        }

        if ($userId > 0) {
            $db = Database::getConnection('con');
            if ($db) {
                self::ensureSecurityColumns($db);
                $stmt = $db->prepare("UPDATE admin_users SET active_jti = NULL, active_session_id = NULL WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param('i', $userId);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }

        self::clearLocalSessionAndCookie();
    }

    /**
     * Enforce authentication — redirect to login if not authenticated.
     * Call this at the top of any protected route.
     */
    public static function requireLogin(): void {
        if (!self::isLoggedIn()) {
            $reason = self::getLogoutReason();
            $url = 'index.php?controller=auth&action=login' . ($reason ? '&reason=' . urlencode($reason) : '');
            header('Location: ' . $url);
            exit;
        }
    }
}
