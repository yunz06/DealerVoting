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
        $uri = (string)($this->server['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path)) {
            return '/';
        }
        if (($path === (string)($this->server['SCRIPT_NAME'] ?? '') || basename($path) === 'index.php') && isset($this->query['route']) && is_string($this->query['route'])) {
            $path = $this->query['route'];
        }
        $script = str_replace('\\', '/', (string)($this->server['SCRIPT_NAME'] ?? ''));
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if ($base !== '' && $base !== '.' && str_starts_with($path, $base . '/')) {
            $path = substr($path, strlen($base));
        } elseif ($base !== '' && $base !== '.' && $path === $base) {
            $path = '/';
        }
        $path = '/' . trim(preg_replace('#/+#', '/', $path) ?? '/', '/');
        return $path === '//' ? '/' : $path;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }
}
