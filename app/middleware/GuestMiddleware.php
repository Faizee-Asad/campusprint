<?php
/**
 * Guest-only middleware — redirects already signed-in users away from /login.
 */

declare(strict_types=1);

class GuestMiddleware
{
    public function handle(Request $request): bool
    {
        $user = Auth::user();
        if ($user !== null) {
            Response::redirect(Auth::homeRouteForRole((string) $user['role']));
            return false;
        }
        return true;
    }
}
