<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Supplier extends Model
{
    protected static string $table = 'suppliers';

    public static function create(array $d): int
    {
        return Database::insert(
            "INSERT INTO suppliers (name, contact_person, phone, email, address)
             VALUES (?, ?, ?, ?, ?)",
            [
                (string)$d['name'],
                (string)($d['contact_person'] ?? ''),
                (string)($d['phone'] ?? ''),
                (string)($d['email'] ?? ''),
                (string)($d['address'] ?? ''),
            ]
        );
    }

    public static function update(int $id, array $d): void
    {
        Database::execute(
            "UPDATE suppliers SET name = ?, contact_person = ?, phone = ?, email = ?, address = ?
             WHERE id = ?",
            [
                (string)$d['name'],
                (string)($d['contact_person'] ?? ''),
                (string)($d['phone'] ?? ''),
                (string)($d['email'] ?? ''),
                (string)($d['address'] ?? ''),
                $id,
            ]
        );
    }

    public static function options(): array
    {
        return Database::select("SELECT id, name FROM suppliers ORDER BY name ASC");
    }
}
