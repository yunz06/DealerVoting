<?php

declare(strict_types=1);

namespace DealerVoting\App\Core;

final class Page
{
    public static function render(string $view, array $data = [], string $title = 'Dealer Voting'): string
    {
        Session::start();
        if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        $user = Auth::user();
        if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        $content = View::render($view, $data);
        return View::render('layouts/app', [
            'content' => $content,
            'title' => $title,
            'user' => $user,
            'csrf' => $_SESSION['_csrf_token'],
            'flashSuccess' => Session::flash('success'),
            'flashError' => Session::flash('error'),
            'currentPath' => (new Request($_GET, $_POST, $_SERVER))->path(),
        ]);
    }
}
