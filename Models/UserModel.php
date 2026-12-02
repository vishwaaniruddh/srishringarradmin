<?php
namespace Models;

use Core\Model;
use Core\Auth;

class UserModel extends Model {
    public function __construct() {
        parent::__construct();
        if ($this->db) {
            Auth::ensureSecurityColumns($this->db);
        }
    }

    public function getAll(): array {
        $sql = "SELECT id, username, email, status, created_at, last_login,
                       active_jti, active_ip, active_device, active_login_at
                FROM admin_users
                ORDER BY id ASC";
        $res = $this->query($this->db, $sql);
        $rows = [];
        if ($res) {
            while ($row = $this->fetchOne($res)) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare(
            "SELECT id, username, email, status, created_at, last_login,
                    active_jti, active_ip, active_device, active_login_at
             FROM admin_users WHERE id = ? LIMIT 1"
        );
        if (!$stmt) return null;
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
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

    public function create(array $data): int|false {
        $hash = password_hash($data['password'], PASSWORD_BCRYPT);
        $stmt = $this->db->prepare(
            "INSERT INTO admin_users (username, password, email, status) VALUES (?, ?, ?, ?)"
        );
        if (!$stmt) return false;
        $stmt->bind_param('ssss', $data['username'], $hash, $data['email'], $data['status']);
        $ok = $stmt->execute();
        $newId = $ok ? (int)$this->db->insert_id : false;
        $stmt->close();
        return $newId;
    }

    public function update(int $id, array $data): bool {
        if (!empty($data['password'])) {
            $hash = password_hash($data['password'], PASSWORD_BCRYPT);
            $stmt = $this->db->prepare(
                "UPDATE admin_users SET username = ?, email = ?, status = ?, password = ? WHERE id = ?"
            );
            if (!$stmt) return false;
            $stmt->bind_param('ssssi', $data['username'], $data['email'], $data['status'], $hash, $id);
        } else {
            $stmt = $this->db->prepare(
                "UPDATE admin_users SET username = ?, email = ?, status = ? WHERE id = ?"
            );
            if (!$stmt) return false;
            $stmt->bind_param('sssi', $data['username'], $data['email'], $data['status'], $id);
        }
        $ok = $stmt->execute();
        $stmt->close();

        // If deactivated, immediately terminate active session
        if ($ok && $data['status'] !== 'active') {
            $this->forceLogout($id);
        }
        return $ok;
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
