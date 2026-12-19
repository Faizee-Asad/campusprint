<?php
/**
 * Authentication & role-based access middleware (stub wired for Milestone 2).
 *
 * Usage in routes.php:
 *   ['AuthMiddleware']                      // Any logged-in user
 *   ['AuthMiddleware:customer']             // Customers only
 *   ['AuthMiddleware:owner,super_admin']    // Shop owner or Super Admin
 */

declare(strict_types=1);

class AuthMiddleware
{
    /** @var array<int, string> */
    private array $allowedRoles;

    /**
     * @param array<int, string> $allowedRoles
     */
    public function __construct(array $allowedRoles = [])
    {
        $this->allowedRoles = $allowedRoles;
    }

    public function handle(Request $request): bool
    {
        $user = Auth::user();

        if ($user === null) {
            if ($request->wantsJson()) {
                Response::json(['ok' => false, 'error' => 'Authentication required.'], 401);
            }
            Session::flash('warning', 'Please log in to continue.');
            Response::redirect('/login');
            return false;
        }

        $role = (string) $user['role'];
        if (!empty($this->allowedRoles) && !in_array($role, $this->allowedRoles, true)) {
            (new ErrorController())->show(
                $request,
                403,
                'Access Denied',
                'You do not have permission to view this page.'
            );
            return false;
        }

        return true;
    }
}
