<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Setting
{
    /** @return array<string,mixed> */
    public static function get(): array
    {
        $row = Database::selectOne("SELECT * FROM settings WHERE id = 1 LIMIT 1");
        if ($row === null) {
            Database::insert(
                "INSERT INTO settings
                 (id, store_name, currency, currency_symbol, tax_percent)
                 VALUES (1, 'My Store', 'USD', '$', 0)"
            );
            $row = Database::selectOne("SELECT * FROM settings WHERE id = 1 LIMIT 1");
        }
        return (array)$row;
    }

    public static function update(array $d): void
    {
        Database::execute(
            "UPDATE settings SET
               store_name = ?, currency = ?, currency_symbol = ?, tax_percent = ?,
               address = ?, phone = ?, email = ?
             WHERE id = 1",
            [
                (string)$d['store_name'],
                (string)$d['currency'],
                (string)$d['currency_symbol'],
                (float)($d['tax_percent'] ?? 0),
                (string)($d['address'] ?? ''),
                (string)($d['phone']   ?? ''),
                (string)($d['email']   ?? ''),
            ]
        );
    }
}
