<?php
namespace Models;

use Core\Model;

class OrderModel extends Model {
    public function getStatusCounts(): array {
        $counts = ['all' => 0, 'pending' => 0, 'processing' => 0, 'shipped' => 0, 'delivered' => 0, 'cancelled' => 0, 'paid' => 0];
        $res = @mysqli_query($this->db, "SELECT LOWER(IFNULL(status,'pending')) AS st, COUNT(*) AS cnt FROM orders GROUP BY st");
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $st = $row['st'] ?: 'pending';
                $cnt = (int)$row['cnt'];
                $counts['all'] += $cnt;
                if (isset($counts[$st])) $counts[$st] += $cnt;
                else $counts[$st] = $cnt;
            }
        }
        return $counts;
    }

    public function getOrders($limit = 100, $offset = 0, string $status = '', string $search = ''): array {
        $limit = max(1, min(500, (int)$limit));
        $offset = max(0, (int)$offset);
        $where = ["1=1"];
        if ($status !== '' && strtolower($status) !== 'all') {
            $stEsc = mysqli_real_escape_string($this->db, strtolower($status));
            $where[] = "LOWER(IFNULL(orders.status,'pending')) = '$stEsc'";
        }
        if ($search !== '') {
            $sEsc = mysqli_real_escape_string($this->db, $search);
            $rawNum = preg_replace('/[^0-9]/', '', $search);
            $idClause = '';
            if ($rawNum !== '' && (int)$rawNum > 5000) {
                $idClause = " OR orders.id = " . ((int)$rawNum - 5000);
            } elseif ($rawNum !== '') {
                $idClause = " OR orders.id = " . (int)$rawNum;
            }
            $where[] = "(CONCAT(IFNULL(first_name,''), ' ', IFNULL(last_name,'')) LIKE '%$sEsc%' OR email LIKE '%$sEsc%' OR phone LIKE '%$sEsc%' OR razorpay_order_id LIKE '%$sEsc%'{$idClause})";
        }
        $whereSql = implode(' AND ', $where);
        $sql = "SELECT orders.*, 
                CONCAT(IFNULL(first_name,''), ' ', IFNULL(last_name,'')) AS cust_name,
                (SELECT COUNT(*) FROM order_items WHERE order_id = orders.id) AS item_count
                FROM orders
                WHERE {$whereSql}
                ORDER BY orders.id DESC
                LIMIT {$limit} OFFSET {$offset}";
        $result = $this->query($this->db, $sql);
        return $result ? $this->fetchAll($result) : [];
    }

    public function getOrderDetails($orderId): array {
        $safeId = (int)$orderId;
        $sql = "SELECT oi.*, 
                (SELECT img_name FROM product_images_new 
                 WHERE (oi.product_type = 'jewellery' AND product_id = oi.product_id)
                 OR (oi.product_type = 'garments' AND gproduct_id = oi.product_id)
                 ORDER BY rank ASC LIMIT 1) AS img_name
                FROM order_items oi 
                WHERE oi.order_id = {$safeId}";
        $result = $this->query($this->db, $sql);
        return $result ? $this->fetchAll($result) : [];
    }

    public function getOrderSummary($orderId): ?array {
        $safeId = (int)$orderId;
        $sql = "SELECT *, CONCAT(IFNULL(first_name,''), ' ', IFNULL(last_name,'')) AS cust_name FROM orders WHERE id = {$safeId} LIMIT 1";
        $result = $this->query($this->db, $sql);
        $row = $result ? $this->fetchOne($result) : null;
        return $row ?: null;
    }

    public function updateOrderStatus(int $orderId, string $status, string $trackingId = '', string $trackingUrl = '', string $message = '', string $mailAddress = ''): bool {
        if ($orderId <= 0) return false;
        $stmt = mysqli_prepare($this->db, "UPDATE orders SET status = ? WHERE id = ?");
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "si", $status, $orderId);
        $ok = @mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($ok) {
            $now = date('Y-m-d H:i:s');
            $hStmt = mysqli_prepare($this->db, "INSERT INTO order_status_update_history (order_id, tracking_id, tracking_url, status, mail_address, message, order_datetime) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($hStmt) {
                mysqli_stmt_bind_param($hStmt, "issssss", $orderId, $trackingId, $trackingUrl, $status, $mailAddress, $message, $now);
                @mysqli_stmt_execute($hStmt);
                mysqli_stmt_close($hStmt);
            }
        }
        return $ok;
    }

    public function getStatusHistory(int $orderId): array {
        $res = @mysqli_query($this->db, "SELECT * FROM order_status_update_history WHERE order_id = " . (int)$orderId . " ORDER BY id DESC");
        $rows = [];
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
        }
        return $rows;
    }

    public function getTotalCount(): int {
        $result = $this->query($this->db, "SELECT COUNT(*) AS count FROM orders");
        $row = $result ? $this->fetchOne($result) : null;
        return (int)($row['count'] ?? 0);
    }
}
