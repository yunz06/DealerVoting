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
use DealerVoting\App\Services\AuditService;
use RuntimeException;
use Throwable;

final class AccountController extends Controller
{
    public function profile(Request $request): Response
    {
        if ($response = $this->requireLogin()) return $response;
        $user = Auth::user();
        $errors = [];
        $success = null;
        if ($request->method() === 'POST') {
            if (!$this->verifyCsrfToken($request->input('_csrf_token'))) {
                $errors['_form'] = 'Phiên biểu mẫu đã hết hạn. Vui lòng thử lại.';
            } else {
                $nameInput = $request->input('full_name', '');
                $name = is_string($nameInput) ? trim($nameInput) : '';
                $count = preg_match_all('/./us', $name, $unused);
                if ($count === false || $count < 2 || $count > 150) {
                    $errors['full_name'] = 'Họ tên phải từ 2 đến 150 ký tự.';
                } else {
                    $db = Database::connection();
                    $db->beginTransaction();
                    try {
                        $db->prepare('UPDATE users SET full_name = :name WHERE id = :id')->execute(['name' => $name, 'id' => $user['id']]);
                        AuditService::record($db, (int)$user['id'], 'PROFILE_UPDATED', 'user', (int)$user['id'], ['full_name' => $user['full_name']], ['full_name' => $name]);
                        $db->commit();
                        $success = 'Đã cập nhật thông tin tài khoản.';
                        $user['full_name'] = $name;
                    } catch (Throwable $error) {
                        if ($db->inTransaction()) $db->rollBack();
                        $errors['_form'] = 'Không thể cập nhật thông tin. Vui lòng thử lại.';
                    }
                }
            }
        }
        return new Response(Page::render('account/profile', ['user' => $user, 'csrf' => $this->csrfToken(), 'errors' => $errors, 'success' => $success], 'Tài khoản · Dealer Voting'));
    }

    public function password(Request $request): Response
    {
        if ($response = $this->requireLogin()) return $response;
        $user = Auth::user();
        $errors = [];
        if ($request->method() === 'POST') {
            if (!$this->verifyCsrfToken($request->input('_csrf_token'))) {
                $errors['_form'] = 'Phiên biểu mẫu đã hết hạn. Vui lòng thử lại.';
            } else {
                $current = $request->input('current_password');
                $new = $request->input('new_password');
                $confirmation = $request->input('password_confirmation');
                if (!is_string($current) || !is_string($new) || !is_string($confirmation)) {
                    $errors['_form'] = 'Dữ liệu mật khẩu không hợp lệ.';
                } elseif ($new === '' || strlen($new) > 72) {
                    $errors['new_password'] = 'Mật khẩu mới không được để trống và tối đa 72 byte.';
                } elseif (!hash_equals($new, $confirmation)) {
                    $errors['password_confirmation'] = 'Mật khẩu xác nhận không khớp.';
                } else {
                    $db = Database::connection();
                    $statement = $db->prepare('SELECT password_hash FROM users WHERE id = :id');
                    $statement->execute(['id' => $user['id']]);
                    $hash = $statement->fetchColumn();
                    if (!is_string($hash) || !password_verify($current, $hash)) {
                        $errors['current_password'] = 'Mật khẩu hiện tại không chính xác.';
                    } else {
                        $db->beginTransaction();
                        try {
                            $db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
                                ->execute(['hash' => password_hash($new, PASSWORD_DEFAULT), 'id' => $user['id']]);
                            AuditService::record($db, (int)$user['id'], 'PASSWORD_CHANGED', 'user', (int)$user['id']);
                            $db->commit();
                            Session::regenerate();
                            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
                            Session::flash('success', 'Đã thay đổi mật khẩu.');
                            return $this->redirect('/account');
                        } catch (Throwable $error) {
                            if ($db->inTransaction()) $db->rollBack();
                            $errors['_form'] = 'Không thể thay đổi mật khẩu. Vui lòng thử lại.';
                        }
                    }
                }
            }
        }
        return new Response(Page::render('account/password', ['csrf' => $this->csrfToken(), 'errors' => $errors], 'Đổi mật khẩu · Dealer Voting'));
    }
}
