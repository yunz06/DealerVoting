<?php

declare(strict_types=1);

use DealerVoting\App\Core\ErrorHandler;
use DealerVoting\App\Core\Request;
use DealerVoting\App\Core\Session;
use DealerVoting\Config\Config;
use DealerVoting\App\Core\Router;

define('PROJECT_ROOT', __DIR__);

spl_autoload_register(static function (string $class): void {
    $prefix = 'DealerVoting\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $segments = explode('\\', $relative);
    if ($segments !== []) {
        $segments[0] = match (strtolower($segments[0])) {
            'app' => 'app',
            'config' => 'config',
            default => $segments[0],
        };
    }
    $path = PROJECT_ROOT . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $segments) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

ErrorHandler::register();
Config::load(PROJECT_ROOT);

date_default_timezone_set(Config::get('APP_TIMEZONE', 'Asia/Ho_Chi_Minh') ?? 'Asia/Ho_Chi_Minh');
Session::start();

$router = new Router();
$registerRoutes = require PROJECT_ROOT . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'web.php';
$registerRoutes($router);
$router->dispatch(Request::fromGlobals())->send();
