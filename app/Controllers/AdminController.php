<?php

declare(strict_types=1);

namespace DealerVoting\App\Controllers;

use DealerVoting\App\Core\Auth;
use DealerVoting\App\Core\Controller;
use DealerVoting\App\Core\Database;
use DealerVoting\App\Core\Page;
use DealerVoting\App\Core\Request;
use DealerVoting\App\Core\Response;
use DealerVoting\App\Core\Session;
use DealerVoting\App\Repositories\PollRepository;
use DealerVoting\App\Services\AccountService;
use Throwable;
use RuntimeException;

final class AdminController extends Controller
{
    public function users(Request $request): Response
    {
        if ($response = $this->requireRole('OWNER')) return $response;
        $searchInput = $request->input('q', '');
        $statusInput = $request->input('status', '');
        $roleInput = $request->input('role', '');
        $search = is_string($searchInput) ? trim(substr($searchInput, 0, 120)) : '';
        $status = is_string($statusInput) ? $statusInput : '';
        $role = is_string($roleInput) ? $roleInput : '';
        $service = new AccountService(Database::connection());
        return new Response(Page::render('admin/users', [
            'users' => $service->users($search, $status, $role),
            'search' => $search,
            'status' => $status,
            'role' => $role,
            'csrf' => $this->csrfToken(),
        ], 'Quản lý tài khoản · Dealer Voting'));
    }

    public function userAction(Request $request, array $params, string $action): Response
    {
        if ($response = $this->requireRole('OWNER')) return $response;
        if ($request->method() !== 'POST' || !$this->verifyCsrfToken($request->input('_csrf_token'))) return Response::text('Forbidden', 403);
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) return Response::text('Not Found', 404);
        $service = new AccountService(Database::connection());
        try {
            $actorId = (int)Auth::user()['id'];
            if (in_array($action, ['approve', 'reject'], true)) {
                $service->review($actorId, (int)$id, $action, is_string($request->input('reason', '')) ? $request->input('reason', '') : '');
            } elseif ($action === 'suspend') {
                $service->suspend($actorId, (int)$id, is_string($request->input('reason', '')) ? $request->input('reason', '') : '');
            } elseif ($action === 'reactivate') {
                $service->reactivate($actorId, (int)$id);
            } elseif ($action === 'grant-manager') {
                $service->setManager($actorId, (int)$id, true);
            } elseif ($action === 'revoke-manager') {
                $service->setManager($actorId, (int)$id, false);
            } else {
                return Response::text('Not Found', 404);
            }
            Session::flash('success', 'Đã cập nhật tài khoản thành công.');
        } catch (Throwable $error) {
            Session::flash('error', $error instanceof RuntimeException ? $error->getMessage() : 'Không thể cập nhật tài khoản.');
        }
        return $this->redirect('/admin/users');
    }

    public function audit(Request $request): Response
    {
        if ($response = $this->requireRole('OWNER')) return $response;
        return new Response(Page::render('admin/audit', [
            'logs' => (new PollRepository(Database::connection()))->auditLogs(200),
        ], 'Nhật ký hệ thống · Dealer Voting'));
    }
}
