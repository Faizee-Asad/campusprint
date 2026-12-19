<?php
/**
 * Base Controller providing common view, JSON, redirect, and CSRF helpers.
 */

declare(strict_types=1);

abstract class Controller
{
    /**
     * Render a view wrapped in the default layout.
     */
    protected function render(string $view, array $data = [], ?string $layout = 'layouts/main', int $status = 200): void
    {
        Response::view($view, $data, $layout, $status);
        Session::clearOld();
    }

    /**
     * Return a JSON response and exit.
     */
    protected function json(array $payload, int $status = 200): never
    {
        Response::json($payload, $status);
    }

    /**
     * Redirect to an internal path or external URL.
     */
    protected function redirect(string $to, int $status = 302): never
    {
        Response::redirect($to, $status);
    }

    /**
     * Enforce CSRF verification inside a controller action if not using middleware.
     */
    protected function verifyCsrfOrAbort(Request $request): void
    {
        if (!Csrf::verifyRequest($request)) {
            (new ErrorController())->show(
                $request,
                419,
                'Session Expired',
                'Security token mismatch. Please refresh the page and try again.'
            );
            exit;
        }
    }
}
