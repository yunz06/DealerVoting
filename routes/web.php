<?php

declare(strict_types=1);

use DealerVoting\App\Core\Database;
use DealerVoting\App\Core\Logger;
use DealerVoting\App\Core\Request;
use DealerVoting\App\Core\Response;
use DealerVoting\App\Core\Router;
use DealerVoting\App\Core\View;
use DealerVoting\Config\Config;

return static function (Router $router): void {
    $router->get('/', static fn (): Response => new Response(View::render('home')));
    $router->get('/health/db', static function (Request $request): Response {
        if (Config::get('APP_ENV') !== 'local') {
            return Response::text('Not Found', 404);
        }
        try {
            $result = Database::connection()->query('SELECT 1')->fetchColumn();
            $status = $result === 1 || $result === '1' ? 'OK' : 'Unavailable';
        } catch (\Throwable $error) {
            Logger::error('Database health check failed.', $error);
            $status = 'Unavailable';
        }
        return new Response(View::render('health', ['status' => $status]));
    });
};
