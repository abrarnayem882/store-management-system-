<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\Database;

final class ActivityLog
{
    public static function log(string $action, ?string $entity = null,
                               int|string|null $entityId = null,
                               ?string $message = null): void
    {
        Database::insert(
            "INSERT INTO activity_logs (user_id, action, entity, entity_id, message, ip)
             VALUES (?, ?, ?, ?, ?, ?)",
            [
                Auth::id(),
                $action,
                $entity,
                $entityId !== null ? (string)$entityId : null,
                $message,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]
        );
    }

    public static function recent(int $limit = 10): array
    {
        return Database::select(
            "SELECT l.*, u.name AS user_name
             FROM activity_logs l
             LEFT JOIN users u ON u.id = l.user_id
             ORDER BY l.id DESC
             LIMIT {$limit}"
        );
    }
}
