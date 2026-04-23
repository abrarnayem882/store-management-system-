<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Category extends Model
{
    protected static string $table = 'categories';

    public static function create(array $d): int
    {
        return Database::insert(
            "INSERT INTO categories (name, description) VALUES (?, ?)",
            [(string)$d['name'], (string)($d['description'] ?? '')]
        );
    }

    public static function update(int $id, array $d): void
    {
        Database::execute(
            "UPDATE categories SET name = ?, description = ? WHERE id = ?",
            [(string)$d['name'], (string)($d['description'] ?? ''), $id]
        );
    }

    public static function options(): array
    {
        return Database::select("SELECT id, name FROM categories ORDER BY name ASC");
    }
}
