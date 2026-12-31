<?php

declare(strict_types=1);

namespace DealerVoting\App\Services;

use PDO;
use RuntimeException;

final class AccountService
{
    public function __construct(private readonly PDO $db) {}

    public function users(string $search = '', string $status = '', string $role = ''): array
    {
        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = '(u.full_name LIKE :search_name OR u.email LIKE :search_email OR u.username LIKE :search_username)';
            $params['search_name'] = '%' . $search . '%';
            $params['search_email'] = '%' . $search . '%';
            $params['search_username'] = '%' . $search . '%';
        }
        if (in_array($status, ['PENDING_APPROVAL', 'ACTIVE', 'REJECTED', 'SUSPENDED'], true)) {
            $where[] = 'u.status = :status';
            $params['status'] = $status;
        }
        if (in_array($role, ['OWNER', 'MANAGER', 'MEMBER'], true)) {
            $where[] = 'r.code = :role';
            $params['role'] = $role;
        }
        $sql = 'SELECT u.id, u.username, u.full_name, u.email, u.status, u.created_at, u.last_login_at, r.code AS role_code '
            . 'FROM users u INNER JOIN roles r ON r.id = u.role_id';
        if ($where !== []) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY CASE u.status WHEN \'PENDING_APPROVAL\' THEN 0 WHEN \'ACTIVE\' THEN 1 WHEN \'SUSPENDED\' THEN 2 ELSE 3 END, u.created_at DESC LIMIT 300';
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function review(int $actorId, int $targetId, string $action, string $reason = ''): void
    {
        if (!in_array($action, ['approve', 'reject'], true)) throw new RuntimeException('Thao tác không hợp lệ.');
        $this->db->beginTransaction();
        try {
            $this->assertOwner($actorId);
            $target = $this->lockUser($targetId);
            if ($target['status'] !== 'PENDING_APPROVAL') throw new RuntimeException('Tài khoản không còn ở trạng thái chờ duyệt.');
            if ($action === 'approve') {
                $this->db->prepare("UPDATE users SET status = 'ACTIVE', approved_by = :actor, approved_at = UTC_TIMESTAMP(), rejected_by = NULL, rejected_at = NULL, rejection_reason = NULL WHERE id = :id")
                    ->execute(['actor' => $actorId, 'id' => $targetId]);
                AuditService::record($this->db, $actorId, 'USER_APPROVED', 'user', $targetId, ['status' => $target['status']], ['status' => 'ACTIVE']);
            } else {
                $reason = trim($reason);
                $this->db->prepare("UPDATE users SET status = 'REJECTED', rejected_by = :actor, rejected_at = UTC_TIMESTAMP(), rejection_reason = :reason WHERE id = :id")
                    ->execute(['actor' => $actorId, 'reason' => $reason !== '' ? $reason : null, 'id' => $targetId]);
                AuditService::record($this->db, $actorId, 'USER_REJECTED', 'user', $targetId, ['status' => $target['status']], ['status' => 'REJECTED', 'reason' => $reason]);
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function suspend(int $actorId, int $targetId, string $reason = ''): void
    {
        $this->db->beginTransaction();
        try {
            $this->assertOwner($actorId);
            if ($actorId === $targetId) throw new RuntimeException('Bạn không thể tự khóa tài khoản của mình.');
            $target = $this->lockUser($targetId);
            if ($target['status'] !== 'ACTIVE') throw new RuntimeException('Chỉ có thể khóa tài khoản đang hoạt động.');
            if ($target['role_code'] === 'OWNER') $this->protectLastOwner();
            $reason = trim($reason);
            $this->db->prepare("UPDATE users SET status = 'SUSPENDED', suspended_at = UTC_TIMESTAMP(), suspension_reason = :reason WHERE id = :id")
                ->execute(['reason' => $reason !== '' ? $reason : null, 'id' => $targetId]);
            AuditService::record($this->db, $actorId, 'USER_SUSPENDED', 'user', $targetId, ['status' => 'ACTIVE'], ['status' => 'SUSPENDED', 'reason' => $reason]);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function reactivate(int $actorId, int $targetId): void
    {
        $this->db->beginTransaction();
        try {
            $this->assertOwner($actorId);
            $target = $this->lockUser($targetId);
            if ($target['status'] !== 'SUSPENDED') throw new RuntimeException('Chỉ có thể kích hoạt lại tài khoản đang bị khóa.');
            $this->db->prepare("UPDATE users SET status = 'ACTIVE', suspended_at = NULL, suspension_reason = NULL WHERE id = :id")
                ->execute(['id' => $targetId]);
            AuditService::record($this->db, $actorId, 'USER_REACTIVATED', 'user', $targetId, ['status' => 'SUSPENDED'], ['status' => 'ACTIVE']);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function setManager(int $actorId, int $targetId, bool $grant): void
    {
        $this->db->beginTransaction();
        try {
            $this->assertOwner($actorId);
            $target = $this->lockUser($targetId);
            if ($target['role_code'] === 'OWNER') throw new RuntimeException('Không thể thay đổi quyền Owner bằng chức năng này.');
            if ($target['status'] !== 'ACTIVE') throw new RuntimeException('Chỉ tài khoản đang hoạt động mới được thay đổi quyền.');
            $newRole = $grant ? 'MANAGER' : 'MEMBER';
            if ($target['role_code'] === $newRole) throw new RuntimeException('Tài khoản đã có quyền này.');
            if (!in_array($target['role_code'], ['MEMBER', 'MANAGER'], true)) throw new RuntimeException('Vai trò hiện tại không hợp lệ.');
            $roleStatement = $this->db->prepare('SELECT id FROM roles WHERE code = :code LIMIT 1');
            $roleStatement->execute(['code' => $newRole]);
            $roleId = $roleStatement->fetchColumn();
            if ($roleId === false) throw new RuntimeException('Không tìm thấy vai trò đích.');
            $this->db->prepare('UPDATE users SET role_id = :role_id WHERE id = :id')->execute(['role_id' => $roleId, 'id' => $targetId]);
            AuditService::record($this->db, $actorId, $grant ? 'MANAGER_GRANTED' : 'MANAGER_REVOKED', 'user', $targetId, ['role' => $target['role_code']], ['role' => $newRole]);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function assertOwner(int $actorId): void
    {
        $statement = $this->db->prepare('SELECT r.code, u.status FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE u.id = :id FOR UPDATE');
        $statement->execute(['id' => $actorId]);
        $actor = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($actor) || $actor['code'] !== 'OWNER' || $actor['status'] !== 'ACTIVE') {
            throw new RuntimeException('Bạn không có quyền thực hiện thao tác này.');
        }
    }

    private function lockUser(int $targetId): array
    {
        $statement = $this->db->prepare('SELECT u.id, u.status, r.code AS role_code FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE u.id = :id FOR UPDATE');
        $statement->execute(['id' => $targetId]);
        $target = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($target)) throw new RuntimeException('Không tìm thấy tài khoản.');
        return $target;
    }

    private function protectLastOwner(): void
    {
        // Lock all active Owner rows to serialize concurrent administrative changes.
        $statement = $this->db->query("SELECT u.id FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.code = 'OWNER' AND u.status = 'ACTIVE' FOR UPDATE");
        $owners = $statement->fetchAll(PDO::FETCH_COLUMN);
        if (count($owners) <= 1) throw new RuntimeException('Không thể khóa Owner đang hoạt động cuối cùng.');
    }
}
