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
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            error_log('Dealer Voting application error. Log directory unavailable.');
            return;
        }
        $file = $directory . DIRECTORY_SEPARATOR . 'app.log';
        if (!is_writable($directory) || file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) {
            error_log('Dealer Voting application error. File logging unavailable.');
            return;
        }
        @chmod($file, 0600);
    }
}
