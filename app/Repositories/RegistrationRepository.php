<?php

declare(strict_types=1);

namespace DealerVoting\App\Repositories;

use DealerVoting\App\Services\AuditService;
use PDO;
use RuntimeException;

final class RegistrationRepository
{
    public function __construct(private readonly PDO $db) {}

    public function register(string $fullName, string $email, string $passwordHash): int
    {
        $this->db->beginTransaction();
        try {
            $role = $this->db->prepare("SELECT id FROM roles WHERE code = 'MEMBER' LIMIT 1");
            $role->execute();
            $roleId = $role->fetchColumn();
            if ($roleId === false) throw new RuntimeException('MEMBER role is not configured.');

            $insert = $this->db->prepare(
                'INSERT INTO users (role_id, full_name, email, password_hash, status, email_verified_at) '
                . 'VALUES (:role_id, :full_name, :email, :password_hash, :status, NULL)'
            );
            $insert->execute([
                'role_id' => $roleId,
                'full_name' => $fullName,
                'email' => $email,
                'password_hash' => $passwordHash,
                'status' => 'PENDING_APPROVAL',
            ]);
            $userId = (int)$this->db->lastInsertId();
            AuditService::record($this->db, null, 'USER_REGISTERED', 'user', $userId, null, [
                'status' => 'PENDING_APPROVAL',
                'role' => 'MEMBER',
                'email' => $email,
            ]);
            $this->db->commit();
            return $userId;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
