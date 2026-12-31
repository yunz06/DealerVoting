<?php

declare(strict_types=1);

namespace DealerVoting\App\Controllers;

use DealerVoting\App\Core\Controller;
use DealerVoting\App\Core\Database;
use DealerVoting\App\Core\Logger;
use DealerVoting\App\Core\RateLimiter;
use DealerVoting\App\Core\Request;
use DealerVoting\App\Core\Response;
use DealerVoting\App\Services\AuditService;
use DealerVoting\App\Validators\RegistrationValidator;
use DealerVoting\Config\Config;
use PDO;
use Throwable;

final class OwnerBootstrapController extends Controller
{
    private const LOCK_FILE = 'storage/cache/owner-bootstrap.lock';
    private const RATE_LIMIT_FILE = 'storage/cache/owner-bootstrap-rate-limit.json';
    private const MIN_TOKEN_LENGTH = 32;

    public function store(Request $request): Response
    {
        if ($response = $this->requireMethod($request, 'POST')) {
            return $response;
        }

        if (!$request->isSecure()) {
            return $this->json(['ok' => false, 'error' => 'HTTPS is required.'], 403);
        }

        $root = defined('PROJECT_ROOT') ? (string)PROJECT_ROOT : dirname(__DIR__, 2);
        $lockPath = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::LOCK_FILE);
        if (is_file($lockPath)) {
            return $this->json(['ok' => false, 'error' => 'Not Found'], 404);
        }

        $rateLimiter = new RateLimiter(
            $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::RATE_LIMIT_FILE),
            5,
            300
        );
        if (!$rateLimiter->allowed(hash('sha256', 'owner-bootstrap|' . $request->ip()))) {
            return $this->json(['ok' => false, 'error' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau.'], 429);
        }

        $expectedToken = Config::get('OWNER_BOOTSTRAP_TOKEN');
        if (!is_string($expectedToken)) {
            return $this->json(['ok' => false, 'error' => 'Endpoint khởi tạo chưa được cấu hình.'], 403);
        }
        $expectedToken = trim($expectedToken);
        if (strlen($expectedToken) < self::MIN_TOKEN_LENGTH) {
            return $this->json(['ok' => false, 'error' => 'Endpoint khởi tạo chưa được cấu hình hợp lệ.'], 403);
        }

        $providedToken = $this->extractToken($request);
        if ($providedToken === null || !hash_equals($expectedToken, $providedToken)) {
            return $this->json(['ok' => false, 'error' => 'Forbidden'], 403);
        }

        $payload = $this->extractPayload($request);

        $validated = RegistrationValidator::validate([
            'full_name' => $payload['full_name'] ?? '',
            'email' => $payload['email'] ?? '',
            'password' => $payload['password'] ?? '',
            'password_confirmation' => $payload['password_confirmation'] ?? '',
        ]);
        if ($validated['errors'] !== []) {
            return $this->json([
                'ok' => false,
                'error' => 'Dữ liệu đầu vào không hợp lệ.',
                'errors' => $validated['errors'],
            ], 422);
        }

        if (!$this->ensureCacheDirectoryWritable(dirname($lockPath))) {
            return $this->json(['ok' => false, 'error' => 'Thư mục lưu trạng thái khởi tạo không sẵn sàng để ghi.'], 500);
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
                return $this->json(['ok' => false, 'error' => 'Hệ thống chưa sẵn sàng để khởi tạo Owner.'], 500);
            }

            $ownerCheck = $db->prepare('SELECT id FROM users WHERE role_id = :role_id LIMIT 1 FOR UPDATE');
            $ownerCheck->execute(['role_id' => $roleId]);
            if ($ownerCheck->fetchColumn() !== false) {
                $db->rollBack();
                $this->tryWriteLockFile($lockPath);
                return $this->json(['ok' => false, 'error' => 'Tài khoản Owner đã tồn tại.'], 409);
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
                return $this->json(['ok' => false, 'error' => 'Username hoặc email đã được sử dụng.'], 409);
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
            return $this->json(['ok' => false, 'error' => 'Không thể khởi tạo tài khoản Owner.'], 500);
        }

        unset($validated, $payload);

        return $this->json([
            'ok' => true,
            'message' => 'Khởi tạo tài khoản Owner thành công. Endpoint đã bị vô hiệu hóa (one-time). Hãy xóa app/Controllers/OwnerBootstrapController.php khỏi hosting và xóa OWNER_BOOTSTRAP_TOKEN khỏi .env.',
            'username' => 'dealeradmin',
        ], 201);
    }

    /** @return array<string, mixed> */
    private function extractPayload(Request $request): array
    {
        $payload = [
            'full_name' => $request->input('full_name'),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'password_confirmation' => $request->input('password_confirmation'),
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

        foreach (['full_name', 'email', 'password', 'password_confirmation'] as $key) {
            if ($payload[$key] === null && array_key_exists($key, $decoded)) {
                $payload[$key] = $decoded[$key];
            }
        }

        return $payload;
    }

    private function extractToken(Request $request): ?string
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
            throw new \RuntimeException('Unable to write owner bootstrap lock file.');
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
            throw new \RuntimeException('Unable to set permissions on owner bootstrap lock file.');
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
