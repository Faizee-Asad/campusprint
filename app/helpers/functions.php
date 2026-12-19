<?php
/**
 * Global helper functions loaded once during bootstrap.
 */

declare(strict_types=1);

/**
 * Retrieve a value from app config using dot notation (e.g. config('db.host')).
 */
function config(string $key, mixed $default = null): mixed
{
    $config = $GLOBALS['__APP_CONFIG__'] ?? [];
    $segments = explode('.', $key);
    $current = $config;

    foreach ($segments as $segment) {
        if (!is_array($current) || !array_key_exists($segment, $current)) {
            return $default;
        }
        $current = $current[$segment];
    }

    return $current;
}

/**
 * Escape HTML output safely to prevent XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an internal application URL respecting base path detection.
 */
function url(string $path = ''): string
{
    $request = $GLOBALS['__APP_REQUEST__'] ?? null;
    $basePath = $request instanceof Request ? $request->basePath() : (string) config('app.base_path', '');
    $basePath = rtrim($basePath, '/');

    if ($path === '' || $path === '/') {
        return $basePath === '' ? '/' : $basePath . '/';
    }

    return $basePath . '/' . ltrim($path, '/');
}

/**
 * Build a URL to a static file inside /public/assets/.
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Render a CSRF hidden input field.
 */
function csrf_field(): string
{
    return Csrf::field();
}

/**
 * Return the current CSRF token string.
 */
function csrf_token(): string
{
    return Csrf::token();
}

/**
 * Format integer paise as Indian Rupees (e.g. 1550 -> "₹15.50", 1500 -> "₹15").
 */
function money(int $paise, bool $showDecimalsWhenWhole = false): string
{
    $rupees = $paise / 100;
    $isWhole = ($paise % 100) === 0;
    $formatted = ($isWhole && !$showDecimalsWhenWhole)
        ? number_format($rupees, 0)
        : number_format($rupees, 2);

    return '₹' . $formatted;
}

/**
 * Repopulate a form field from flashed old input.
 */
function old(string $key, mixed $default = ''): mixed
{
    return Session::old($key, $default);
}

/**
 * Read a runtime setting from the `settings` table (cached per request).
 */
function setting(string $key, mixed $default = null): mixed
{
    static $cache = null;

    if ($cache === null) {
        $cache = [];
        try {
            $rows = Database::fetchAll('SELECT `key`, `value`, value_type FROM settings');
            foreach ($rows as $row) {
                $cache[$row['key']] = match ($row['value_type']) {
                    'int'  => (int) $row['value'],
                    'bool' => $row['value'] === '1' || strtolower((string) $row['value']) === 'true',
                    'json' => json_decode((string) $row['value'], true),
                    default => $row['value'],
                };
            }
        } catch (Throwable) {
            // Table may not be imported yet on initial setup
            $cache = [];
        }
    }

    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

/**
 * Convenience getter for the active Request instance.
 */
function request(): Request
{
    return $GLOBALS['__APP_REQUEST__'];
}

/**
 * Return the currently authenticated user array or null.
 */
function auth_user(): ?array
{
    return Auth::user();
}

/**
 * Return true if a user is currently signed in.
 */
function auth_check(): bool
{
    return Auth::check();
}
