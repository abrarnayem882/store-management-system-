<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class User extends Model
{
    protected static string $table = 'users';

    public static function findByEmail(string $email): ?array
    {
        return Database::selectOne(
            "SELECT * FROM users WHERE email = ? LIMIT 1",
            [strtolower(trim($email))]
        );
    }

    public static function create(array $d): int
    {
        return Database::insert(
            "INSERT INTO users (name, email, password_hash, role, is_active)
             VALUES (?, ?, ?, ?, ?)",
            [
                (string)$d['name'],
                strtolower(trim((string)$d['email'])),
                password_hash((string)$d['password'], PASSWORD_BCRYPT),
                (string)($d['role'] ?? 'cashier'),
                (int)($d['is_active'] ?? 1),
            ]
        );
    }

    public static function update(int $id, array $d): void
    {
        $fields = ['name = ?', 'email = ?', 'role = ?', 'is_active = ?'];
        $params = [
            (string)$d['name'],
            strtolower(trim((string)$d['email'])),
            (string)($d['role'] ?? 'cashier'),
            (int)($d['is_active'] ?? 1),
        ];
        if (!empty($d['password'])) {
            $fields[] = 'password_hash = ?';
            $params[] = password_hash((string)$d['password'], PASSWORD_BCRYPT);
        }
        $params[] = $id;
        Database::execute(
            "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?",
            $params
        );
    }

    public static function paginate(int $page, int $perPage = 20, string $q = ''): array
    {
        $where  = '1';
        $params = [];
        if ($q !== '') {
            $where = '(name LIKE ? OR email LIKE ?)';
            $params = ["%{$q}%", "%{$q}%"];
        }
        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS c FROM users WHERE {$where}", $params
        )['c'] ?? 0);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::select(
            "SELECT * FROM users WHERE {$where} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }
}
