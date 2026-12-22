<?php
namespace Services;

use Core\Database;

/**
 * Gemini Transcript Analyzer & Auto-CRM Action Engine.
 * Reads a completed AI voice call transcript + current lead profile and:
 *   - Refines lead summary, AI score, stage, priority, city, budget, event date & SKU
 *   - Auto-books studio trials / video calls (strictly blocking Mondays)
 *   - Auto-creates actionable `lead_todos` (e.g. "Send red lehenga options on WhatsApp")
 *     with ready-to-send WhatsApp drafts and catalog SKU search queries
 */
class VoiceFollowupAiService
{
    private $db;
    private SeoGeminiService $gemini;

    public function __construct($db = null)
    {
        $this->db = $db ?: Database::getConnection('con');
        $this->gemini = new SeoGeminiService();
        $this->ensureSchema();
    }

    private function ensureSchema(): void
    {
        if (!$this->db) return;
        @mysqli_set_charset($this->db, 'utf8mb4');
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

    public function analyzeCall(int $callId, bool $force = false): array
    {
        if (!$this->db || $callId <= 0) {
            return ['ok' => false, 'error' => 'Invalid call ID'];
        }
        if (!$this->gemini->isConfigured()) {
            return ['ok' => false, 'error' => 'Gemini API Key is not configured in new_admin/Config/secrets.php'];
        }

        $call = mysqli_fetch_assoc(@mysqli_query($this->db, "SELECT * FROM lead_calls WHERE id = $callId LIMIT 1"));
        if (!$call) return ['ok' => false, 'error' => 'Call record not found'];

        $existingCnt = (int)(mysqli_fetch_row(@mysqli_query($this->db, "SELECT COUNT(*) FROM lead_todos WHERE call_id = $callId"))[0] ?? 0);
        if (!$force && $existingCnt > 0) {
            return ['ok' => true, 'skipped' => true, 'todos_created' => 0, 'message' => 'To-dos already exist for this call'];
        }

        $transcript = trim((string)($call['transcript_text'] ?? ''));
        $fallbackSum = trim((string)($call['summary'] ?? ''));
        if ($transcript === '' && $fallbackSum === '') {
            return ['ok' => false, 'error' => 'Call has no transcript or summary to analyze'];
        }

        $leadId = (int)($call['lead_id'] ?? 0);
        $lead = null;
        if ($leadId > 0) {
            $lead = mysqli_fetch_assoc(@mysqli_query($this->db, "SELECT id, name, phone, location, event_date, budget, product_sku, subject, status FROM leads WHERE id = $leadId LIMIT 1"));
        }

        $today = date('Y-m-d');
        $sourceText = $transcript !== '' ? mb_substr($transcript, 0, 10000) : $fallbackSum;
        $prompt = "You are the Sales Operations AI for Sri Shringarr Fashion Studio (Vile Parle East, Mumbai; Bridal Lehengas & Jewellery Rent/Buy; Showroom closed Mondays; Pan-India courier 2-3 days; WhatsApp +91 74004 13163).\n"
            . "Today's date: {$today}\n"
            . "Existing Lead Context: " . json_encode($lead ?: ['note' => 'No linked lead yet'], JSON_UNESCAPED_UNICODE) . "\n\n"
            . "Call Transcript / Summary:\n{$sourceText}\n\n"
            . "Analyze the call thoroughly and output ONLY valid JSON matching this schema:\n"
            . "{\n"
            . "  \"summary\": \"Crisp 1-2 sentence CRM summary\",\n"
            . "  \"lead_score\": 1-100,\n"
            . "  \"recommended_status\": \"new|contacted|trial_scheduled|follow_up|converted|lost\",\n"
            . "  \"priority\": \"high|normal|low\",\n"
            . "  \"extracted_updates\": {\n"
            . "    \"customer_name\": \"string or empty\",\n"
            . "    \"location\": \"city or empty\",\n"
            . "    \"budget\": \"e.g. ₹10,000 or empty\",\n"
            . "    \"event_date\": \"YYYY-MM-DD or readable date or empty\",\n"
            . "    \"product_sku\": \"SKU if mentioned or empty\",\n"
            . "    \"occasion\": \"concise outfit/occasion summary or empty\"\n"
            . "  },\n"
            . "  \"next_step_headline\": \"1 crisp sentence describing the exact next best move\",\n"
            . "  \"whatsapp_followup\": \"Short warm WhatsApp message ready to send with details from the call (never invent links)\",\n"
            . "  \"todos\": [\n"
            . "    {\n"
            . "      \"title\": \"Specific actionable task for the telecaller/stylist\",\n"
            . "      \"action_type\": \"whatsapp|call|video_call|studio_trial|quote|other\",\n"
            . "      \"priority\": \"high|normal|low\",\n"
            . "      \"due_date\": \"YYYY-MM-DD\",\n"
            . "      \"suggested_sku_query\": \"short product search phrase like 'red lehenga' or SKU or empty\"\n"
            . "    }\n"
            . "  ],\n"
            . "  \"appointment\": {\n"
            . "    \"should_book\": false,\n"
            . "    \"appointment_type\": \"studio_trial|video_call\",\n"
            . "    \"date\": \"YYYY-MM-DD or empty\",\n"
            . "    \"slot_time\": \"e.g. 3:30 PM or empty\",\n"
            . "    \"notes\": \"string\"\n"
            . "  }\n"
            . "}\n"
            . "Only set appointment.should_book=true if the customer explicitly agreed to a specific date and time (never book Monday!). Always create 1–4 concrete todos for promised WhatsApp photos, quotes, callbacks, or styling appointments.";

        $res = $this->gemini->generate($prompt, true, 0.2, 45, 'fast');
        if (!$res['ok'] || !is_array($res['data'] ?? null)) {
            return ['ok' => false, 'error' => $res['error'] ?? 'Gemini returned invalid JSON'];
        }

        $ai = $res['data'];
        $summary = trim((string)($ai['summary'] ?? $fallbackSum));
        $score = max(1, min(100, (int)($ai['lead_score'] ?? 60)));
        $status = in_array($ai['recommended_status'] ?? '', ['new', 'contacted', 'trial_scheduled', 'follow_up', 'converted', 'lost'], true) ? $ai['recommended_status'] : 'follow_up';
        $priority = in_array($ai['priority'] ?? '', ['high', 'normal', 'low'], true) ? $ai['priority'] : 'normal';
        $waDraft = trim((string)($ai['whatsapp_followup'] ?? ''));
        $ext = is_array($ai['extracted_updates'] ?? null) ? $ai['extracted_updates'] : [];

        // Auto-link to existing lead by extracted customer name if call had lead_id=0
        if ($leadId === 0 && !empty($ext['customer_name'])) {
            $nameEsc = mysqli_real_escape_string($this->db, trim((string)$ext['customer_name']));
            if (strlen($nameEsc) >= 3) {
                $match = mysqli_fetch_assoc(@mysqli_query($this->db, "SELECT id, name, phone, location, event_date, budget, product_sku, subject, status FROM leads WHERE LOWER(name) = LOWER('$nameEsc') ORDER BY id DESC LIMIT 1"));
                if ($match) {
                    $leadId = (int)$match['id'];
                    $lead = $match;
                    @mysqli_query($this->db, "UPDATE lead_calls SET lead_id = $leadId WHERE id = $callId LIMIT 1");
                }
            }
        }

        // Update call summary & evaluation JSON
        $evalJson = json_encode($ai, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $stmtC = @mysqli_prepare($this->db, "UPDATE lead_calls SET summary = ?, evaluation_json = ? WHERE id = ? LIMIT 1");
        if ($stmtC) {
            mysqli_stmt_bind_param($stmtC, 'ssi', $summary, $evalJson, $callId);
            @mysqli_stmt_execute($stmtC);
            mysqli_stmt_close($stmtC);
        }

        // Update lead structured profile fields cleanly
        if ($leadId > 0) {
            $sets = ['ai_score = ?', 'ai_summary = ?', 'priority = ?'];
            $types = 'iss';
            $params = [$score, mb_substr($summary, 0, 250), $priority];

            $currentStatus = (string)($lead['status'] ?? '');
            if ($currentStatus !== 'converted' && $currentStatus !== 'lost') {
                $sets[] = 'status = ?'; $types .= 's'; $params[] = $status;
            }
            if (!empty($ext['location'])) {
                $sets[] = 'location = ?'; $types .= 's'; $params[] = mb_substr(trim((string)$ext['location']), 0, 120);
            }
            if (!empty($ext['budget'])) {
                $sets[] = 'budget = ?'; $types .= 's'; $params[] = mb_substr(trim((string)$ext['budget']), 0, 64);
            }
            if (!empty($ext['event_date'])) {
                $sets[] = 'event_date = ?'; $types .= 's'; $params[] = mb_substr(trim((string)$ext['event_date']), 0, 48);
            }
            if (!empty($ext['product_sku'])) {
                $sets[] = 'product_sku = ?'; $types .= 's'; $params[] = mb_substr(trim((string)$ext['product_sku']), 0, 64);
            }
            if (!empty($ext['occasion'])) {
                $sets[] = 'subject = ?'; $types .= 's'; $params[] = mb_substr(trim((string)$ext['occasion']), 0, 180);
            }

            $types .= 'i'; $params[] = $leadId;
            $stmtL = @mysqli_prepare($this->db, 'UPDATE leads SET ' . implode(', ', $sets) . ' WHERE id = ? LIMIT 1');
            if ($stmtL) {
                mysqli_stmt_bind_param($stmtL, $types, ...$params);
                @mysqli_stmt_execute($stmtL);
                mysqli_stmt_close($stmtL);
            }
        }

        // Auto-book appointment if explicitly agreed (and not Monday!)
        $bookedAppt = null;
        $appt = is_array($ai['appointment'] ?? null) ? $ai['appointment'] : [];
        if (!empty($appt['should_book']) && !empty($appt['date']) && !empty($appt['slot_time'])) {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', trim((string)$appt['date']));
            if ($dt && (int)$dt->format('N') !== 1) {
                $aDate = $dt->format('Y-m-d');
                $aSlot = trim((string)$appt['slot_time']);
                $aType = ($appt['appointment_type'] ?? '') === 'video_call' ? 'video_call' : 'studio_trial';
                $aName = trim((string)($lead['name'] ?? $ext['customer_name'] ?? 'Guest'));
                $aPhone = trim((string)($lead['phone'] ?? $call['caller_phone'] ?? ''));
                $aSku = trim((string)($ext['product_sku'] ?? $lead['product_sku'] ?? ''));
                $aNotes = trim((string)($appt['notes'] ?? 'Auto-booked from AI call transcript'));

                $dup = mysqli_fetch_row(@mysqli_query($this->db, "SELECT id FROM lead_appointments WHERE lead_id = $leadId AND appointment_date = '$aDate' AND slot_time = '" . mysqli_real_escape_string($this->db, $aSlot) . "' LIMIT 1"));
                if (!$dup) {
                    $stmtA = @mysqli_prepare($this->db, "INSERT INTO lead_appointments (lead_id, customer_name, customer_phone, appointment_type, appointment_date, slot_time, product_sku, notes, status, source) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'scheduled', 'ai_voice_gemini')");
                    if ($stmtA) {
                        mysqli_stmt_bind_param($stmtA, 'isssssss', $leadId, $aName, $aPhone, $aType, $aDate, $aSlot, $aSku, $aNotes);
                        @mysqli_stmt_execute($stmtA);
                        mysqli_stmt_close($stmtA);
                        $bookedAppt = "{$aDate} {$aSlot} ({$aType})";
                        if ($leadId > 0) {
                            $fuEsc = mysqli_real_escape_string($this->db, "$aDate $aSlot");
                            @mysqli_query($this->db, "UPDATE leads SET status = 'trial_scheduled', next_followup_at = '$fuEsc' WHERE id = $leadId LIMIT 1");
                        }
                    }
                }
            }
        }

        // Insert actionable To-Dos (idempotent per call_id + title)
        if ($force) {
            @mysqli_query($this->db, "DELETE FROM lead_todos WHERE call_id = $callId AND status = 'open'");
        }
        $todosCreated = 0;
        $allowedTypes = ['whatsapp', 'call', 'video_call', 'studio_trial', 'quote', 'other'];
        foreach (($ai['todos'] ?? []) as $t) {
            if (!is_array($t)) continue;
            $title = trim((string)($t['title'] ?? ''));
            if ($title === '') continue;
            $actType = in_array($t['action_type'] ?? '', $allowedTypes, true) ? $t['action_type'] : 'whatsapp';
            $tPri = in_array($t['priority'] ?? '', ['high', 'normal', 'low'], true) ? $t['priority'] : 'normal';
            $due = mb_substr(trim((string)($t['due_date'] ?? $today)), 0, 32);
            $skuQ = mb_substr(trim((string)($t['suggested_sku_query'] ?? '')), 0, 120);
            $tWa = $actType === 'whatsapp' ? $waDraft : '';

            $tEsc = mysqli_real_escape_string($this->db, mb_substr($title, 0, 255));
            $exists = mysqli_fetch_row(@mysqli_query($this->db, "SELECT id FROM lead_todos WHERE call_id = $callId AND title = '$tEsc' LIMIT 1"));
            if ($exists) continue;

            $stmtT = @mysqli_prepare($this->db, "INSERT INTO lead_todos (lead_id, call_id, title, action_type, priority, due_date, suggested_sku_query, whatsapp_draft, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open', 'Gemini AI')");
            if ($stmtT) {
                $shortTitle = mb_substr($title, 0, 255);
                mysqli_stmt_bind_param($stmtT, 'iissssss', $leadId, $callId, $shortTitle, $actType, $tPri, $due, $skuQ, $tWa);
                if (@mysqli_stmt_execute($stmtT)) $todosCreated++;
                mysqli_stmt_close($stmtT);
            }
        }

        return [
            'ok'            => true,
            'lead_id'       => $leadId,
            'call_id'       => $callId,
            'todos_created' => $todosCreated,
            'booked_appt'   => $bookedAppt,
            'analysis'      => $ai,
            'model'         => $res['model'] ?? '',
        ];
    }
}
