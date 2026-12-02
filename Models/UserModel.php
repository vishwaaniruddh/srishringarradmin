<?php
namespace Models;

use Core\Model;
use Core\Auth;
use Core\Permissions;

class UserModel extends Model {
    public function __construct() {
        parent::__construct();
        if ($this->db) {
            Auth::ensureSecurityColumns($this->db);
        }
    }

    /**
     * Validate that an email address is syntactically valid, non-disposable, and has DNS MX/A records.
     */
    public static function validateDeliverableEmail(string $email): array {
        $email = trim($email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [false, 'Please enter a valid email address.'];
        }
        $parts = explode('@', $email);
        $domain = strtolower(end($parts));
        $blockedDomains = [
            'example.com', 'example.org', 'example.net', 'test.com',
            'localhost', 'mailinator.com', 'tempmail.com', 'yopmail.com', 'guerrillamail.com',
        ];
        if (in_array($domain, $blockedDomains, true)) {
            return [false, "Domain '$domain' is not allowed. Please use a real email address."];
        }
        if (function_exists('checkdnsrr') && !@checkdnsrr($domain, 'MX') && !@checkdnsrr($domain, 'A')) {
            return [false, "Email domain '$domain' does not appear to accept emails (no MX/A record found)."];
        }
        return [true, ''];
    }

    public function getAll(): array {
        $sql = "SELECT id, username, email, role, permissions, status, email_verified,
                       verification_expires_at, created_at, last_login,
                       active_jti, active_ip, active_device, active_login_at
                FROM admin_users
                ORDER BY id ASC";
        $res = $this->query($this->db, $sql);
        $rows = [];
        if ($res) {
            while ($row = $this->fetchOne($res)) {
                $row['effective_permissions'] = Permissions::resolveUserCapabilities(
                    $row['role'] ?? 'editor',
                    $row['permissions'] ?? null
                );
                $rows[] = $row;
            }
        }
        return $rows;
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare(
            "SELECT id, username, email, role, permissions, status, email_verified,
                    verification_token, verification_otp, verification_expires_at,
                    created_at, last_login, active_jti, active_ip, active_device, active_login_at
             FROM admin_users WHERE id = ? LIMIT 1"
        );
        if (!$stmt) return null;
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        if ($row) {
            $row['effective_permissions'] = Permissions::resolveUserCapabilities(
                $row['role'] ?? 'editor',
                $row['permissions'] ?? null
            );
        }
        return $row ?: null;
    }

    public function usernameExists(string $username, ?int $excludeId = null): bool {
        if ($excludeId) {
            $stmt = $this->db->prepare("SELECT id FROM admin_users WHERE username = ? AND id != ? LIMIT 1");
            $stmt->bind_param('si', $username, $excludeId);
        } else {
            $stmt = $this->db->prepare("SELECT id FROM admin_users WHERE username = ? LIMIT 1");
            $stmt->bind_param('s', $username);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = $res && $res->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public function emailExists(string $email, ?int $excludeId = null): bool {
        if ($excludeId) {
            $stmt = $this->db->prepare("SELECT id FROM admin_users WHERE email = ? AND id != ? LIMIT 1");
            $stmt->bind_param('si', $email, $excludeId);
        } else {
            $stmt = $this->db->prepare("SELECT id FROM admin_users WHERE email = ? LIMIT 1");
            $stmt->bind_param('s', $email);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = $res && $res->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public static function generateVerificationCredentials(): array {
        return [
            'otp'        => str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'token'      => bin2hex(random_bytes(32)),
            'expires_at' => date('Y-m-d H:i:s', time() + 86400),
        ];
    }

    public function create(array $data): array|false {
        $hash  = password_hash($data['password'], PASSWORD_BCRYPT);
        $perms = $data['permissions_json'] ?? null;
        $creds = self::generateVerificationCredentials();

        $stmt = $this->db->prepare(
            "INSERT INTO admin_users
             (username, password, email, role, permissions, status, email_verified, verification_token, verification_otp, verification_expires_at)
             VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?)"
        );
        if (!$stmt) return false;
        $stmt->bind_param(
            'sssssssss',
            $data['username'],
            $hash,
            $data['email'],
            $data['role'],
            $perms,
            $data['status'],
            $creds['token'],
            $creds['otp'],
            $creds['expires_at']
        );
        $ok = $stmt->execute();
        $newId = $ok ? (int)$this->db->insert_id : false;
        $stmt->close();
        if (!$newId) return false;

        return [
            'id'         => $newId,
            'otp'        => $creds['otp'],
            'token'      => $creds['token'],
            'expires_at' => $creds['expires_at'],
        ];
    }

    public function update(int $id, array $data, bool $emailChanged = false): array|false {
        $perms = $data['permissions_json'] ?? null;
        $creds = null;

        if ($emailChanged) {
            $creds = self::generateVerificationCredentials();
            if (!empty($data['password'])) {
                $hash = password_hash($data['password'], PASSWORD_BCRYPT);
                $stmt = $this->db->prepare(
                    "UPDATE admin_users
                     SET username = ?, email = ?, role = ?, permissions = ?, status = ?, password = ?,
                         email_verified = 0, verification_token = ?, verification_otp = ?, verification_expires_at = ?
                     WHERE id = ?"
                );
                $stmt->bind_param(
                    'sssssssssi',
                    $data['username'], $data['email'], $data['role'], $perms, $data['status'], $hash,
                    $creds['token'], $creds['otp'], $creds['expires_at'], $id
                );
            } else {
                $stmt = $this->db->prepare(
                    "UPDATE admin_users
                     SET username = ?, email = ?, role = ?, permissions = ?, status = ?,
                         email_verified = 0, verification_token = ?, verification_otp = ?, verification_expires_at = ?
                     WHERE id = ?"
                );
                $stmt->bind_param(
                    'ssssssssi',
                    $data['username'], $data['email'], $data['role'], $perms, $data['status'],
                    $creds['token'], $creds['otp'], $creds['expires_at'], $id
                );
            }
        } else {
            if (!empty($data['password'])) {
                $hash = password_hash($data['password'], PASSWORD_BCRYPT);
                $stmt = $this->db->prepare(
                    "UPDATE admin_users SET username = ?, email = ?, role = ?, permissions = ?, status = ?, password = ? WHERE id = ?"
                );
                $stmt->bind_param('ssssssi', $data['username'], $data['email'], $data['role'], $perms, $data['status'], $hash, $id);
            } else {
                $stmt = $this->db->prepare(
                    "UPDATE admin_users SET username = ?, email = ?, role = ?, permissions = ?, status = ? WHERE id = ?"
                );
                $stmt->bind_param('sssssi', $data['username'], $data['email'], $data['role'], $perms, $data['status'], $id);
            }
        }

        if (!$stmt) return false;
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok && ($data['status'] !== 'active' || $emailChanged)) {
            $this->forceLogout($id);
        }

        return $ok ? ['id' => $id, 'verification' => $creds] : false;
    }

    public function refreshVerification(int $id): ?array {
        $creds = self::generateVerificationCredentials();
        $stmt = $this->db->prepare(
            "UPDATE admin_users
             SET email_verified = 0, verification_token = ?, verification_otp = ?, verification_expires_at = ?
             WHERE id = ?"
        );
        if (!$stmt) return null;
        $stmt->bind_param('sssi', $creds['token'], $creds['otp'], $creds['expires_at'], $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok ? $creds : null;
    }

    public function verifyOtpForUser(int $id, string $otp): array {
        $user = $this->getById($id);
        if (!$user) return [false, 'User not found.'];
        if ((int)$user['email_verified'] === 1) return [true, 'Email is already verified.'];
        if (empty($user['verification_otp']) || !hash_equals((string)$user['verification_otp'], trim($otp))) {
            return [false, 'Invalid OTP code.'];
        }
        if (!empty($user['verification_expires_at']) && strtotime($user['verification_expires_at']) < time()) {
            return [false, 'OTP has expired. Please resend verification email.'];
        }

        $stmt = $this->db->prepare(
            "UPDATE admin_users
             SET email_verified = 1, verification_token = NULL, verification_otp = NULL, verification_expires_at = NULL
             WHERE id = ?"
        );
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok ? [true, 'Email verified successfully. User can now sign in.'] : [false, 'Database error.'];
    }

    public function forceLogout(int $id): bool {
        $stmt = $this->db->prepare(
            "UPDATE admin_users SET active_jti = NULL, active_session_id = NULL WHERE id = ?"
        );
        if (!$stmt) return false;
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM admin_users WHERE id = ?");
        if (!$stmt) return false;
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
