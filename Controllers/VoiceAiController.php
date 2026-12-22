<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use Services\ElevenLabsService;
use Services\VoiceFollowupAiService;

/**
 * Native ElevenLabs Voice AI Studio inside new_admin.
 * Eliminates the need for staff to ever log into elevenlabs.io:
 *  - Live Browser Voice & Chat Test Console (WebSocket signed URL)
 *  - Call Recordings & Transcripts Library (+ 1-click ElevenLabs Sync)
 *  - Booked Trials & Appointments Manager (Vile Parle · Closed Mondays)
 *  - Tara's Script / Prompt / Voice Editor (GET/PATCH /v1/convai/agents/:id)
 *  - Phone Numbers, Outbound Dialer & Settings
 */
class VoiceAiController extends Controller
{
    private $db;
    private ElevenLabsService $el;

    public function __construct()
    {
        $this->db = Database::getConnection('con');
        $this->ensureTables();
        $this->el = new ElevenLabsService($this->db);
    }

    private function ensureTables(): void
    {
        if (!$this->db) return;
        @mysqli_set_charset($this->db, 'utf8mb4');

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

    private function getRecordingsDir(): string
    {
        $dir = dirname(__DIR__, 2) . '/API/storage/call_recordings';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        return $dir;
    }

    private function jsonOut(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function ajax(): void
    {
        $act = trim((string)($_GET['act'] ?? $_POST['act'] ?? ''));

        // 1. Get temporary signed WebSocket URL for live in-browser voice/chat testing
        if ($act === 'signed_url') {
            $res = $this->el->getSignedUrl();
            if (!$res['ok']) {
                $this->jsonOut(['ok' => false, 'error' => $res['error'] ?? 'Could not get signed URL'], (int)($res['status'] ?: 500));
            }
            $signedUrl = (string)($res['data']['signed_url'] ?? '');
            if ($signedUrl === '') {
                $this->jsonOut(['ok' => false, 'error' => 'ElevenLabs returned empty signed_url'], 502);
            }
            $leadId = (int)($_GET['lead_id'] ?? 0);
            $leadCtx = null;
            if ($leadId > 0 && $this->db) {
                $r = @mysqli_query($this->db, "SELECT id, name, phone, location, event_date, budget, product_sku, subject, message FROM leads WHERE id = $leadId LIMIT 1");
                $leadCtx = $r ? mysqli_fetch_assoc($r) : null;
            }
            $this->jsonOut([
                'ok'         => true,
                'signed_url' => $signedUrl,
                'agent_id'   => $this->el->getAgentId(),
                'lead'       => $leadCtx,
            ]);
        }

        // 2. Sync conversations + transcripts + MP3 audio directly from ElevenLabs API
        if ($act === 'sync_conversations') {
            $listRes = $this->el->listConversations(null, 25);
            if (!$listRes['ok']) {
                $this->jsonOut(['ok' => false, 'error' => $listRes['error'] ?? 'Failed to list conversations'], (int)($listRes['status'] ?: 502));
            }

            $convs = $listRes['data']['conversations'] ?? [];
            $synced = 0;
            $audioSaved = 0;
            $errors = [];

            foreach ($convs as $c) {
                $convId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($c['conversation_id'] ?? ''));
                if ($convId === '') continue;

                // Check existing local row
                $existing = mysqli_fetch_assoc(@mysqli_query($this->db, "SELECT id, audio_file, transcript_text FROM lead_calls WHERE conversation_id = '$convId' LIMIT 1"));
                $hasLocalAudio = $existing && ($existing['audio_file'] ?? '') !== '' && is_file($this->getRecordingsDir() . '/' . basename((string)$existing['audio_file']));
                $needsDetail = !$existing || trim((string)($existing['transcript_text'] ?? '')) === '';

                $agentId = (string)($c['agent_id'] ?? $this->el->getAgentId());
                $status = strtolower((string)($c['status'] ?? 'completed'));
                if ($status === 'done') $status = 'completed';
                $dur = (int)round((float)($c['call_duration_secs'] ?? 0));
                $summary = trim((string)($c['transcript_summary'] ?? $c['call_summary_title'] ?? ''));
                $createdUnix = (int)($c['start_time_unix_secs'] ?? 0);
                $createdAtSql = $createdUnix > 0 ? date('Y-m-d H:i:s', $createdUnix) : date('Y-m-d H:i:s');
                $transcriptText = '';
                $transcriptJson = '';
                $callerPhone = '';
                $direction = 'inbound';
                $leadId = 0;

                if ($needsDetail) {
                    $det = $this->el->getConversation($convId);
                    if ($det['ok']) {
                        $d = $det['data'];
                        $tArr = is_array($d['transcript'] ?? null) ? $d['transcript'] : [];
                        $lines = [];
                        foreach ($tArr as $turn) {
                            $role = strtolower((string)($turn['role'] ?? '')) === 'agent' ? 'Agent' : 'Customer';
                            $msg = trim((string)($turn['message'] ?? ''));
                            if ($msg !== '') $lines[] = "{$role}: {$msg}";
                        }
                        $transcriptText = implode("\n", $lines);
                        $transcriptJson = json_encode($tArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        if ($summary === '') {
                            $summary = trim((string)($d['analysis']['transcript_summary'] ?? ''));
                        }
                        $dur = $dur ?: (int)round((float)($d['metadata']['call_duration_secs'] ?? 0));
                        $rawPhone = trim((string)($d['metadata']['phone_call']['external_number'] ?? $d['conversation_initiation_client_data']['dynamic_variables']['customer_phone'] ?? ''));
                        $callerPhone = ($rawPhone !== '' && stripos($rawPhone, 'user_') !== 0 && !preg_match('/[a-zA-Z]{2,}/', $rawPhone)) ? $rawPhone : '';
                        $dirRaw = strtolower((string)($d['metadata']['phone_call']['direction'] ?? ''));
                        if (in_array($dirRaw, ['inbound', 'outbound'], true)) $direction = $dirRaw;
                        $leadId = (int)($d['conversation_initiation_client_data']['dynamic_variables']['lead_id'] ?? 0);
                    } else {
                        $errors[] = "{$convId}: " . ($det['error'] ?? 'detail fetch failed');
                    }
                }

                $audioFile = $existing['audio_file'] ?? '';
                $audioBytes = 0;
                if (!$hasLocalAudio && $status !== 'failed') {
                    $aud = $this->el->downloadAudio($convId);
                    if ($aud['ok'] && is_string($aud['binary'] ?? null) && strlen($aud['binary']) > 100) {
                        $fileName = $convId . '.mp3';
                        if (@file_put_contents($this->getRecordingsDir() . '/' . $fileName, $aud['binary'], LOCK_EX) !== false) {
                            $audioFile = $fileName;
                            $audioBytes = strlen($aud['binary']);
                            $audioSaved++;
                        }
                    }
                }

                if (!$existing) {
                    $stmt = @mysqli_prepare($this->db, "INSERT INTO lead_calls (lead_id, conversation_id, agent_id, caller_phone, direction, status, duration_secs, summary, transcript_text, transcript_json, audio_file, audio_bytes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'isssssissssis', $leadId, $convId, $agentId, $callerPhone, $direction, $status, $dur, $summary, $transcriptText, $transcriptJson, $audioFile, $audioBytes, $createdAtSql);
                        @mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $synced++;
                    }
                } elseif ($needsDetail || $audioBytes > 0) {
                    $stmt = @mysqli_prepare($this->db, "UPDATE lead_calls SET
                        status = ?, duration_secs = IF(? > 0, ?, duration_secs),
                        summary = IF(? != '', ?, summary),
                        transcript_text = IF(? != '', ?, transcript_text),
                        transcript_json = IF(? != '', ?, transcript_json),
                        audio_file = IF(? != '', ?, audio_file),
                        audio_bytes = IF(? > 0, ?, audio_bytes)
                        WHERE conversation_id = ? LIMIT 1");
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'siissssssssiis', $status, $dur, $dur, $summary, $summary, $transcriptText, $transcriptText, $transcriptJson, $transcriptJson, $audioFile, $audioFile, $audioBytes, $audioBytes, $convId);
                        @mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $synced++;
                    }
                }
            }

            // Auto-analyze up to 3 completed synced calls that don't have AI To-Dos yet
            $todosCreated = 0;
            $aiSvc = new VoiceFollowupAiService($this->db);
            $pendingCalls = [];
            if ($pr = @mysqli_query($this->db, "SELECT c.id FROM lead_calls c WHERE c.status = 'completed' AND (TRIM(IFNULL(c.transcript_text,'')) != '' OR TRIM(IFNULL(c.summary,'')) != '') AND NOT EXISTS (SELECT 1 FROM lead_todos t WHERE t.call_id = c.id) ORDER BY c.id DESC LIMIT 3")) {
                while ($prow = mysqli_fetch_assoc($pr)) $pendingCalls[] = (int)$prow['id'];
            }
            foreach ($pendingCalls as $pcid) {
                $ar = $aiSvc->analyzeCall($pcid, false);
                if (!empty($ar['ok'])) $todosCreated += (int)($ar['todos_created'] ?? 0);
            }

            $this->jsonOut([
                'ok'            => true,
                'found'         => count($convs),
                'synced'        => $synced,
                'audio_saved'   => $audioSaved,
                'todos_created' => $todosCreated,
                'errors'        => array_slice($errors, 0, 5),
            ]);
        }

        // 2b. On-demand Gemini transcript refinement -> auto-update lead, book trial & create To-Dos
        if ($act === 'analyze_call') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $callId = (int)($body['call_id'] ?? $_GET['call_id'] ?? 0);
            $force = !empty($body['force']);
            $aiSvc = new VoiceFollowupAiService($this->db);
            $res = $aiSvc->analyzeCall($callId, $force);
            $this->jsonOut($res, !empty($res['ok']) ? 200 : 400);
        }

        // 2c. Update AI To-Do status (open | done | dismissed)
        if ($act === 'update_todo') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $id = (int)($body['id'] ?? 0);
            $st = trim((string)($body['status'] ?? ''));
            if ($id <= 0 || !in_array($st, ['open', 'done', 'dismissed'], true)) {
                $this->jsonOut(['ok' => false, 'error' => 'Invalid todo ID or status'], 422);
            }
            $stmt = @mysqli_prepare($this->db, "UPDATE lead_todos SET status = ? WHERE id = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'si', $st, $id);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $this->jsonOut(['ok' => true, 'message' => $st === 'done' ? 'To-Do marked done!' : 'To-Do updated.']);
        }

        // 3. Fetch Tara's live configuration from ElevenLabs
        if ($act === 'get_agent_config') {
            $res = $this->el->getAgent();
            if (!$res['ok']) {
                $this->jsonOut(['ok' => false, 'error' => $res['error'] ?? 'Could not load agent'], (int)($res['status'] ?: 502));
            }
            $d = $res['data'];
            $ag = $d['conversation_config']['agent'] ?? [];
            $tts = $d['conversation_config']['tts'] ?? [];
            $conv = $d['conversation_config']['conversation'] ?? [];

            $this->jsonOut([
                'ok' => true,
                'agent' => [
                    'agent_id'           => (string)($d['agent_id'] ?? $this->el->getAgentId()),
                    'name'               => (string)($d['name'] ?? ''),
                    'first_message'      => (string)($ag['first_message'] ?? ''),
                    'prompt'             => (string)($ag['prompt']['prompt'] ?? ''),
                    'llm'                => (string)($ag['prompt']['llm'] ?? ''),
                    'temperature'        => (float)($ag['prompt']['temperature'] ?? 0.5),
                    'language'           => (string)($ag['language'] ?? 'en'),
                    'voice_id'           => (string)($tts['voice_id'] ?? ''),
                    'stability'          => (float)($tts['stability'] ?? 0.5),
                    'similarity_boost'   => (float)($tts['similarity_boost'] ?? 0.8),
                    'speed'              => (float)($tts['speed'] ?? 1.0),
                    'max_duration_secs'  => (int)($conv['max_duration_seconds'] ?? 600),
                ],
            ]);
        }

        // 4. Push updated Script / Prompt / Voice Settings directly to ElevenLabs
        if ($act === 'save_agent_config') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $patch = [];
            if (isset($body['name']) && trim((string)$body['name']) !== '') {
                $patch['name'] = trim((string)$body['name']);
            }
            $agentPatch = [];
            if (isset($body['first_message'])) {
                $agentPatch['first_message'] = (string)$body['first_message'];
            }
            $promptPatch = [];
            if (isset($body['prompt'])) {
                $promptPatch['prompt'] = (string)$body['prompt'];
            }
            if (isset($body['llm']) && trim((string)$body['llm']) !== '') {
                $promptPatch['llm'] = trim((string)$body['llm']);
            }
            if (isset($body['temperature']) && is_numeric($body['temperature'])) {
                $promptPatch['temperature'] = max(0, min(1, (float)$body['temperature']));
            }
            if (!empty($promptPatch)) $agentPatch['prompt'] = $promptPatch;

            $ttsPatch = [];
            if (isset($body['stability']) && is_numeric($body['stability'])) {
                $ttsPatch['stability'] = max(0, min(1, (float)$body['stability']));
            }
            if (isset($body['similarity_boost']) && is_numeric($body['similarity_boost'])) {
                $ttsPatch['similarity_boost'] = max(0, min(1, (float)$body['similarity_boost']));
            }
            if (isset($body['speed']) && is_numeric($body['speed'])) {
                $ttsPatch['speed'] = max(0.7, min(1.2, (float)$body['speed']));
            }

            $convConfig = [];
            if (!empty($agentPatch)) $convConfig['agent'] = $agentPatch;
            if (!empty($ttsPatch)) $convConfig['tts'] = $ttsPatch;
            if (isset($body['max_duration_secs']) && is_numeric($body['max_duration_secs'])) {
                $convConfig['conversation'] = ['max_duration_seconds' => max(60, min(1800, (int)$body['max_duration_secs']))];
            }
            if (!empty($convConfig)) $patch['conversation_config'] = $convConfig;

            if (empty($patch)) {
                $this->jsonOut(['ok' => false, 'error' => 'No changes provided'], 422);
            }
            $res = $this->el->updateAgent($patch);
            if (!$res['ok']) {
                $this->jsonOut(['ok' => false, 'error' => $res['error'] ?? 'Failed to update agent'], (int)($res['status'] ?: 502));
            }
            $this->jsonOut(['ok' => true, 'message' => 'Published changes directly to Tara on ElevenLabs!']);
        }

        // 5. List connected phone numbers from ElevenLabs
        if ($act === 'phone_numbers') {
            $res = $this->el->listPhoneNumbers();
            if (!$res['ok']) {
                $this->jsonOut(['ok' => false, 'error' => $res['error'] ?? 'Could not fetch phone numbers', 'numbers' => []]);
            }
            $raw = $res['data'];
            $numbers = isset($raw[0]) ? $raw : ($raw['phone_numbers'] ?? $raw);
            $this->jsonOut(['ok' => true, 'numbers' => is_array($numbers) ? $numbers : []]);
        }

        // 6. Save Voice AI connection settings locally in site_settings
        if ($act === 'save_settings') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            foreach (['elevenlabs_agent_id', 'elevenlabs_phone_number_id'] as $k) {
                if (array_key_exists($k, $body)) {
                    $this->el->saveSetting($k, trim((string)$body[$k]));
                }
            }
            foreach (['elevenlabs_api_key', 'elevenlabs_webhook_secret'] as $sk) {
                if (!empty($body[$sk])) {
                    $this->el->saveSetting($sk, trim((string)$body[$sk]));
                }
            }
            if (!empty($body['regenerate_token'])) {
                $this->el->saveSetting('voice_tool_token', bin2hex(random_bytes(16)));
            }
            $s = $this->el->getSettings();
            $this->jsonOut([
                'ok' => true,
                'message' => 'Settings saved successfully.',
                'voice_tool_token' => $s['voice_tool_token'],
                'api_key_configured' => $s['elevenlabs_api_key'] !== '',
                'webhook_secret_set' => $s['elevenlabs_webhook_secret'] !== '',
            ]);
        }

        // 7. Update appointment status or create a manual trial
        if ($act === 'update_appointment') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $id = (int)($body['id'] ?? 0);
            $st = trim((string)($body['status'] ?? ''));
            if ($id <= 0 || !in_array($st, ['scheduled', 'completed', 'cancelled'], true)) {
                $this->jsonOut(['ok' => false, 'error' => 'Invalid appointment or status'], 422);
            }
            $stmt = @mysqli_prepare($this->db, "UPDATE lead_appointments SET status = ? WHERE id = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'si', $st, $id);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $this->jsonOut(['ok' => true, 'message' => "Appointment marked {$st}."]);
        }

        if ($act === 'create_appointment') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $name = trim((string)($body['customer_name'] ?? ''));
            $phone = trim((string)($body['customer_phone'] ?? ''));
            $date = trim((string)($body['appointment_date'] ?? ''));
            $slot = trim((string)($body['slot_time'] ?? '3:30 PM'));
            $type = in_array(($body['appointment_type'] ?? ''), ['studio_trial', 'video_call'], true) ? $body['appointment_type'] : 'studio_trial';
            $sku = trim((string)($body['product_sku'] ?? ''));
            $notes = trim((string)($body['notes'] ?? ''));
            if ($name === '' || $phone === '' || $date === '') {
                $this->jsonOut(['ok' => false, 'error' => 'Name, phone, and date are required.'], 422);
            }
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
            if (!$dt || (int)$dt->format('N') === 1) {
                $this->jsonOut(['ok' => false, 'error' => 'Showroom is closed on Mondays. Choose Tuesday–Sunday.'], 422);
            }
            $stmt = @mysqli_prepare($this->db, "INSERT INTO lead_appointments (customer_name, customer_phone, appointment_type, appointment_date, slot_time, product_sku, notes, status, source) VALUES (?, ?, ?, ?, ?, ?, ?, 'scheduled', 'admin')");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'sssssss', $name, $phone, $type, $date, $slot, $sku, $notes);
                @mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $this->jsonOut(['ok' => true, 'message' => "Trial scheduled for {$name} on {$date} at {$slot}."]);
        }

        // 8. Place outbound phone call via connected SIP / Twilio number
        if ($act === 'place_call') {
            $body = json_decode((string)file_get_contents('php://input'), true) ?: $_POST;
            $to = preg_replace('/[^\d+]/', '', trim((string)($body['to_number'] ?? '')));
            if (strlen(preg_replace('/\D+/', '', $to)) === 10) $to = '+91' . preg_replace('/\D+/', '', $to);
            $phoneId = trim((string)($body['phone_number_id'] ?? $this->el->getSettings()['elevenlabs_phone_number_id'] ?? ''));
            $provider = ($body['provider'] ?? 'sip') === 'twilio' ? 'twilio' : 'sip';
            $leadId = (int)($body['lead_id'] ?? 0);
            $dynVars = [];
            if ($leadId > 0) $dynVars['lead_id'] = (string)$leadId;
            if ($to !== '') $dynVars['customer_phone'] = $to;

            $res = $this->el->startOutboundCall($phoneId, $to, $dynVars, $provider);
            if (!$res['ok']) {
                $this->jsonOut(['ok' => false, 'error' => $res['error'] ?? 'Outbound call failed'], (int)($res['status'] ?: 502));
            }
            $this->jsonOut(['ok' => true, 'message' => "Call initiated to {$to}!", 'data' => $res['data'] ?? []]);
        }

        // 9. Search leads for quick "Simulate / Call as Lead" picker
        if ($act === 'search_leads') {
            $q = trim((string)($_GET['q'] ?? ''));
            $esc = mysqli_real_escape_string($this->db, $q);
            $where = $q !== '' ? "(name LIKE '%$esc%' OR phone LIKE '%$esc%' OR product_sku LIKE '%$esc%')" : '1=1';
            $rows = [];
            if ($r = @mysqli_query($this->db, "SELECT id, name, phone, location, event_date, product_sku, status FROM leads WHERE $where ORDER BY id DESC LIMIT 15")) {
                while ($row = mysqli_fetch_assoc($r)) $rows[] = $row;
            }
            $this->jsonOut(['ok' => true, 'leads' => $rows]);
        }

        // 10. Health check on production webhook
        if ($act === 'check_webhook') {
            $ch = curl_init('https://srishringarr.com/API/v1/voice-agent-webhook.php');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $resp = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err  = curl_error($ch);
            unset($ch);
            if ($resp === false || $code !== 200) {
                $this->jsonOut(['ok' => false, 'error' => "Webhook check failed (HTTP {$code}): {$err}"]);
            }
            $this->jsonOut(['ok' => true, 'status' => json_decode((string)$resp, true) ?: []]);
        }

        $this->jsonOut(['ok' => false, 'error' => 'Unknown Voice AI action'], 400);
    }

    public function index(): void
    {
        $tab = trim((string)($_GET['tab'] ?? 'console'));
        if (!in_array($tab, ['console', 'todos', 'calls', 'trials', 'script', 'settings'], true)) {
            $tab = 'console';
        }

        $settings = $this->el->getSettings();
        $toolToken = $this->el->ensureToolToken();
        $preselectLeadId = (int)($_GET['lead_id'] ?? 0);
        $preselectLead = null;

        $stats = [
            'calls_total'      => 0,
            'calls_with_audio' => 0,
            'avg_duration'     => 0,
            'appts_upcoming'   => 0,
            'appts_completed'  => 0,
            'leads_total'      => 0,
            'todos_open'       => 0,
        ];
        $calls = [];
        $todos = [];
        $appointments = [];
        $recentLeads = [];

        if ($this->db) {
            if ($r = @mysqli_query($this->db, "SELECT COUNT(*) total, SUM(audio_file != '') aud, AVG(NULLIF(duration_secs,0)) avg_d FROM lead_calls")) {
                $row = mysqli_fetch_assoc($r) ?: [];
                $stats['calls_total'] = (int)($row['total'] ?? 0);
                $stats['calls_with_audio'] = (int)($row['aud'] ?? 0);
                $stats['avg_duration'] = (int)round((float)($row['avg_d'] ?? 0));
            }
            if ($r = @mysqli_query($this->db, "SELECT SUM(status='scheduled' AND appointment_date >= CURDATE()) up_c, SUM(status='completed') done_c FROM lead_appointments")) {
                $row = mysqli_fetch_assoc($r) ?: [];
                $stats['appts_upcoming'] = (int)($row['up_c'] ?? 0);
                $stats['appts_completed'] = (int)($row['done_c'] ?? 0);
            }
            $stats['todos_open'] = (int)(mysqli_fetch_row(@mysqli_query($this->db, "SELECT COUNT(*) FROM lead_todos WHERE status = 'open'"))[0] ?? 0);
            if ($rt = @mysqli_query($this->db, "SELECT t.*, IFNULL(l.name, '') lead_name, IFNULL(l.phone, '') lead_phone, IFNULL(l.location, '') lead_location, IFNULL(l.event_date, '') lead_event_date FROM lead_todos t LEFT JOIN leads l ON l.id = t.lead_id ORDER BY t.status = 'open' DESC, t.priority = 'high' DESC, t.due_date ASC, t.id DESC LIMIT 100")) {
                while ($row = mysqli_fetch_assoc($rt)) $todos[] = $row;
            }
            $stats['leads_total'] = (int)(mysqli_fetch_row(@mysqli_query($this->db, "SELECT COUNT(*) FROM leads"))[0] ?? 0);

            if ($rc = @mysqli_query($this->db, "SELECT c.*, IFNULL(l.name, '') lead_name, IFNULL(l.location, '') lead_location FROM lead_calls c LEFT JOIN leads l ON l.id = c.lead_id ORDER BY c.id DESC LIMIT 60")) {
                $recDir = $this->getRecordingsDir();
                while ($row = mysqli_fetch_assoc($rc)) {
                    $hasAudio = ($row['audio_file'] ?? '') !== '' && is_file($recDir . '/' . basename((string)$row['audio_file']));
                    $row['has_audio'] = $hasAudio;
                    $row['audio_url'] = $hasAudio ? ('index.php?controller=leads&action=ajax&act=call_audio&id=' . (int)$row['id']) : '';
                    $calls[] = $row;
                }
            }
            if ($ra = @mysqli_query($this->db, "SELECT a.*, IFNULL(l.status, '') lead_status FROM lead_appointments a LEFT JOIN leads l ON l.id = a.lead_id ORDER BY a.appointment_date DESC, a.slot_time ASC LIMIT 80")) {
                while ($row = mysqli_fetch_assoc($ra)) $appointments[] = $row;
            }
            if ($rl = @mysqli_query($this->db, "SELECT id, name, phone, location, event_date, product_sku, status FROM leads ORDER BY id DESC LIMIT 20")) {
                while ($row = mysqli_fetch_assoc($rl)) $recentLeads[] = $row;
            }
            if ($preselectLeadId > 0) {
                $rp = @mysqli_query($this->db, "SELECT id, name, phone, location, event_date, product_sku, subject, message FROM leads WHERE id = $preselectLeadId LIMIT 1");
                $preselectLead = $rp ? mysqli_fetch_assoc($rp) : null;
            }
        }

        $baseWebhook = 'https://srishringarr.com/API/v1/voice-agent-webhook.php';
        $webhookUrls = [
            'Post-Call Webhook (Transcript & Audio)' => $baseWebhook,
            'Tool: lead_context'                     => $baseWebhook . '?tool=lead_context',
            'Tool: lookup_product (Live SKU/Price)'  => $baseWebhook . '?tool=lookup_product',
            'Tool: check_slots (Closed Mondays)'     => $baseWebhook . '?tool=check_slots',
            'Tool: book_trial (Studio / Video)'      => $baseWebhook . '?tool=book_trial',
            'Tool: send_whatsapp_link'               => $baseWebhook . '?tool=send_whatsapp_link',
        ];

        $pageTitle = 'Voice AI Studio';
        require __DIR__ . '/../Views/voice_ai/index.php';
    }
}
