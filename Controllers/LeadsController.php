<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Services\SeoGeminiService;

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
        'excel_import'      => 'Excel / Sheet Import',
        'whatsapp'          => 'WhatsApp Concierge',
        'instagram'         => 'Instagram DM',
        'justdial'          => 'Justdial',
        'wedmegood'         => 'WedMeGood',
        'walk_in'           => 'Vile Parle Walk-in',
        'manual'            => 'Manual Entry',
    ];

    public const CHANNELS = [
        'whatsapp'     => 'WhatsApp',
        'call'         => 'Phone Call',
        'studio_visit' => 'Studio Visit / Trial',
        'email'        => 'Email',
        'excel_import' => 'Excel / Sheet Response',
        'note'         => 'Internal Note',
    ];

    public function __construct()
    {
        $this->db = Database::getConnection('con');
        $this->ensureTables();
    }

    private function ensureTables(): void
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
            ai_score INT NOT NULL DEFAULT 0,
            ai_summary VARCHAR(255) NOT NULL DEFAULT '',
            last_response TEXT NULL,
            next_followup_at VARCHAR(32) NOT NULL DEFAULT '',
            response_count INT NOT NULL DEFAULT 0,
            ip_address VARCHAR(64) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_source (source),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Upgrade older `leads` schema cleanly if created prior to AI & response columns
        $existingCols = [];
        if ($colRes = @mysqli_query($this->db, "SHOW COLUMNS FROM leads")) {
            while ($cr = mysqli_fetch_assoc($colRes)) {
                $existingCols[$cr['Field']] = true;
            }
        }
        $alterCols = [
            'ai_score'         => "ADD COLUMN ai_score INT NOT NULL DEFAULT 0",
            'ai_summary'       => "ADD COLUMN ai_summary VARCHAR(255) NOT NULL DEFAULT ''",
            'last_response'    => "ADD COLUMN last_response TEXT NULL",
            'next_followup_at' => "ADD COLUMN next_followup_at VARCHAR(32) NOT NULL DEFAULT ''",
            'response_count'   => "ADD COLUMN response_count INT NOT NULL DEFAULT 0",
        ];
        foreach ($alterCols as $col => $ddl) {
            if (!isset($existingCols[$col])) {
                @mysqli_query($this->db, "ALTER TABLE leads $ddl");
            }
        }

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS lead_responses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lead_id INT NOT NULL,
            channel VARCHAR(32) NOT NULL DEFAULT 'whatsapp',
            direction VARCHAR(20) NOT NULL DEFAULT 'inbound',
            message TEXT NOT NULL,
            recorded_by VARCHAR(80) NOT NULL DEFAULT 'Admin',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_lead (lead_id),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function jsonOut(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function normalizePhone(?string $raw): string
    {
        $d = preg_replace('/\D+/', '', (string)$raw);
        if (strlen($d) > 10 && substr($d, 0, 2) === '91') {
            $d = substr($d, 2);
        }
        return $d;
    }

    private function normalizeStatus(?string $raw): string
    {
        $v = strtolower(trim((string)$raw));
        if ($v === '') return 'new';
        if (isset(self::STATUSES[$v])) return $v;
        if (strpos($v, 'trial') !== false || strpos($v, 'visit') !== false || strpos($v, 'appoint') !== false) return 'trial_scheduled';
        if (strpos($v, 'convert') !== false || strpos($v, 'won') !== false || strpos($v, 'booked') !== false || strpos($v, 'order') !== false || strpos($v, 'paid') !== false) return 'converted';
        if (strpos($v, 'follow') !== false || strpos($v, 'pending') !== false || strpos($v, 'callback') !== false) return 'follow_up';
        if (strpos($v, 'contact') !== false || strpos($v, 'called') !== false || strpos($v, 'replied') !== false) return 'contacted';
        if (strpos($v, 'lost') !== false || strpos($v, 'closed') !== false || strpos($v, 'cancel') !== false || strpos($v, 'not int') !== false) return 'lost';
        return 'new';
    }

    private function normalizeSource(?string $raw): string
    {
        $v = strtolower(trim((string)$raw));
        if ($v === '') return 'excel_import';
        if (isset(self::SOURCES[$v])) return $v;
        if (strpos($v, 'insta') !== false || strpos($v, 'ig') !== false) return 'instagram';
        if (strpos($v, 'whats') !== false || strpos($v, 'wa') !== false) return 'whatsapp';
        if (strpos($v, 'just') !== false || strpos($v, 'jd') !== false) return 'justdial';
        if (strpos($v, 'wedme') !== false) return 'wedmegood';
        if (strpos($v, 'walk') !== false || strpos($v, 'store') !== false || strpos($v, 'studio') !== false) return 'walk_in';
        if (strpos($v, 'trial') !== false) return 'studio_trial';
        if (strpos($v, 'checkout') !== false || strpos($v, 'abandon') !== false) return 'checkout_recovery';
        if (strpos($v, 'contact') !== false || strpos($v, 'web') !== false) return 'contact_form';
        return 'excel_import';
    }

    private function autoMapColumns(array $headers): array
    {
        $map = [];
        $patterns = [
            'name'             => ['name', 'customer', 'bride', 'client', 'lead name', 'full name'],
            'phone'            => ['phone', 'mobile', 'whatsapp', 'contact', 'number', 'tel'],
            'email'            => ['email', 'mail', 'e-mail'],
            'source'           => ['source', 'channel', 'platform', 'lead source', 'origin'],
            'subject'          => ['occasion', 'subject', 'category', 'requirement type', 'interest'],
            'message'          => ['message', 'enquiry', 'inquiry', 'requirement', 'query', 'looking for', 'details'],
            'last_response'    => ['response', 'reply', 'feedback', 'customer response', 'conversation', 'outcome', 'remark', 'remarks'],
            'status'           => ['status', 'stage', 'lead status', 'state'],
            'event_date'       => ['event date', 'wedding date', 'function date', 'date of event', 'date'],
            'budget'           => ['budget', 'price', 'amount', 'value'],
            'product_sku'      => ['sku', 'product', 'code', 'item'],
            'next_followup_at' => ['followup', 'follow up', 'follow-up', 'next call', 'callback'],
            'priority'         => ['priority', 'hot', 'urgency'],
            'notes'            => ['note', 'notes', 'comment', 'comments', 'internal'],
        ];

        foreach ($headers as $idx => $h) {
            $norm = strtolower(trim((string)preg_replace('/[_-]+/', ' ', (string)$h)));
            if ($norm === '') continue;
            foreach ($patterns as $field => $kws) {
                if (in_array($field, $map, true)) continue;
                foreach ($kws as $kw) {
                    if ($norm === $kw || strpos($norm, $kw) !== false) {
                        $map[(string)$idx] = $field;
                        break 2;
                    }
                }
            }
        }
        return $map;
    }

    private function insertResponseRow(int $leadId, string $channel, string $direction, string $message, string $recordedBy = 'Admin'): void
    {
        if (!$this->db || $leadId <= 0 || trim($message) === '') return;
        $stmt = mysqli_prepare($this->db, "INSERT INTO lead_responses (lead_id, channel, direction, message, recorded_by) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'issss', $leadId, $channel, $direction, $message, $recordedBy);
            @mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        $lastEsc = mysqli_real_escape_string($this->db, $message);
        @mysqli_query($this->db, "UPDATE leads SET last_response = '$lastEsc', response_count = (SELECT COUNT(*) FROM lead_responses WHERE lead_id = $leadId) WHERE id = $leadId");
    }

    private function buildWaUrl(string $phone, string $message): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === '') return '';
        if (strlen($digits) === 10) $digits = '91' . $digits;
        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    public function template(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Leads_and_Responses');

        $headers = [
            'Name', 'Phone', 'Email', 'Source', 'Occasion', 'Product SKU',
            'Event Date', 'Budget', 'Status', 'Enquiry Message',
            'Customer Response', 'Follow-up Date', 'Notes',
        ];
        $sampleRows = [
            [
                'Riya Mehta', '9820112233', 'riya@example.com', 'Instagram DM',
                'Bridal Lehenga Rental', 'FM5460-3', '2027-01-24', '25000',
                'Trial Scheduled', 'Interested in orange bridal lehenga with Kundan choker set',
                'Customer asked for Saturday 4 PM Vile Parle studio trial slot', '2026-12-26', 'High priority bride',
            ],
            [
                'Ananya Joshi', '9819445566', '', 'WhatsApp Concierge',
                'Sangeet Gown', 'FM5389-3', '2027-02-12', '12000',
                'Follow Up', 'Looking for blue lehenga or pastel gown for sangeet',
                'Shared catalog link; customer reviewing with mother and will reply tonight', '2026-12-24', 'Send AD jewellery pairing',
            ],
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($sampleRows, null, 'A2');

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="srishringarr_leads_template.xlsx"');
        header('Cache-Control: max-age=0');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function ajax(): void
    {
        $act = (string)($_REQUEST['act'] ?? '');
        if (!$this->db) {
            $this->jsonOut(['ok' => false, 'error' => 'Database unavailable'], 500);
        }
        @mysqli_set_charset($this->db, 'utf8mb4');

        // 1. Parse uploaded Excel/CSV file and return headers + column guesses + preview rows
        if ($act === 'parse_sheet') {
            if (empty($_FILES['sheet']['tmp_name']) || !is_uploaded_file($_FILES['sheet']['tmp_name'])) {
                $this->jsonOut(['ok' => false, 'error' => 'Please choose an .xlsx, .xls, or .csv file.'], 400);
            }
            $tmp = $_FILES['sheet']['tmp_name'];
            $origName = (string)($_FILES['sheet']['name'] ?? 'upload.xlsx');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, ['xlsx', 'xls', 'csv', 'ods'], true)) {
                $this->jsonOut(['ok' => false, 'error' => 'Unsupported file type. Upload .xlsx, .xls, or .csv.'], 400);
            }

            try {
                $spreadsheet = IOFactory::load($tmp);
                $rawRows = $spreadsheet->getActiveSheet()->toArray('', true, true, false);
            } catch (\Throwable $e) {
                $this->jsonOut(['ok' => false, 'error' => 'Could not read spreadsheet: ' . $e->getMessage()], 400);
            }

            // Drop completely blank rows
            $cleanRows = [];
            foreach ($rawRows as $r) {
                $joined = trim(implode('', array_map(static fn($c) => (string)$c, $r)));
                if ($joined !== '') {
                    $cleanRows[] = array_map(static fn($c) => trim((string)$c), $r);
                }
            }
            if (count($cleanRows) < 2) {
                $this->jsonOut(['ok' => false, 'error' => 'Spreadsheet needs a header row and at least one lead row.'], 400);
            }

            $headers = $cleanRows[0];
            $dataRows = array_slice($cleanRows, 1);
            $autoMap = $this->autoMapColumns($headers);

            $this->jsonOut([
                'ok'         => true,
                'filename'   => $origName,
                'headers'    => $headers,
                'auto_map'   => $autoMap,
                'total_rows' => count($dataRows),
                'rows'       => $dataRows,
            ]);
        }

        // 2. Confirm Excel/CSV import into `leads` + `lead_responses`
        if ($act === 'confirm_import') {
            $body = json_decode((string)file_get_contents('php://input'), true);
            $rows = $body['rows'] ?? [];
            $mapping = $body['mapping'] ?? [];
            $mergeDuplicates = !empty($body['merge_duplicates']);
            $defaultSource = $this->normalizeSource((string)($body['default_source'] ?? 'excel_import'));

            if (!is_array($rows) || empty($rows)) {
                $this->jsonOut(['ok' => false, 'error' => 'No rows supplied to import.'], 400);
            }

            $fieldToIdx = [];
            foreach ($mapping as $colIdx => $fieldName) {
                if ($fieldName !== '' && $fieldName !== 'ignore') {
                    $fieldToIdx[$fieldName] = (int)$colIdx;
                }
            }

            // Index existing phones & emails for quick duplicate merge
            $existingByPhone = [];
            $existingByEmail = [];
            if ($mergeDuplicates) {
                if ($r = @mysqli_query($this->db, "SELECT id, phone, email FROM leads")) {
                    while ($row = mysqli_fetch_assoc($r)) {
                        $np = $this->normalizePhone($row['phone']);
                        if (strlen($np) >= 8) $existingByPhone[$np] = (int)$row['id'];
                        $ne = strtolower(trim((string)$row['email']));
                        if ($ne !== '') $existingByEmail[$ne] = (int)$row['id'];
                    }
                }
            }

            $inserted = 0;
            $updated = 0;
            $responsesAdded = 0;
            $skipped = 0;
            $importedIds = [];

            foreach ($rows as $row) {
                $val = static fn(string $f): string => isset($fieldToIdx[$f]) && isset($row[$fieldToIdx[$f]])
                    ? trim((string)$row[$fieldToIdx[$f]])
                    : '';

                $name       = $val('name');
                $phone      = $val('phone');
                $email      = $val('email');
                $sourceRaw  = $val('source');
                $source     = $sourceRaw !== '' ? $this->normalizeSource($sourceRaw) : $defaultSource;
                $subject    = $val('subject') ?: 'Bridal Enquiry';
                $message    = $val('message');
                $response   = $val('last_response');
                $status     = $this->normalizeStatus($val('status'));
                $eventDate  = $val('event_date');
                $budget     = $val('budget');
                $sku        = $val('product_sku');
                $followupAt = $val('next_followup_at');
                $priorityIn = strtolower($val('priority'));
                $priority   = in_array($priorityIn, ['high', 'normal', 'low'], true)
                    ? $priorityIn
                    : (($eventDate !== '' || $status === 'trial_scheduled') ? 'high' : 'normal');
                $notes      = $val('notes');

                if ($name === '' && $phone === '' && $email === '') {
                    $skipped++;
                    continue;
                }
                if ($name === '') {
                    $name = $phone ?: $email;
                }

                // Auto-upgrade status from new -> contacted if sheet already has a customer response
                if ($status === 'new' && $response !== '') {
                    $status = 'contacted';
                }

                $normPhone = $this->normalizePhone($phone);
                $normEmail = strtolower($email);
                $matchId = 0;
                if ($mergeDuplicates) {
                    if ($normPhone !== '' && isset($existingByPhone[$normPhone])) {
                        $matchId = $existingByPhone[$normPhone];
                    } elseif ($normEmail !== '' && isset($existingByEmail[$normEmail])) {
                        $matchId = $existingByEmail[$normEmail];
                    }
                }

                if ($matchId > 0) {
                    $stmt = mysqli_prepare($this->db, "UPDATE leads SET
                        status = CASE WHEN ? <> 'new' THEN ? ELSE status END,
                        event_date = CASE WHEN ? <> '' THEN ? ELSE event_date END,
                        budget = CASE WHEN ? <> '' THEN ? ELSE budget END,
                        product_sku = CASE WHEN ? <> '' THEN ? ELSE product_sku END,
                        next_followup_at = CASE WHEN ? <> '' THEN ? ELSE next_followup_at END,
                        notes = CASE WHEN ? <> '' THEN ? ELSE notes END
                        WHERE id = ?");
                    if ($stmt) {
                        mysqli_stmt_bind_param(
                            $stmt,
                            'ssssssssssssi',
                            $status, $status,
                            $eventDate, $eventDate,
                            $budget, $budget,
                            $sku, $sku,
                            $followupAt, $followupAt,
                            $notes, $notes,
                            $matchId
                        );
                        @mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                    }
                    if ($response !== '') {
                        $this->insertResponseRow($matchId, 'excel_import', 'inbound', $response, 'Excel Import');
                        $responsesAdded++;
                    }
                    $importedIds[] = $matchId;
                    $updated++;
                } else {
                    $stmt = mysqli_prepare($this->db, "INSERT INTO leads (name, phone, email, source, subject, message, product_sku, event_date, budget, status, priority, notes, last_response, next_followup_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt) {
                        mysqli_stmt_bind_param(
                            $stmt,
                            'ssssssssssssss',
                            $name, $phone, $email, $source, $subject, $message, $sku,
                            $eventDate, $budget, $status, $priority, $notes, $response, $followupAt
                        );
                        if (@mysqli_stmt_execute($stmt)) {
                            $newId = (int)mysqli_insert_id($this->db);
                            $inserted++;
                            $importedIds[] = $newId;
                            if ($normPhone !== '') $existingByPhone[$normPhone] = $newId;
                            if ($normEmail !== '') $existingByEmail[$normEmail] = $newId;
                            if ($response !== '') {
                                $this->insertResponseRow($newId, 'excel_import', 'inbound', $response, 'Excel Import');
                                $responsesAdded++;
                            }
                        } else {
                            $skipped++;
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            }

            $this->jsonOut([
                'ok'              => true,
                'inserted'        => $inserted,
                'updated'         => $updated,
                'responses_added' => $responsesAdded,
                'skipped'         => $skipped,
                'lead_ids'        => array_slice($importedIds, 0, 20),
            ]);
        }

        // 3. Lead Detail & Response Timeline
        if ($act === 'lead_detail') {
            $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
            if ($id <= 0) $this->jsonOut(['ok' => false, 'error' => 'Invalid lead id'], 400);
            $r = @mysqli_query($this->db, "SELECT * FROM leads WHERE id = $id LIMIT 1");
            $lead = $r ? mysqli_fetch_assoc($r) : null;
            if (!$lead) $this->jsonOut(['ok' => false, 'error' => 'Lead not found'], 404);

            $responses = [];
            if ($rr = @mysqli_query($this->db, "SELECT * FROM lead_responses WHERE lead_id = $id ORDER BY id DESC LIMIT 50")) {
                while ($row = mysqli_fetch_assoc($rr)) {
                    $responses[] = $row;
                }
            }
            $this->jsonOut(['ok' => true, 'lead' => $lead, 'responses' => $responses]);
        }

        // 4. Add response / call note / WhatsApp reply to lead timeline
        if ($act === 'add_response') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $leadId     = (int)($body['lead_id'] ?? 0);
            $channel    = trim((string)($body['channel'] ?? 'whatsapp'));
            $direction  = in_array(($body['direction'] ?? ''), ['inbound', 'outbound', 'internal'], true) ? $body['direction'] : 'inbound';
            $message    = trim((string)($body['message'] ?? ''));
            $newStatus  = trim((string)($body['status'] ?? ''));
            $followupAt = trim((string)($body['next_followup_at'] ?? ''));

            if ($leadId <= 0 || $message === '') {
                $this->jsonOut(['ok' => false, 'error' => 'Please enter a response or note.'], 400);
            }
            if (!isset(self::CHANNELS[$channel])) $channel = 'note';

            $adminName = (string)($_SESSION['admin_name'] ?? $_SESSION['admin_username'] ?? 'Admin');
            $this->insertResponseRow($leadId, $channel, $direction, $message, $adminName);

            if ($newStatus !== '' && isset(self::STATUSES[$newStatus])) {
                $stEsc = mysqli_real_escape_string($this->db, $newStatus);
                @mysqli_query($this->db, "UPDATE leads SET status = '$stEsc' WHERE id = $leadId");
            }
            if ($followupAt !== '') {
                $fEsc = mysqli_real_escape_string($this->db, $followupAt);
                @mysqli_query($this->db, "UPDATE leads SET next_followup_at = '$fEsc' WHERE id = $leadId");
            }

            $r = @mysqli_query($this->db, "SELECT * FROM leads WHERE id = $leadId LIMIT 1");
            $lead = $r ? mysqli_fetch_assoc($r) : null;
            $responses = [];
            if ($rr = @mysqli_query($this->db, "SELECT * FROM lead_responses WHERE lead_id = $leadId ORDER BY id DESC LIMIT 50")) {
                while ($row = mysqli_fetch_assoc($rr)) $responses[] = $row;
            }
            $this->jsonOut(['ok' => true, 'lead' => $lead, 'responses' => $responses]);
        }

        // 5. AI Smart Reply & Conversion Action for a specific lead
        if ($act === 'ai_draft_reply') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $leadId = (int)($body['lead_id'] ?? $_GET['lead_id'] ?? 0);
            if ($leadId <= 0) $this->jsonOut(['ok' => false, 'error' => 'Invalid lead id'], 400);

            $r = @mysqli_query($this->db, "SELECT * FROM leads WHERE id = $leadId LIMIT 1");
            $lead = $r ? mysqli_fetch_assoc($r) : null;
            if (!$lead) $this->jsonOut(['ok' => false, 'error' => 'Lead not found'], 404);

            $history = [];
            if ($rr = @mysqli_query($this->db, "SELECT channel, direction, message, created_at FROM lead_responses WHERE lead_id = $leadId ORDER BY id DESC LIMIT 8")) {
                while ($row = mysqli_fetch_assoc($rr)) $history[] = $row;
            }

            $gemini = new SeoGeminiService();
            if (!$gemini->isConfigured()) {
                $this->jsonOut(['ok' => false, 'error' => 'Gemini API Key is not configured in new_admin/Config/secrets.php.'], 400);
            }

            $prompt = "You are the Bridal Sales Concierge AI for Sri Shringarr Fashion Studio (Vile Parle East, Mumbai — Shyamkamal Building B/1, Flat 104, Agarwal Market, Open Tue–Sun 11 AM–8 PM, Closed Monday, WhatsApp +91 74004 13163).\n"
                . "We Rent & Sell luxury bridal lehengas, evening gowns, Indo-western outfits, Kundan, Polki, American Diamond & Temple bridal jewellery (custom-fitted, sanitized, pan-India delivery).\n\n"
                . "Analyze this lead & response history and craft a warm, high-converting response:\n"
                . json_encode([
                    'name'             => $lead['name'],
                    'source'           => $lead['source'],
                    'subject'          => $lead['subject'],
                    'message'          => $lead['message'],
                    'last_response'    => $lead['last_response'],
                    'event_date'       => $lead['event_date'],
                    'budget'           => $lead['budget'],
                    'product_sku'      => $lead['product_sku'],
                    'status'           => $lead['status'],
                    'response_history' => $history,
                ], JSON_UNESCAPED_UNICODE) . "\n\n"
                . "Return ONLY valid JSON with these exact keys:\n"
                . "{\n"
                . "  \"score\": 0-100 integer conversion likelihood,\n"
                . "  \"intent_summary\": \"short 8-14 word summary of what bride/customer wants\",\n"
                . "  \"recommended_priority\": \"high\" | \"normal\" | \"low\",\n"
                . "  \"suggested_status\": \"new\" | \"contacted\" | \"trial_scheduled\" | \"follow_up\" | \"converted\" | \"lost\",\n"
                . "  \"next_best_action\": \"1 concise internal action for staff\",\n"
                . "  \"whatsapp_reply\": \"warm luxury WhatsApp message under 75 words inviting to Vile Parle studio trial or video call; do NOT use placeholders like [Your Name]\",\n"
                . "  \"call_talking_points\": [\"point 1\", \"point 2\"]\n"
                . "}";

            $res = $gemini->generate($prompt, true, 0.35, 35, 'fast');
            if (!$res['ok'] || !is_array($res['data'])) {
                $this->jsonOut(['ok' => false, 'error' => $res['error'] ?? 'Gemini call failed'], 500);
            }

            $ai = $res['data'];
            $score = max(0, min(100, (int)($ai['score'] ?? 60)));
            $sumEsc = mysqli_real_escape_string($this->db, substr((string)($ai['intent_summary'] ?? ''), 0, 250));
            $prio = in_array(($ai['recommended_priority'] ?? ''), ['high', 'normal', 'low'], true) ? $ai['recommended_priority'] : $lead['priority'];
            @mysqli_query($this->db, "UPDATE leads SET ai_score = $score, ai_summary = '$sumEsc', priority = '$prio' WHERE id = $leadId");

            $waUrl = $this->buildWaUrl((string)$lead['phone'], (string)($ai['whatsapp_reply'] ?? ''));

            $this->jsonOut([
                'ok'     => true,
                'ai'     => $ai,
                'wa_url' => $waUrl,
                'model'  => $res['model'] ?? '',
            ]);
        }

        // 6. Batch AI Score active unscored leads
        if ($act === 'ai_score_batch') {
            $gemini = new SeoGeminiService();
            if (!$gemini->isConfigured()) {
                $this->jsonOut(['ok' => false, 'error' => 'Gemini API Key is not configured.'], 400);
            }

            $batch = [];
            $r = @mysqli_query($this->db, "SELECT id, name, source, subject, message, last_response, event_date, budget, product_sku, status FROM leads WHERE status NOT IN ('converted','lost') ORDER BY (ai_score = 0) DESC, id DESC LIMIT 15");
            if ($r) {
                while ($row = mysqli_fetch_assoc($r)) $batch[] = $row;
            }
            if (empty($batch)) {
                $this->jsonOut(['ok' => true, 'scored' => 0, 'message' => 'No active leads in pipeline to score yet.']);
            }

            $prompt = "Score each lead (0-100) for booking likelihood at Sri Shringarr Bridal Wear & Jewellery Rental Mumbai, and write a concise <=12 word AI summary + priority ('high'|'normal'|'low').\n"
                . "Leads:\n" . json_encode($batch, JSON_UNESCAPED_UNICODE) . "\n\n"
                . "Return ONLY valid JSON: {\"results\": [{\"id\": int, \"score\": int, \"priority\": \"high\"|\"normal\"|\"low\", \"summary\": \"...\"}]}";

            $res = $gemini->generate($prompt, true, 0.2, 40, 'fast');
            if (!$res['ok'] || !is_array($res['data']['results'] ?? null)) {
                $this->jsonOut(['ok' => false, 'error' => $res['error'] ?? 'Gemini scoring failed'], 500);
            }

            $count = 0;
            foreach ($res['data']['results'] as $item) {
                $lid = (int)($item['id'] ?? 0);
                if ($lid <= 0) continue;
                $sc = max(0, min(100, (int)($item['score'] ?? 50)));
                $pr = in_array(($item['priority'] ?? ''), ['high', 'normal', 'low'], true) ? $item['priority'] : 'normal';
                $sm = mysqli_real_escape_string($this->db, substr((string)($item['summary'] ?? ''), 0, 250));
                @mysqli_query($this->db, "UPDATE leads SET ai_score = $sc, priority = '$pr', ai_summary = '$sm' WHERE id = $lid");
                $count++;
            }

            $this->jsonOut(['ok' => true, 'scored' => $count, 'model' => $res['model'] ?? '']);
        }

        // 7. Ask AI Sales Director Copilot
        if ($act === 'ai_copilot') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $question = trim((string)($body['question'] ?? 'Analyze all leads, responses, and pending checkout visitors and tell us the top actions to convert bookings today.'));

            $gemini = new SeoGeminiService();
            if (!$gemini->isConfigured()) {
                $this->jsonOut(['ok' => false, 'error' => 'Gemini API Key is not configured.'], 400);
            }

            $statsRow = mysqli_fetch_assoc(@mysqli_query($this->db, "SELECT COUNT(*) total, SUM(status='new') new_cnt, SUM(status='trial_scheduled') trials, SUM(status='follow_up') followups, SUM(status='converted') converted FROM leads")) ?: [];
            $abandonedCnt = (int)(mysqli_fetch_row(@mysqli_query($this->db, "SELECT COUNT(*) FROM checkout_visitors WHERE status IN ('visited','payment_initiated','abandoned') AND (order_id IS NULL OR order_id = 0)"))[0] ?? 0);

            $sampleLeads = [];
            if ($rl = @mysqli_query($this->db, "SELECT id, name, phone, source, subject, message, last_response, event_date, budget, status, ai_score FROM leads WHERE status NOT IN ('lost') ORDER BY id DESC LIMIT 20")) {
                while ($row = mysqli_fetch_assoc($rl)) $sampleLeads[] = $row;
            }
            $sampleCheckout = [];
            if ($rc = @mysqli_query($this->db, "SELECT id, customer_name, customer_phone, customer_email, cart_items_count, cart_total, status, updated_at FROM checkout_visitors WHERE status IN ('visited','payment_initiated','abandoned') AND (order_id IS NULL OR order_id = 0) ORDER BY id DESC LIMIT 10")) {
                while ($row = mysqli_fetch_assoc($rc)) $sampleCheckout[] = $row;
            }

            $prompt = "You are the AI Sales Director for Sri Shringarr Fashion Studio (Vile Parle East, Mumbai; Bridal Lehengas & Jewellery Rent/Buy; WhatsApp +91 74004 13163).\n"
                . "Live Pipeline Snapshot: " . json_encode($statsRow) . " | Pending Checkout Visitors: $abandonedCnt\n"
                . "Active Leads Sample: " . json_encode($sampleLeads, JSON_UNESCAPED_UNICODE) . "\n"
                . "Checkout Recovery Queue: " . json_encode($sampleCheckout, JSON_UNESCAPED_UNICODE) . "\n\n"
                . "Admin Request: " . $question . "\n\n"
                . "Respond crisply with concrete, practical bullet points: priority callbacks, bridal trial conversion scripts, and WhatsApp follow-up tactics specific to our live numbers.";

            $res = $gemini->generate($prompt, false, 0.4, 45, 'smart');
            if (!$res['ok']) {
                $this->jsonOut(['ok' => false, 'error' => $res['error'] ?? 'Gemini copilot failed'], 500);
            }

            $this->jsonOut([
                'ok'      => true,
                'answer'  => $res['text'] ?? '',
                'model'   => $res['model'] ?? '',
                'latency' => $res['latency_ms'] ?? 0,
            ]);
        }

        $this->jsonOut(['ok' => false, 'error' => 'Unknown ajax action'], 400);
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
                $firstResp = trim((string)($_POST['first_response'] ?? ''));

                if ($name !== '' && ($phone !== '' || $email !== '')) {
                    if (!isset(self::SOURCES[$source])) $source = 'manual';
                    if (!in_array($priority, ['low', 'normal', 'high'], true)) $priority = 'normal';
                    $stmt = mysqli_prepare($this->db, "INSERT INTO leads (name, phone, email, source, subject, message, product_sku, event_date, budget, status, priority, last_response) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', ?, ?)");
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'sssssssssss', $name, $phone, $email, $source, $subject, $message, $sku, $eventDate, $budget, $priority, $firstResp);
                        if (mysqli_stmt_execute($stmt)) {
                            $lid = (int)mysqli_insert_id($this->db);
                            if ($firstResp !== '') {
                                $this->insertResponseRow($lid, 'note', 'inbound', $firstResp);
                            }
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
                    @mysqli_query($this->db, "DELETE FROM lead_responses WHERE lead_id = $id");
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
                        $name   = trim((string)($row['customer_name'] ?: 'Guest Checkout Shopper'));
                        $phone  = trim((string)($row['customer_phone'] ?? ''));
                        $email  = trim((string)($row['customer_email'] ?? ''));
                        $total  = (float)($row['cart_total'] ?? 0);
                        $items  = (int)($row['cart_items_count'] ?? 0);
                        $budget = $total > 0 ? ('₹' . number_format($total)) : '';
                        $msg    = "Checkout recovery ({$items} item(s), cart ₹" . number_format($total) . "). Session: " . ($row['session_token'] ?? '-') . " | Address: " . trim((string)($row['shipping_address'] ?? '-'));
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

        // Export CSV (includes Latest Customer Response & AI Score)
        if (isset($_GET['export']) && $_GET['export'] === 'csv' && $this->db) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=srishringarr_leads_responses_' . date('Y-m-d') . '.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Name', 'Phone', 'Email', 'Source', 'Subject', 'Product SKU', 'Event Date', 'Budget', 'Status', 'Priority', 'AI Score', 'AI Summary', 'Message', 'Latest Response', 'Follow-up Date', 'Notes', 'Created At']);
            $res = @mysqli_query($this->db, "SELECT * FROM leads ORDER BY id DESC");
            if ($res) {
                while ($r = mysqli_fetch_assoc($res)) {
                    fputcsv($out, [
                        $r['id'], $r['name'], $r['phone'], $r['email'],
                        self::SOURCES[$r['source']] ?? $r['source'],
                        $r['subject'], $r['product_sku'], $r['event_date'], $r['budget'],
                        self::STATUSES[$r['status']] ?? $r['status'],
                        $r['priority'], $r['ai_score'], $r['ai_summary'],
                        $r['message'], $r['last_response'], $r['next_followup_at'],
                        $r['notes'], $r['created_at'],
                    ]);
                }
            }
            fclose($out);
            exit;
        }

        // KPI counts + Tab Queries (strictly consistent!)
        $kpis = [
            'total' => 0, 'new' => 0, 'trials' => 0, 'converted' => 0,
            'contactus_total' => 0, 'abandoned_total' => 0, 'gemini_configured' => false,
        ];
        $gemini = new SeoGeminiService();
        $kpis['gemini_configured'] = $gemini->isConfigured();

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

            // Unified WHERE for Checkout Recovery Leads so tab badge & rows match 100%
            $abWhereParts = ["status IN ('visited','payment_initiated','abandoned')", "(order_id IS NULL OR order_id = 0)"];
            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) FROM checkout_visitors WHERE " . implode(' AND ', $abWhereParts))) {
                $kpis['abandoned_total'] = (int)(mysqli_fetch_row($r)[0] ?? 0);
            }

            // Pipeline list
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
                $where[] = "(name LIKE '%$qEsc%' OR phone LIKE '%$qEsc%' OR email LIKE '%$qEsc%' OR product_sku LIKE '%$qEsc%' OR subject LIKE '%$qEsc%' OR message LIKE '%$qEsc%' OR last_response LIKE '%$qEsc%')";
            }
            if ($r = @mysqli_query($this->db, "SELECT * FROM leads WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(status, 'new', 'trial_scheduled', 'follow_up', 'contacted', 'converted', 'lost'), ai_score DESC, id DESC LIMIT 150")) {
                while ($row = mysqli_fetch_assoc($r)) {
                    $leads[] = $row;
                }
            }

            // Contact inbox (filter automated link/loan spam unless searched)
            $cWhere = $search !== ''
                ? "(name LIKE '%" . mysqli_real_escape_string($this->db, $search) . "%' OR mobile LIKE '%" . mysqli_real_escape_string($this->db, $search) . "%' OR msg LIKE '%" . mysqli_real_escape_string($this->db, $search) . "%')"
                : "(msg NOT LIKE '%http%' AND msg NOT LIKE '%business loan%' AND msg NOT LIKE '%marketing%' AND LENGTH(TRIM(IFNULL(name,''))) BETWEEN 2 AND 60)";
            if ($r = @mysqli_query($this->db, "SELECT * FROM contactus WHERE $cWhere ORDER BY id DESC LIMIT 80")) {
                while ($row = mysqli_fetch_assoc($r)) {
                    $contactHistory[] = $row;
                }
            }

            // Checkout recovery rows (matches $abWhereParts + optional search)
            $abListWhere = $abWhereParts;
            if ($search !== '') {
                $qEsc = mysqli_real_escape_string($this->db, $search);
                $abListWhere[] = "(IFNULL(customer_name,'') LIKE '%$qEsc%' OR IFNULL(customer_phone,'') LIKE '%$qEsc%' OR IFNULL(customer_email,'') LIKE '%$qEsc%' OR IFNULL(session_token,'') LIKE '%$qEsc%' OR IFNULL(shipping_address,'') LIKE '%$qEsc%')";
            }
            if ($r = @mysqli_query($this->db, "SELECT * FROM checkout_visitors WHERE " . implode(' AND ', $abListWhere) . " ORDER BY id DESC LIMIT 80")) {
                while ($row = mysqli_fetch_assoc($r)) {
                    $abandonedLeads[] = $row;
                }
            }
        }

        $pageTitle = 'Leads Management';
        $statuses = self::STATUSES;
        $sources = self::SOURCES;
        $channels = self::CHANNELS;
        require __DIR__ . '/../Views/leads/index.php';
    }
}
