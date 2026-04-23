<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Customer extends Model
{
    protected static string $table = 'customers';

    public static function create(array $d): int
    {
        return Database::insert(
            "INSERT INTO customers (name, phone, email, address) VALUES (?, ?, ?, ?)",
            [
                (string)$d['name'],
                (string)($d['phone']   ?? ''),
                (string)($d['email']   ?? ''),
                (string)($d['address'] ?? ''),
            ]
        );
    }

    public static function update(int $id, array $d): void
    {
        Database::execute(
            "UPDATE customers SET name = ?, phone = ?, email = ?, address = ? WHERE id = ?",
            [
                (string)$d['name'],
                (string)($d['phone']   ?? ''),
                (string)($d['email']   ?? ''),
                (string)($d['address'] ?? ''),
                $id,
            ]
        );
    }

    public static function options(): array
    {
        return Database::select("SELECT id, name FROM customers ORDER BY name ASC");
    }
}
