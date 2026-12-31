<?php

declare(strict_types=1);

use DealerVoting\App\Controllers\AccountController;
use DealerVoting\App\Controllers\AdminController;
use DealerVoting\App\Controllers\AuthController;
use DealerVoting\App\Controllers\DashboardController;
use DealerVoting\App\Controllers\OwnerBootstrapController;
use DealerVoting\App\Controllers\PollController;
use DealerVoting\App\Core\Database;
use DealerVoting\App\Core\Logger;
use DealerVoting\App\Core\Request;
use DealerVoting\App\Core\Response;
use DealerVoting\App\Core\Router;
use DealerVoting\App\Core\View;
use DealerVoting\Config\Config;

return static function (Router $router): void {
    $auth = new AuthController();
    $dashboard = new DashboardController();
    $polls = new PollController();
    $admin = new AdminController();
    $account = new AccountController();

    $router->get('/', static fn (): Response => $dashboard->index());

    $router->get('/register', static fn (Request $request): Response => $auth->register($request));
    $router->post('/register', static fn (Request $request): Response => $auth->register($request));
    $router->get('/login', static fn (Request $request): Response => $auth->login($request));
    $router->post('/login', static fn (Request $request): Response => $auth->login($request));
    $router->post('/logout', static fn (Request $request): Response => $auth->logout($request));
    $router->get('/account', static fn (Request $request): Response => $account->profile($request));
    $router->post('/account', static fn (Request $request): Response => $account->profile($request));
    $router->get('/account/password', static fn (Request $request): Response => $account->password($request));
    $router->post('/account/password', static fn (Request $request): Response => $account->password($request));

    $router->get('/polls', static fn (Request $request): Response => $polls->index($request));
    $router->get('/polls/create', static fn (Request $request): Response => $polls->create($request));
    $router->post('/polls/create', static fn (Request $request): Response => $polls->create($request));
    $router->get('/polls/{id}/edit', static fn (Request $request, array $params): Response => $polls->edit($request, $params));
    $router->post('/polls/{id}/edit', static fn (Request $request, array $params): Response => $polls->edit($request, $params));
    $router->get('/polls/{id}/results', static fn (Request $request, array $params): Response => $polls->results($request, $params));
    $router->get('/polls/{id}/history', static fn (Request $request, array $params): Response => $polls->pollHistory($request, $params));
    $router->post('/polls/{id}/open', static fn (Request $request, array $params): Response => $polls->action($request, $params, 'open'));
    $router->post('/polls/{id}/close', static fn (Request $request, array $params): Response => $polls->action($request, $params, 'close'));
    $router->post('/polls/{id}/cancel', static fn (Request $request, array $params): Response => $polls->action($request, $params, 'cancel'));
    $router->post('/polls/{id}/vote', static fn (Request $request, array $params): Response => $polls->vote($request, $params));
    $router->get('/polls/{id}', static fn (Request $request, array $params): Response => $polls->show($request, $params));
    $router->get('/history', static fn (Request $request): Response => $polls->history($request));

    $router->get('/admin/users', static fn (Request $request): Response => $admin->users($request));
    foreach (['approve', 'reject', 'suspend', 'reactivate', 'grant-manager', 'revoke-manager'] as $action) {
        $router->post('/admin/users/{id}/' . $action, static fn (Request $request, array $params): Response => $admin->userAction($request, $params, $action));
    }
    $router->get('/admin/audit', static fn (Request $request): Response => $admin->audit($request));

    $bootstrapControllerFile = PROJECT_ROOT . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Controllers' . DIRECTORY_SEPARATOR . 'OwnerBootstrapController.php';
    if (is_file($bootstrapControllerFile)) {
        $router->get('/setup/owner', static fn (Request $request): Response => (new OwnerBootstrapController())->show($request));
        $router->post('/setup/owner', static fn (Request $request): Response => (new OwnerBootstrapController())->store($request));
    }

    $router->get('/health/db', static function (Request $request): Response {
        if (Config::get('APP_ENV') !== 'local') return Response::text('Not Found', 404);
        try {
            $result = Database::connection()->query('SELECT DATABASE(), 1')->fetch(\PDO::FETCH_NUM);
            $status = is_array($result) && $result[0] === (string)Config::get('DB_NAME') && (int)$result[1] === 1 ? 'OK' : 'Unavailable';
        } catch (\Throwable $error) {
            Logger::error('Database health check failed.', $error);
            $status = 'Unavailable';
        }
        return new Response(View::render('health', ['status' => $status]));
    });
};
