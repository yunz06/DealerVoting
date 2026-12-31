<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

final class Request
{
    /** @param array<string, mixed> $query @param array<string, mixed> $post @param array<string, mixed> $server */
    public function __construct(
        private readonly array $query,
        private readonly array $post,
        private readonly array $server
    ) {
    }

    public static function fromGlobals(): self
    {
        return new self($_GET, $_POST, $_SERVER);
    }

    public function method(): string
    {
        return strtoupper((string)($this->server['REQUEST_METHOD'] ?? 'GET'));
    }

    public function path(): string
    {
        $route = $this->query['route'] ?? null;
        if (is_string($route) && $route !== '' && str_starts_with($route, '/')) {
            $path = $route;
        } else {
            $uri = (string)($this->server['REQUEST_URI'] ?? '/');
            $path = parse_url($uri, PHP_URL_PATH);
            if (!is_string($path)) {
                return '/';
            }
        }

        $script = str_replace('\\', '/', (string)($this->server['SCRIPT_NAME'] ?? ''));
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if ($base !== '' && $base !== '.' && $base !== '/' && str_starts_with($path, $base . '/')) {
            $path = substr($path, strlen($base));
        } elseif ($base !== '' && $base !== '.' && $path === $base) {
            $path = '/';
        }

        $path = rawurldecode($path);
        if (str_contains($path, "\0") || str_contains($path, '\\')) {
            return '/';
        }
        $path = '/' . trim(preg_replace('#/+#', '/', $path) ?? '/', '/');
        return $path === '//' ? '/' : $path;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function ip(): string
    {
        $ip = (string)($this->server['REMOTE_ADDR'] ?? 'unknown');
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
    }

    public function header(string $name): ?string
    {
        $normalized = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = $this->server[$normalized] ?? null;
        if (!is_string($value) && $normalized === 'HTTP_AUTHORIZATION') {
            $value = $this->server['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        }
        if (!is_string($value)) {
            return null;
        }
        $trimmed = trim($value);
        return $trimmed === '' ? null : $trimmed;
    }

    public function isSecure(): bool
    {
        $https = $this->server['HTTPS'] ?? null;
        if (is_string($https) && $https !== '' && strtolower($https) !== 'off') {
            return true;
        }
        $forwardedProto = $this->header('X-Forwarded-Proto');
        if ($forwardedProto !== null && strtolower($forwardedProto) === 'https') {
            return true;
        }
        $scheme = $this->server['REQUEST_SCHEME'] ?? null;
        if (is_string($scheme) && strtolower($scheme) === 'https') {
            return true;
        }
        return (string)($this->server['SERVER_PORT'] ?? '') === '443';
    }
}
