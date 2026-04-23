<?php
declare(strict_types=1);

namespace App\Core;

abstract class Model
{
    /** Table name, set by subclasses. */
    protected static string $table = '';

    public static function all(string $orderBy = 'id DESC'): array
    {
        return Database::select("SELECT * FROM `" . static::$table . "` ORDER BY {$orderBy}");
    }

    public static function find(int $id): ?array
    {
        return Database::selectOne(
            "SELECT * FROM `" . static::$table . "` WHERE id = ? LIMIT 1",
            [$id]
        );
    }

    public static function delete(int $id): int
    {
        return Database::execute(
            "DELETE FROM `" . static::$table . "` WHERE id = ?",
            [$id]
        );
    }

    public static function count(string $where = '1', array $params = []): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM `" . static::$table . "` WHERE {$where}",
            $params
        );
        return (int)($row['c'] ?? 0);
    }
}
