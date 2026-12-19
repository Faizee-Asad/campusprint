<?php
/**
 * CSRF protection helper.
 *
 * Generates a per-session 256-bit cryptographically random token and validates
 * it via constant-time hash_equals() against POST field or X-CSRF-Token header.
 */

declare(strict_types=1);

class Csrf
{
    private const SESSION_KEY = '_csrf_token';
    public const FIELD_NAME   = '_csrf';
    public const HEADER_NAME  = 'X-CSRF-Token';

    /**
     * Return the current session's CSRF token, creating one if missing.
     */
    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }
        return $token;
    }

    /**
     * Rotate CSRF token (call on privilege changes like login).
     */
    public static function rotate(): string
    {
        $token = bin2hex(random_bytes(32));
        Session::set(self::SESSION_KEY, $token);
        return $token;
    }

    /**
     * Render a hidden HTML input carrying the CSRF token.
     */
    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD_NAME . '" value="' . e(self::token()) . '">';
    }

    /**
     * Render a <meta> tag for JavaScript fetch() requests.
     */
    public static function meta(): string
    {
        return '<meta name="csrf-token" content="' . e(self::token()) . '">';
    }

    /**
     * Verify a provided token against the session token.
     */
    public static function verify(?string $submittedToken): bool
    {
        $sessionToken = Session::get(self::SESSION_KEY);
        if (!is_string($sessionToken) || !is_string($submittedToken) || $submittedToken === '') {
            return false;
        }
        return hash_equals($sessionToken, $submittedToken);
    }

    /**
     * Extract CSRF token from the incoming request (header or body) and verify.
     */
    public static function verifyRequest(Request $request): bool
    {
        $token = $request->header(self::HEADER_NAME);
        if ($token === null || $token === '') {
            $bodyToken = $request->input(self::FIELD_NAME);
            $token = is_string($bodyToken) ? $bodyToken : null;
        }
        return self::verify($token);
    }
}
