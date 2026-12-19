<?php
/**
 * CSRF protection middleware.
 *
 * Verifies the CSRF token on state-changing HTTP methods (POST/PUT/PATCH/DELETE).
 * Returns 419 JSON for API requests or a friendly HTML error page for browser forms.
 */

declare(strict_types=1);

class CsrfMiddleware
{
    public function handle(Request $request): bool
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return true;
        }

        if (!Csrf::verifyRequest($request)) {
            (new ErrorController())->show(
                $request,
                419,
                'Session Expired',
                'Your security token is missing or expired. Please refresh the page and try again.'
            );
            return false;
        }

        return true;
    }
}
