<?php

declare(strict_types=1);

namespace DealerVoting\App\Services;

use PDO;

final class AuditService
{
    public static function record(
        PDO $db,
        ?int $actorId,
        string $action,
        string $entityType,
        ?int $entityId,
        ?array $before = null,
        ?array $after = null
    ): void {
        $statement = $db->prepare(
            'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, before_data, after_data) '
            . 'VALUES (:actor, :action, :entity, :entity_id, :before_data, :after_data)'
        );
        $statement->execute([
            'actor' => $actorId,
            'action' => $action,
            'entity' => $entityType,
            'entity_id' => $entityId,
            'before_data' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'after_data' => $after === null ? null : json_encode($after, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }
}
