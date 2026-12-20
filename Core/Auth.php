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
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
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

        $roleCheck = @mysqli_query($db, "SHOW COLUMNS FROM admin_users LIKE 'role'");
        if ($roleCheck && mysqli_num_rows($roleCheck) === 0) {
            @mysqli_query(
                $db,
                "ALTER TABLE admin_users
                 ADD COLUMN role VARCHAR(32) NOT NULL DEFAULT 'editor' AFTER email,
                 ADD COLUMN permissions TEXT NULL AFTER role,
                 ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
                 ADD COLUMN verification_token VARCHAR(64) NULL AFTER email_verified,
                 ADD COLUMN verification_otp VARCHAR(10) NULL AFTER verification_token,
                 ADD COLUMN verification_expires_at DATETIME NULL AFTER verification_otp"
            );
            // Preserve access for pre-existing admin account(s)
            @mysqli_query($db, "UPDATE admin_users SET role = 'administrator', email_verified = 1 WHERE username = 'admin' OR id = 1");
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
        self::startSession();
        if (!empty($_SESSION['admin_jwt'])) {
            return trim($_SESSION['admin_jwt']);
        }
        if (!empty($_COOKIE[self::COOKIE_NAME])) {
            return trim($_COOKIE[self::COOKIE_NAME]);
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

        $host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
        $cookieDomain = (str_ends_with($host, 'srishringarr.com')) ? '.srishringarr.com' : '';

        // Prevent duplicate host-only + domain cookies from conflicting in browser
        if ($cookieDomain !== '') {
            setcookie(self::COOKIE_NAME, '', [
                'expires'  => time() - 42000,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        setcookie(self::COOKIE_NAME, $jwt, [
            'expires'  => $expiresAt,
            'path'     => '/',
            'domain'   => $cookieDomain,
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
            $stmt = $db->prepare("SELECT id, username, email, role, permissions, status, email_verified, active_jti FROM admin_users WHERE id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res ? $res->fetch_assoc() : null;
                $stmt->close();

                if (!$row || $row['status'] !== 'active' || (int)($row['email_verified'] ?? 0) !== 1) {
                    self::clearLocalSessionAndCookie();
                    return false;
                }

                if (empty($row['active_jti']) || !hash_equals((string)$row['active_jti'], (string)$payload['jti'])) {
                    self::$logoutReason = 'session_replaced';
                    self::clearLocalSessionAndCookie();
                    return false;
                }

                $_SESSION['admin_role']        = $row['role'] ?? 'editor';
                $_SESSION['admin_permissions'] = Permissions::resolveUserCapabilities(
                    $_SESSION['admin_role'],
                    $row['permissions'] ?? null
                );
            }
        }

        // Hydrate PHP session if missing (e.g. valid JWT cookie)
        if (empty($_SESSION['admin_logged_in'])) {
            $_SESSION['admin_logged_in']   = true;
            $_SESSION['admin_id']          = (int)$payload['sub'];
            $_SESSION['admin_username']    = $payload['username'] ?? '';
            $_SESSION['admin_email']       = $payload['email'] ?? '';
            $_SESSION['admin_role']        = $_SESSION['admin_role'] ?? ($payload['role'] ?? 'editor');
            $_SESSION['admin_permissions'] = $_SESSION['admin_permissions'] ?? ($payload['permissions'] ?? Permissions::getRoleCapabilities($_SESSION['admin_role']));
            $_SESSION['admin_jti']         = $payload['jti'];
            $_SESSION['admin_jwt']         = $token;
            $_SESSION['admin_login_at']    = $payload['iat'] ?? time();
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
            'id'          => $_SESSION['admin_id'] ?? null,
            'username'    => $_SESSION['admin_username'] ?? null,
            'email'       => $_SESSION['admin_email'] ?? null,
            'role'        => $_SESSION['admin_role'] ?? 'editor',
            'permissions' => $_SESSION['admin_permissions'] ?? [],
            'jti'         => $_SESSION['admin_jti'] ?? null,
        ];
    }

    public static function hasPermission(string $capability): bool {
        self::startSession();
        if (!self::isLoggedIn()) return false;
        $role = $_SESSION['admin_role'] ?? 'editor';
        if ($role === 'administrator') return true;
        $perms = $_SESSION['admin_permissions'] ?? [];
        return in_array($capability, $perms, true);
    }

    public static function requirePermission(string $capability): void {
        self::requireLogin();
        if (!self::hasPermission($capability)) {
            http_response_code(403);
            $safeCap = htmlspecialchars($capability, ENT_QUOTES, 'UTF-8');
            echo '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body style="font-family:Inter,sans-serif;background:#f8fafc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;"><div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:32px;max-width:420px;text-align:center;"><h2 style="margin:0 0 8px;color:#0f172a;">Access Denied</h2><p style="margin:0 0 20px;color:#64748b;font-size:14px;">Your role does not have permission (<code>' . $safeCap . '</code>) to access this module.</p><a href="index.php" style="display:inline-block;background:#0f172a;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;">Back to Dashboard</a></div></body></html>';
            exit;
        }
    }

    /**
     * Set single-device session & issue JWT after successful login.
     * Any previously logged-in device on the same account is immediately invalidated.
     */
    public static function login(array $user, ?\mysqli $db = null): string {
        self::startSession();
        session_regenerate_id(true);

        $jti         = bin2hex(random_bytes(16));
        $sessionId   = session_id();
        $ip          = self::getClientIp();
        $device      = self::getDeviceSummary();
        $now         = time();
        $role        = $user['role'] ?? 'editor';
        $permissions = Permissions::resolveUserCapabilities($role, $user['permissions'] ?? null);

        $jwt = JwtService::encode([
            'sub'         => (int)$user['id'],
            'username'    => $user['username'],
            'email'       => $user['email'] ?? '',
            'role'        => $role,
            'permissions' => $permissions,
            'jti'         => $jti,
            'iat'         => $now,
            'exp'         => $now + self::TOKEN_TTL,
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

        $_SESSION['admin_logged_in']   = true;
        $_SESSION['admin_id']          = (int)$user['id'];
        $_SESSION['admin_username']    = $user['username'];
        $_SESSION['admin_email']       = $user['email'] ?? '';
        $_SESSION['admin_role']        = $role;
        $_SESSION['admin_permissions'] = $permissions;
        $_SESSION['admin_jti']         = $jti;
        $_SESSION['admin_jwt']         = $jwt;
        $_SESSION['admin_login_at']    = $now;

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
