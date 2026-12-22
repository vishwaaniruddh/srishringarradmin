<?php
namespace Services;

use Core\Database;

/**
 * Reusable ElevenLabs Conversational AI (ElevenAgents) REST Client for new_admin.
 * Reads credentials securely from `site_settings` (never exposed to frontend JS).
 * Uses `unset($ch)` instead of deprecated `curl_close()` for PHP 8.5 compatibility.
 */
class ElevenLabsService
{
    private const BASE_URL = 'https://api.elevenlabs.io';
    private $db;
    private array $settings = [];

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
        $keys = [
            'elevenlabs_agent_id',
            'elevenlabs_api_key',
            'elevenlabs_webhook_secret',
            'elevenlabs_phone_number_id',
            'voice_tool_token',
        ];
        $this->settings = array_fill_keys($keys, '');
        if (!$this->db) return $this->settings;

        $in = "'" . implode("','", $keys) . "'";
        if ($r = @mysqli_query($this->db, "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ($in)")) {
            while ($row = mysqli_fetch_assoc($r)) {
                $k = (string)$row['setting_key'];
                if (array_key_exists($k, $this->settings)) {
                    $this->settings[$k] = trim((string)$row['setting_value']);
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

    public function ensureToolToken(): string
    {
        if (($this->settings['voice_tool_token'] ?? '') === '') {
            $token = bin2hex(random_bytes(16));
            $this->saveSetting('voice_tool_token', $token);
            return $token;
        }
        return $this->settings['voice_tool_token'];
    }

    public function isConfigured(): bool
    {
        return ($this->settings['elevenlabs_api_key'] ?? '') !== ''
            && ($this->settings['elevenlabs_agent_id'] ?? '') !== '';
    }

    public function getAgentId(): string
    {
        return (string)($this->settings['elevenlabs_agent_id'] ?? '');
    }

    private function request(string $method, string $path, ?array $jsonBody = null, bool $rawBinary = false, int $timeout = 25): array
    {
        $apiKey = $this->settings['elevenlabs_api_key'] ?? '';
        if ($apiKey === '') {
            return ['ok' => false, 'status' => 400, 'error' => 'ElevenLabs API Key is not configured yet.'];
        }

        $headers = ['xi-api-key: ' . $apiKey];
        if ($jsonBody !== null) {
            $headers[] = 'Content-Type: application/json';
        }

        $ch = curl_init(self::BASE_URL . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        if ($jsonBody !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($jsonBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        unset($ch);

        if ($resp === false || $err !== '') {
            return ['ok' => false, 'status' => 502, 'error' => 'Network error: ' . ($err ?: 'Empty response')];
        }

        if ($rawBinary) {
            if ($code >= 200 && $code < 300) {
                return ['ok' => true, 'status' => $code, 'binary' => $resp];
            }
            return ['ok' => false, 'status' => $code, 'error' => "ElevenLabs HTTP {$code}: " . substr((string)$resp, 0, 200)];
        }

        $decoded = json_decode((string)$resp, true);
        if ($code >= 200 && $code < 300) {
            return ['ok' => true, 'status' => $code, 'data' => is_array($decoded) ? $decoded : []];
        }

        $detail = is_array($decoded)
            ? (string)($decoded['detail']['message'] ?? $decoded['detail'] ?? $decoded['error'] ?? substr((string)$resp, 0, 220))
            : substr((string)$resp, 0, 220);
        if (is_array($detail)) $detail = json_encode($detail);
        return ['ok' => false, 'status' => $code, 'error' => "ElevenLabs HTTP {$code}: {$detail}", 'data' => is_array($decoded) ? $decoded : []];
    }

    public function getAgent(?string $agentId = null): array
    {
        $id = $agentId ?: $this->getAgentId();
        if ($id === '') return ['ok' => false, 'status' => 400, 'error' => 'Agent ID not configured.'];
        return $this->request('GET', '/v1/convai/agents/' . rawurlencode($id));
    }

    public function updateAgent(array $patch, ?string $agentId = null): array
    {
        $id = $agentId ?: $this->getAgentId();
        if ($id === '') return ['ok' => false, 'status' => 400, 'error' => 'Agent ID not configured.'];
        return $this->request('PATCH', '/v1/convai/agents/' . rawurlencode($id), $patch);
    }

    public function getSignedUrl(?string $agentId = null): array
    {
        $id = $agentId ?: $this->getAgentId();
        if ($id === '') return ['ok' => false, 'status' => 400, 'error' => 'Agent ID not configured.'];
        return $this->request('GET', '/v1/convai/conversation/get-signed-url?agent_id=' . rawurlencode($id));
    }

    public function listConversations(?string $agentId = null, int $pageSize = 25): array
    {
        $id = $agentId ?: $this->getAgentId();
        $qs = ['page_size' => max(1, min(100, $pageSize))];
        if ($id !== '') $qs['agent_id'] = $id;
        return $this->request('GET', '/v1/convai/conversations?' . http_build_query($qs));
    }

    public function getConversation(string $convId): array
    {
        return $this->request('GET', '/v1/convai/conversations/' . rawurlencode($convId));
    }

    public function downloadAudio(string $convId): array
    {
        return $this->request('GET', '/v1/convai/conversations/' . rawurlencode($convId) . '/audio', null, true, 40);
    }

    public function listPhoneNumbers(): array
    {
        return $this->request('GET', '/v1/convai/phone-numbers');
    }

    public function listAgents(): array
    {
        return $this->request('GET', '/v1/convai/agents');
    }

    public function startOutboundCall(string $phoneNumberId, string $toNumber, array $dynVars = [], string $provider = 'sip'): array
    {
        $agentId = $this->getAgentId();
        if ($agentId === '' || $phoneNumberId === '' || $toNumber === '') {
            return ['ok' => false, 'status' => 400, 'error' => 'Agent ID, Phone Number ID, and destination number are required.'];
        }
        $payload = [
            'agent_id'              => $agentId,
            'agent_phone_number_id' => $phoneNumberId,
            'to_number'             => $toNumber,
            'conversation_initiation_client_data' => [
                'dynamic_variables' => $dynVars,
            ],
        ];
        $path = $provider === 'twilio' ? '/v1/convai/twilio/outbound-call' : '/v1/convai/sip-trunk/outbound-call';
        return $this->request('POST', $path, $payload, false, 30);
    }
}
