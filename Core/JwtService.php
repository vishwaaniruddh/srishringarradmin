<?php
namespace Core;

/**
 * JwtService
 * Lightweight, standards-compliant HS256 JWT encoder/decoder.
 * Shared between new_admin and API endpoints for stateless + single-device auth verification.
 */
class JwtService {
    private const DEFAULT_SECRET = 'SS_Admin_JWT_2026_9f8e7d6c5b4a3210_SriShringarr';
    private const DEFAULT_TTL = 86400; // 24 hours

    public static function getSecret(): string {
        $envSecret = getenv('JWT_SECRET');
        if ($envSecret && is_string($envSecret)) {
            return $envSecret;
        }
        $envFile = __DIR__ . '/../Config/env.php';
        if (file_exists($envFile)) {
            require_once $envFile;
            if (function_exists('get_config_secret')) {
                $secret = get_config_secret('JWT_SECRET');
                if (!empty($secret)) {
                    return (string)$secret;
                }
            }
        }
        return self::DEFAULT_SECRET;
    }

    public static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string|false {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'), true);
    }

    public static function encode(array $payload, int $ttlSeconds = self::DEFAULT_TTL): string {
        $now = time();
        $payload['iat'] = $payload['iat'] ?? $now;
        $payload['exp'] = $payload['exp'] ?? ($now + $ttlSeconds);

        $header = ['typ' => 'JWT', 'alg' => 'HS256'];

        $segments = [
            self::base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES)),
            self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES)),
        ];

        $signingInput = implode('.', $segments);
        $signature = hash_hmac('sha256', $signingInput, self::getSecret(), true);
        $segments[] = self::base64UrlEncode($signature);

        return implode('.', $segments);
    }

    public static function decode(string $token): ?array {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $headerJson = self::base64UrlDecode($headerB64);
        $payloadJson = self::base64UrlDecode($payloadB64);
        $sig = self::base64UrlDecode($sigB64);

        if ($headerJson === false || $payloadJson === false || $sig === false) {
            return null;
        }

        $header = json_decode($headerJson, true);
        $payload = json_decode($payloadJson, true);

        if (!is_array($header) || !is_array($payload) || ($header['alg'] ?? '') !== 'HS256') {
            return null;
        }

        $expectedSig = hash_hmac('sha256', "$headerB64.$payloadB64", self::getSecret(), true);
        if (!hash_equals($expectedSig, $sig)) {
            return null;
        }

        $now = time();
        if (isset($payload['exp']) && $now >= (int)$payload['exp']) {
            return null;
        }
        if (isset($payload['nbf']) && $now < (int)$payload['nbf']) {
            return null;
        }

        return $payload;
    }
}
