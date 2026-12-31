<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

final class Session
{
    public static function start(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $directory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'sessions';
        if (!is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        if (is_writable($directory)) {
            session_save_path($directory);
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        session_name('DEALERVOTINGSESSID');
        $https = $_SERVER['HTTPS'] ?? null;
        $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null;
        $requestScheme = $_SERVER['REQUEST_SCHEME'] ?? null;
        $serverPort = (string)($_SERVER['SERVER_PORT'] ?? '');
        $secure = (is_string($https) && $https !== '' && strtolower($https) !== 'off')
            || (is_string($forwardedProto) && strtolower(trim(explode(',', $forwardedProto)[0])) === 'https')
            || (is_string($requestScheme) && strtolower($requestScheme) === 'https')
            || $serverPort === '443';
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $now = time();
        $last = filter_var($_SESSION['_last_activity'] ?? null, FILTER_VALIDATE_INT);
        if ($last !== false && $last !== null && $last > 0 && $now - $last > 7200) {
            self::destroy();
            session_start();
        }
        $_SESSION['_last_activity'] = $now;
    }

    public static function regenerate(): void
    {
        self::start();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function flash(string $key, mixed $value = null): mixed
    {
        self::start();
        if (func_num_args() > 1) {
            $_SESSION['_flash'][$key] = $value;
            return null;
        }
        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        if (empty($_SESSION['_flash'])) {
            unset($_SESSION['_flash']);
        }
        return $value;
    }

    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'],
                'secure' => (bool)$params['secure'],
                'httponly' => (bool)$params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }
}
