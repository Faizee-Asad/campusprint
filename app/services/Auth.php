<?php
/**
 * Authentication state manager.
 *
 * Handles session login/logout with ID regeneration and CSRF token rotation,
 * lazy loading of the current user, and role-based home redirects.
 */

declare(strict_types=1);

class Auth
{
    private static bool $loaded = false;
    private static ?array $cachedUser = null;

    /**
     * Establish an authenticated session for the given user row.
     */
    public static function loginUser(array $user): void
    {
        Session::regenerate();
        Csrf::rotate();

        $userId = (int) $user['id'];
        $role   = (string) $user['role'];

        Session::set('user_id', $userId);
        Session::set('user_role', $role);
        Session::set('logged_in_at', time());

        self::$cachedUser = $user;
        self::$loaded     = true;

        User::markLogin($userId);
        Security::audit('login_success', 'user', $userId, ['role' => $role], $userId, $role);
    }

    /**
     * Destroy the authenticated session cleanly.
     */
    public static function logout(): void
    {
        $userId = self::id();
        $role   = self::role();

        if ($userId !== null) {
            Security::audit('logout', 'user', $userId, [], $userId, $role);
        }

        self::$cachedUser = null;
        self::$loaded     = false;

        Session::destroy();
    }

    /**
     * Return true if a valid, active user is signed in.
     */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * Return the currently authenticated user array (or null).
     * Automatically clears the session if the user was deleted or banned.
     */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$cachedUser;
        }

        self::$loaded = true;
        $userId = Session::get('user_id');
        if (!$userId) {
            return null;
        }

        try {
            $user = User::findById((int) $userId);
        } catch (Throwable) {
            return null;
        }

        if ($user === null || ($user['status'] ?? '') !== 'active') {
            self::logout();
            return null;
        }

        // Keep session role synced with DB in case admin changed it
        Session::set('user_role', (string) $user['role']);
        self::$cachedUser = $user;
        return $user;
    }

    public static function id(): ?int
    {
        $id = Session::get('user_id');
        return $id ? (int) $id : null;
    }

    public static function role(): ?string
    {
        $role = Session::get('user_role');
        return is_string($role) && $role !== '' ? $role : null;
    }

    public static function hasRole(string ...$roles): bool
    {
        $user = self::user();
        return $user !== null && in_array((string) $user['role'], $roles, true);
    }

    /**
     * Default destination after sign-in based on user role.
     */
    public static function homeRouteForRole(string $role): string
    {
        return match ($role) {
            'super_admin' => '/admin',
            'owner', 'delivery' => '/shop',
            default => '/profile',
        };
    }
}
