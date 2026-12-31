<?php

declare(strict_types=1);

namespace DealerVoting\App\Controllers;

use DealerVoting\App\Core\Controller;
use DealerVoting\App\Core\Database;
use DealerVoting\App\Core\Logger;
use DealerVoting\App\Core\Page;
use DealerVoting\App\Core\RateLimiter;
use DealerVoting\App\Core\Request;
use DealerVoting\App\Core\Response;
use DealerVoting\App\Services\AuditService;
use DealerVoting\App\Validators\RegistrationValidator;
use DealerVoting\Config\Config;
use PDO;
use RuntimeException;
use Throwable;

final class OwnerBootstrapController extends Controller
{
    private const LOCK_FILE = 'storage/cache/owner-bootstrap.lock';
    private const RATE_LIMIT_FILE = 'storage/cache/owner-bootstrap-rate-limit.json';
    private const MIN_TOKEN_LENGTH = 32;

    public function show(Request $request): Response
    {
        if ($response = $this->requireMethod($request, 'GET')) {
            return $response;
        }

        if (!$request->isSecure()) {
            return Response::text('HTTPS is required.', 403);
        }

        if ($this->hasTokenInQuery($request)) {
            return Response::text('Không được truyền bootstrap token qua URL.', 400);
        }

        $lockPath = $this->lockFilePath();
        if (is_file($lockPath)) {
            return Response::text('Not Found', 404);
        }

        if ($this->configuredToken() === null) {
            return $this->renderBootstrapPage(
                403,
                blockedError: 'Endpoint khởi tạo chưa được cấu hình OWNER_BOOTSTRAP_TOKEN hợp lệ trong .env.'
            );
        }

        if (!$this->ensureCacheDirectoryWritable(dirname($lockPath))) {
            return $this->renderBootstrapPage(
                500,
                blockedError: 'Thư mục lưu trạng thái khởi tạo (storage/cache) không sẵn sàng để ghi.'
            );
        }

        try {
            $availability = $this->checkBootstrapAvailability();
        } catch (Throwable $error) {
            Logger::error('Owner bootstrap availability check failed.', $error);
            return $this->renderBootstrapPage(
                500,
                blockedError: 'Không thể kết nối hoặc kiểm tra cơ sở dữ liệu. Vui lòng kiểm tra cấu hình và log hệ thống.'
            );
        }

        if ($availability === 'missing_role') {
            return $this->renderBootstrapPage(
                500,
                blockedError: 'Hệ thống chưa có vai trò OWNER. Vui lòng kiểm tra seed roles trước khi khởi tạo.'
            );
        }

        if ($availability === 'owner_exists') {
            $this->tryWriteLockFile($lockPath);
            return $this->renderBootstrapPage(
                409,
                blockedError: 'Tài khoản Owner đã tồn tại. Hệ thống không cho phép tạo thêm Owner và đã khóa endpoint này.'
            );
        }

        return $this->renderBootstrapPage(200);
    }

    public function store(Request $request): Response
    {
        if ($response = $this->requireMethod($request, 'POST')) {
            return $response;
        }

        $expectsHtml = $this->expectsHtml($request);

        if (!$request->isSecure()) {
            return $this->errorResponse(
                $expectsHtml,
                403,
                'HTTPS is required.',
                blockedError: 'Yêu cầu kết nối HTTPS để thực hiện khởi tạo tài khoản Owner.'
            );
        }

        if ($this->hasTokenInQuery($request)) {
            return $this->errorResponse(
                $expectsHtml,
                400,
                'Không được truyền bootstrap token qua URL.',
                blockedError: 'Không được truyền bootstrap token qua URL.'
            );
        }

        $lockPath = $this->lockFilePath();
        if (is_file($lockPath)) {
            return $expectsHtml ? Response::text('Not Found', 404) : $this->json(['ok' => false, 'error' => 'Not Found'], 404);
        }

        if (!$this->ensureCacheDirectoryWritable(dirname($lockPath))) {
            return $this->errorResponse(
                $expectsHtml,
                500,
                'Thư mục lưu trạng thái khởi tạo không sẵn sàng để ghi.',
                formError: 'Thư mục lưu trạng thái khởi tạo (storage/cache) không sẵn sàng để ghi.'
            );
        }

        $rateLimiter = new RateLimiter(
            $this->projectRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::RATE_LIMIT_FILE),
            5,
            300
        );
        if (!$rateLimiter->allowed(hash('sha256', 'owner-bootstrap|' . $request->ip()))) {
            return $this->errorResponse(
                $expectsHtml,
                429,
                'Quá nhiều yêu cầu. Vui lòng thử lại sau.',
                formError: 'Quá nhiều yêu cầu khởi tạo. Vui lòng chờ 5 phút rồi thử lại.'
            );
        }

        $payload = $this->extractPayload($request);
        $old = [
            'full_name' => is_string($payload['full_name']) ? trim($payload['full_name']) : '',
            'email' => is_string($payload['email']) ? strtolower(trim($payload['email'])) : '',
        ];

        if ($expectsHtml && !$this->verifyCsrfToken($request->post('_csrf_token'))) {
            return $this->renderBootstrapPage(
                403,
                errors: ['_form' => 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.'],
                old: $old
            );
        }

        $expectedToken = $this->configuredToken();
        if ($expectedToken === null) {
            return $this->errorResponse(
                $expectsHtml,
                403,
                'Endpoint khởi tạo chưa được cấu hình hợp lệ.',
                blockedError: 'Endpoint khởi tạo chưa được cấu hình OWNER_BOOTSTRAP_TOKEN hợp lệ trong .env.'
            );
        }

        $providedToken = $this->extractToken($request, $payload);
        if ($providedToken === null || !hash_equals($expectedToken, $providedToken)) {
            return $this->errorResponse(
                $expectsHtml,
                403,
                'Forbidden',
                errors: [
                    '_form' => 'Bootstrap token không chính xác hoặc bị thiếu.',
                    'bootstrap_token' => 'Vui lòng nhập đúng Bootstrap Token đã cấu hình trong .env.',
                ],
                old: $old
            );
        }

        $validated = RegistrationValidator::validate([
            'full_name' => $payload['full_name'] ?? '',
            'email' => $payload['email'] ?? '',
            'password' => $payload['password'] ?? '',
            'password_confirmation' => $payload['password_confirmation'] ?? '',
        ]);
        $old = ['full_name' => $validated['fullName'], 'email' => $validated['email']];

        if ($validated['errors'] !== []) {
            if ($expectsHtml) {
                $errors = $validated['errors'];
                $errors['_form'] = 'Dữ liệu đầu vào chưa hợp lệ. Vui lòng kiểm tra lại các trường bên dưới.';
                return $this->renderBootstrapPage(422, errors: $errors, old: $old);
            }
            return $this->json([
                'ok' => false,
                'error' => 'Dữ liệu đầu vào không hợp lệ.',
                'errors' => $validated['errors'],
            ], 422);
        }

        $db = null;
        $lockWrittenInAttempt = false;
        try {
            $db = Database::connection();
            $db->beginTransaction();

            // Lock the OWNER role row to serialize concurrent first-owner initialization attempts.
            $roleStatement = $db->prepare('SELECT id FROM roles WHERE code = :code LIMIT 1 FOR UPDATE');
            $roleStatement->execute(['code' => 'OWNER']);
            $roleId = $roleStatement->fetchColumn();
            if ($roleId === false) {
                $db->rollBack();
                return $this->errorResponse(
                    $expectsHtml,
                    500,
                    'Hệ thống chưa sẵn sàng để khởi tạo Owner.',
                    blockedError: 'Hệ thống chưa có vai trò OWNER. Vui lòng kiểm tra seed roles trước khi khởi tạo.'
                );
            }

            $ownerCheck = $db->prepare('SELECT id FROM users WHERE role_id = :role_id LIMIT 1 FOR UPDATE');
            $ownerCheck->execute(['role_id' => $roleId]);
            if ($ownerCheck->fetchColumn() !== false) {
                $db->rollBack();
                $this->tryWriteLockFile($lockPath);
                return $this->errorResponse(
                    $expectsHtml,
                    409,
                    'Tài khoản Owner đã tồn tại.',
                    blockedError: 'Tài khoản Owner đã tồn tại. Hệ thống không cho phép tạo thêm Owner và đã khóa endpoint này.'
                );
            }

            $conflictCheck = $db->prepare(
                'SELECT COUNT(*) FROM users WHERE username = :username_exact OR email = :email_exact '
                . 'OR username = :email_as_username OR email = :username_as_email'
            );
            $conflictCheck->execute([
                'username_exact' => 'dealeradmin',
                'email_exact' => $validated['email'],
                'email_as_username' => $validated['email'],
                'username_as_email' => 'dealeradmin',
            ]);
            if ((int)$conflictCheck->fetchColumn() > 0) {
                $db->rollBack();
                return $this->errorResponse(
                    $expectsHtml,
                    409,
                    'Username hoặc email đã được sử dụng.',
                    errors: [
                        '_form' => 'Username dealeradmin hoặc email này đã được sử dụng.',
                        'email' => 'Vui lòng kiểm tra lại địa chỉ email.',
                    ],
                    old: $old
                );
            }

            $insert = $db->prepare(
                'INSERT INTO users (username, role_id, full_name, email, password_hash, status) '
                . 'VALUES (:username, :role_id, :full_name, :email, :password_hash, :status)'
            );
            $insert->execute([
                'username' => 'dealeradmin',
                'role_id' => $roleId,
                'full_name' => $validated['fullName'],
                'email' => $validated['email'],
                'password_hash' => password_hash($validated['password'], PASSWORD_DEFAULT),
                'status' => 'ACTIVE',
            ]);
            $ownerId = (int)$db->lastInsertId();

            AuditService::record(
                $db,
                null,
                'OWNER_BOOTSTRAPPED',
                'user',
                $ownerId,
                null,
                ['username' => 'dealeradmin', 'role' => 'OWNER', 'status' => 'ACTIVE']
            );

            $this->writeLockFileOrFail($lockPath);
            $lockWrittenInAttempt = true;

            $db->commit();
        } catch (Throwable $error) {
            if ($db instanceof PDO && $db->inTransaction()) {
                $db->rollBack();
            }
            if ($lockWrittenInAttempt && is_file($lockPath)) {
                try {
                    if (!unlink($lockPath)) {
                        Logger::error('Failed to remove owner bootstrap lock file after transaction rollback.');
                    }
                } catch (Throwable $cleanupError) {
                    Logger::error('Failed to remove owner bootstrap lock file after transaction rollback.', $cleanupError);
                }
            }
            Logger::error('Owner bootstrap failed.', $error);
            return $this->errorResponse(
                $expectsHtml,
                500,
                'Không thể khởi tạo tài khoản Owner.',
                formError: 'Không thể khởi tạo tài khoản Owner do lỗi cơ sở dữ liệu hoặc lưu trạng thái khóa. Vui lòng kiểm tra log hệ thống.',
                old: $old
            );
        }

        unset($validated, $payload, $providedToken, $expectedToken);

        if ($expectsHtml) {
            return $this->renderBootstrapPage(
                201,
                success: 'Khởi tạo tài khoản Owner (username: dealeradmin) thành công. Endpoint đã bị khóa tự động bằng lock file.'
            );
        }

        return $this->json([
            'ok' => true,
            'message' => 'Khởi tạo tài khoản Owner thành công. Endpoint đã bị vô hiệu hóa (one-time). Hãy xóa app/Controllers/OwnerBootstrapController.php, app/Views/auth/bootstrap_owner.php khỏi hosting và xóa OWNER_BOOTSTRAP_TOKEN khỏi .env.',
            'username' => 'dealeradmin',
        ], 201);
    }

    private function projectRoot(): string
    {
        return defined('PROJECT_ROOT') ? (string)PROJECT_ROOT : dirname(__DIR__, 2);
    }

    private function lockFilePath(): string
    {
        return $this->projectRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::LOCK_FILE);
    }

    private function configuredToken(): ?string
    {
        $expectedToken = Config::get('OWNER_BOOTSTRAP_TOKEN');
        if (!is_string($expectedToken)) {
            return null;
        }
        $trimmed = trim($expectedToken);
        return strlen($trimmed) >= self::MIN_TOKEN_LENGTH ? $trimmed : null;
    }

    private function hasTokenInQuery(Request $request): bool
    {
        return $request->query('bootstrap_token') !== null || $request->query('token') !== null;
    }

    private function expectsHtml(Request $request): bool
    {
        if ($request->header('X-Bootstrap-Token') !== null || $request->header('Authorization') !== null) {
            return false;
        }
        $contentType = strtolower($request->header('Content-Type') ?? '');
        if (str_contains($contentType, 'application/json')) {
            return false;
        }
        if ($request->post('_csrf_token') !== null) {
            return true;
        }
        $accept = strtolower($request->header('Accept') ?? '');
        return str_contains($accept, 'text/html');
    }

    private function checkBootstrapAvailability(): string
    {
        $db = Database::connection();
        $roleStatement = $db->prepare('SELECT id FROM roles WHERE code = :code LIMIT 1');
        $roleStatement->execute(['code' => 'OWNER']);
        $roleId = $roleStatement->fetchColumn();
        if ($roleId === false) {
            return 'missing_role';
        }

        $ownerCheck = $db->prepare('SELECT id FROM users WHERE role_id = :role_id LIMIT 1');
        $ownerCheck->execute(['role_id' => $roleId]);
        return $ownerCheck->fetchColumn() !== false ? 'owner_exists' : 'available';
    }

    /** @return array<string, mixed> */
    private function extractPayload(Request $request): array
    {
        $payload = [
            'full_name' => $request->post('full_name'),
            'email' => $request->post('email'),
            'password' => $request->post('password'),
            'password_confirmation' => $request->post('password_confirmation'),
            'bootstrap_token' => $request->post('bootstrap_token'),
        ];

        $contentType = strtolower($request->header('Content-Type') ?? '');
        if (!str_contains($contentType, 'application/json')) {
            return $payload;
        }

        $raw = file_get_contents('php://input', false, null, 0, 16384);
        if (!is_string($raw) || trim($raw) === '') {
            return $payload;
        }

        try {
            $decoded = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return $payload;
        }

        if (!is_array($decoded)) {
            return $payload;
        }

        foreach (['full_name', 'email', 'password', 'password_confirmation', 'bootstrap_token'] as $key) {
            if ($payload[$key] === null && array_key_exists($key, $decoded)) {
                $payload[$key] = $decoded[$key];
            }
        }

        return $payload;
    }

    /** @param array<string, mixed> $payload */
    private function extractToken(Request $request, array $payload): ?string
    {
        $headerToken = $request->header('X-Bootstrap-Token');
        if (is_string($headerToken) && trim($headerToken) !== '') {
            return trim($headerToken);
        }

        $authorization = $request->header('Authorization');
        if (is_string($authorization) && preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches) === 1) {
            $bearer = trim($matches[1]);
            if ($bearer !== '') {
                return $bearer;
            }
        }

        $postToken = $payload['bootstrap_token'] ?? null;
        if (is_string($postToken) && trim($postToken) !== '') {
            return trim($postToken);
        }

        return null;
    }

    private function ensureCacheDirectoryWritable(string $directory): bool
    {
        try {
            if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
                Logger::error('Owner bootstrap cache directory could not be created.');
                return false;
            }
            if (!is_writable($directory)) {
                Logger::error('Owner bootstrap cache directory is not writable.');
                return false;
            }
            return true;
        } catch (Throwable $error) {
            Logger::error('Owner bootstrap cache directory check failed.', $error);
            return false;
        }
    }

    private function writeLockFileOrFail(string $lockPath): void
    {
        $bytes = file_put_contents($lockPath, 'locked_at=' . gmdate('Y-m-d\TH:i:s\Z') . PHP_EOL, LOCK_EX);
        if ($bytes === false) {
            throw new RuntimeException('Unable to write owner bootstrap lock file.');
        }
        if (!chmod($lockPath, 0600)) {
            if (is_file($lockPath)) {
                try {
                    if (!unlink($lockPath)) {
                        Logger::error('Failed to remove owner bootstrap lock file after chmod failure.');
                    }
                } catch (Throwable $cleanupError) {
                    Logger::error('Failed to remove owner bootstrap lock file after chmod failure.', $cleanupError);
                }
            }
            throw new RuntimeException('Unable to set permissions on owner bootstrap lock file.');
        }
    }

    private function tryWriteLockFile(string $lockPath): void
    {
        try {
            $this->writeLockFileOrFail($lockPath);
        } catch (Throwable $error) {
            Logger::error('Failed to write owner bootstrap lock file for existing owner.', $error);
        }
    }

    /** @param array<string, string> $errors @param array{full_name:string,email:string} $old */
    private function renderBootstrapPage(
        int $status,
        array $errors = [],
        array $old = ['full_name' => '', 'email' => ''],
        ?string $success = null,
        ?string $blockedError = null
    ): Response {
        $html = Page::render('auth/bootstrap_owner', [
            'errors' => $errors,
            'old' => $old,
            'success' => $success,
            'blockedError' => $blockedError,
            'csrf' => $this->csrfToken(),
        ], 'Khởi tạo Owner · Dealer Voting');

        return new Response($html, $status, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @param array<string, string> $errors @param array{full_name:string,email:string} $old */
    private function errorResponse(
        bool $expectsHtml,
        int $status,
        string $jsonError,
        ?string $formError = null,
        ?string $blockedError = null,
        array $errors = [],
        array $old = ['full_name' => '', 'email' => '']
    ): Response {
        if ($expectsHtml) {
            if ($formError !== null && !isset($errors['_form'])) {
                $errors['_form'] = $formError;
            }
            return $this->renderBootstrapPage(
                $status,
                errors: $errors,
                old: $old,
                blockedError: $blockedError
            );
        }

        $payload = ['ok' => false, 'error' => $jsonError];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }
        return $this->json($payload, $status);
    }

    /** @param array<string, mixed> $payload */
    private function json(array $payload, int $status = 200): Response
    {
        return new Response(
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $status,
            [
                'Content-Type' => 'application/json; charset=utf-8',
                'Cache-Control' => 'no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
