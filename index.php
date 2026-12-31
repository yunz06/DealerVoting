<?php

declare(strict_types=1);

use DealerVoting\App\Core\ErrorHandler;
use DealerVoting\App\Core\Request;
use DealerVoting\App\Core\Router;
use DealerVoting\Config\Config;

define('PROJECT_ROOT', __DIR__);

spl_autoload_register(static function (string $class): void {
    $prefix = 'DealerVoting\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = PROJECT_ROOT . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

ErrorHandler::register();
Config::load(PROJECT_ROOT);

date_default_timezone_set('UTC');
session_save_path(PROJECT_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'sessions');

$router = new Router();
$registerRoutes = require PROJECT_ROOT . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'web.php';
$registerRoutes($router);
$router->dispatch(Request::fromGlobals())->send();
