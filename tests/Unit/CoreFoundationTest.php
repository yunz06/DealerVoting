<?php

declare(strict_types=1);

use DealerVoting\App\Core\Controller;
use DealerVoting\App\Core\Request;
use DealerVoting\App\Core\Response;
use DealerVoting\App\Core\Router;

session_save_path(dirname(__DIR__, 2) . '/storage/cache/sessions');
session_start();

spl_autoload_register(static function (string $class): void {
    $prefix = 'DealerVoting\\App\\Core\\';
    if (str_starts_with($class, $prefix)) {
        require dirname(__DIR__, 2) . '/app/Core/' . substr($class, strlen($prefix)) . '.php';
    }
});

function check(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "PASS: {$message}\n";
}

function request(string $method, string $uri): Request
{
    return new Request([], [], ['REQUEST_METHOD' => $method, 'REQUEST_URI' => $uri, 'SCRIPT_NAME' => '/index.php']);
}

$router = new Router();
$router->get('/items/{itemId}', static fn (Request $request, array $params): Response => Response::text($params['itemId']));
$router->post('/submit', static fn (): Response => Response::text('submitted'));

$parameterResponse = $router->dispatch(request('GET', '/items/42'));
check($parameterResponse->statusCode() === 200 && $parameterResponse->body() === '42', 'route parameter');
check($router->dispatch(request('GET', '/missing'))->statusCode() === 404, '404 response');
check($router->dispatch(request('GET', '/submit'))->statusCode() === 405, '405 response');

final class TestController extends Controller
{
    public function issueToken(): string { return $this->csrfToken(); }
    public function checkToken(mixed $token): bool { return $this->verifyCsrfToken($token); }
}

$_SESSION = [];
$controller = new TestController();
$token = $controller->issueToken();
check(strlen($token) === 64 && $controller->checkToken($token), 'CSRF token accepts matching token');
check(!$controller->checkToken('invalid'), 'CSRF token rejects mismatch');
