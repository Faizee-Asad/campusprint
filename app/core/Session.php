<?php
/**
 * Secure session wrapper.
 *
 * Configures HttpOnly, SameSite, strict mode, cookie-only sessions,
 * flash messages, and old form input storage.
 */

declare(strict_types=1);

class Session
{
    private const FLASH_KEY = '_flash';
    private const OLD_KEY   = '_old';

    /**
     * Start the session securely if not already started.
     */
    public static function start(array $options = []): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $name     = (string) ($options['name'] ?? 'cp_session');
        $lifetime = (int) ($options['lifetime'] ?? 604800);
        $samesite = (string) ($options['samesite'] ?? 'Lax');
        $secure   = $options['secure'] ?? null;

        if ($secure === null) {
            $secure = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
                || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        // Prefer explicit save_path, or fall back to storage/sessions if PHP's default is unwritable
        // (On Windows, is_writable() can return true even when ACLs block opening session files.)
        $fallbackPath = dirname(__DIR__, 2) . '/storage/sessions';
        $savePath = (string) ($options['save_path'] ?? '');

        if ($savePath === '') {
            $defaultSavePath = session_save_path();
            if ($defaultSavePath === '' || !is_dir($defaultSavePath)) {
                $savePath = $fallbackPath;
            } else {
                $probe = rtrim($defaultSavePath, "\\/") . DIRECTORY_SEPARATOR . '.cp_probe_' . getmypid();
                $fp = @fopen($probe, 'cb');
                if ($fp === false) {
                    $savePath = $fallbackPath;
                } else {
                    fclose($fp);
                    @unlink($probe);
                }
            }
        }

        if ($savePath !== '') {
            if (!is_dir($savePath)) {
                @mkdir($savePath, 0700, true);
            }
            if (is_dir($savePath)) {
                session_save_path($savePath);
            }
        }

        session_name($name);
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path'     => '/',
            'domain'   => '',
            'secure'   => (bool) $secure,
            'httponly' => true,
            'samesite' => $samesite,
        ]);

        session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, $_SESSION);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Regenerate session ID (always call after login / role escalation).
     */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * Completely destroy session and cookie (logout).
     */
    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
        session_destroy();
    }

    /**
     * Set a one-time flash message (e.g. 'success', 'error', 'info', 'warning').
     */
    public static function flash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY][$type][] = $message;
    }

    /**
     * Retrieve and clear all queued flash messages.
     */
    public static function pullFlashes(): array
    {
        $flashes = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);
        return $flashes;
    }

    /**
     * Save submitted form data to re-populate fields after validation redirect.
     */
    public static function flashOld(array $input): void
    {
        // Never persist passwords or CSRF tokens in session flash
        unset($input['password'], $input['password_confirmation'], $input['_csrf'], $input['otp']);
        $_SESSION[self::OLD_KEY] = $input;
    }

    public static function old(string $key, mixed $default = ''): mixed
    {
        return $_SESSION[self::OLD_KEY][$key] ?? $default;
    }

    public static function clearOld(): void
    {
        unset($_SESSION[self::OLD_KEY]);
    }
}
