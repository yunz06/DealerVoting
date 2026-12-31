<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

use DealerVoting\Config\Config;
use PDO;
use PDOException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = (string)Config::get('DB_HOST');
        $port = (string)Config::get('DB_PORT', '3306');
        $name = (string)Config::get('DB_NAME');
        if (!preg_match('/^[a-zA-Z0-9_.:-]+$/', $host) || !preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            throw new PDOException('Database configuration is invalid.');
        }

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);
        self::$connection = new PDO($dsn, (string)Config::get('DB_USER'), (string)Config::get('DB_PASSWORD', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        self::$connection->exec("SET time_zone = '+00:00'");
        return self::$connection;
    }
}
