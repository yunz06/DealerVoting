<?php

declare(strict_types=1);

namespace DealerVoting\App\Repositories;

use DealerVoting\App\Services\AuditService;
use PDO;

final class AuthenticationRepository
{
    public function __construct(private readonly PDO $db) {}

    public function findByLogin(string $login): ?array
    {
        $identifier = strtolower(trim($login));
        $stmt = $this->db->prepare(
            'SELECT u.id, u.username, u.full_name, u.email, u.password_hash, u.status, r.code AS role_code '
            . 'FROM users u INNER JOIN roles r ON r.id = u.role_id '
            . 'WHERE u.email = :identifier_email OR u.username = :identifier_username LIMIT 2'
        );
        $stmt->execute(['identifier_email' => $identifier, 'identifier_username' => $identifier]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // A login identifier must resolve to exactly one account. This also fails closed
        // if legacy data contains a cross-column email/username collision.
        return count($rows) === 1 ? $rows[0] : null;
    }

    public function recordLogin(int $userId): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE id = :id');
            $stmt->execute(['id' => $userId]);
            AuditService::record($this->db, $userId, 'USER_LOGIN', 'user', $userId);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
