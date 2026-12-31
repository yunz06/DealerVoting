<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

use RuntimeException;

final class View
{
    public static function render(string $template, array $data = []): string
    {
        $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $template) . '.php';
        $root = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views');
        $resolved = realpath($path);
        if ($root === false || $resolved === false || !str_starts_with($resolved, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('View template was not found.');
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $resolved;
            return (string)ob_get_clean();
        } catch (\Throwable $error) {
            ob_end_clean();
            throw $error;
        }
    }

    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
