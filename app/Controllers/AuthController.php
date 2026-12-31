<?php

declare(strict_types=1);

namespace DealerVoting\App\Controllers;

use DealerVoting\App\Core\Controller;
use DealerVoting\App\Core\Database;
use DealerVoting\App\Core\RateLimiter;
use DealerVoting\App\Core\Page;
use DealerVoting\App\Core\Request;
use DealerVoting\App\Core\Response;
use DealerVoting\App\Core\Session;
use DealerVoting\App\Repositories\AuthenticationRepository;
use DealerVoting\App\Repositories\RegistrationRepository;
use DealerVoting\App\Validators\RegistrationValidator;
use PDOException;
use Throwable;

final class AuthController extends Controller
{
    public function login(Request $request): Response
    {
        Session::start();
        if (\DealerVoting\App\Core\Auth::check()) {
            return $this->redirect('/');
        }
        $error = null;
        $rawLogin = $request->input('login', '');
        $login = is_string($rawLogin) ? trim($rawLogin) : '';
        if ($request->method() === 'POST') {
            $rateFile = dirname(__DIR__, 2) . '/storage/cache/login-rate-limit.json';
            $rateKey = hash('sha256', strtolower($login) . '|' . $request->ip());
            $identifierLimiter = new RateLimiter($rateFile, 5, 300);
            $ipLimiter = new RateLimiter($rateFile, 30, 300);
            if (!$ipLimiter->allowed(hash('sha256', 'login-ip|' . $request->ip())) || !$identifierLimiter->allowed($rateKey)) {
                $error = 'Quá nhiều lần thử đăng nhập. Vui lòng chờ 5 phút rồi thử lại.';
            } elseif (!$this->verifyCsrfToken($request->input('_csrf_token'))) {
                $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.';
            } else {
                try {
                    $user = (new AuthenticationRepository(Database::connection()))->findByLogin($login);
                    $password = $request->input('password', '');
                    if (!is_array($user) || !is_string($password) || !password_verify($password, (string)$user['password_hash'])) {
                        $error = 'Thông tin đăng nhập không chính xác.';
                    } elseif ($user['status'] !== 'ACTIVE') {
                        $error = match ($user['status']) {
                            'PENDING_APPROVAL' => 'Tài khoản đang chờ Owner phê duyệt.',
                            'REJECTED' => 'Đăng ký tài khoản này đã bị từ chối.',
                            'SUSPENDED' => 'Tài khoản hiện đang bị tạm khóa.',
                            default => 'Tài khoản chưa được phép đăng nhập.',
                        };
                    } else {
                        (new AuthenticationRepository(Database::connection()))->recordLogin((int)$user['id']);
                        Session::regenerate();
                        $_SESSION = [
                            'user_id' => (int)$user['id'],
                            '_csrf_token' => bin2hex(random_bytes(32)),
                            '_authenticated_at' => time(),
                        ];
                        return $this->redirect('/');
                    }
                } catch (Throwable $exception) {
                    $error = 'Hiện không thể đăng nhập. Vui lòng thử lại sau.';
                }
            }
        }
        return new Response(Page::render('auth/login', [
            'error' => $error,
            'login' => $login,
            'csrf' => $this->csrfToken(),
        ], 'Đăng nhập · Dealer Voting'));
    }

    public function logout(Request $request): Response
    {
        if ($request->method() !== 'POST' || !$this->verifyCsrfToken($request->input('_csrf_token'))) {
            return Response::text('Forbidden', 403);
        }
        $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($userId !== false && $userId !== null && $userId > 0) {
            try {
                $db = Database::connection();
                $statement = $db->prepare('INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id) VALUES (:actor, :action, :entity, :id)');
                $statement->execute(['actor' => $userId, 'action' => 'USER_LOGOUT', 'entity' => 'user', 'id' => $userId]);
            } catch (Throwable $error) {
                // Logout must still complete if audit storage is temporarily unavailable.
            }
        }
        Session::destroy();
        return $this->redirect('/login');
    }

    public function register(Request $request): Response
    {
        $csrf = $this->csrfToken();
        $errors = [];
        $old = ['full_name' => '', 'email' => ''];
        $success = null;
        if ($request->method() === 'POST') {
            $limiter = new RateLimiter(dirname(__DIR__, 2) . '/storage/cache/registration-rate-limit.json', 8, 600);
            $rateKey = hash('sha256', 'register|' . $request->ip());
            if (!$limiter->allowed($rateKey)) {
                $errors['_form'] = 'Bạn đã gửi quá nhiều yêu cầu đăng ký. Vui lòng thử lại sau.';
            } elseif (!$this->verifyCsrfToken($request->input('_csrf_token'))) {
                $errors['_csrf_token'] = 'Phiên biểu mẫu đã hết hạn. Vui lòng thử lại.';
            } else {
                $validated = RegistrationValidator::validate([
                    'full_name' => $request->input('full_name'),
                    'email' => $request->input('email'),
                    'password' => $request->input('password'),
                    'password_confirmation' => $request->input('password_confirmation'),
                ]);
                $old = ['full_name' => $validated['fullName'], 'email' => $validated['email']];
                $errors = $validated['errors'];
                if ($errors === []) {
                    try {
                        (new RegistrationRepository(Database::connection()))->register(
                            $validated['fullName'],
                            $validated['email'],
                            password_hash($validated['password'], PASSWORD_DEFAULT)
                        );
                        $success = 'Đăng ký thành công. Tài khoản của bạn đang chờ Owner phê duyệt.';
                        $old = ['full_name' => '', 'email' => ''];
                    } catch (PDOException $error) {
                        if ((string)$error->getCode() === '23000' || (int)($error->errorInfo[1] ?? 0) === 1062) {
                            $errors['email'] = 'Email này đã được đăng ký.';
                        } else {
                            throw $error;
                        }
                    }
                }
            }
        }
        return new Response(Page::render('auth/register', [
            'errors' => $errors,
            'old' => $old,
            'success' => $success,
            'csrf' => $csrf,
        ], 'Đăng ký · Dealer Voting'));
    }
}
