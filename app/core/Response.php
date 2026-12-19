<?php
/**
 * HTTP Response helper.
 *
 * Handles JSON API responses, HTML view rendering with layout wrapping,
 * redirects, and standardized HTTP status responses.
 */

declare(strict_types=1);

class Response
{
    /**
     * Send a JSON response and halt execution.
     */
    public static function json(array $payload, int $status = 200, array $headers = []): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=UTF-8');
            header('X-Content-Type-Options: nosniff');
            foreach ($headers as $name => $value) {
                header("{$name}: {$value}");
            }
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Render a PHP view template wrapped inside a layout (or standalone if $layout is null).
     */
    public static function view(string $view, array $data = [], ?string $layout = 'layouts/main', int $status = 200): void
    {
        $viewsDir = (string) config('paths.views');
        $viewFile = $viewsDir . '/' . ltrim($view, '/') . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException("View not found: {$view}");
        }

        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/html; charset=UTF-8');
        }

        // Extract view variables without overwriting existing symbols
        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = $viewsDir . '/' . ltrim($layout, '/') . '.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException("Layout not found: {$layout}");
        }

        require $layoutFile;
    }

    /**
     * Redirect to an internal path or absolute URL.
     */
    public static function redirect(string $to, int $status = 302): never
    {
        $target = (str_starts_with($to, 'http://') || str_starts_with($to, 'https://'))
            ? $to
            : url($to);

        if (!headers_sent()) {
            header('Location: ' . $target, true, $status);
        }
        exit;
    }
}
