<?php

declare(strict_types=1);

namespace DealerVoting\App\Repositories;

use PDO;

final class PollRepository
{
    public function __construct(private readonly PDO $db) {}

    public function listForUser(int $userId, string $role, string $status = ''): array
    {
        $where = [];
        $params = ['select_user_id' => $userId];
        if ($role === 'MEMBER') {
            $params['filter_user_id'] = $userId;
            $where[] = "(p.status = 'OPEN' OR (p.status IN ('CLOSED','CANCELLED') AND EXISTS (SELECT 1 FROM votes vx WHERE vx.poll_id = p.id AND vx.user_id = :filter_user_id)))";
        }
        if ($status !== '' && in_array($status, ['DRAFT', 'OPEN', 'CLOSED', 'CANCELLED'], true)) {
            $where[] = 'p.status = :status';
            $params['status'] = $status;
        }
        $sql = 'SELECT p.id, p.title, p.description, p.status, p.ends_at, p.opened_at, p.closed_at, p.created_at, '
            . '(SELECT COUNT(*) FROM poll_options po WHERE po.poll_id = p.id) AS option_count, '
            . '(SELECT COUNT(*) FROM votes v WHERE v.poll_id = p.id) AS vote_count, '
            . '(SELECT v.option_id FROM votes v WHERE v.poll_id = p.id AND v.user_id = :select_user_id LIMIT 1) AS my_option_id '
            . 'FROM polls p';
        if ($where !== []) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= " ORDER BY CASE p.status WHEN 'OPEN' THEN 0 WHEN 'DRAFT' THEN 1 WHEN 'CLOSED' THEN 2 ELSE 3 END, p.created_at DESC";
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $pollId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT p.*, u.full_name AS creator_name FROM polls p INNER JOIN users u ON u.id = p.created_by WHERE p.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $pollId]);
        $poll = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($poll) ? $poll : null;
    }

    public function options(int $pollId): array
    {
        $statement = $this->db->prepare('SELECT id, poll_id, label, description, sort_order FROM poll_options WHERE poll_id = :id ORDER BY sort_order, id');
        $statement->execute(['id' => $pollId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function currentVote(int $pollId, int $userId): ?array
    {
        $statement = $this->db->prepare('SELECT id, option_id, created_at, updated_at FROM votes WHERE poll_id = :poll_id AND user_id = :user_id LIMIT 1');
        $statement->execute(['poll_id' => $pollId, 'user_id' => $userId]);
        $vote = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($vote) ? $vote : null;
    }

    public function results(int $pollId): array
    {
        $statement = $this->db->prepare(
            'SELECT po.id, po.label, po.description, po.sort_order, COUNT(v.id) AS vote_count '
            . 'FROM poll_options po LEFT JOIN votes v ON v.poll_id = po.poll_id AND v.option_id = po.id '
            . 'WHERE po.poll_id = :poll_id GROUP BY po.id, po.label, po.description, po.sort_order ORDER BY po.sort_order, po.id'
        );
        $statement->execute(['poll_id' => $pollId]);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $total = array_sum(array_map(static fn (array $row): int => (int)$row['vote_count'], $rows));
        foreach ($rows as &$row) {
            $count = (int)$row['vote_count'];
            $row['percentage'] = $total > 0 ? round(($count / $total) * 100, 1) : 0.0;
        }
        unset($row);
        return ['options' => $rows, 'total' => $total];
    }

    public function participants(int $pollId): array
    {
        $statement = $this->db->prepare(
            'SELECT u.id AS user_id, u.full_name, u.email, v.option_id, po.label AS option_label, v.created_at, v.updated_at '
            . 'FROM votes v INNER JOIN users u ON u.id = v.user_id '
            . 'INNER JOIN poll_options po ON po.id = v.option_id AND po.poll_id = v.poll_id '
            . 'WHERE v.poll_id = :poll_id ORDER BY v.created_at DESC'
        );
        $statement->execute(['poll_id' => $pollId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function memberHistory(int $userId): array
    {
        // Show every original submission and subsequent change, scoped strictly to this member.
        $statement = $this->db->prepare(
            'SELECT l.id, l.poll_id, p.title, p.status, old_option.label AS old_label, '
            . 'new_option.label AS new_label, l.changed_at '
            . 'FROM vote_change_logs l '
            . 'INNER JOIN polls p ON p.id = l.poll_id '
            . 'LEFT JOIN poll_options old_option ON old_option.id = l.old_option_id AND old_option.poll_id = l.poll_id '
            . 'INNER JOIN poll_options new_option ON new_option.id = l.new_option_id AND new_option.poll_id = l.poll_id '
            . 'WHERE l.user_id = :user_id ORDER BY l.changed_at DESC, l.id DESC LIMIT 500'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function adminHistory(int $pollId): array
    {
        $statement = $this->db->prepare(
            'SELECT l.id, l.vote_id, l.user_id, u.full_name, u.email, old_option.label AS old_label, '
            . 'new_option.label AS new_label, l.changed_at '
            . 'FROM vote_change_logs l INNER JOIN users u ON u.id = l.user_id '
            . 'LEFT JOIN poll_options old_option ON old_option.id = l.old_option_id AND old_option.poll_id = l.poll_id '
            . 'INNER JOIN poll_options new_option ON new_option.id = l.new_option_id AND new_option.poll_id = l.poll_id '
            . 'WHERE l.poll_id = :poll_id ORDER BY l.changed_at DESC, l.id DESC'
        );
        $statement->execute(['poll_id' => $pollId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function administrativeHistory(): array
    {
        $statement = $this->db->query(
            'SELECT l.id, l.poll_id, p.title AS poll_title, l.user_id, u.full_name, u.email, '
            . 'old_option.label AS old_label, new_option.label AS new_label, l.changed_at '
            . 'FROM vote_change_logs l INNER JOIN polls p ON p.id = l.poll_id '
            . 'INNER JOIN users u ON u.id = l.user_id '
            . 'LEFT JOIN poll_options old_option ON old_option.id = l.old_option_id AND old_option.poll_id = l.poll_id '
            . 'INNER JOIN poll_options new_option ON new_option.id = l.new_option_id AND new_option.poll_id = l.poll_id '
            . 'ORDER BY l.changed_at DESC, l.id DESC LIMIT 300'
        );
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function auditLogs(int $limit = 100): array
    {
        $limit = max(1, min(250, $limit));
        $statement = $this->db->query(
            'SELECT a.id, a.action, a.entity_type, a.entity_id, a.before_data, a.after_data, a.created_at, '
            . 'u.full_name AS actor_name FROM audit_logs a LEFT JOIN users u ON u.id = a.actor_user_id '
            . 'ORDER BY a.created_at DESC, a.id DESC LIMIT ' . $limit
        );
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function archivedHistory(string $search = '', string $status = ''): array
    {
        $where = ["p.status IN ('CLOSED', 'CANCELLED')"];
        $params = [];
        if ($search !== '') { $where[] = 'p.title LIKE :search'; $params['search'] = '%' . $search . '%'; }
        if (in_array($status, ['CLOSED', 'CANCELLED'], true)) { $where[] = 'p.status = :status'; $params['status'] = $status; }
        $sql = 'SELECT p.id, p.title, p.description, p.status, p.opened_at, p.closed_at, p.cancelled_at, u.full_name AS creator_name, (SELECT COUNT(*) FROM poll_options po WHERE po.poll_id = p.id) AS option_count, (SELECT COUNT(*) FROM votes v WHERE v.poll_id = p.id) AS vote_count FROM polls p INNER JOIN users u ON u.id = p.created_by WHERE ' . implode(' AND ', $where) . ' ORDER BY COALESCE(p.closed_at, p.cancelled_at, p.updated_at) DESC, p.id DESC LIMIT 100';
        $statement = $this->db->prepare($sql); $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
