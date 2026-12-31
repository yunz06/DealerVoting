<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

final class Logger
{
    public static function error(string $message, ?\Throwable $exception = null): void
    {
        $directory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';
        $line = '[' . gmdate('Y-m-d H:i:s') . ' UTC] ERROR ' . preg_replace('/[\r\n]+/', ' ', $message);
        if ($exception !== null) {
            $line .= ' | ' . get_class($exception) . ': ' . preg_replace('/[\r\n]+/', ' ', $exception->getMessage());
        }
        $line .= PHP_EOL;
        if (!is_dir($directory) || !is_writable($directory) || file_put_contents($directory . DIRECTORY_SEPARATOR . 'app.log', $line, FILE_APPEND | LOCK_EX) === false) {
            error_log('Dealer Voting application error. File logging unavailable.');
        }
    }
}
