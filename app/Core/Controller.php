<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

abstract class Controller
{
    protected function requireMethod(Request $request, string ...$methods): ?Response
    {
        if (in_array($request->method(), $methods, true)) {
            return null;
        }
        return new Response('Method Not Allowed', 405, ['Content-Type' => 'text/plain; charset=utf-8', 'Allow' => implode(', ', $methods)]);
    }

    protected function csrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_set_cookie_params([
                'httponly' => true,
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'samesite' => 'Lax',
            ]);
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            session_start();
        }
        if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    protected function verifyCsrfToken(mixed $token): bool
    {
        return is_string($token) && isset($_SESSION['_csrf_token']) && is_string($_SESSION['_csrf_token'])
            && hash_equals($_SESSION['_csrf_token'], $token);
    }

    protected function escape(mixed $value): string
    {
        return View::escape($value);
    }
}
