<?php
/**
 * Mock OTP Provider for local development and pilot testing.
 *
 * Writes generated OTP codes to `storage/logs/otp-dev.log` (never public)
 * and never sends real SMS charges. Disabled automatically if another
 * provider is configured in `settings.otp_provider`.
 */

declare(strict_types=1);

class MockOtpProvider implements OtpProviderInterface
{
    public function name(): string
    {
        return 'mock';
    }

    public function send(string $phone, string $code, int $expiryMinutes): array
    {
        $logDir = (string) config('paths.logs', dirname(__DIR__, 2) . '/storage/logs');
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0700, true);
        }

        $line = sprintf(
            "[%s] [MOCK OTP] phone=%s code=%s expires_in=%dm\n",
            date('Y-m-d H:i:s'),
            $phone,
            $code,
            $expiryMinutes
        );
        @file_put_contents($logDir . '/otp-dev.log', $line, FILE_APPEND | LOCK_EX);

        return [
            'ok'       => true,
            'provider' => $this->name(),
        ];
    }
}
