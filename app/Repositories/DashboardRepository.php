<?php

declare(strict_types=1);

namespace DealerVoting\App\Repositories;

use PDO;

final class DashboardRepository
{
    public function __construct(private readonly PDO $db) {}

    public function summary(int $userId, string $role): array
    {
        $open = (int)$this->db->query("SELECT COUNT(*) FROM polls WHERE status = 'OPEN' AND (ends_at IS NULL OR ends_at > UTC_TIMESTAMP())")->fetchColumn();
        $participatedStatement = $this->db->prepare('SELECT COUNT(*) FROM votes WHERE user_id = :user_id');
        $participatedStatement->execute(['user_id' => $userId]);
        $participated = (int)$participatedStatement->fetchColumn();
        $closedStatement = $this->db->prepare(
            "SELECT COUNT(*) FROM polls p WHERE p.status IN ('CLOSED','CANCELLED') "
            . ($role === 'MEMBER' ? 'AND EXISTS (SELECT 1 FROM votes v WHERE v.poll_id = p.id AND v.user_id = :user_id)' : '')
        );
        $closedStatement->execute($role === 'MEMBER' ? ['user_id' => $userId] : []);
        $closed = (int)$closedStatement->fetchColumn();
        $pending = 0;
        if ($role === 'OWNER') {
            $pending = (int)$this->db->query("SELECT COUNT(*) FROM users WHERE status = 'PENDING_APPROVAL'")->fetchColumn();
        }
        $managed = 0;
        if (in_array($role, ['OWNER', 'MANAGER'], true)) {
            $managed = (int)$this->db->query("SELECT COUNT(*) FROM polls WHERE status IN ('DRAFT','OPEN')")->fetchColumn();
        }
        return ['open' => $open, 'participated' => $participated, 'closed' => $closed, 'pending' => $pending, 'managed' => $managed];
    }
}
