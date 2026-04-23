<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal path-based router.
 *
 * Routes are stored as: METHOD + pattern => [controller, method]
 * Patterns support {param} placeholders (matched as [^/]+).
 */
final class Router
{
    /** @var array<string, array{0:string,1:string}> */
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function any(string $path, array $handler): void
    {
        $this->add('GET',  $path, $handler);
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, array $handler): void
    {
        $this->routes[$method . ' ' . $this->normalize($path)] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $uri    = $this->normalize($this->stripBase($uri));
        $method = strtoupper($method);

        // Exact match first.
        $key = $method . ' ' . $uri;
        if (isset($this->routes[$key])) {
            $this->invoke($this->routes[$key], []);
            return;
        }

        // Pattern match.
        foreach ($this->routes as $route => $handler) {
            [$rMethod, $rPath] = explode(' ', $route, 2);
            if ($rMethod !== $method) {
                continue;
            }
            $regex = '#^' . preg_replace('#\{[a-zA-Z_][a-zA-Z0-9_]*\}#', '([^/]+)', $rPath) . '$#';
            if (preg_match($regex, $uri, $m)) {
                array_shift($m);
                $this->invoke($handler, $m);
                return;
            }
        }

        http_response_code(404);
        echo '<h1>404 Not Found</h1><p>The requested page does not exist.</p>';
    }

    private function invoke(array $handler, array $params): void
    {
        [$class, $action] = $handler;
        if (!class_exists($class)) {
            throw new \RuntimeException("Controller not found: {$class}");
        }
        $instance = new $class();
        if (!method_exists($instance, $action)) {
            throw new \RuntimeException("Action not found: {$class}::{$action}");
        }
        $instance->{$action}(...$params);
    }

    private function normalize(string $p): string
    {
        $p = '/' . trim($p, '/');
        return $p === '' ? '/' : $p;
    }

    private function stripBase(string $uri): string
    {
        $uri  = parse_url($uri, PHP_URL_PATH) ?? '/';
        $base = rtrim((string)Config::get('app.base_path', ''), '/');
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        return $uri === '' ? '/' : $uri;
    }
}
