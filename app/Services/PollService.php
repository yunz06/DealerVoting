<?php

declare(strict_types=1);

namespace DealerVoting\App\Services;

use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;

final class PollService
{
    public function __construct(private readonly PDO $db) {}

    /** @param list<array{label:string,description?:string}> $options */
    public function create(int $actorId, string $title, string $description, array $options, string $deadlineLocal, string $timezone): int
    {
        $title = trim($title);
        $description = trim($description);
        $cleanOptions = $this->cleanOptions($options);
        $deadline = $this->toUtc($deadlineLocal, $timezone);
        if ($title === '' || mbLength($title) > 255) throw new RuntimeException('Tiêu đề cuộc biểu quyết phải có từ 1 đến 255 ký tự.');
        if (count($cleanOptions) < 2) throw new RuntimeException('Một cuộc biểu quyết cần ít nhất hai lựa chọn.');

        $this->db->beginTransaction();
        try {
            $poll = $this->db->prepare('INSERT INTO polls (title, description, status, created_by, ends_at) VALUES (:title, :description, \'DRAFT\', :actor, :ends_at)');
            $poll->execute(['title' => $title, 'description' => $description !== '' ? $description : null, 'actor' => $actorId, 'ends_at' => $deadline]);
            $pollId = (int)$this->db->lastInsertId();
            $this->insertOptions($pollId, $cleanOptions);
            AuditService::record($this->db, $actorId, 'POLL_CREATED', 'poll', $pollId, null, ['title' => $title, 'status' => 'DRAFT', 'option_count' => count($cleanOptions), 'ends_at' => $deadline]);
            $this->db->commit();
            return $pollId;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /** @param list<array{label:string,description?:string}> $options */
    public function update(int $actorId, int $pollId, string $title, string $description, array $options, string $deadlineLocal, string $timezone): void
    {
        $title = trim($title);
        $description = trim($description);
        $cleanOptions = $this->cleanOptions($options);
        $deadline = $this->toUtc($deadlineLocal, $timezone);
        if ($title === '' || mbLength($title) > 255) throw new RuntimeException('Tiêu đề không hợp lệ.');
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('SELECT * FROM polls WHERE id = :id FOR UPDATE');
            $statement->execute(['id' => $pollId]);
            $poll = $statement->fetch(PDO::FETCH_ASSOC);
            if (!is_array($poll)) throw new RuntimeException('Không tìm thấy cuộc biểu quyết.');
            if (!in_array($poll['status'], ['DRAFT', 'OPEN'], true)) throw new RuntimeException('Cuộc biểu quyết đã kết thúc hoặc bị hủy, không thể chỉnh sửa.');

            $before = ['title' => $poll['title'], 'description' => $poll['description'], 'ends_at' => $poll['ends_at'], 'status' => $poll['status']];
            $hasVotes = $this->countVotes($pollId) > 0;
            if ($poll['status'] === 'DRAFT') {
                if (count($cleanOptions) < 2) throw new RuntimeException('Một cuộc biểu quyết cần ít nhất hai lựa chọn.');
                $this->db->prepare('DELETE FROM poll_options WHERE poll_id = :id')->execute(['id' => $pollId]);
                $this->insertOptions($pollId, $cleanOptions);
            } elseif (!$hasVotes && $cleanOptions !== []) {
                // OPEN poll options remain immutable after opening. Even without votes,
                // changing them is intentionally disallowed to keep published choices stable.
                throw new RuntimeException('Không thể thay đổi lựa chọn sau khi cuộc biểu quyết đã mở.');
            }

            $update = $this->db->prepare('UPDATE polls SET title = :title, description = :description, ends_at = :ends_at WHERE id = :id');
            $update->execute(['title' => $title, 'description' => $description !== '' ? $description : null, 'ends_at' => $deadline, 'id' => $pollId]);
            $after = ['title' => $title, 'description' => $description !== '' ? $description : null, 'ends_at' => $deadline, 'status' => $poll['status']];
            $revision = $this->db->prepare('INSERT INTO poll_revisions (poll_id, changed_by, before_data, after_data) VALUES (:poll, :actor, :before, :after)');
            $revision->execute([
                'poll' => $pollId,
                'actor' => $actorId,
                'before' => json_encode($before, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'after' => json_encode($after, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);
            AuditService::record($this->db, $actorId, 'POLL_UPDATED', 'poll', $pollId, $before, $after);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function open(int $actorId, int $pollId): void
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('SELECT * FROM polls WHERE id = :id FOR UPDATE');
            $statement->execute(['id' => $pollId]);
            $poll = $statement->fetch(PDO::FETCH_ASSOC);
            if (!is_array($poll) || $poll['status'] !== 'DRAFT') throw new RuntimeException('Chỉ có thể mở cuộc biểu quyết ở trạng thái bản nháp.');
            if (empty($poll['ends_at']) || strtotime((string)$poll['ends_at'] . ' UTC') <= time()) throw new RuntimeException('Hạn kết thúc phải nằm trong tương lai.');
            if ($this->countOptions($pollId) < 2) throw new RuntimeException('Cần ít nhất hai lựa chọn trước khi mở.');
            $this->db->prepare("UPDATE polls SET status = 'OPEN', opened_by = :actor, opened_at = UTC_TIMESTAMP() WHERE id = :id")
                ->execute(['actor' => $actorId, 'id' => $pollId]);
            AuditService::record($this->db, $actorId, 'POLL_OPENED', 'poll', $pollId, ['status' => 'DRAFT'], ['status' => 'OPEN']);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function closeExpired(): int
    {
        $this->db->beginTransaction();
        try {
            $due = $this->db->query("SELECT id FROM polls WHERE status = 'OPEN' AND ends_at IS NOT NULL AND ends_at <= UTC_TIMESTAMP() FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
            $close = $this->db->prepare("UPDATE polls SET status = 'CLOSED', closed_at = COALESCE(closed_at, UTC_TIMESTAMP()) WHERE id = :id AND status = 'OPEN' AND ends_at <= UTC_TIMESTAMP()");
            foreach ($due as $pollId) {
                $close->execute(['id' => (int)$pollId]);
                if ($close->rowCount() > 0) {
                    AuditService::record($this->db, null, 'POLL_AUTO_CLOSED', 'poll', (int)$pollId, ['status' => 'OPEN'], ['status' => 'CLOSED', 'reason' => 'deadline']);
                }
            }
            $this->db->commit();
            return count($due);
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function close(int $actorId, int $pollId): void
    {
        $this->transition($actorId, $pollId, 'close');
    }

    public function cancel(int $actorId, int $pollId, string $reason): void
    {
        $this->transition($actorId, $pollId, 'cancel', trim($reason));
    }

    public function vote(int $userId, int $pollId, int $optionId): bool
    {
        $this->db->beginTransaction();
        try {
            $memberStatement = $this->db->prepare(
                'SELECT u.status, r.code AS role_code FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE u.id = :id FOR UPDATE'
            );
            $memberStatement->execute(['id' => $userId]);
            $member = $memberStatement->fetch(PDO::FETCH_ASSOC);
            if (!is_array($member) || $member['status'] !== 'ACTIVE' || $member['role_code'] !== 'MEMBER') {
                throw new RuntimeException('Tài khoản không còn đủ điều kiện tham gia biểu quyết.');
            }

            $pollStatement = $this->db->prepare('SELECT id, status, ends_at FROM polls WHERE id = :id FOR UPDATE');
            $pollStatement->execute(['id' => $pollId]);
            $poll = $pollStatement->fetch(PDO::FETCH_ASSOC);
            if (!is_array($poll)) throw new RuntimeException('Không tìm thấy cuộc biểu quyết.');
            if ($poll['status'] !== 'OPEN') throw new RuntimeException('Cuộc biểu quyết hiện không mở.');
            if (empty($poll['ends_at']) || strtotime((string)$poll['ends_at'] . ' UTC') <= time()) {
                $this->db->prepare("UPDATE polls SET status = 'CLOSED', closed_at = COALESCE(closed_at, UTC_TIMESTAMP()) WHERE id = :id AND status = 'OPEN'")->execute(['id' => $pollId]);
                AuditService::record($this->db, null, 'POLL_AUTO_CLOSED', 'poll', $pollId, ['status' => 'OPEN'], ['status' => 'CLOSED', 'reason' => 'deadline']);
                $this->db->commit();
                throw new RuntimeException('Cuộc biểu quyết đã hết hạn.');
            }
            $optionStatement = $this->db->prepare('SELECT id FROM poll_options WHERE id = :option AND poll_id = :poll');
            $optionStatement->execute(['option' => $optionId, 'poll' => $pollId]);
            if ($optionStatement->fetchColumn() === false) throw new RuntimeException('Lựa chọn không hợp lệ.');

            $existingStatement = $this->db->prepare('SELECT id, option_id FROM votes WHERE poll_id = :poll AND user_id = :user FOR UPDATE');
            $existingStatement->execute(['poll' => $pollId, 'user' => $userId]);
            $existing = $existingStatement->fetch(PDO::FETCH_ASSOC);
            if (is_array($existing)) {
                $oldOption = (int)$existing['option_id'];
                if ($oldOption === $optionId) {
                    $this->db->commit();
                    return false;
                }
                $this->db->prepare('UPDATE votes SET option_id = :option, updated_at = UTC_TIMESTAMP() WHERE id = :id')
                    ->execute(['option' => $optionId, 'id' => $existing['id']]);
                $voteId = (int)$existing['id'];
            } else {
                $this->db->prepare('INSERT INTO votes (poll_id, user_id, option_id) VALUES (:poll, :user, :option)')
                    ->execute(['poll' => $pollId, 'user' => $userId, 'option' => $optionId]);
                $voteId = (int)$this->db->lastInsertId();
                $oldOption = null;
            }

            $log = $this->db->prepare('INSERT INTO vote_change_logs (vote_id, poll_id, user_id, old_option_id, new_option_id, changed_at) VALUES (:vote, :poll, :user, :old_option, :new_option, UTC_TIMESTAMP())');
            $log->execute(['vote' => $voteId, 'poll' => $pollId, 'user' => $userId, 'old_option' => $oldOption, 'new_option' => $optionId]);
            AuditService::record($this->db, $userId, $oldOption === null ? 'VOTE_SUBMITTED' : 'VOTE_CHANGED', 'poll', $pollId, $oldOption === null ? null : ['option_id' => $oldOption], ['option_id' => $optionId]);
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function transition(int $actorId, int $pollId, string $action, string $reason = ''): void
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('SELECT id, status FROM polls WHERE id = :id FOR UPDATE');
            $statement->execute(['id' => $pollId]);
            $poll = $statement->fetch(PDO::FETCH_ASSOC);
            if (!is_array($poll)) throw new RuntimeException('Không tìm thấy cuộc biểu quyết.');
            if ($action === 'close' && $poll['status'] !== 'OPEN') throw new RuntimeException('Chỉ có thể đóng cuộc biểu quyết đang mở.');
            if ($action === 'cancel' && !in_array($poll['status'], ['DRAFT', 'OPEN'], true)) throw new RuntimeException('Không thể hủy cuộc biểu quyết ở trạng thái hiện tại.');
            if ($action === 'close') {
                $this->db->prepare("UPDATE polls SET status = 'CLOSED', closed_by = :actor, closed_at = UTC_TIMESTAMP() WHERE id = :id")
                    ->execute(['actor' => $actorId, 'id' => $pollId]);
                $newStatus = 'CLOSED';
                $actionName = 'POLL_CLOSED';
            } else {
                $this->db->prepare("UPDATE polls SET status = 'CANCELLED', cancelled_by = :actor, cancelled_at = UTC_TIMESTAMP(), cancellation_reason = :reason WHERE id = :id")
                    ->execute(['actor' => $actorId, 'reason' => $reason !== '' ? $reason : null, 'id' => $pollId]);
                $newStatus = 'CANCELLED';
                $actionName = 'POLL_CANCELLED';
            }
            AuditService::record($this->db, $actorId, $actionName, 'poll', $pollId, ['status' => $poll['status']], ['status' => $newStatus, 'reason' => $reason]);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /** @return list<array{label:string,description:?string}> */
    private function cleanOptions(array $options): array
    {
        $clean = [];
        foreach ($options as $option) {
            if (!is_array($option)) continue;
            $label = trim((string)($option['label'] ?? ''));
            $description = trim((string)($option['description'] ?? ''));
            if ($label === '') continue;
            if (mbLength($label) > 255) throw new RuntimeException('Tên lựa chọn không được vượt quá 255 ký tự.');
            $clean[] = ['label' => $label, 'description' => $description !== '' ? $description : null];
        }
        return $clean;
    }

    private function insertOptions(int $pollId, array $options): void
    {
        $insert = $this->db->prepare('INSERT INTO poll_options (poll_id, label, description, sort_order) VALUES (:poll, :label, :description, :sort_order)');
        foreach ($options as $index => $option) {
            $insert->execute(['poll' => $pollId, 'label' => $option['label'], 'description' => $option['description'], 'sort_order' => $index]);
        }
    }

    private function countOptions(int $pollId): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM poll_options WHERE poll_id = :id');
        $statement->execute(['id' => $pollId]);
        return (int)$statement->fetchColumn();
    }

    private function countVotes(int $pollId): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM votes WHERE poll_id = :id');
        $statement->execute(['id' => $pollId]);
        return (int)$statement->fetchColumn();
    }

    private function toUtc(string $localValue, string $timezone): string
    {
        $zone = in_array($timezone, DateTimeZone::listIdentifiers(), true) ? $timezone : 'Asia/Ho_Chi_Minh';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $localValue, new DateTimeZone($zone));
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new RuntimeException('Thời hạn biểu quyết không hợp lệ.');
        }
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}

function mbLength(string $value): int
{
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? strlen($value) : $count;
}
