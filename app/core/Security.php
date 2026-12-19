<?php
/**
 * Security utilities: signed tokens, rate limiting (DB-backed), audit logging,
 * phone normalization, and password hashing helpers.
 */

declare(strict_types=1);

class Security
{
    /**
     * Generate a URL-safe cryptographically random token.
     */
    public static function randomToken(int $bytes = 32): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    /**
     * Hash a password using PHP's strongest available default (bcrypt/argon2id).
     */
    public static function hashPassword(string $password): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($password, $algo);
    }

    /**
     * Verify a password against its stored hash.
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Normalize an Indian mobile number to 10 digits (returns null if invalid).
     */
    public static function normalizePhone(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        }
        return preg_match('/^[6-9]\d{9}$/', $digits) ? $digits : null;
    }

    /**
     * Mask a phone number for privacy display (e.g. "98XXXXXX12").
     */
    public static function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) < 6) {
            return '******';
        }
        return substr($digits, 0, 2) . str_repeat('X', strlen($digits) - 4) . substr($digits, -2);
    }

    /**
     * Create an HMAC-SHA256 signature using the app secret key.
     */
    public static function sign(string $payload): string
    {
        $key = (string) config('app.app_key', '');
        return hash_hmac('sha256', $payload, $key);
    }

    /**
     * Verify an HMAC-SHA256 signature in constant time.
     */
    public static function verifySignature(string $payload, string $signature): bool
    {
        return hash_equals(self::sign($payload), $signature);
    }

    /**
     * Encrypt a short sensitive string (e.g. customer delivery OTP for display in own app).
     */
    public static function encrypt(string $plaintext): string
    {
        $key = hash('sha256', (string) config('app.app_key', ''), true);
        $iv  = random_bytes(16);
        $ct  = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        if ($ct === false) {
            return '';
        }
        $mac = hash_hmac('sha256', $iv . $ct, $key, true);
        return base64_encode($iv . $mac . $ct);
    }

    /**
     * Decrypt a value produced by Security::encrypt(). Returns null if tampered.
     */
    public static function decrypt(?string $encoded): ?string
    {
        if ($encoded === null || $encoded === '') {
            return null;
        }
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) <= 48) {
            return null;
        }
        $key = hash('sha256', (string) config('app.app_key', ''), true);
        $iv  = substr($raw, 0, 16);
        $mac = substr($raw, 16, 32);
        $ct  = substr($raw, 48);

        if (!hash_equals(hash_hmac('sha256', $iv . $ct, $key, true), $mac)) {
            return null;
        }
        $pt = openssl_decrypt($ct, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return $pt === false ? null : $pt;
    }

    /**
     * Fixed-window DB-backed rate limiter.
     * Returns true if request is allowed, false if limit exceeded.
     */
    public static function checkRateLimit(string $bucketKey, int $maxHits, int $windowSeconds): bool
    {
        $now       = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + $windowSeconds);

        try {
            $existing = Database::fetchOne(
                'SELECT id, hits, expires_at FROM rate_limits WHERE bucket_key = :key LIMIT 1',
                [':key' => $bucketKey]
            );

            if ($existing === null || $existing['expires_at'] <= $now) {
                Database::query(
                    'INSERT INTO rate_limits (bucket_key, hits, window_start, expires_at)
                     VALUES (:key, 1, :now, :expires)
                     ON DUPLICATE KEY UPDATE hits = 1, window_start = :now2, expires_at = :expires2',
                    [
                        ':key'      => $bucketKey,
                        ':now'      => $now,
                        ':expires'  => $expiresAt,
                        ':now2'     => $now,
                        ':expires2' => $expiresAt,
                    ]
                );
                return true;
            }

            if ((int) $existing['hits'] >= $maxHits) {
                return false;
            }

            Database::query(
                'UPDATE rate_limits SET hits = hits + 1 WHERE id = :id',
                [':id' => (int) $existing['id']]
            );
            return true;
        } catch (Throwable $e) {
            // Log error so rate limiter misconfiguration is visible, fail open in dev only
            error_log('[RateLimit] ' . $e->getMessage());
            return config('app.env') !== 'production';
        }
    }

    /**
     * Write an entry to the audit_logs table (fails silently to error log so UX isn't broken).
     */
    public static function audit(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        array $meta = [],
        ?int $actorUserId = null,
        ?string $actorRole = null
    ): void {
        try {
            Database::insert('audit_logs', [
                'actor_user_id' => $actorUserId ?? Session::get('user_id'),
                'actor_role'    => $actorRole ?? Session::get('user_role'),
                'action'        => $action,
                'entity_type'   => $entityType,
                'entity_id'     => $entityId,
                'meta_json'     => empty($meta) ? null : json_encode($meta, JSON_UNESCAPED_UNICODE),
                'ip_address'    => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent'    => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $e) {
            error_log('[AuditLog] ' . $e->getMessage());
        }
    }
}
