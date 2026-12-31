<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

use DealerVoting\Config\Config;

final class ErrorHandler
{
    public static function register(): void
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
        set_exception_handler(static function (\Throwable $error): void {
            Logger::error('Unhandled request exception.', $error);
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo Config::isDebug() ? 'Application error: ' . $error->getMessage() : 'Internal Server Error';
        });
    }
}
