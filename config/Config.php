<?php

declare(strict_types=1);

namespace DealerVoting\Config;

use RuntimeException;

final class Config
{
    /** @var array<string, string> */
    private static array $values = [];

    public static function load(string $projectRoot): void
    {
        self::$values = [];
        $path = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.env';
        if (is_file($path) && is_readable($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines === false) {
                throw new RuntimeException('Configuration file cannot be read.');
            }

            foreach ($lines as $line) {
                $line = trim($line, " \t\n\r\0\x0B\xef\xbb\xbf");
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                if (!str_contains($line, '=')) {
                    throw new RuntimeException('Configuration file contains an invalid line.');
                }

                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
                    throw new RuntimeException('Configuration file contains an invalid key.');
                }
                if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
                    $value = substr($value, 1, -1);
                }

                self::$values[$key] = $value;
                if (getenv($key) === false) {
                    putenv($key . '=' . $value);
                    $_ENV[$key] = $value;
                }
            }
        }

        self::$values['APP_ENV'] = self::env('APP_ENV', 'production');
        self::$values['APP_DEBUG'] = self::env('APP_DEBUG', 'false');
        self::$values['APP_URL'] = self::env('APP_URL', '');
        $timezone = self::env('APP_TIMEZONE', 'Asia/Ho_Chi_Minh');
        self::$values['APP_TIMEZONE'] = in_array($timezone, \DateTimeZone::listIdentifiers(), true) ? $timezone : 'Asia/Ho_Chi_Minh';
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER'] as $key) {
            if (self::env($key, '') === '') {
                throw new RuntimeException('Required database configuration is missing.');
            }
        }
        $port = filter_var(self::env('DB_PORT', '3306'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        if ($port === false) {
            throw new RuntimeException('Database port configuration is invalid.');
        }
        self::$values['DB_PORT'] = (string)$port;
        self::$values['DB_CHARSET'] = self::env('DB_CHARSET', 'utf8mb4');
        self::$values['DB_PASSWORD'] = self::env('DB_PASSWORD', '');
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::$values[$key] ?? (($value = getenv($key)) !== false ? $value : $default);
    }

    public static function isDebug(): bool
    {
        return self::get('APP_DEBUG', 'false') === 'true' && self::get('APP_ENV') !== 'production';
    }

    private static function env(string $key, string $default): string
{
    $value = getenv($key);

    if ($value !== false) {
        return $value;
    }

    return self::$values[$key] ?? $default;
}
}
