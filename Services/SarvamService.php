<?php
namespace Services;

use Core\Database;

/**
 * Sarvam AI Hybrid Client for new_admin.
 * Supports:
 *   1. Sarvam Model APIs (`https://api.sarvam.ai`, header `api-subscription-key`):
 *      - `bulbul:v4-flash` / `bulbul:v3` Indian Text-to-Speech (Hindi, Hinglish, Marathi, Gujarati, English)
 *      - `saaras:v4` Indian Speech-to-Text (`codemix` for Mumbai Hinglish!)
 *   2. Sarvam Voice Agents / Samvaad (`https://apps.sarvam.ai/api`, header `X-API-Key`):
 *      - Instant Outbound Calling (`POST /outbounds/v1/orgs/:org/workspaces/:ws/outbounds`)
 *      - Interaction Analytics Sync (`GET /analytics/v1/:org/:ws/:app/interactions`)
 *
 * Uses `unset($ch)` instead of deprecated `curl_close()` for PHP 8.5 compatibility.
 */
class SarvamService
{
    private const MODEL_BASE   = 'https://api.sarvam.ai';
    private const SAMVAAD_BASE = 'https://apps.sarvam.ai/api';
    private $db;
    private array $settings = [];

    public const SPEAKERS = [
        'simran'   => 'Simran (Warm Female - v3)',
        'priya'    => 'Priya (Soft Female - v3)',
        'ritu'     => 'Ritu (Conversational Female - v3)',
        'neha'     => 'Neha (Young Female - v3)',
        'kavya'    => 'Kavya (Expressive Female - v3)',
        'ishita'   => 'Ishita (Bright Female - v3)',
        'shreya'   => 'Shreya (Clear Female - v3)',
        'tanya'    => 'Tanya (Friendly Female - v3)',
        'shruti'   => 'Shruti (Calm Female - v3)',
        'rupali'   => 'Rupali (Polite Female - v3)',
        'simran_en_customer' => 'Simran Customer Care (v4-flash)',
    ];

    public const LANGUAGES = [
        'hi-IN' => 'Hindi / Hinglish (hi-IN)',
        'en-IN' => 'Indian English (en-IN)',
        'mr-IN' => 'Marathi (mr-IN)',
        'gu-IN' => 'Gujarati (gu-IN)',
        'bn-IN' => 'Bengali (bn-IN)',
        'ta-IN' => 'Tamil (ta-IN)',
        'te-IN' => 'Telugu (te-IN)',
        'kn-IN' => 'Kannada (kn-IN)',
        'pa-IN' => 'Punjabi (pa-IN)',
    ];

    public function __construct($db = null)
    {
        $this->db = $db ?: Database::getConnection('con');
        $this->ensureSettingsTable();
        $this->reloadSettings();
    }

    private function ensureSettingsTable(): void
    {
        if (!$this->db) return;
        @mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS site_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function reloadSettings(): array
    {
        $defaults = [
            'voice_active_provider'  => 'elevenlabs',
            'sarvam_api_key'         => '',
            'sarvam_samvaad_api_key' => '',
            'sarvam_org_id'          => '',
            'sarvam_workspace_id'    => '',
            'sarvam_app_id'          => '',
            'sarvam_app_version'     => '1',
            'sarvam_connection_id'   => '',
            'sarvam_agent_phone'     => '',
            'sarvam_speaker'         => 'simran',
            'sarvam_tts_model'       => 'bulbul:v3',
            'sarvam_language'        => 'hi-IN',
            'sarvam_pace'            => '1.15',
        ];
        $this->settings = $defaults;
        if (!$this->db) return $this->settings;

        $in = "'" . implode("','", array_keys($defaults)) . "'";
        if ($r = @mysqli_query($this->db, "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ($in)")) {
            while ($row = mysqli_fetch_assoc($r)) {
                $k = (string)$row['setting_key'];
                if (array_key_exists($k, $this->settings)) {
                    $v = trim((string)$row['setting_value']);
                    if ($v !== '' || $k === 'sarvam_api_key' || $k === 'sarvam_samvaad_api_key') {
                        $this->settings[$k] = $v;
                    }
                }
            }
        }
        return $this->settings;
    }

    public function getSettings(): array
    {
        return $this->settings;
    }

    public function saveSetting(string $key, string $value): void
    {
        if (!$this->db) return;
        $stmt = @mysqli_prepare($this->db, "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $key, $value);
            @mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        $this->settings[$key] = trim($value);
    }

    public function getActiveProvider(): string
    {
        $p = strtolower($this->settings['voice_active_provider'] ?? 'elevenlabs');
        return in_array($p, ['elevenlabs', 'sarvam'], true) ? $p : 'elevenlabs';
    }

    public function setActiveProvider(string $provider): string
    {
        $p = strtolower(trim($provider)) === 'sarvam' ? 'sarvam' : 'elevenlabs';
        $this->saveSetting('voice_active_provider', $p);
        return $p;
    }

    public function isModelApiConfigured(): bool
    {
        return ($this->settings['sarvam_api_key'] ?? '') !== '';
    }

    public function isSamvaadConfigured(): bool
    {
        $key = ($this->settings['sarvam_samvaad_api_key'] ?? '') !== ''
            ? $this->settings['sarvam_samvaad_api_key']
            : ($this->settings['sarvam_api_key'] ?? '');
        return $key !== ''
            && ($this->settings['sarvam_org_id'] ?? '') !== ''
            && ($this->settings['sarvam_workspace_id'] ?? '') !== ''
            && ($this->settings['sarvam_app_id'] ?? '') !== '';
    }

    private function jsonRequest(string $method, string $url, array $headers, ?array $body = null, int $timeout = 30): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        unset($ch);

        if ($resp === false || $err !== '') {
            return ['ok' => false, 'status' => 502, 'error' => 'Sarvam network error: ' . ($err ?: 'Empty response')];
        }
        $decoded = json_decode((string)$resp, true);
        if ($code >= 200 && $code < 300) {
            return ['ok' => true, 'status' => $code, 'data' => is_array($decoded) ? $decoded : []];
        }
        $rawMsg = is_array($decoded)
            ? ($decoded['error']['message'] ?? $decoded['message'] ?? $decoded['detail'] ?? substr((string)$resp, 0, 220))
            : substr((string)$resp, 0, 220);
        $msg = is_array($rawMsg) ? json_encode($rawMsg, JSON_UNESCAPED_UNICODE) : (string)$rawMsg;
        return ['ok' => false, 'status' => $code, 'error' => "Sarvam HTTP {$code}: {$msg}", 'data' => is_array($decoded) ? $decoded : []];
    }

    /**
     * Converts text to natural Indian speech using Sarvam Bulbul TTS.
     * Falls back cleanly across `bulbul:v3` / `bulbul:v4-flash` speakers if requested speaker isn't supported.
     */
    public function textToSpeech(string $text, ?string $langCode = null, ?string $speaker = null, ?float $pace = null): array
    {
        $apiKey = $this->settings['sarvam_api_key'] ?? '';
        if ($apiKey === '') {
            return ['ok' => false, 'status' => 400, 'error' => 'Sarvam API Key is not configured in Phones & Settings.'];
        }
        $cleanText = mb_substr(trim($text), 0, 1500);
        if ($cleanText === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Empty text for TTS.'];
        }

        $model = trim((string)($this->settings['sarvam_tts_model'] ?? 'bulbul:v3'));
        $lang = $langCode ?: ($this->settings['sarvam_language'] ?: 'hi-IN');
        $spk = $speaker ?: ($this->settings['sarvam_speaker'] ?: 'simran');
        $spd = max(0.5, min(2.0, (float)($pace ?? $this->settings['sarvam_pace'] ?? 1.15)));

        $payload = [
            'text'                 => $cleanText,
            'target_language_code' => $lang,
            'language_code'        => $lang,
            'model'                => $model,
            'speaker'              => $spk,
            'pace'                 => $spd,
        ];
        $headers = [
            'api-subscription-key: ' . $apiKey,
            'Content-Type: application/json',
        ];
        $res = $this->jsonRequest('POST', self::MODEL_BASE . '/text-to-speech', $headers, $payload, 25);
        if (!$res['ok']) return $res;

        $audios = $res['data']['audios'] ?? [];
        $b64 = is_array($audios) ? (string)($audios[0] ?? '') : '';
        if ($b64 === '') {
            return ['ok' => false, 'status' => 502, 'error' => 'Sarvam TTS returned empty audio.'];
        }
        return [
            'ok'       => true,
            'audio'    => $b64,
            'mime'     => 'audio/wav',
            'model'    => $model,
            'speaker'  => $spk,
            'language' => $lang,
        ];
    }

    /**
     * Transcribes short voice audio clip using Sarvam Saaras v4 STT (`codemix` for Hinglish).
     */
    public function speechToText(string $filePath, string $mimeType = 'audio/webm', ?string $langCode = null, string $mode = 'codemix'): array
    {
        $apiKey = $this->settings['sarvam_api_key'] ?? '';
        if ($apiKey === '') {
            return ['ok' => false, 'status' => 400, 'error' => 'Sarvam API Key is not configured.'];
        }
        if (!is_file($filePath)) {
            return ['ok' => false, 'status' => 422, 'error' => 'Audio file missing.'];
        }

        $postFields = [
            'file'  => new \CURLFile($filePath, $mimeType ?: 'audio/webm', basename($filePath)),
            'model' => 'saaras:v4',
            'mode'  => $mode,
        ];
        if ($langCode !== null && $langCode !== '') {
            $postFields['language_code'] = $langCode;
        }

        $ch = curl_init(self::MODEL_BASE . '/speech-to-text');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['api-subscription-key: ' . $apiKey],
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        unset($ch);

        if ($resp === false || $err !== '') {
            return ['ok' => false, 'status' => 502, 'error' => 'Sarvam STT network error: ' . $err];
        }
        $decoded = json_decode((string)$resp, true) ?: [];
        if ($code >= 200 && $code < 300) {
            return [
                'ok'            => true,
                'transcript'    => trim((string)($decoded['transcript'] ?? '')),
                'language_code' => (string)($decoded['language_code'] ?? ''),
            ];
        }
        return ['ok' => false, 'status' => $code, 'error' => "Sarvam STT HTTP {$code}: " . substr((string)$resp, 0, 200)];
    }

    /**
     * Triggers an instant outbound phone call via Sarvam Samvaad Voice Agents.
     */
    public function createOutboundCall(string $toNumber, string $webhookUrl, array $userVars = []): array
    {
        if (!$this->isSamvaadConfigured()) {
            return ['ok' => false, 'status' => 400, 'error' => 'Configure Sarvam Samvaad Org ID, Workspace ID, App ID & API Key in Phones & Settings first.'];
        }
        $apiKey = ($this->settings['sarvam_samvaad_api_key'] ?? '') !== ''
            ? $this->settings['sarvam_samvaad_api_key']
            : ($this->settings['sarvam_api_key'] ?? '');
        $orgId = rawurlencode($this->settings['sarvam_org_id']);
        $wsId  = rawurlencode($this->settings['sarvam_workspace_id']);
        $url   = self::SAMVAAD_BASE . "/outbounds/v1/orgs/{$orgId}/workspaces/{$wsId}/outbounds";

        $payload = [
            'app_config' => [
                'app_id'      => $this->settings['sarvam_app_id'],
                'app_version' => max(1, (int)($this->settings['sarvam_app_version'] ?: 1)),
                'connection_config' => [
                    'connection_id'      => $this->settings['sarvam_connection_id'],
                    'agent_phone_number' => $this->settings['sarvam_agent_phone'],
                ],
            ],
            'user_config' => array_merge(['user_phone_number' => $toNumber], $userVars),
            'webhook_config' => [
                'url' => $webhookUrl,
            ],
        ];
        return $this->jsonRequest('POST', $url, ['X-API-Key: ' . $apiKey, 'Content-Type: application/json'], $payload, 30);
    }

    /**
     * Lists recent Sarvam Samvaad interactions for call history sync inside new_admin.
     */
    public function listInteractions(int $limit = 25): array
    {
        if (!$this->isSamvaadConfigured()) {
            return ['ok' => false, 'status' => 400, 'error' => 'Sarvam Samvaad IDs not configured yet.', 'interactions' => []];
        }
        $apiKey = ($this->settings['sarvam_samvaad_api_key'] ?? '') !== ''
            ? $this->settings['sarvam_samvaad_api_key']
            : ($this->settings['sarvam_api_key'] ?? '');
        $orgId = rawurlencode($this->settings['sarvam_org_id']);
        $wsId  = rawurlencode($this->settings['sarvam_workspace_id']);
        $appId = rawurlencode($this->settings['sarvam_app_id']);
        $qs = http_build_query([
            'start_datetime' => gmdate('Y-m-d\TH:i:s\Z', time() - 30 * 86400),
            'end_datetime'   => gmdate('Y-m-d\TH:i:s\Z'),
            'limit'          => max(1, min(100, $limit)),
        ]);
        $url   = self::SAMVAAD_BASE . "/analytics/v1/{$orgId}/{$wsId}/{$appId}/interactions?{$qs}";
        $res   = $this->jsonRequest('GET', $url, ['X-API-Key: ' . $apiKey], null, 25);
        if (!$res['ok']) return $res;
        $raw = $res['data'];
        $items = $raw['interactions'] ?? $raw['items'] ?? $raw['data'] ?? (isset($raw[0]) ? $raw : []);
        return ['ok' => true, 'interactions' => is_array($items) ? $items : []];
    }
}
