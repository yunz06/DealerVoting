<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

use DealerVoting\Config\Config;
use PDO;

final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $resolved = null;
    private static bool $resolvedOnce = false;

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        Session::start();
        if (self::$resolvedOnce) {
            return self::$resolved;
        }
        self::$resolvedOnce = true;
        $id = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1) {
            return null;
        }
        try {
            $statement = Database::connection()->prepare(
                'SELECT u.id, u.username, u.full_name, u.email, u.status, r.code AS role_code '
                . 'FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE u.id = :id LIMIT 1'
            );
            $statement->execute(['id' => $id]);
            $user = $statement->fetch(PDO::FETCH_ASSOC);
            if (!is_array($user) || $user['status'] !== 'ACTIVE') {
                Session::destroy();
                return null;
            }
            self::$resolved = $user;
            return self::$resolved;
        } catch (\Throwable $error) {
            Logger::error('Unable to resolve authenticated user.', $error);
            return null;
        }
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isRole(string ...$roles): bool
    {
        $user = self::user();
        return $user !== null && in_array((string)$user['role_code'], $roles, true);
    }

    public static function isProduction(): bool
    {
        return Config::get('APP_ENV', 'production') === 'production';
    }
}
