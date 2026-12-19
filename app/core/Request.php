<?php
/**
 * HTTP Request abstraction.
 *
 * Normalizes method, base path, route path, query/post/JSON input, headers,
 * and client IP across Apache root, subdirectory, Hostinger, and php -S.
 */

declare(strict_types=1);

class Request
{
    private string $method;
    private string $path;
    private string $basePath;
    private array $query;
    private array $body;
    private array $jsonBody;
    private array $headers;
    private array $params = [];

    public function __construct(?string $configuredBasePath = null)
    {
        $rawMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        // Support HTML form method override (_method=PUT|PATCH|DELETE)
        if ($rawMethod === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper(trim((string) $_POST['_method']));
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $rawMethod = $override;
            }
        }
        $this->method = $rawMethod;

        $this->basePath = $this->resolveBasePath($configuredBasePath);
        $this->path     = $this->resolvePath();
        $this->query    = $_GET;
        $this->body     = $_POST;
        $this->headers  = $this->collectHeaders();
        $this->jsonBody = $this->parseJsonBody();
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function isJson(): bool
    {
        $contentType = strtolower($this->header('Content-Type') ?? '');
        return str_contains($contentType, 'application/json');
    }

    /**
     * Detect AJAX / API requests that expect JSON responses.
     */
    public function wantsJson(): bool
    {
        if (str_starts_with($this->path, '/api/')) {
            return true;
        }
        $accept = strtolower($this->header('Accept') ?? '');
        $xhr    = strtolower($this->header('X-Requested-With') ?? '');
        return str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest';
    }

    /**
     * Fetch a value from JSON body, POST body, or query string.
     */
    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->jsonBody)) {
            return $this->jsonBody[$key];
        }
        if (array_key_exists($key, $this->body)) {
            return $this->body[$key];
        }
        if (array_key_exists($key, $this->query)) {
            return $this->query[$key];
        }
        return $default;
    }

    /**
     * Merge all input sources (JSON takes priority over POST, which overrides GET).
     */
    public function all(): array
    {
        return array_merge($this->query, $this->body, $this->jsonBody);
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $lower = strtolower($name);
        return $this->headers[$lower] ?? $default;
    }

    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }

    public function params(): array
    {
        return $this->params;
    }

    public function ip(): string
    {
        // Note: Only trust X-Forwarded-For if explicitly behind a trusted reverse proxy.
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    public function userAgent(): string
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function isSecure(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        return ((int) ($_SERVER['SERVER_PORT'] ?? 0)) === 443;
    }

    public function fullUrl(string $path = ''): string
    {
        $scheme = $this->isSecure() ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $prefix = rtrim($this->basePath, '/');
        $suffix = '/' . ltrim($path, '/');
        return $scheme . '://' . $host . $prefix . ($path === '' ? '' : $suffix);
    }

    private function resolveBasePath(?string $configured): string
    {
        if ($configured !== null && $configured !== '') {
            return '/' . trim($configured, '/');
        }

        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

        // Strip trailing /public when rewritten from the project root .htaccess
        if (str_ends_with($dir, '/public')) {
            $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            if (!str_starts_with($requestUri, $dir)) {
                $dir = rtrim(substr($dir, 0, -strlen('/public')), '/');
            }
        }

        return ($dir === '' || $dir === '/' || $dir === '.') ? '' : $dir;
    }

    private function resolvePath(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = is_string($uri) ? rawurldecode($uri) : '/';

        if ($this->basePath !== '' && str_starts_with($path, $this->basePath)) {
            $path = substr($path, strlen($this->basePath));
        }

        // Normalize trailing slash except for root "/"
        $path = '/' . ltrim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path;
    }

    private function collectHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string) $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $_SERVER['CONTENT_TYPE'];
        }
        if (isset($_SERVER['CONTENT_LENGTH'])) {
            $headers['content-length'] = (string) $_SERVER['CONTENT_LENGTH'];
        }
        return $headers;
    }

    private function parseJsonBody(): array
    {
        if (!$this->isJson()) {
            return [];
        }
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
