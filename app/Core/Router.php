<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, handler:callable}> */
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function add(string $method, string $pattern, callable $handler): void
    {
        $normalized = $this->normalize($pattern);
        $this->routes[] = ['method' => strtoupper($method), 'pattern' => $normalized, 'handler' => $handler];
    }

    public function dispatch(Request $request): Response
    {
        $path = $request->path();
        $method = $request->method();
        $pathExists = false;
        foreach ($this->routes as $route) {
            $params = $this->match($route['pattern'], $path);
            if ($params === null) {
                continue;
            }
            $pathExists = true;
            if ($route['method'] !== $method) {
                continue;
            }
            return ($route['handler'])($request, $params);
        }
        return $pathExists
            ? new Response('Method Not Allowed', 405, ['Content-Type' => 'text/plain; charset=utf-8', 'Allow' => $this->allowedMethods($path)])
            : new Response('Not Found', 404, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim(preg_replace('#/+#', '/', $path) ?? '/', '/');
        return $path === '//' ? '/' : $path;
    }

    /** @return array<string, string>|null */
    private function match(string $pattern, string $path): ?array
    {
        $names = [];
        $quoted = preg_quote($pattern, '#');
        $regex = preg_replace_callback('/\\\{([A-Za-z][A-Za-z0-9_]*)\\\}/', static function (array $m) use (&$names): string {
            $names[] = $m[1];
            return '([^/]+)';
        }, $quoted);
        if (!is_string($regex) || !preg_match('#^' . $regex . '$#D', $path, $matches)) {
            return null;
        }
        array_shift($matches);
        $params = [];
        foreach ($names as $index => $name) {
            $value = rawurldecode($matches[$index] ?? '');
            if (str_contains($value, '/') || str_contains($value, "\0")) {
                return null;
            }
            $params[$name] = $value;
        }
        return $params;
    }

    private function allowedMethods(string $path): string
    {
        $methods = [];
        foreach ($this->routes as $route) {
            if ($this->match($route['pattern'], $path) !== null) {
                $methods[] = $route['method'];
            }
        }
        return implode(', ', array_unique($methods));
    }
}
