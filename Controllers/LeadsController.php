<?php
namespace Controllers;

use Core\Controller;
use Core\Database;

class LeadsController extends Controller
{
    private $db;

    public const STATUSES = [
        'new'             => 'New',
        'contacted'       => 'Contacted',
        'trial_scheduled' => 'Trial Scheduled',
        'follow_up'       => 'Follow Up',
        'converted'       => 'Converted',
        'lost'            => 'Closed / Lost',
    ];

    public const SOURCES = [
        'contact_form'      => 'Contact Form',
        'studio_trial'      => 'Studio Trial',
        'product_enquiry'   => 'Product Enquiry',
        'checkout_recovery' => 'Checkout Recovery',
        'whatsapp'          => 'WhatsApp Concierge',
        'instagram'         => 'Instagram DM',
        'justdial'          => 'Justdial',
        'wedmegood'         => 'WedMeGood',
        'walk_in'           => 'Vile Parle Walk-in',
        'manual'            => 'Manual Entry',
    ];

    public function __construct()
    {
        $this->db = Database::getConnection('con');
        $this->ensureTable();
    }

    private function ensureTable(): void
    {
        if (!$this->db) return;
        @mysqli_set_charset($this->db, 'utf8mb4');
        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS leads (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            phone VARCHAR(40) NOT NULL DEFAULT '',
            email VARCHAR(150) NOT NULL DEFAULT '',
            source VARCHAR(50) NOT NULL DEFAULT 'contact_form',
            subject VARCHAR(180) NOT NULL DEFAULT '',
            message TEXT NULL,
            product_id INT NOT NULL DEFAULT 0,
            product_sku VARCHAR(64) NOT NULL DEFAULT '',
            product_name VARCHAR(255) NOT NULL DEFAULT '',
            event_date VARCHAR(32) NOT NULL DEFAULT '',
            budget VARCHAR(64) NOT NULL DEFAULT '',
            status VARCHAR(32) NOT NULL DEFAULT 'new',
            priority VARCHAR(16) NOT NULL DEFAULT 'normal',
            notes TEXT NULL,
            assigned_to VARCHAR(80) NOT NULL DEFAULT '',
            ip_address VARCHAR(64) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_source (source),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function index(): void
    {
        $flash = '';
        $tab = trim((string)($_GET['tab'] ?? 'pipeline'));
        if (!in_array($tab, ['pipeline', 'contactus', 'abandoned'], true)) {
            $tab = 'pipeline';
        }

        $statusFilter = trim((string)($_GET['status'] ?? 'all'));
        $sourceFilter = trim((string)($_GET['source'] ?? 'all'));
        $search = trim((string)($_GET['q'] ?? ''));

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->db) {
            @mysqli_set_charset($this->db, 'utf8mb4');
            $act = (string)($_POST['act'] ?? '');

            if ($act === 'add_lead') {
                $name      = trim((string)($_POST['name'] ?? ''));
                $phone     = trim((string)($_POST['phone'] ?? ''));
                $email     = trim((string)($_POST['email'] ?? ''));
                $source    = trim((string)($_POST['source'] ?? 'manual'));
                $subject   = trim((string)($_POST['subject'] ?? 'Bridal Consultation'));
                $eventDate = trim((string)($_POST['event_date'] ?? ''));
                $budget    = trim((string)($_POST['budget'] ?? ''));
                $sku       = trim((string)($_POST['product_sku'] ?? ''));
                $priority  = trim((string)($_POST['priority'] ?? 'normal'));
                $message   = trim((string)($_POST['message'] ?? ''));

                if ($name !== '' && ($phone !== '' || $email !== '')) {
                    if (!isset(self::SOURCES[$source])) $source = 'manual';
                    if (!in_array($priority, ['low', 'normal', 'high'], true)) $priority = 'normal';
                    $stmt = mysqli_prepare($this->db, "INSERT INTO leads (name, phone, email, source, subject, message, product_sku, event_date, budget, status, priority) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', ?)");
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'ssssssssss', $name, $phone, $email, $source, $subject, $message, $sku, $eventDate, $budget, $priority);
                        if (mysqli_stmt_execute($stmt)) {
                            $flash = "Added lead for \"{$name}\" to pipeline.";
                        }
                        mysqli_stmt_close($stmt);
                    }
                } else {
                    $flash = 'Lead name and phone/email are required.';
                }
            } elseif ($act === 'update_lead') {
                $id       = (int)($_POST['id'] ?? 0);
                $status   = trim((string)($_POST['status'] ?? 'new'));
                $priority = trim((string)($_POST['priority'] ?? 'normal'));
                $notes    = trim((string)($_POST['notes'] ?? ''));
                if ($id > 0 && isset(self::STATUSES[$status])) {
                    if (!in_array($priority, ['low', 'normal', 'high'], true)) $priority = 'normal';
                    $stmt = mysqli_prepare($this->db, "UPDATE leads SET status = ?, priority = ?, notes = ? WHERE id = ?");
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'sssi', $status, $priority, $notes, $id);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $flash = "Updated lead #{$id}.";
                    }
                }
            } elseif ($act === 'delete_lead') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id > 0) {
                    @mysqli_query($this->db, "DELETE FROM leads WHERE id = $id LIMIT 1");
                    $flash = "Removed lead #{$id}.";
                }
            } elseif ($act === 'promote_contactus') {
                $cid = (int)($_POST['contact_id'] ?? 0);
                if ($cid > 0) {
                    $r = @mysqli_query($this->db, "SELECT * FROM contactus WHERE id = $cid LIMIT 1");
                    if ($r && $row = mysqli_fetch_assoc($r)) {
                        $name  = trim((string)($row['name'] ?? 'Guest'));
                        $phone = trim((string)($row['mobile'] ?? ''));
                        $email = trim((string)($row['email'] ?? ''));
                        $msg   = trim((string)($row['msg'] ?? ''));
                        $subj  = 'Website Contact Enquiry';
                        $stmt = mysqli_prepare($this->db, "INSERT INTO leads (name, phone, email, source, subject, message, status, priority) VALUES (?, ?, ?, 'contact_form', ?, ?, 'new', 'high')");
                        if ($stmt) {
                            mysqli_stmt_bind_param($stmt, 'sssss', $name, $phone, $email, $subj, $msg);
                            mysqli_stmt_execute($stmt);
                            mysqli_stmt_close($stmt);
                            $flash = "Promoted contact enquiry #{$cid} ({$name}) to active Leads pipeline.";
                            $tab = 'pipeline';
                        }
                    }
                }
            } elseif ($act === 'promote_visitor') {
                $vid = (int)($_POST['visitor_id'] ?? 0);
                if ($vid > 0) {
                    $r = @mysqli_query($this->db, "SELECT * FROM checkout_visitors WHERE id = $vid LIMIT 1");
                    if ($r && $row = mysqli_fetch_assoc($r)) {
                        $name   = trim((string)($row['customer_name'] ?: 'Checkout Shopper'));
                        $phone  = trim((string)($row['customer_phone'] ?? ''));
                        $email  = trim((string)($row['customer_email'] ?? ''));
                        $total  = (float)($row['cart_total'] ?? 0);
                        $items  = (int)($row['cart_items_count'] ?? 0);
                        $budget = $total > 0 ? ('₹' . number_format($total)) : '';
                        $msg    = "Abandoned/pending checkout ({$items} item(s), cart total ₹" . number_format($total) . "). Address: " . trim((string)($row['shipping_address'] ?? ''));
                        $subj   = 'Checkout Recovery';
                        $stmt   = mysqli_prepare($this->db, "INSERT INTO leads (name, phone, email, source, subject, message, budget, status, priority) VALUES (?, ?, ?, 'checkout_recovery', ?, ?, ?, 'new', 'high')");
                        if ($stmt) {
                            mysqli_stmt_bind_param($stmt, 'ssssss', $name, $phone, $email, $subj, $msg, $budget);
                            mysqli_stmt_execute($stmt);
                            mysqli_stmt_close($stmt);
                            $flash = "Promoted checkout visitor #{$vid} ({$name}) to Leads pipeline.";
                            $tab = 'pipeline';
                        }
                    }
                }
            }
        }

        // Export CSV if requested
        if (isset($_GET['export']) && $_GET['export'] === 'csv' && $this->db) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=srishringarr_leads_' . date('Y-m-d') . '.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Name', 'Phone', 'Email', 'Source', 'Subject', 'Product SKU', 'Event Date', 'Budget', 'Status', 'Priority', 'Message', 'Notes', 'Created At']);
            $res = @mysqli_query($this->db, "SELECT * FROM leads ORDER BY id DESC");
            if ($res) {
                while ($r = mysqli_fetch_assoc($res)) {
                    fputcsv($out, [
                        $r['id'], $r['name'], $r['phone'], $r['email'],
                        self::SOURCES[$r['source']] ?? $r['source'],
                        $r['subject'], $r['product_sku'], $r['event_date'], $r['budget'],
                        self::STATUSES[$r['status']] ?? $r['status'],
                        $r['priority'], $r['message'], $r['notes'], $r['created_at'],
                    ]);
                }
            }
            fclose($out);
            exit;
        }

        // Gather KPI counts
        $kpis = ['total' => 0, 'new' => 0, 'trials' => 0, 'converted' => 0, 'contactus_total' => 0, 'abandoned_total' => 0];
        $leads = [];
        $contactHistory = [];
        $abandonedLeads = [];

        if ($this->db) {
            @mysqli_set_charset($this->db, 'utf8mb4');
            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) total,
                SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) new_cnt,
                SUM(CASE WHEN status = 'trial_scheduled' THEN 1 ELSE 0 END) trial_cnt,
                SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) conv_cnt
                FROM leads")) {
                $row = mysqli_fetch_assoc($r);
                $kpis['total']     = (int)($row['total'] ?? 0);
                $kpis['new']       = (int)($row['new_cnt'] ?? 0);
                $kpis['trials']    = (int)($row['trial_cnt'] ?? 0);
                $kpis['converted'] = (int)($row['conv_cnt'] ?? 0);
            }
            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) FROM contactus")) {
                $kpis['contactus_total'] = (int)(mysqli_fetch_row($r)[0] ?? 0);
            }
            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) FROM checkout_visitors WHERE status IN ('visited','payment_initiated','abandoned') AND (order_id IS NULL OR order_id = 0)")) {
                $kpis['abandoned_total'] = (int)(mysqli_fetch_row($r)[0] ?? 0);
            }

            // Build filtered leads query
            $where = ['1=1'];
            if ($statusFilter !== 'all' && isset(self::STATUSES[$statusFilter])) {
                $sEsc = mysqli_real_escape_string($this->db, $statusFilter);
                $where[] = "status = '$sEsc'";
            }
            if ($sourceFilter !== 'all' && isset(self::SOURCES[$sourceFilter])) {
                $srcEsc = mysqli_real_escape_string($this->db, $sourceFilter);
                $where[] = "source = '$srcEsc'";
            }
            if ($search !== '') {
                $qEsc = mysqli_real_escape_string($this->db, $search);
                $where[] = "(name LIKE '%$qEsc%' OR phone LIKE '%$qEsc%' OR email LIKE '%$qEsc%' OR product_sku LIKE '%$qEsc%' OR subject LIKE '%$qEsc%' OR message LIKE '%$qEsc%')";
            }
            if ($r = @mysqli_query($this->db, "SELECT * FROM leads WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(status, 'new', 'trial_scheduled', 'follow_up', 'contacted', 'converted', 'lost'), id DESC LIMIT 150")) {
                while ($row = mysqli_fetch_assoc($r)) {
                    $leads[] = $row;
                }
            }

            // Recent clean contactus entries (skip obvious link/loan bot spam unless searched)
            $cWhere = $search !== ''
                ? "(name LIKE '%" . mysqli_real_escape_string($this->db, $search) . "%' OR mobile LIKE '%" . mysqli_real_escape_string($this->db, $search) . "%' OR msg LIKE '%" . mysqli_real_escape_string($this->db, $search) . "%')"
                : "(msg NOT LIKE '%http%' AND msg NOT LIKE '%business loan%' AND msg NOT LIKE '%marketing%' AND LENGTH(TRIM(IFNULL(name,''))) BETWEEN 2 AND 60)";
            if ($r = @mysqli_query($this->db, "SELECT * FROM contactus WHERE $cWhere ORDER BY id DESC LIMIT 80")) {
                while ($row = mysqli_fetch_assoc($r)) {
                    $contactHistory[] = $row;
                }
            }

            if ($r = @mysqli_query($this->db, "SELECT * FROM checkout_visitors WHERE status IN ('visited','payment_initiated','abandoned') AND (order_id IS NULL OR order_id = 0) AND (TRIM(IFNULL(customer_phone,'')) <> '' OR TRIM(IFNULL(customer_email,'')) <> '') ORDER BY id DESC LIMIT 80")) {
                while ($row = mysqli_fetch_assoc($r)) {
                    $abandonedLeads[] = $row;
                }
            }
        }

        $pageTitle = 'Leads Management';
        $statuses = self::STATUSES;
        $sources = self::SOURCES;
        require __DIR__ . '/../Views/leads/index.php';
    }
}
