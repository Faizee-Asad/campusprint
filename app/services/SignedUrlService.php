<?php
/**
 * Signed, Expiring File Access URL Service (Milestone 9 — Privacy).
 *
 * Encodes (file_id, user_id, exp, inline) as URL-safe base64 JSON signed with
 * HMAC-SHA256 using `app.app_key`. Verified in constant time before serving.
 */

declare(strict_types=1);

class SignedUrlService
{
    public const DEFAULT_TTL_SECONDS = 900; // 15 minutes

    /**
     * Generate a signed expiring token for a specific order_file and viewer user_id.
     */
    public static function createToken(int $fileId, int $userId, bool $inline = false, int $ttlSeconds = self::DEFAULT_TTL_SECONDS): string
    {
        $payload = [
            'fid'    => $fileId,
            'uid'    => $userId,
            'exp'    => time() + max(30, $ttlSeconds),
            'inline' => $inline ? 1 : 0,
        ];

        $b64 = self::base64UrlEncode((string) json_encode($payload));
        $sig = self::base64UrlEncode(hash_hmac('sha256', $b64, (string) config('app.app_key', ''), true));

        return $b64 . '.' . $sig;
    }

    /**
     * Convenience helper returning full app URL `/file/{token}`.
     */
    public static function urlFor(int $fileId, int $userId, bool $inline = false, int $ttlSeconds = self::DEFAULT_TTL_SECONDS): string
    {
        return url('/file/' . self::createToken($fileId, $userId, $inline, $ttlSeconds));
    }

    /**
     * Verify signature, format, and expiry. Returns decoded payload or null + error reason.
     *
     * @return array{ok:bool, payload?:array, error?:string, status?:int}
     */
    public static function verifyToken(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return ['ok' => false, 'status' => 403, 'error' => 'Invalid file access link.'];
        }

        [$b64, $sigB64] = $parts;
        $expectedSig = self::base64UrlEncode(hash_hmac('sha256', $b64, (string) config('app.app_key', ''), true));

        if (!hash_equals($expectedSig, $sigB64)) {
            return ['ok' => false, 'status' => 403, 'error' => 'File link signature verification failed.'];
        }

        $json = self::base64UrlDecode($b64);
        $payload = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($payload) || empty($payload['fid']) || empty($payload['uid']) || empty($payload['exp'])) {
            return ['ok' => false, 'status' => 403, 'error' => 'Malformed file token.'];
        }

        if (time() > (int) $payload['exp']) {
            return ['ok' => false, 'status' => 410, 'error' => 'This file link has expired. Refresh the page for a fresh link.'];
        }

        return ['ok' => true, 'payload' => $payload];
    }

    private static function base64UrlEncode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $encoded): string|false
    {
        $padded = strtr($encoded, '-_', '+/');
        $rem = strlen($padded) % 4;
        if ($rem > 0) {
            $padded .= str_repeat('=', 4 - $rem);
        }
        return base64_decode($padded, true);
    }
}
