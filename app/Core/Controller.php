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
        Session::start();
        if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    protected function verifyCsrfToken(mixed $token): bool
    {
        Session::start();
        return is_string($token) && isset($_SESSION['_csrf_token']) && is_string($_SESSION['_csrf_token'])
            && hash_equals($_SESSION['_csrf_token'], $token);
    }

    protected function escape(mixed $value): string
    {
        return View::escape($value);
    }

    protected function redirect(string $path): Response
    {
        return new Response('', 302, ['Location' => Url::to($path)]);
    }

    protected function requireLogin(): ?Response
    {
        if (Auth::check()) {
            return null;
        }
        Session::flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        return $this->redirect('/login');
    }

    protected function requireRole(string ...$roles): ?Response
    {
        $user = Auth::user();
        if ($user === null) {
            Session::flash('error', 'Vui lòng đăng nhập để tiếp tục.');
            return $this->redirect('/login');
        }
        if (!in_array((string)$user['role_code'], $roles, true)) {
            return Response::text('Forbidden', 403);
        }
        return null;
    }
}
