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
        'contacted'       => 'Contacted / DNA',
        'trial_scheduled' => 'Trial / Visit',
        'follow_up'       => 'Follow Up',
        'converted'       => 'Converted',
        'lost'            => 'Closed / Lost',
    ];

    public const SOURCES = [
        'instagram'         => 'Instagram / Ads',
        'facebook'          => 'Facebook / Ads',
        'flyrobe'           => 'Flyrobe Alliance',
        'google'            => 'Google / Search',
        'justdial'          => 'Justdial',
        'wedmegood'         => 'WedMeGood',
        'whatsapp'          => 'WhatsApp Concierge',
        'contact_form'      => 'Contact Form',
        'checkout_recovery' => 'Checkout Recovery',
        'studio_trial'      => 'Studio Trial',
        'product_enquiry'   => 'Product Enquiry',
        'chatgpt_ai'        => 'ChatGPT / AI Ref',
        'referral'          => 'Friend / Referral',
        'walk_in'           => 'Vile Parle Walk-in',
        'excel_import'      => 'Excel / Sheet Import',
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
            wa_number VARCHAR(40) NOT NULL DEFAULT '',
            email VARCHAR(150) NOT NULL DEFAULT '',
            location VARCHAR(120) NOT NULL DEFAULT '',
            source VARCHAR(50) NOT NULL DEFAULT 'contact_form',
            subject VARCHAR(180) NOT NULL DEFAULT '',
            message TEXT NULL,
            product_id INT NOT NULL DEFAULT 0,
            product_sku VARCHAR(64) NOT NULL DEFAULT '',
            product_name VARCHAR(255) NOT NULL DEFAULT '',
            event_date VARCHAR(48) NOT NULL DEFAULT '',
            budget VARCHAR(64) NOT NULL DEFAULT '',
            status VARCHAR(32) NOT NULL DEFAULT 'new',
            priority VARCHAR(16) NOT NULL DEFAULT 'normal',
            notes TEXT NULL,
            assigned_to VARCHAR(80) NOT NULL DEFAULT '',
            ai_score INT NOT NULL DEFAULT 0,
            ai_summary VARCHAR(255) NOT NULL DEFAULT '',
            last_response TEXT NULL,
            next_followup_at VARCHAR(48) NOT NULL DEFAULT '',
            response_count INT NOT NULL DEFAULT 0,
            ip_address VARCHAR(64) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_source (source),
            INDEX idx_phone (phone(20)),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $existingCols = [];
        if ($colRes = @mysqli_query($this->db, "SHOW COLUMNS FROM leads")) {
            while ($cr = mysqli_fetch_assoc($colRes)) {
                $existingCols[$cr['Field']] = true;
            }
        }
        $alterCols = [
            'wa_number'        => "ADD COLUMN wa_number VARCHAR(40) NOT NULL DEFAULT '' AFTER phone",
            'location'         => "ADD COLUMN location VARCHAR(120) NOT NULL DEFAULT '' AFTER email",
            'ai_score'         => "ADD COLUMN ai_score INT NOT NULL DEFAULT 0",
            'ai_summary'       => "ADD COLUMN ai_summary VARCHAR(255) NOT NULL DEFAULT ''",
            'last_response'    => "ADD COLUMN last_response TEXT NULL",
            'next_followup_at' => "ADD COLUMN next_followup_at VARCHAR(48) NOT NULL DEFAULT ''",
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

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS site_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS lead_calls (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lead_id INT NOT NULL DEFAULT 0,
            conversation_id VARCHAR(120) NOT NULL,
            agent_id VARCHAR(120) NOT NULL DEFAULT '',
            caller_phone VARCHAR(40) NOT NULL DEFAULT '',
            direction VARCHAR(20) NOT NULL DEFAULT 'outbound',
            status VARCHAR(32) NOT NULL DEFAULT 'completed',
            duration_secs INT NOT NULL DEFAULT 0,
            summary TEXT NULL,
            transcript_text MEDIUMTEXT NULL,
            transcript_json MEDIUMTEXT NULL,
            evaluation_json TEXT NULL,
            audio_file VARCHAR(255) NOT NULL DEFAULT '',
            audio_bytes INT NOT NULL DEFAULT 0,
            booked_slot VARCHAR(100) NOT NULL DEFAULT '',
            failure_reason VARCHAR(255) NOT NULL DEFAULT '',
            raw_payload MEDIUMTEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_conv_id (conversation_id),
            INDEX idx_lead_calls (lead_id),
            INDEX idx_call_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS lead_appointments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lead_id INT NOT NULL DEFAULT 0,
            customer_name VARCHAR(150) NOT NULL,
            customer_phone VARCHAR(40) NOT NULL DEFAULT '',
            appointment_type VARCHAR(32) NOT NULL DEFAULT 'studio_trial',
            appointment_date DATE NOT NULL,
            slot_time VARCHAR(24) NOT NULL,
            product_sku VARCHAR(120) NOT NULL DEFAULT '',
            notes TEXT NULL,
            status VARCHAR(24) NOT NULL DEFAULT 'scheduled',
            source VARCHAR(32) NOT NULL DEFAULT 'ai_voice',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_appt_date (appointment_date, slot_time),
            INDEX idx_appt_lead (lead_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS lead_todos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lead_id INT NOT NULL DEFAULT 0,
            call_id INT NOT NULL DEFAULT 0,
            title VARCHAR(255) NOT NULL,
            action_type VARCHAR(32) NOT NULL DEFAULT 'whatsapp',
            priority VARCHAR(16) NOT NULL DEFAULT 'normal',
            due_date VARCHAR(32) NOT NULL DEFAULT '',
            suggested_sku_query VARCHAR(120) NOT NULL DEFAULT '',
            whatsapp_draft TEXT NULL,
            status VARCHAR(24) NOT NULL DEFAULT 'open',
            created_by VARCHAR(60) NOT NULL DEFAULT 'Gemini AI',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_todo_lead (lead_id),
            INDEX idx_todo_status (status),
            INDEX idx_todo_call (call_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private function getVoiceRecordingsDir(): string
    {
        $dir = dirname(__DIR__, 2) . '/API/storage/call_recordings';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir;
    }

    private function getVoiceSettings(): array
    {
        $keys = ['elevenlabs_agent_id', 'elevenlabs_api_key', 'elevenlabs_webhook_secret', 'voice_tool_token'];
        $out = [
            'elevenlabs_agent_id'       => '',
            'elevenlabs_api_key'        => '',
            'elevenlabs_webhook_secret' => '',
            'voice_tool_token'          => '',
        ];
        if (!$this->db) return $out;
        $in = "'" . implode("','", $keys) . "'";
        if ($r = @mysqli_query($this->db, "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ($in)")) {
            while ($row = mysqli_fetch_assoc($r)) {
                $k = (string)$row['setting_key'];
                if (array_key_exists($k, $out)) {
                    $out[$k] = trim((string)$row['setting_value']);
                }
            }
        }
        return $out;
    }

    private function saveVoiceSetting(string $key, string $val): void
    {
        if (!$this->db) return;
        $stmt = @mysqli_prepare($this->db, "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $key, $val);
            @mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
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

    private function normalizeSheetDate(?string $raw): ?string
    {
        $s = trim((string)$raw);
        if ($s === '') return null;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{2}:\d{2}:\d{2}))?/', $s, $m)) {
            $y = (int)$m[1];
            if ($y >= 2000 && $y <= 2100 && checkdate((int)$m[2], (int)$m[3], $y)) {
                return "{$m[1]}-{$m[2]}-{$m[3]} " . ($m[4] ?? '00:00:00');
            }
        }
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})/', $s, $m)) {
            $d = (int)$m[1];
            $mo = (int)$m[2];
            $y = (int)$m[3];
            if ($y < 100) $y += 2000;
            if ($mo > 12 && $d <= 12) {
                [$d, $mo] = [$mo, $d];
            }
            if ($y >= 2000 && $y <= 2100 && $mo >= 1 && $mo <= 12 && $d >= 1 && $d <= 31 && checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d 00:00:00', $y, $mo, $d);
            }
        }
        return null;
    }

    private function normalizeStatus(?string $raw, string $inquiryText = ''): string
    {
        $v = strtolower(trim((string)$raw . ' ' . $inquiryText));
        if ($v === '') return 'new';
        if (isset(self::STATUSES[strtolower(trim((string)$raw))])) return strtolower(trim((string)$raw));

        if (strpos($v, 'not required') !== false || strpos($v, 'fake call') !== false || strpos($v, 'wrong number') !== false || strpos($v, 'cancelled') !== false) {
            return 'lost';
        }
        if (strpos($v, 'booked') !== false || strpos($v, 'converted') !== false || strpos($v, 'paid') !== false || strpos($v, 'order done') !== false) {
            return 'converted';
        }
        if (strpos($v, 'visited') !== false || strpos($v, 'will visit') !== false || strpos($v, 'selected outfits') !== false || strpos($v, 'trial') !== false) {
            return 'trial_scheduled';
        }
        if (strpos($v, 'will revert') !== false || strpos($v, 'interested') !== false || strpos($v, 'followup') !== false || strpos($v, 'follow up') !== false || strpos($v, 'call after') !== false || strpos($v, 'callback') !== false || strpos($v, 'costmiz') !== false) {
            return 'follow_up';
        }
        if (strpos($v, 'dna') !== false || strpos($v, 'switch off') !== false || strpos($v, 'busy') !== false || strpos($v, 'not available') !== false || strpos($v, 'no answer') !== false || strpos($v, 'called') !== false) {
            return 'contacted';
        }
        return 'new';
    }

    private function normalizeSource(?string $raw): string
    {
        $v = strtolower(trim((string)$raw));
        if ($v === '') return 'excel_import';
        if (isset(self::SOURCES[$v])) return $v;
        if (strpos($v, 'fly') !== false || strpos($v, 'fyrobe') !== false) return 'flyrobe';
        if (strpos($v, 'insta') !== false || strpos($v, 'inst ') !== false || $v === 'inst' || strpos($v, 'reel') !== false) return 'instagram';
        if (strpos($v, 'fb') !== false || strpos($v, 'facebook') !== false || strpos($v, 'meta') !== false) return 'facebook';
        if (strpos($v, 'google') !== false) return 'google';
        if (strpos($v, 'just') !== false || $v === 'jd' || strpos($v, '/jd') !== false) return 'justdial';
        if (strpos($v, 'wedme') !== false) return 'wedmegood';
        if (strpos($v, 'chatgpt') !== false || strpos($v, 'chat gpt') !== false) return 'chatgpt_ai';
        if (strpos($v, 'whats') !== false || strpos($v, 'wa ') !== false) return 'whatsapp';
        if (strpos($v, 'friend') !== false || strpos($v, 'cousin') !== false || strpos($v, 'ref') !== false || strpos($v, 'sis') !== false || strpos($v, 'client') !== false || strpos($v, 'mua') !== false) return 'referral';
        if (strpos($v, 'walk') !== false || strpos($v, 'store') !== false || strpos($v, 'board') !== false || strpos($v, 'boar') !== false) return 'walk_in';
        if (strpos($v, 'website') !== false || strpos($v, 'online') !== false || strpos($v, 'net') !== false) return 'contact_form';
        if (strpos($v, 'trial') !== false) return 'studio_trial';
        if (strpos($v, 'checkout') !== false || strpos($v, 'abandon') !== false) return 'checkout_recovery';
        return 'excel_import';
    }

    private function autoMapColumns(array $headers, array $sampleRows = []): array
    {
        $map = [];
        $patterns = [
            'created_at'       => ['date', 'created', 'timestamp', 'lead date'],
            'name'             => ['name', 'customer', 'bride', 'client', 'lead name', 'full name'],
            'phone'            => ['number', 'phone', 'mobile', 'contact', 'tel'],
            'wa_number'        => ['whatsapp number', 'wa number', 'whatsapp no'],
            'location'         => ['location', 'city', 'area', 'address'],
            'source'           => ['via', 'source', 'channel', 'platform', 'lead source', 'origin'],
            'subject'          => ['occasion', 'subject', 'category', 'interest'],
            'message'          => ['inquiry details', 'enquiry details', 'inquiry', 'enquiry', 'message', 'requirement', 'looking for', 'details'],
            'next_followup_at' => ['followup', 'follow up', 'follow-up', 'next call', 'callback'],
            'event_date'       => ['ocassion date', 'occasion date', 'event date', 'wedding date', 'function date'],
            'last_response'    => ['response', 'reply', 'feedback', 'customer response', 'outcome', 'remark', 'remarks'],
            'status'           => ['status', 'stage', 'lead status', 'state'],
            'budget'           => ['budget', 'price', 'amount', 'value'],
            'product_sku'      => ['sku', 'product', 'code', 'item'],
            'priority'         => ['priority', 'hot', 'urgency'],
            'notes'            => ['note', 'notes', 'comment', 'comments', 'internal'],
            'email'            => ['email', 'mail', 'e-mail'],
            'call_1_date'      => ['call 1 date'],
            'caller_1'         => ['caller 1', 'calling'],
            'call_2_date'      => ['call 2 date'],
            'caller_2'         => ['caller 2'],
            'call_3_date'      => ['call 3 date'],
            'caller_3'         => ['caller 3'],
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

        // Detect unnamed trailing Email column (e.g. Col 20 in "whatsapp leads 1" sheet)
        if (!in_array('email', $map, true) && !empty($sampleRows)) {
            $colCount = count($headers);
            for ($ci = 0; $ci < $colCount; $ci++) {
                if (isset($map[(string)$ci])) continue;
                $atHits = 0;
                foreach (array_slice($sampleRows, 0, 25) as $sr) {
                    $cell = trim((string)($sr[$ci] ?? ''));
                    if ($cell !== '' && filter_var($cell, FILTER_VALIDATE_EMAIL)) {
                        $atHits++;
                    }
                }
                if ($atHits >= 2) {
                    $map[(string)$ci] = 'email';
                    break;
                }
            }
        }

        return $map;
    }

    private function insertResponseRow(int $leadId, string $channel, string $direction, string $message, string $recordedBy = 'Admin', ?string $createdAt = null): void
    {
        if (!$this->db || $leadId <= 0 || trim($message) === '') return;
        if ($createdAt !== null) {
            $stmt = mysqli_prepare($this->db, "INSERT INTO lead_responses (lead_id, channel, direction, message, recorded_by, created_at) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'isssss', $leadId, $channel, $direction, $message, $recordedBy, $createdAt);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        } else {
            $stmt = mysqli_prepare($this->db, "INSERT INTO lead_responses (lead_id, channel, direction, message, recorded_by) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'issss', $leadId, $channel, $direction, $message, $recordedBy);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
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

    /**
     * Reusable high-speed batch importer used by both Excel/CSV upload and Google Sheet URL sync.
     */
    public function importMappedRows(array $rows, array $mapping, bool $mergeDuplicates = true, string $defaultSource = 'excel_import'): array
    {
        if (!$this->db || empty($rows)) {
            return ['ok' => false, 'error' => 'No rows supplied to import.'];
        }
        @mysqli_set_charset($this->db, 'utf8mb4');
        @set_time_limit(120);

        $fieldToIdx = [];
        foreach ($mapping as $colIdx => $fieldName) {
            if ($fieldName !== '' && $fieldName !== 'ignore') {
                $fieldToIdx[$fieldName] = (int)$colIdx;
            }
        }

        $existingByPhone = [];
        $existingByEmail = [];
        if ($mergeDuplicates) {
            if ($r = @mysqli_query($this->db, "SELECT id, phone, wa_number, email FROM leads")) {
                while ($row = mysqli_fetch_assoc($r)) {
                    $np = $this->normalizePhone($row['phone']);
                    if (strlen($np) >= 8) $existingByPhone[$np] = (int)$row['id'];
                    $nwp = $this->normalizePhone($row['wa_number'] ?? '');
                    if (strlen($nwp) >= 8 && !isset($existingByPhone[$nwp])) $existingByPhone[$nwp] = (int)$row['id'];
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

        mysqli_begin_transaction($this->db);

        $insStmt = mysqli_prepare($this->db, "INSERT INTO leads (name, phone, wa_number, email, location, source, subject, message, product_sku, event_date, budget, status, priority, notes, assigned_to, last_response, next_followup_at, response_count, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $updStmt = mysqli_prepare($this->db, "UPDATE leads SET
            wa_number = CASE WHEN ? <> '' THEN ? ELSE wa_number END,
            location = CASE WHEN ? <> '' THEN ? ELSE location END,
            status = CASE WHEN ? <> 'new' THEN ? ELSE status END,
            event_date = CASE WHEN ? <> '' THEN ? ELSE event_date END,
            budget = CASE WHEN ? <> '' THEN ? ELSE budget END,
            product_sku = CASE WHEN ? <> '' THEN ? ELSE product_sku END,
            next_followup_at = CASE WHEN ? <> '' THEN ? ELSE next_followup_at END,
            notes = CASE WHEN ? <> '' THEN ? ELSE notes END,
            last_response = CASE WHEN ? <> '' THEN ? ELSE last_response END
            WHERE id = ?");
        $respStmt = mysqli_prepare($this->db, "INSERT INTO lead_responses (lead_id, channel, direction, message, recorded_by) VALUES (?, ?, ?, ?, ?)");

        try {
            foreach ($rows as $row) {
                $val = static fn(string $f): string => isset($fieldToIdx[$f]) && isset($row[$fieldToIdx[$f]])
                    ? trim((string)$row[$fieldToIdx[$f]])
                    : '';

                $name       = $val('name');
                $phone      = $val('phone');
                $waNumber   = $val('wa_number');
                if ($phone === '' && $waNumber !== '') {
                    $phone = $waNumber;
                }
                $email      = $val('email');
                $location   = $val('location');
                $viaRaw     = $val('source');
                $inquiryRaw = $val('message');

                // Skip empty checkbox-only template rows
                if ($name === '' && $phone === '' && $email === '' && $inquiryRaw === '') {
                    $skipped++;
                    continue;
                }
                if ($name === '') {
                    $name = $phone ?: ($email ?: 'WhatsApp Lead');
                }

                // Extract SKU codes if written in `via` or `Inquiry details` (e.g. "FM48013/3 fm5054/3", "FM5427-4")
                $sku = $val('product_sku');
                if ($sku === '' && preg_match_all('/\b(?:FM|YNL|EAR|B|K|T|NK|D|SE|SET)\s*[-_]?\s*\d{2,6}(?:[\/\-]\d+)?\b/i', $viaRaw . ' ' . $inquiryRaw, $skuMatches)) {
                    $sku = strtoupper(implode(', ', array_unique(array_slice($skuMatches[0], 0, 3))));
                }

                // Resolve Source & Subject cleanly (handles sheets where `via` has "Lehenga"/"Jewellery" vs "insta"/"flyrobe")
                $subject = $val('subject');
                $source = $viaRaw !== '' ? $this->normalizeSource($viaRaw) : $defaultSource;
                if ($subject === '') {
                    if (stripos($viaRaw . ' ' . $inquiryRaw, 'lehenga') !== false) $subject = 'Bridal Lehenga';
                    elseif (stripos($viaRaw . ' ' . $inquiryRaw, 'gown') !== false) $subject = 'Gowns / Reception Wear';
                    elseif (stripos($viaRaw . ' ' . $inquiryRaw, 'jewel') !== false || stripos($viaRaw . ' ' . $inquiryRaw, 'kundan') !== false || stripos($viaRaw . ' ' . $inquiryRaw, 'choker') !== false) $subject = 'Bridal Jewellery';
                    elseif ($viaRaw !== '' && $source === 'excel_import') $subject = $viaRaw;
                    else $subject = 'Bridal Enquiry';
                }

                // Parse slash-separated inquiry + response trail (e.g. "will visit / dna / visited 10 june")
                $explicitResp = $val('last_response');
                $followupRaw  = $val('next_followup_at');
                $eventDate    = $val('event_date');
                $budget       = $val('budget');
                if ($budget === '' && preg_match('/\b(\d+(?:\.\d+)?)\s*k\b/i', $followupRaw . ' ' . $inquiryRaw, $bm)) {
                    $budget = '₹' . number_format((float)$bm[1] * 1000);
                }
                $notes = $val('notes');
                $createdSql = $this->normalizeSheetDate($val('created_at')) ?? date('Y-m-d H:i:s');

                // Build call timeline notes from Call 1..3 + Caller 1..3
                $callLogs = [];
                $lastCaller = '';
                foreach ([1, 2, 3] as $ci) {
                    $cDate = $val("call_{$ci}_date");
                    $cWho  = $val("caller_{$ci}");
                    if ($cWho !== '') $lastCaller = ucwords(strtolower($cWho));
                    if ($cDate !== '' || $cWho !== '') {
                        $callLogs[] = "Call {$ci}: " . trim($cDate . ($cWho !== '' ? " ({$cWho})" : ''));
                    }
                }

                // Split slash-separated updates in `Inquiry details` into structured timeline items
                $timelineToAdd = [];
                $primaryMessage = $inquiryRaw;
                $derivedLastResp = $explicitResp;
                if ($inquiryRaw !== '' && strpos($inquiryRaw, '/') !== false && !preg_match('/\d+\/\d+/', $inquiryRaw)) {
                    $segs = array_values(array_filter(array_map('trim', explode('/', $inquiryRaw)), static fn($s) => $s !== ''));
                    if (count($segs) > 1) {
                        $primaryMessage = $segs[0];
                        for ($si = 1; $si < count($segs); $si++) {
                            $timelineToAdd[] = ['excel_import', 'inbound', $segs[$si], $lastCaller ?: 'Sheet Import'];
                        }
                        if ($derivedLastResp === '') {
                            $derivedLastResp = end($segs);
                        }
                    }
                } elseif ($explicitResp !== '') {
                    $timelineToAdd[] = ['excel_import', 'inbound', $explicitResp, $lastCaller ?: 'Sheet Import'];
                }
                if ($followupRaw !== '' && !in_array(strtolower($followupRaw), ['followup', 'follow up'], true)) {
                    $timelineToAdd[] = ['note', 'internal', 'Follow-up note: ' . $followupRaw, $lastCaller ?: 'Sheet Import'];
                    if ($derivedLastResp === '') $derivedLastResp = $followupRaw;
                }
                if (!empty($callLogs)) {
                    $timelineToAdd[] = ['call', 'outbound', implode(' | ', $callLogs), $lastCaller ?: 'Caller Team'];
                }

                $statusRaw = $val('status');
                $status = $this->normalizeStatus($statusRaw, $inquiryRaw . ' ' . $followupRaw);
                if ($status === 'new' && $derivedLastResp !== '') {
                    $status = 'contacted';
                }

                $priorityIn = strtolower($val('priority'));
                $priority = in_array($priorityIn, ['high', 'normal', 'low'], true)
                    ? $priorityIn
                    : ((in_array($status, ['trial_scheduled', 'follow_up'], true) || $eventDate !== '' || stripos($followupRaw, 'interested') !== false) ? 'high' : 'normal');

                $normPhone = $this->normalizePhone($phone);
                $normWa    = $this->normalizePhone($waNumber);
                $normEmail = strtolower($email);
                $matchId = 0;
                if ($mergeDuplicates) {
                    if ($normPhone !== '' && isset($existingByPhone[$normPhone])) $matchId = $existingByPhone[$normPhone];
                    elseif ($normWa !== '' && isset($existingByPhone[$normWa])) $matchId = $existingByPhone[$normWa];
                    elseif ($normEmail !== '' && isset($existingByEmail[$normEmail])) $matchId = $existingByEmail[$normEmail];
                }

                if ($matchId > 0) {
                    if ($updStmt) {
                        mysqli_stmt_bind_param(
                            $updStmt,
                            'ssssssssssssssssssi',
                            $waNumber, $waNumber,
                            $location, $location,
                            $status, $status,
                            $eventDate, $eventDate,
                            $budget, $budget,
                            $sku, $sku,
                            $followupRaw, $followupRaw,
                            $notes, $notes,
                            $derivedLastResp, $derivedLastResp,
                            $matchId
                        );
                        @mysqli_stmt_execute($updStmt);
                    }
                    $updated++;
                    $importedIds[] = $matchId;
                    if ($respStmt && !empty($timelineToAdd)) {
                        foreach ($timelineToAdd as [$ch, $dir, $msg, $by]) {
                            mysqli_stmt_bind_param($respStmt, 'issss', $matchId, $ch, $dir, $msg, $by);
                            if (@mysqli_stmt_execute($respStmt)) $responsesAdded++;
                        }
                        @mysqli_query($this->db, "UPDATE leads SET response_count = (SELECT COUNT(*) FROM lead_responses WHERE lead_id = $matchId) WHERE id = $matchId");
                    }
                } else {
                    $respCnt = count($timelineToAdd);
                    if ($insStmt) {
                        mysqli_stmt_bind_param(
                            $insStmt,
                            'sssssssssssssssssis',
                            $name, $phone, $waNumber, $email, $location, $source, $subject,
                            $primaryMessage, $sku, $eventDate, $budget, $status, $priority,
                            $notes, $lastCaller, $derivedLastResp, $followupRaw, $respCnt, $createdSql
                        );
                        if (@mysqli_stmt_execute($insStmt)) {
                            $newId = (int)mysqli_insert_id($this->db);
                            $inserted++;
                            $importedIds[] = $newId;
                            if (strlen($normPhone) >= 8) $existingByPhone[$normPhone] = $newId;
                            if (strlen($normWa) >= 8) $existingByPhone[$normWa] = $newId;
                            if ($normEmail !== '') $existingByEmail[$normEmail] = $newId;

                            if ($respStmt && !empty($timelineToAdd)) {
                                foreach ($timelineToAdd as [$ch, $dir, $msg, $by]) {
                                    mysqli_stmt_bind_param($respStmt, 'issss', $newId, $ch, $dir, $msg, $by);
                                    if (@mysqli_stmt_execute($respStmt)) $responsesAdded++;
                                }
                            }
                        } else {
                            $skipped++;
                        }
                    }
                }
            }

            mysqli_commit($this->db);
        } catch (\Throwable $e) {
            mysqli_rollback($this->db);
            return ['ok' => false, 'error' => 'Import transaction failed: ' . $e->getMessage()];
        }

        if ($insStmt) mysqli_stmt_close($insStmt);
        if ($updStmt) mysqli_stmt_close($updStmt);
        if ($respStmt) mysqli_stmt_close($respStmt);

        return [
            'ok'              => true,
            'inserted'        => $inserted,
            'updated'         => $updated,
            'responses_added' => $responsesAdded,
            'skipped'         => $skipped,
            'lead_ids'        => array_slice($importedIds, 0, 20),
        ];
    }

    public function parseGoogleSheetCsvUrl(string $rawUrl): ?string
    {
        $rawUrl = trim($rawUrl);
        if (!preg_match('#docs\.google\.com/spreadsheets/d/([a-zA-Z0-9_-]+)#', $rawUrl, $m)) {
            return null;
        }
        $sheetId = $m[1];
        $gid = '0';
        if (preg_match('/[#?&]gid=(\d+)/', $rawUrl, $gm)) {
            $gid = $gm[1];
        }
        return "https://docs.google.com/spreadsheets/d/{$sheetId}/export?format=csv&gid={$gid}";
    }

    public function template(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Leads_and_Responses');

        $headers = [
            'Date', 'Name', 'Number', 'WhatsApp Number', 'Location', 'Via',
            'Occasion', 'Product SKU', 'Occasion Date', 'Budget', 'Status',
            'Inquiry details', 'Customer Response', 'followup', 'Notes',
        ];
        $sampleRows = [
            [
                date('d/m/Y'), 'Riya Mehta', '919820112233', '', 'Andheri West', 'Instagram Ad',
                'Bridal Lehenga', 'FM5460-3', '24 Jan 2027', '25000',
                'Trial Scheduled', 'Interested in bridal red/orange lehenga',
                'Confirmed Saturday 4 PM Vile Parle studio trial', '2026-12-26', 'High priority bride',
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

        // 1a. Parse uploaded Excel/CSV file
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
            $autoMap = $this->autoMapColumns($headers, $dataRows);

            $this->jsonOut([
                'ok'         => true,
                'filename'   => $origName,
                'headers'    => $headers,
                'auto_map'   => $autoMap,
                'total_rows' => count($dataRows),
                'rows'       => $dataRows,
            ]);
        }

        // 1b. Direct 1-click Google Sheet URL sync
        if ($act === 'import_google_sheet') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $sheetUrl = trim((string)($body['sheet_url'] ?? ''));
            $mergeDup = isset($body['merge_duplicates']) ? !empty($body['merge_duplicates']) : true;
            $csvUrl = $this->parseGoogleSheetCsvUrl($sheetUrl);
            if (!$csvUrl) {
                $this->jsonOut(['ok' => false, 'error' => 'Invalid Google Sheets URL. Paste the full URL including ?gid=...'], 400);
            }

            $ch = curl_init($csvUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; SriShringarrAdmin/1.0)',
            ]);
            $csvContent = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $ct = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
            unset($ch);

            if ($httpCode !== 200 || $csvContent === false || stripos($ct, 'text/html') !== false) {
                $this->jsonOut(['ok' => false, 'error' => "Google Sheet returned HTTP {$httpCode} ({$ct}). Ensure link sharing is enabled ('Anyone with the link can view') or export as CSV/XLSX and upload."], 400);
            }

            $tmpCsv = tempnam(sys_get_temp_dir(), 'ss_gsheet_');
            file_put_contents($tmpCsv, $csvContent);
            $fp = fopen($tmpCsv, 'r');
            $headers = fgetcsv($fp) ?: [];
            $dataRows = [];
            while (($r = fgetcsv($fp)) !== false) {
                if (trim((string)($r[1] ?? '')) !== '' || trim((string)($r[2] ?? '')) !== '' || trim((string)($r[3] ?? '')) !== '' || trim((string)($r[9] ?? '')) !== '') {
                    $dataRows[] = $r;
                }
            }
            fclose($fp);
            @unlink($tmpCsv);

            if (empty($headers) || empty($dataRows)) {
                $this->jsonOut(['ok' => false, 'error' => 'Google Sheet tab has no valid lead rows.'], 400);
            }

            $autoMap = $this->autoMapColumns($headers, $dataRows);
            $result = $this->importMappedRows($dataRows, $autoMap, $mergeDup, 'excel_import');
            $this->jsonOut($result, !empty($result['ok']) ? 200 : 500);
        }

        // 2. Confirm manual column-mapped Excel/CSV import
        if ($act === 'confirm_import') {
            $body = json_decode((string)file_get_contents('php://input'), true);
            $rows = $body['rows'] ?? [];
            $mapping = $body['mapping'] ?? [];
            $mergeDuplicates = !empty($body['merge_duplicates']);
            $defaultSource = $this->normalizeSource((string)($body['default_source'] ?? 'excel_import'));

            $res = $this->importMappedRows($rows, $mapping, $mergeDuplicates, $defaultSource);
            $this->jsonOut($res, !empty($res['ok']) ? 200 : 400);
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
                while ($row = mysqli_fetch_assoc($rr)) $responses[] = $row;
            }
            $calls = [];
            if ($rc = @mysqli_query($this->db, "SELECT id, lead_id, conversation_id, agent_id, caller_phone, direction, status, duration_secs, summary, transcript_text, audio_file, audio_bytes, booked_slot, failure_reason, created_at FROM lead_calls WHERE lead_id = $id ORDER BY id DESC LIMIT 20")) {
                while ($row = mysqli_fetch_assoc($rc)) {
                    $hasAudio = ($row['audio_file'] ?? '') !== '' && is_file($this->getVoiceRecordingsDir() . '/' . basename((string)$row['audio_file']));
                    $row['has_audio'] = $hasAudio;
                    $row['audio_url'] = $hasAudio ? ('index.php?controller=leads&action=ajax&act=call_audio&id=' . (int)$row['id']) : '';
                    $calls[] = $row;
                }
            }
            $appointments = [];
            if ($ra = @mysqli_query($this->db, "SELECT * FROM lead_appointments WHERE lead_id = $id ORDER BY appointment_date DESC, id DESC LIMIT 15")) {
                while ($row = mysqli_fetch_assoc($ra)) $appointments[] = $row;
            }
            $todos = [];
            if ($rt = @mysqli_query($this->db, "SELECT * FROM lead_todos WHERE lead_id = $id ORDER BY status = 'open' DESC, priority = 'high' DESC, id DESC LIMIT 20")) {
                while ($row = mysqli_fetch_assoc($rt)) $todos[] = $row;
            }
            $this->jsonOut([
                'ok'           => true,
                'lead'         => $lead,
                'responses'    => $responses,
                'calls'        => $calls,
                'appointments' => $appointments,
                'todos'        => $todos,
            ]);
        }

        // 4. Add response / call note / WhatsApp reply to timeline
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

        // 5. AI Smart Reply for specific lead
        if ($act === 'ai_draft_reply') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $leadId = (int)($body['lead_id'] ?? $_GET['lead_id'] ?? 0);
            if ($leadId <= 0) $this->jsonOut(['ok' => false, 'error' => 'Invalid lead id'], 400);

            $r = @mysqli_query($this->db, "SELECT * FROM leads WHERE id = $leadId LIMIT 1");
            $lead = $r ? mysqli_fetch_assoc($r) : null;
            if (!$lead) $this->jsonOut(['ok' => false, 'error' => 'Lead not found'], 404);

            $history = [];
            if ($rr = @mysqli_query($this->db, "SELECT channel, direction, message, recorded_by, created_at FROM lead_responses WHERE lead_id = $leadId ORDER BY id DESC LIMIT 8")) {
                while ($row = mysqli_fetch_assoc($rr)) $history[] = $row;
            }

            $gemini = new SeoGeminiService();
            if (!$gemini->isConfigured()) {
                $this->jsonOut(['ok' => false, 'error' => 'Gemini API Key is not configured in new_admin/Config/secrets.php.'], 400);
            }

            $prompt = "You are the Bridal Sales Concierge AI for Sri Shringarr Fashion Studio (Vile Parle East, Mumbai — Shyamkamal Building B/1, Flat 104, Agarwal Market, Open Tue–Sun 11 AM–8 PM, Closed Monday, WhatsApp +91 74004 13163).\n"
                . "We Rent & Sell luxury bridal lehengas, evening gowns, Indo-western outfits, Kundan, Polki, American Diamond & Temple bridal jewellery (custom-fitted, sanitized, pan-India delivery).\n\n"
                . "Note studio shorthand: 'DNA' = Did Not Answer; 'sider lehenga' = bridesmaid/family lehenga; 'costmizion' = customization.\n"
                . "Analyze this lead & response history and craft a warm, high-converting WhatsApp reply:\n"
                . json_encode([
                    'name'             => $lead['name'],
                    'location'         => $lead['location'],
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
                . "  \"whatsapp_reply\": \"warm luxury WhatsApp message under 75 words referencing their location/requirement if helpful, inviting them to Vile Parle studio trial or video call; no placeholders\"\n"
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

            $waUrl = $this->buildWaUrl((string)($lead['phone'] ?: $lead['wa_number']), (string)($ai['whatsapp_reply'] ?? ''));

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
            $r = @mysqli_query($this->db, "SELECT id, name, location, source, subject, message, last_response, event_date, budget, product_sku, status FROM leads WHERE status NOT IN ('converted','lost') ORDER BY (ai_score = 0) DESC, id DESC LIMIT 15");
            if ($r) {
                while ($row = mysqli_fetch_assoc($r)) $batch[] = $row;
            }
            if (empty($batch)) {
                $this->jsonOut(['ok' => true, 'scored' => 0, 'message' => 'No active leads in pipeline to score yet.']);
            }

            $prompt = "Score each lead (0-100) for booking likelihood at Sri Shringarr Bridal Wear & Jewellery Rental Mumbai (Vile Parle East), and write a concise <=12 word AI summary + priority ('high'|'normal'|'low'). Note 'DNA'=Did Not Answer.\n"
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
            $question = trim((string)($body['question'] ?? 'Analyze our leads, responses, and pending checkout visitors and list top priority callbacks and conversion tactics.'));

            $gemini = new SeoGeminiService();
            if (!$gemini->isConfigured()) {
                $this->jsonOut(['ok' => false, 'error' => 'Gemini API Key is not configured.'], 400);
            }

            $statsRow = mysqli_fetch_assoc(@mysqli_query($this->db, "SELECT COUNT(*) total, SUM(status='new') new_cnt, SUM(status='trial_scheduled') trials, SUM(status='follow_up') followups, SUM(status='contacted') contacted, SUM(status='converted') converted FROM leads")) ?: [];
            $sourceStats = [];
            if ($rs = @mysqli_query($this->db, "SELECT source, COUNT(*) cnt FROM leads GROUP BY source ORDER BY cnt DESC LIMIT 10")) {
                while ($row = mysqli_fetch_assoc($rs)) $sourceStats[] = $row;
            }
            $abandonedCnt = (int)(mysqli_fetch_row(@mysqli_query($this->db, "SELECT COUNT(*) FROM checkout_visitors WHERE status IN ('visited','payment_initiated','abandoned') AND (order_id IS NULL OR order_id = 0)"))[0] ?? 0);

            $sampleLeads = [];
            if ($rl = @mysqli_query($this->db, "SELECT id, name, phone, location, source, subject, message, last_response, event_date, budget, product_sku, status, ai_score, created_at FROM leads WHERE status NOT IN ('lost') ORDER BY created_at DESC, id DESC LIMIT 20")) {
                while ($row = mysqli_fetch_assoc($rl)) $sampleLeads[] = $row;
            }

            $prompt = "You are the AI Sales Director for Sri Shringarr Fashion Studio (Vile Parle East, Mumbai; Bridal Lehengas & Jewellery Rent/Buy; WhatsApp +91 74004 13163).\n"
                . "Live Pipeline Snapshot: " . json_encode($statsRow) . " | By Source: " . json_encode($sourceStats) . " | Pending Checkout Visitors: $abandonedCnt\n"
                . "Most Recent Active Leads: " . json_encode($sampleLeads, JSON_UNESCAPED_UNICODE) . "\n\n"
                . "Admin Request: " . $question . "\n\n"
                . "Respond concisely with actionable bullet points referencing real names/locations/dates from our live leads above.";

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

        if ($act === 'quick_update') {
            if (!$this->db) $this->jsonOut(['ok' => false, 'error' => 'Database unavailable'], 500);
            @mysqli_set_charset($this->db, 'utf8mb4');
            $raw = json_decode((string)file_get_contents('php://input'), true);
            $id = (int)($raw['id'] ?? $_POST['id'] ?? 0);
            if ($id <= 0) $this->jsonOut(['ok' => false, 'error' => 'Invalid lead id'], 422);

            $sets = [];
            $types = '';
            $params = [];

            if (isset($raw['status']) && isset(self::STATUSES[(string)$raw['status']])) {
                $sets[] = 'status = ?'; $types .= 's'; $params[] = (string)$raw['status'];
            }
            if (isset($raw['priority']) && in_array((string)$raw['priority'], ['low', 'normal', 'high'], true)) {
                $sets[] = 'priority = ?'; $types .= 's'; $params[] = (string)$raw['priority'];
            }
            $editableCols = [
                'name' => 150, 'phone' => 40, 'wa_number' => 40, 'email' => 150,
                'location' => 120, 'assigned_to' => 80, 'event_date' => 48,
                'budget' => 64, 'product_sku' => 64, 'subject' => 180,
                'message' => 4000, 'next_followup_at' => 48, 'notes' => 2000,
            ];
            foreach ($editableCols as $col => $maxLen) {
                if (array_key_exists($col, $raw)) {
                    $val = trim((string)$raw[$col]);
                    if (function_exists('mb_substr')) $val = mb_substr($val, 0, $maxLen);
                    $sets[] = "$col = ?"; $types .= 's'; $params[] = $val;
                }
            }
            if (isset($raw['source']) && isset(self::SOURCES[(string)$raw['source']])) {
                $sets[] = 'source = ?'; $types .= 's'; $params[] = (string)$raw['source'];
            }

            if (empty($sets)) {
                $this->jsonOut(['ok' => false, 'error' => 'No valid fields provided'], 422);
            }

            $types .= 'i';
            $params[] = $id;
            $sql = 'UPDATE leads SET ' . implode(', ', $sets) . ' WHERE id = ? LIMIT 1';
            $stmt = mysqli_prepare($this->db, $sql);
            if (!$stmt) $this->jsonOut(['ok' => false, 'error' => mysqli_error($this->db)], 500);
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $lead = mysqli_fetch_assoc(@mysqli_query($this->db, "SELECT * FROM leads WHERE id = $id LIMIT 1"));
            $this->jsonOut(['ok' => true, 'lead' => $lead]);
        }

        if ($act === 'bulk_action') {
            if (!$this->db) $this->jsonOut(['ok' => false, 'error' => 'Database unavailable'], 500);
            @mysqli_set_charset($this->db, 'utf8mb4');
            $raw = json_decode((string)file_get_contents('php://input'), true);
            $ids = array_values(array_unique(array_filter(array_map('intval', (array)($raw['ids'] ?? [])), fn($v) => $v > 0)));
            $operation = trim((string)($raw['operation'] ?? ''));
            $value = trim((string)($raw['value'] ?? ''));

            if (empty($ids)) $this->jsonOut(['ok' => false, 'error' => 'Select at least one lead first'], 422);
            $ids = array_slice($ids, 0, 100);
            $idList = implode(',', $ids);

            if ($operation === 'set_status') {
                if (!isset(self::STATUSES[$value])) $this->jsonOut(['ok' => false, 'error' => 'Invalid stage'], 422);
                $esc = mysqli_real_escape_string($this->db, $value);
                @mysqli_query($this->db, "UPDATE leads SET status = '$esc' WHERE id IN ($idList)");
                $this->jsonOut(['ok' => true, 'affected' => mysqli_affected_rows($this->db), 'message' => 'Updated stage to ' . self::STATUSES[$value]]);
            }

            if ($operation === 'set_priority') {
                if (!in_array($value, ['low', 'normal', 'high'], true)) $this->jsonOut(['ok' => false, 'error' => 'Invalid priority'], 422);
                @mysqli_query($this->db, "UPDATE leads SET priority = '$value' WHERE id IN ($idList)");
                $this->jsonOut(['ok' => true, 'affected' => mysqli_affected_rows($this->db), 'message' => "Updated priority to $value"]);
            }

            if ($operation === 'assign_caller') {
                $esc = mysqli_real_escape_string($this->db, substr($value, 0, 80));
                @mysqli_query($this->db, "UPDATE leads SET assigned_to = '$esc' WHERE id IN ($idList)");
                $this->jsonOut(['ok' => true, 'affected' => mysqli_affected_rows($this->db), 'message' => $value !== '' ? "Assigned caller to $value" : 'Cleared assigned caller']);
            }

            if ($operation === 'delete') {
                @mysqli_query($this->db, "DELETE FROM lead_responses WHERE lead_id IN ($idList)");
                @mysqli_query($this->db, "DELETE FROM leads WHERE id IN ($idList)");
                $this->jsonOut(['ok' => true, 'affected' => mysqli_affected_rows($this->db), 'message' => 'Deleted selected leads']);
            }

            if ($operation === 'ai_score') {
                $gemini = new SeoGeminiService();
                if (!$gemini->isConfigured()) {
                    $this->jsonOut(['ok' => false, 'error' => 'Gemini API key is not configured'], 400);
                }
                $scoreIds = array_slice($ids, 0, 15);
                $rows = [];
                if ($r = @mysqli_query($this->db, "SELECT id, name, location, source, subject, message, last_response, event_date, budget, product_sku, status FROM leads WHERE id IN (" . implode(',', $scoreIds) . ")")) {
                    while ($row = mysqli_fetch_assoc($r)) $rows[] = $row;
                }
                if (empty($rows)) $this->jsonOut(['ok' => true, 'affected' => 0, 'message' => 'No leads found']);

                $prompt = "Score these Sri Shringarr bridal rental/purchase leads from 1-100 and write a short intent summary (max 140 chars) plus priority (high|normal|low).\n"
                    . "Leads: " . json_encode($rows, JSON_UNESCAPED_UNICODE) . "\n\n"
                    . "Respond ONLY JSON: {\"scores\":[{\"id\":1,\"score\":85,\"priority\":\"high\",\"summary\":\"...\"}]}";
                $res = $gemini->generate($prompt, true, 0.2, 45, 'fast');
                if (!$res['ok']) $this->jsonOut(['ok' => false, 'error' => $res['error'] ?? 'Gemini error'], 500);

                $scored = 0;
                foreach (($res['data']['scores'] ?? []) as $item) {
                    $lid = (int)($item['id'] ?? 0);
                    $sc  = max(1, min(100, (int)($item['score'] ?? 50)));
                    $sum = trim((string)($item['summary'] ?? ''));
                    $pri = in_array($item['priority'] ?? '', ['high', 'normal', 'low'], true) ? $item['priority'] : 'normal';
                    if ($lid > 0) {
                        $stmt = mysqli_prepare($this->db, "UPDATE leads SET ai_score = ?, ai_summary = ?, priority = ? WHERE id = ? LIMIT 1");
                        if ($stmt) {
                            mysqli_stmt_bind_param($stmt, 'issi', $sc, $sum, $pri, $lid);
                            mysqli_stmt_execute($stmt);
                            mysqli_stmt_close($stmt);
                            $scored++;
                        }
                    }
                }
                $this->jsonOut(['ok' => true, 'affected' => $scored, 'message' => "AI scored $scored selected lead(s)"]);
            }

            $this->jsonOut(['ok' => false, 'error' => 'Unknown bulk operation'], 422);
        }

        if ($act === 'lookup_sku') {
            $rawQuery = trim((string)($_GET['q'] ?? $_POST['q'] ?? ''));
            if ($rawQuery === '') $this->jsonOut(['ok' => true, 'items' => []]);

            $rawTokens = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,;|]+/', $rawQuery)), fn($t) => strlen($t) >= 2)));
            if (empty($rawTokens)) $rawTokens = [$rawQuery];

            $tokens = [];
            foreach (array_slice($rawTokens, 0, 4) as $tok) {
                $tokens[] = $tok;
                if (strpos($tok, '/') !== false) {
                    $tokens[] = str_replace('/', '-', $tok);
                    $baseTok = trim(explode('/', $tok)[0]);
                    if (strlen($baseTok) >= 3) $tokens[] = $baseTok;
                }
            }
            $tokens = array_values(array_unique($tokens));

            $items = [];
            $seenKeys = [];
            try {
                $pm = new \Models\ProductModel();
                foreach (array_slice($tokens, 0, 8) as $tok) {
                    $found = $pm->getProducts(['search' => $tok, 'limit' => 3]);
                    foreach ($found as $p) {
                        $key = ($p['type'] ?? 'p') . '_' . ($p['id'] ?? '');
                        if (isset($seenKeys[$key])) continue;
                        $seenKeys[$key] = true;
                        $d = $p['details'] ?? [];
                        $slugBase = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', (string)($p['name'] ?? 'product')), '-'));
                        $items[] = [
                            'id'          => (int)($p['id'] ?? 0),
                            'name'        => (string)($p['name'] ?? ''),
                            'code'        => (string)($p['code'] ?? ''),
                            'type'        => (string)($p['type'] ?? ''),
                            'category'    => (string)($d['category_name'] ?? ''),
                            'rent_price'  => (float)($d['rent_price'] ?? 0),
                            'sale_price'  => (float)($d['sale_price'] ?? 0),
                            'deposit'     => (float)($d['deposit'] ?? 0),
                            'quantity'    => (int)($d['quantity'] ?? 0),
                            'image'       => (string)($d['image_path'] ?? ''),
                            'url'         => 'https://srishringarr.com/product/' . ($slugBase !== '' ? $slugBase : 'bridal-item') . '-' . (int)($p['id'] ?? 0),
                        ];
                        if (count($items) >= 6) break 2;
                    }
                }
            } catch (\Throwable $e) {
                $this->jsonOut(['ok' => false, 'error' => $e->getMessage(), 'items' => []]);
            }

            $this->jsonOut(['ok' => true, 'items' => $items]);
        }

        // Voice AI Setup & Settings (ElevenLabs Conversational AI + Webhook Token)
        if ($act === 'voice_setup') {
            $vs = $this->getVoiceSettings();
            if ($vs['voice_tool_token'] === '') {
                $vs['voice_tool_token'] = bin2hex(random_bytes(16));
                $this->saveVoiceSetting('voice_tool_token', $vs['voice_tool_token']);
            }
            $recentCalls = [];
            if ($rc = @mysqli_query($this->db, "SELECT c.id, c.lead_id, c.conversation_id, c.caller_phone, c.direction, c.status, c.duration_secs, c.summary, c.audio_file, c.failure_reason, c.created_at, IFNULL(l.name, '') lead_name FROM lead_calls c LEFT JOIN leads l ON l.id = c.lead_id ORDER BY c.id DESC LIMIT 12")) {
                while ($row = mysqli_fetch_assoc($rc)) {
                    $hasAudio = ($row['audio_file'] ?? '') !== '' && is_file($this->getVoiceRecordingsDir() . '/' . basename((string)$row['audio_file']));
                    $row['has_audio'] = $hasAudio;
                    $row['audio_url'] = $hasAudio ? ('index.php?controller=leads&action=ajax&act=call_audio&id=' . (int)$row['id']) : '';
                    $recentCalls[] = $row;
                }
            }
            $upcomingAppts = [];
            if ($ra = @mysqli_query($this->db, "SELECT * FROM lead_appointments WHERE status = 'scheduled' AND appointment_date >= CURDATE() ORDER BY appointment_date ASC, slot_time ASC LIMIT 12")) {
                while ($row = mysqli_fetch_assoc($ra)) $upcomingAppts[] = $row;
            }
            $baseWebhook = 'https://srishringarr.com/API/v1/voice-agent-webhook.php';
            $this->jsonOut([
                'ok' => true,
                'settings' => [
                    'elevenlabs_agent_id'     => $vs['elevenlabs_agent_id'],
                    'voice_tool_token'        => $vs['voice_tool_token'],
                    'api_key_configured'      => $vs['elevenlabs_api_key'] !== '',
                    'webhook_secret_set'      => $vs['elevenlabs_webhook_secret'] !== '',
                ],
                'urls' => [
                    'post_call'          => $baseWebhook,
                    'lead_context'       => $baseWebhook . '?tool=lead_context',
                    'lookup_product'     => $baseWebhook . '?tool=lookup_product',
                    'check_slots'        => $baseWebhook . '?tool=check_slots',
                    'book_trial'         => $baseWebhook . '?tool=book_trial',
                    'send_whatsapp_link' => $baseWebhook . '?tool=send_whatsapp_link',
                ],
                'recent_calls'          => $recentCalls,
                'upcoming_appointments' => $upcomingAppts,
            ]);
        }

        if ($act === 'save_voice_settings') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            if (isset($body['elevenlabs_agent_id'])) {
                $this->saveVoiceSetting('elevenlabs_agent_id', trim((string)$body['elevenlabs_agent_id']));
            }
            if (!empty($body['elevenlabs_api_key'])) {
                $this->saveVoiceSetting('elevenlabs_api_key', trim((string)$body['elevenlabs_api_key']));
            }
            if (!empty($body['elevenlabs_webhook_secret'])) {
                $this->saveVoiceSetting('elevenlabs_webhook_secret', trim((string)$body['elevenlabs_webhook_secret']));
            }
            if (!empty($body['regenerate_token'])) {
                $this->saveVoiceSetting('voice_tool_token', bin2hex(random_bytes(16)));
            }
            $vs = $this->getVoiceSettings();
            $this->jsonOut([
                'ok' => true,
                'message' => 'Voice AI settings saved to site_settings.',
                'voice_tool_token' => $vs['voice_tool_token'],
                'api_key_configured' => $vs['elevenlabs_api_key'] !== '',
                'webhook_secret_set' => $vs['elevenlabs_webhook_secret'] !== '',
            ]);
        }

        // Auth-protected audio streaming endpoint with HTTP Range support
        if ($act === 'call_audio') {
            $callId = (int)($_GET['id'] ?? 0);
            if ($callId <= 0) {
                http_response_code(400);
                exit('Invalid call ID');
            }
            $row = mysqli_fetch_assoc(@mysqli_query($this->db, "SELECT audio_file FROM lead_calls WHERE id = $callId LIMIT 1"));
            $fileName = basename((string)($row['audio_file'] ?? ''));
            if ($fileName === '') {
                http_response_code(404);
                exit('Recording not available');
            }
            $baseDir = realpath($this->getVoiceRecordingsDir());
            $fullPath = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $fileName) : false;
            if (!$baseDir || !$fullPath || strpos($fullPath, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($fullPath)) {
                http_response_code(404);
                exit('Recording file missing');
            }

            $size = (int)filesize($fullPath);
            $start = 0;
            $end = $size - 1;

            header('Content-Type: audio/mpeg');
            header('Accept-Ranges: bytes');
            header('Cache-Control: private, max-age=3600');
            header('X-Content-Type-Options: nosniff');

            if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/i', (string)$_SERVER['HTTP_RANGE'], $m)) {
                $rStart = $m[1] !== '' ? (int)$m[1] : 0;
                $rEnd   = $m[2] !== '' ? (int)$m[2] : $end;
                if ($rStart >= 0 && $rStart <= $rEnd && $rEnd < $size) {
                    $start = $rStart;
                    $end = $rEnd;
                    http_response_code(206);
                    header("Content-Range: bytes {$start}-{$end}/{$size}");
                }
            }
            $length = $end - $start + 1;
            header("Content-Length: {$length}");
            $fp = fopen($fullPath, 'rb');
            if ($fp) {
                fseek($fp, $start);
                $remaining = $length;
                while ($remaining > 0 && !feof($fp)) {
                    $chunk = fread($fp, min(8192, $remaining));
                    if ($chunk === false) break;
                    echo $chunk;
                    $remaining -= strlen($chunk);
                }
                fclose($fp);
            }
            exit;
        }

        // On-demand fallback: pull MP3 recording from ElevenLabs API if webhook missed audio
        if ($act === 'fetch_call_audio') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $callId = (int)($body['call_id'] ?? 0);
            $row = $callId > 0 ? mysqli_fetch_assoc(@mysqli_query($this->db, "SELECT id, conversation_id FROM lead_calls WHERE id = $callId LIMIT 1")) : null;
            if (!$row || empty($row['conversation_id'])) {
                $this->jsonOut(['ok' => false, 'error' => 'Call not found'], 404);
            }
            $vs = $this->getVoiceSettings();
            if ($vs['elevenlabs_api_key'] === '') {
                $this->jsonOut(['ok' => false, 'error' => 'Configure ElevenLabs API Key in Voice AI Setup first.'], 400);
            }
            $convSafe = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$row['conversation_id']);
            $url = "https://api.elevenlabs.io/v1/convai/conversations/" . rawurlencode($convSafe) . "/audio";
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => ['xi-api-key: ' . $vs['elevenlabs_api_key']],
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $audioBin = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr  = curl_error($ch);
            unset($ch);

            if ($httpCode !== 200 || !is_string($audioBin) || strlen($audioBin) < 100) {
                $this->jsonOut(['ok' => false, 'error' => "ElevenLabs audio fetch failed (HTTP {$httpCode}): {$curlErr}"], 502);
            }
            $dir = $this->getVoiceRecordingsDir();
            $fileName = $convSafe . '.mp3';
            file_put_contents($dir . '/' . $fileName, $audioBin, LOCK_EX);
            $bytes = strlen($audioBin);
            $stmt = @mysqli_prepare($this->db, "UPDATE lead_calls SET audio_file = ?, audio_bytes = ? WHERE id = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'sii', $fileName, $bytes, $callId);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $this->jsonOut([
                'ok' => true,
                'audio_bytes' => $bytes,
                'audio_url' => 'index.php?controller=leads&action=ajax&act=call_audio&id=' . $callId,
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
        $callerFilter = trim((string)($_GET['caller'] ?? 'all'));
        $quickFilter  = trim((string)($_GET['quick'] ?? ''));
        $viewMode     = trim((string)($_GET['view'] ?? 'table'));
        if (!in_array($viewMode, ['table', 'kanban'], true)) $viewMode = 'table';

        $search  = trim((string)($_GET['q'] ?? ''));
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = (int)($_GET['per_page'] ?? 25);
        if (!in_array($perPage, [25, 50, 100], true)) $perPage = 25;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->db) {
            @mysqli_set_charset($this->db, 'utf8mb4');
            $act = (string)($_POST['act'] ?? '');

            if ($act === 'add_lead') {
                $name      = trim((string)($_POST['name'] ?? ''));
                $phone     = trim((string)($_POST['phone'] ?? ''));
                $email     = trim((string)($_POST['email'] ?? ''));
                $location  = trim((string)($_POST['location'] ?? ''));
                $source    = trim((string)($_POST['source'] ?? 'manual'));
                $subject   = trim((string)($_POST['subject'] ?? 'Bridal Consultation'));
                $eventDate = trim((string)($_POST['event_date'] ?? ''));
                $budget    = trim((string)($_POST['budget'] ?? ''));
                $sku       = trim((string)($_POST['product_sku'] ?? ''));
                $assigned  = trim((string)($_POST['assigned_to'] ?? ''));
                $priority  = trim((string)($_POST['priority'] ?? 'normal'));
                $message   = trim((string)($_POST['message'] ?? ''));
                $firstResp = trim((string)($_POST['first_response'] ?? ''));

                if ($name !== '' && ($phone !== '' || $email !== '')) {
                    if (!isset(self::SOURCES[$source])) $source = 'manual';
                    if (!in_array($priority, ['low', 'normal', 'high'], true)) $priority = 'normal';
                    $stmt = mysqli_prepare($this->db, "INSERT INTO leads (name, phone, email, location, source, subject, message, product_sku, event_date, budget, assigned_to, status, priority, last_response) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', ?, ?)");
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'sssssssssssss', $name, $phone, $email, $location, $source, $subject, $message, $sku, $eventDate, $budget, $assigned, $priority, $firstResp);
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

        if (isset($_GET['export']) && $_GET['export'] === 'csv' && $this->db) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=srishringarr_leads_responses_' . date('Y-m-d') . '.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Name', 'Phone', 'WhatsApp', 'Email', 'Location', 'Source', 'Subject', 'Product SKU', 'Event Date', 'Budget', 'Status', 'Priority', 'Assigned Caller', 'AI Score', 'AI Summary', 'Message', 'Latest Response', 'Follow-up Note', 'Notes', 'Created At']);
            $res = @mysqli_query($this->db, "SELECT * FROM leads ORDER BY created_at DESC, id DESC");
            if ($res) {
                while ($r = mysqli_fetch_assoc($res)) {
                    fputcsv($out, [
                        $r['id'], $r['name'], $r['phone'], $r['wa_number'] ?? '', $r['email'], $r['location'] ?? '',
                        self::SOURCES[$r['source']] ?? $r['source'],
                        $r['subject'], $r['product_sku'], $r['event_date'], $r['budget'],
                        self::STATUSES[$r['status']] ?? $r['status'],
                        $r['priority'], $r['assigned_to'] ?? '', $r['ai_score'], $r['ai_summary'],
                        $r['message'], $r['last_response'], $r['next_followup_at'],
                        $r['notes'], $r['created_at'],
                    ]);
                }
            }
            fclose($out);
            exit;
        }

        $kpis = [
            'total' => 0, 'new' => 0, 'contacted' => 0, 'trials' => 0, 'followup' => 0, 'converted' => 0, 'lost' => 0,
            'contactus_total' => 0, 'abandoned_total' => 0, 'gemini_configured' => false,
            'dna_cnt' => 0, 'has_event_cnt' => 0, 'has_sku_cnt' => 0, 'unscored_cnt' => 0, 'high_priority_cnt' => 0,
        ];
        $gemini = new SeoGeminiService();
        $kpis['gemini_configured'] = $gemini->isConfigured();

        $stageCounts = array_merge(['all' => 0], array_fill_keys(array_keys(self::STATUSES), 0));
        $topSources = [];
        $callerStats = [];
        $leads = [];
        $kanbanColumns = [];
        foreach (['new', 'contacted', 'trial_scheduled', 'follow_up', 'converted'] as $ks) {
            $kanbanColumns[$ks] = [];
        }
        $totalFilteredLeads = 0;
        $totalPages = 1;
        $contactHistory = [];
        $abandonedLeads = [];

        if ($this->db) {
            @mysqli_set_charset($this->db, 'utf8mb4');
            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) total,
                SUM(status = 'new') new_cnt,
                SUM(status = 'contacted') contacted_cnt,
                SUM(status = 'trial_scheduled') trial_cnt,
                SUM(status = 'follow_up') fu_cnt,
                SUM(status = 'converted') conv_cnt,
                SUM(status = 'lost') lost_cnt,
                SUM(priority = 'high') high_cnt,
                SUM(ai_score = 0) unscored_cnt,
                SUM(TRIM(IFNULL(event_date,'')) != '') event_cnt,
                SUM(TRIM(IFNULL(product_sku,'')) != '') sku_cnt,
                SUM(LOWER(CONCAT(IFNULL(message,''), ' ', IFNULL(last_response,''))) REGEXP 'dna|did not answer|switch off|not reachable|not picking') dna_cnt
                FROM leads")) {
                $row = mysqli_fetch_assoc($r) ?: [];
                $kpis['total']             = (int)($row['total'] ?? 0);
                $kpis['new']               = (int)($row['new_cnt'] ?? 0);
                $kpis['contacted']         = (int)($row['contacted_cnt'] ?? 0);
                $kpis['trials']            = (int)($row['trial_cnt'] ?? 0);
                $kpis['followup']          = (int)($row['fu_cnt'] ?? 0);
                $kpis['converted']         = (int)($row['conv_cnt'] ?? 0);
                $kpis['lost']              = (int)($row['lost_cnt'] ?? 0);
                $kpis['high_priority_cnt'] = (int)($row['high_cnt'] ?? 0);
                $kpis['unscored_cnt']      = (int)($row['unscored_cnt'] ?? 0);
                $kpis['has_event_cnt']     = (int)($row['event_cnt'] ?? 0);
                $kpis['has_sku_cnt']       = (int)($row['sku_cnt'] ?? 0);
                $kpis['dna_cnt']           = (int)($row['dna_cnt'] ?? 0);

                $stageCounts = [
                    'all'             => $kpis['total'],
                    'new'             => $kpis['new'],
                    'contacted'       => $kpis['contacted'],
                    'trial_scheduled' => $kpis['trials'],
                    'follow_up'       => $kpis['followup'],
                    'converted'       => $kpis['converted'],
                    'lost'            => $kpis['lost'],
                ];
            }
            if ($rs = @mysqli_query($this->db, "SELECT source, COUNT(*) cnt FROM leads GROUP BY source ORDER BY cnt DESC LIMIT 10")) {
                while ($row = mysqli_fetch_assoc($rs)) $topSources[] = $row;
            }
            if ($rc = @mysqli_query($this->db, "SELECT assigned_to, COUNT(*) cnt FROM leads WHERE TRIM(IFNULL(assigned_to,'')) != '' GROUP BY assigned_to ORDER BY cnt DESC LIMIT 10")) {
                while ($row = mysqli_fetch_assoc($rc)) $callerStats[] = $row;
            }
            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) FROM contactus")) {
                $kpis['contactus_total'] = (int)(mysqli_fetch_row($r)[0] ?? 0);
            }

            $abWhereParts = ["status IN ('visited','payment_initiated','abandoned')", "(order_id IS NULL OR order_id = 0)"];
            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) FROM checkout_visitors WHERE " . implode(' AND ', $abWhereParts))) {
                $kpis['abandoned_total'] = (int)(mysqli_fetch_row($r)[0] ?? 0);
            }

            // Shared non-status filters
            $baseWhere = ['1=1'];
            if ($sourceFilter !== 'all' && isset(self::SOURCES[$sourceFilter])) {
                $srcEsc = mysqli_real_escape_string($this->db, $sourceFilter);
                $baseWhere[] = "source = '$srcEsc'";
            }
            if ($callerFilter !== 'all' && $callerFilter !== '') {
                $calEsc = mysqli_real_escape_string($this->db, $callerFilter);
                $baseWhere[] = "assigned_to = '$calEsc'";
            }
            if ($quickFilter === 'has_event') {
                $baseWhere[] = "TRIM(IFNULL(event_date,'')) != ''";
            } elseif ($quickFilter === 'has_sku') {
                $baseWhere[] = "TRIM(IFNULL(product_sku,'')) != ''";
            } elseif ($quickFilter === 'unscored') {
                $baseWhere[] = "ai_score = 0";
            } elseif ($quickFilter === 'high_priority') {
                $baseWhere[] = "priority = 'high'";
            } elseif ($quickFilter === 'dna') {
                $baseWhere[] = "LOWER(CONCAT(IFNULL(message,''), ' ', IFNULL(last_response,''))) REGEXP 'dna|did not answer|switch off|not reachable|not picking'";
            }
            if ($search !== '') {
                $qEsc = mysqli_real_escape_string($this->db, $search);
                $baseWhere[] = "(name LIKE '%$qEsc%' OR phone LIKE '%$qEsc%' OR wa_number LIKE '%$qEsc%' OR email LIKE '%$qEsc%' OR location LIKE '%$qEsc%' OR product_sku LIKE '%$qEsc%' OR subject LIKE '%$qEsc%' OR message LIKE '%$qEsc%' OR last_response LIKE '%$qEsc%' OR assigned_to LIKE '%$qEsc%')";
            }

            if ($viewMode === 'kanban') {
                $baseWhereSql = implode(' AND ', $baseWhere);
                foreach (array_keys($kanbanColumns) as $kStage) {
                    $stEsc = mysqli_real_escape_string($this->db, $kStage);
                    if ($rk = @mysqli_query($this->db, "SELECT * FROM leads WHERE $baseWhereSql AND status = '$stEsc' ORDER BY priority = 'high' DESC, created_at DESC, id DESC LIMIT 15")) {
                        while ($row = mysqli_fetch_assoc($rk)) {
                            $kanbanColumns[$kStage][] = $row;
                        }
                    }
                }
                if ($cr = @mysqli_query($this->db, "SELECT COUNT(*) FROM leads WHERE $baseWhereSql")) {
                    $totalFilteredLeads = (int)(mysqli_fetch_row($cr)[0] ?? 0);
                }
            } else {
                $where = $baseWhere;
                if ($statusFilter !== 'all' && isset(self::STATUSES[$statusFilter])) {
                    $sEsc = mysqli_real_escape_string($this->db, $statusFilter);
                    $where[] = "status = '$sEsc'";
                }
                $whereSql = implode(' AND ', $where);
                if ($cr = @mysqli_query($this->db, "SELECT COUNT(*) FROM leads WHERE $whereSql")) {
                    $totalFilteredLeads = (int)(mysqli_fetch_row($cr)[0] ?? 0);
                }
                $totalPages = max(1, (int)ceil($totalFilteredLeads / $perPage));
                if ($page > $totalPages) $page = $totalPages;
                $offset = ($page - 1) * $perPage;

                if ($r = @mysqli_query($this->db, "SELECT * FROM leads WHERE $whereSql ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset")) {
                    while ($row = mysqli_fetch_assoc($r)) {
                        $leads[] = $row;
                    }
                }
            }

            $cWhere = $search !== ''
                ? "(name LIKE '%" . mysqli_real_escape_string($this->db, $search) . "%' OR mobile LIKE '%" . mysqli_real_escape_string($this->db, $search) . "%' OR msg LIKE '%" . mysqli_real_escape_string($this->db, $search) . "%')"
                : "(msg NOT LIKE '%http%' AND msg NOT LIKE '%business loan%' AND msg NOT LIKE '%marketing%' AND LENGTH(TRIM(IFNULL(name,''))) BETWEEN 2 AND 60)";
            if ($r = @mysqli_query($this->db, "SELECT * FROM contactus WHERE $cWhere ORDER BY id DESC LIMIT 80")) {
                while ($row = mysqli_fetch_assoc($r)) $contactHistory[] = $row;
            }

            $abListWhere = $abWhereParts;
            if ($search !== '') {
                $qEsc = mysqli_real_escape_string($this->db, $search);
                $abListWhere[] = "(IFNULL(customer_name,'') LIKE '%$qEsc%' OR IFNULL(customer_phone,'') LIKE '%$qEsc%' OR IFNULL(customer_email,'') LIKE '%$qEsc%' OR IFNULL(session_token,'') LIKE '%$qEsc%' OR IFNULL(shipping_address,'') LIKE '%$qEsc%')";
            }
            if ($r = @mysqli_query($this->db, "SELECT * FROM checkout_visitors WHERE " . implode(' AND ', $abListWhere) . " ORDER BY id DESC LIMIT 80")) {
                while ($row = mysqli_fetch_assoc($r)) $abandonedLeads[] = $row;
            }
        }

        $voiceStats = ['calls_total' => 0, 'appts_upcoming' => 0];
        if ($this->db) {
            $voiceStats['calls_total'] = (int)(mysqli_fetch_row(@mysqli_query($this->db, "SELECT COUNT(*) FROM lead_calls"))[0] ?? 0);
            $voiceStats['appts_upcoming'] = (int)(mysqli_fetch_row(@mysqli_query($this->db, "SELECT COUNT(*) FROM lead_appointments WHERE status = 'scheduled' AND appointment_date >= CURDATE()"))[0] ?? 0);
        }

        $pageTitle = 'Leads Management';
        $statuses = self::STATUSES;
        $sources = self::SOURCES;
        $channels = self::CHANNELS;
        require __DIR__ . '/../Views/leads/index.php';
    }
}
