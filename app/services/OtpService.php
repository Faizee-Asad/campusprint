<?php
/**
 * OTP Generation, Rate Limiting, Delivery, and Verification Service.
 *
 * Security rules (PRD Section 7.1 A):
 *  - 6-digit cryptographically random code stored ONLY as a password hash
 *  - Default 5-minute expiry (`settings.otp_expiry_minutes`)
 *  - Max 5 OTP requests / hour / phone number (`settings.otp_max_per_hour`)
 *  - Max 15 OTP requests / hour / IP address (anti-abuse)
 *  - Max 5 wrong verification attempts per OTP record
 *  - Prior unused OTPs invalidated when a fresh OTP is issued
 */

declare(strict_types=1);

class OtpService
{
    private const MAX_ATTEMPTS = 5;

    /**
     * Resolve active OTP provider from global settings (defaults to mock).
     */
    public static function resolveProvider(): OtpProviderInterface
    {
        $configured = strtolower((string) setting('otp_provider', 'mock'));

        // Future providers (MSG91 / Twilio / Meta WhatsApp Cloud API) plug in here.
        return match ($configured) {
            'mock'  => new MockOtpProvider(),
            default => new MockOtpProvider(),
        };
    }

    /**
     * Issue and send an OTP to a normalized 10-digit Indian phone number.
     *
     * @return array{ok:bool, message:string, expires_in?:int, dev_otp?:string, provider?:string, status?:int}
     */
    public static function send(string $phone, string $ip): array
    {
        $maxPerHour    = max(1, (int) setting('otp_max_per_hour', 5));
        $expiryMinutes = max(1, (int) setting('otp_expiry_minutes', 5));

        // 1. Per-phone hourly limit via otp_codes history
        $recentPhoneCount = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM otp_codes
             WHERE phone = :phone AND created_at >= (NOW() - INTERVAL 1 HOUR)',
            [':phone' => $phone]
        );
        if ((int) ($recentPhoneCount['cnt'] ?? 0) >= $maxPerHour) {
            Security::audit('otp_rate_limited', 'otp', null, ['phone' => Security::maskPhone($phone), 'scope' => 'phone']);
            return [
                'ok'      => false,
                'status'  => 429,
                'message' => "Too many OTP requests for this number. Please try again in an hour (limit: {$maxPerHour}/hr).",
            ];
        }

        // 2. Per-IP hourly rate limit via rate_limits table
        if (!Security::checkRateLimit('otp_ip:' . $ip, 15, 3600)) {
            Security::audit('otp_rate_limited', 'otp', null, ['scope' => 'ip']);
            return [
                'ok'      => false,
                'status'  => 429,
                'message' => 'Too many OTP requests from this network. Please wait before trying again.',
            ];
        }

        // 3. Generate CSPRNG 6-digit OTP & hash it
        $code     = (string) random_int(100000, 999999);
        $codeHash = password_hash($code, PASSWORD_BCRYPT);
        $expiresAt = date('Y-m-d H:i:s', time() + ($expiryMinutes * 60));

        // 4. Mark any older unused OTPs for this phone as used so only the newest works
        Database::query(
            'UPDATE otp_codes SET used_at = NOW() WHERE phone = :phone AND used_at IS NULL',
            [':phone' => $phone]
        );

        $otpId = Database::insert('otp_codes', [
            'phone'      => $phone,
            'code_hash'  => $codeHash,
            'expires_at' => $expiresAt,
            'attempts'   => 0,
            'ip'         => $ip,
        ]);

        // 5. Deliver via configured provider
        $provider = self::resolveProvider();
        $delivery = $provider->send($phone, $code, $expiryMinutes);

        if (!$delivery['ok']) {
            return [
                'ok'      => false,
                'status'  => 502,
                'message' => 'Could not deliver OTP right now. Please try again shortly.',
            ];
        }

        Security::audit('otp_sent', 'otp', $otpId, [
            'phone'    => Security::maskPhone($phone),
            'provider' => $provider->name(),
        ]);

        $response = [
            'ok'         => true,
            'status'     => 200,
            'message'    => 'OTP sent to +91 ' . Security::maskPhone($phone) . ". Valid for {$expiryMinutes} minutes.",
            'expires_in' => $expiryMinutes * 60,
            'provider'   => $provider->name(),
        ];

        // Expose OTP only when running the mock provider outside production
        if ($provider->name() === 'mock' && config('app.env') !== 'production') {
            $response['dev_otp'] = $code;
        }

        return $response;
    }

    /**
     * Verify a submitted 6-digit OTP code.
     *
     * @return array{ok:bool, message:string, status?:int}
     */
    public static function verify(string $phone, string $code): array
    {
        $record = Database::fetchOne(
            'SELECT id, code_hash, expires_at, attempts
             FROM otp_codes
             WHERE phone = :phone AND used_at IS NULL
             ORDER BY id DESC
             LIMIT 1',
            [':phone' => $phone]
        );

        if ($record === null) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'No active OTP found for this number. Please request a new OTP.',
            ];
        }

        $otpId = (int) $record['id'];

        if ($record['expires_at'] < date('Y-m-d H:i:s')) {
            Database::query('UPDATE otp_codes SET used_at = NOW() WHERE id = :id', [':id' => $otpId]);
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'OTP has expired. Please request a new one.',
            ];
        }

        $attempts = (int) $record['attempts'];
        if ($attempts >= self::MAX_ATTEMPTS) {
            Database::query('UPDATE otp_codes SET used_at = NOW() WHERE id = :id', [':id' => $otpId]);
            return [
                'ok'      => false,
                'status'  => 429,
                'message' => 'Too many wrong attempts. Please request a new OTP.',
            ];
        }

        if (!password_verify($code, (string) $record['code_hash'])) {
            $newAttempts = $attempts + 1;
            Database::query(
                'UPDATE otp_codes SET attempts = :attempts WHERE id = :id',
                [':attempts' => $newAttempts, ':id' => $otpId]
            );
            $left = max(0, self::MAX_ATTEMPTS - $newAttempts);
            Security::audit('otp_verify_failed', 'otp', $otpId, [
                'phone'    => Security::maskPhone($phone),
                'attempts' => $newAttempts,
            ]);

            return [
                'ok'      => false,
                'status'  => 422,
                'message' => $left > 0
                    ? "Incorrect OTP. {$left} attempt(s) remaining."
                    : 'Too many wrong attempts. Please request a new OTP.',
            ];
        }

        // Valid! Mark OTP used so it cannot be replayed.
        Database::query('UPDATE otp_codes SET used_at = NOW() WHERE id = :id', [':id' => $otpId]);

        return [
            'ok'      => true,
            'status'  => 200,
            'message' => 'OTP verified.',
        ];
    }
}
