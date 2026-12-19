<?php
/**
 * Custom lightweight HTTP Router (zero dependencies).
 *
 * Supports:
 *  - HTTP verbs: GET, POST, PUT, PATCH, DELETE
 *  - Named path parameters: /orders/{order_no}, /api/orders/{id}
 *  - Route groups with shared prefix & middleware
 *  - Middleware classes executed in order before controller action
 *  - Handler format: [ControllerClass::class, 'method'] or callable
 */

declare(strict_types=1);

class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, params:array, handler:mixed, middleware:array}> */
    private array $routes = [];
    private string $groupPrefix = '';
    private array $groupMiddleware = [];

    public function get(string $pattern, mixed $handler, array $middleware = []): self
    {
        return $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, mixed $handler, array $middleware = []): self
    {
        return $this->add('POST', $pattern, $handler, $middleware);
    }

    public function put(string $pattern, mixed $handler, array $middleware = []): self
    {
        return $this->add('PUT', $pattern, $handler, $middleware);
    }

    public function patch(string $pattern, mixed $handler, array $middleware = []): self
    {
        return $this->add('PATCH', $pattern, $handler, $middleware);
    }

    public function delete(string $pattern, mixed $handler, array $middleware = []): self
    {
        return $this->add('DELETE', $pattern, $handler, $middleware);
    }

    /**
     * Group routes sharing a URL prefix and/or middleware list.
     */
    public function group(string $prefix, array $middleware, callable $callback): void
    {
        $prevPrefix     = $this->groupPrefix;
        $prevMiddleware = $this->groupMiddleware;

        $this->groupPrefix     = rtrim($prevPrefix, '/') . '/' . trim($prefix, '/');
        $this->groupMiddleware = array_merge($prevMiddleware, $middleware);

        $callback($this);

        $this->groupPrefix     = $prevPrefix;
        $this->groupMiddleware = $prevMiddleware;
    }

    /**
     * Register a route and compile its regex once.
     */
    public function add(string $method, string $pattern, mixed $handler, array $middleware = []): self
    {
        $fullPattern = rtrim($this->groupPrefix, '/') . '/' . ltrim($pattern, '/');
        $fullPattern = '/' . trim($fullPattern, '/');
        if ($fullPattern === '//') {
            $fullPattern = '/';
        }

        [$regex, $paramNames] = $this->compilePattern($fullPattern);

        $this->routes[] = [
            'method'     => strtoupper($method),
            'pattern'    => $fullPattern,
            'regex'      => $regex,
            'params'     => $paramNames,
            'handler'    => $handler,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];

        return $this;
    }

    /**
     * Match incoming request and invoke middleware + handler.
     */
    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path   = $request->path();
        $pathMatchedButWrongMethod = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            if ($route['method'] !== $method) {
                $pathMatchedButWrongMethod = true;
                continue;
            }

            // Map captured regex groups to named route parameters
            $params = [];
            foreach ($route['params'] as $index => $name) {
                $params[$name] = $matches[$index + 1] ?? null;
            }
            $request->setParams($params);

            // Run route middleware stack
            foreach ($route['middleware'] as $mw) {
                $mwInstance = is_string($mw) ? $this->instantiateMiddleware($mw) : $mw;
                if (!$mwInstance->handle($request)) {
                    return; // Middleware already sent response/redirect
                }
            }

            $this->invokeHandler($route['handler'], $request);
            return;
        }

        $errorController = new ErrorController();
        if ($pathMatchedButWrongMethod) {
            $errorController->show($request, 405, 'Method Not Allowed', 'This action does not support ' . $method . ' requests.');
            return;
        }

        $errorController->show($request, 404, 'Page Not Found', 'We could not find the page you were looking for.');
    }

    /**
     * Compile "/orders/{order_no}" into regex "#^/orders/([^/]+)$#u".
     *
     * @return array{0:string, 1:array<int, string>}
     */
    private function compilePattern(string $pattern): array
    {
        $paramNames = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m) use (&$paramNames): string {
            $paramNames[] = $m[1];
            return '([^/]+)';
        }, $pattern);

        return ['#^' . $regex . '$#u', $paramNames];
    }

    /**
     * Support middleware strings with optional arguments like "AuthMiddleware:owner,super_admin".
     */
    private function instantiateMiddleware(string $definition): object
    {
        if (str_contains($definition, ':')) {
            [$class, $argString] = explode(':', $definition, 2);
            $args = array_map('trim', explode(',', $argString));
            return new $class($args);
        }
        return new $definition();
    }

    private function invokeHandler(mixed $handler, Request $request): void
    {
        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            $controller = is_string($class) ? new $class() : $class;
            $controller->$method($request);
            return;
        }

        if (is_callable($handler)) {
            $handler($request);
            return;
        }

        throw new RuntimeException('Invalid route handler configured.');
    }
}
