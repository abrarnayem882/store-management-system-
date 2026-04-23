<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Product extends Model
{
    protected static string $table = 'products';

    public static function create(array $d): int
    {
        return Database::insert(
            "INSERT INTO products
             (sku, name, description, category_id, supplier_id,
              cost_price, sale_price, stock_qty, reorder_level, unit, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                strtoupper(trim((string)$d['sku'])),
                (string)$d['name'],
                (string)($d['description'] ?? ''),
                self::nullableInt($d['category_id'] ?? null),
                self::nullableInt($d['supplier_id'] ?? null),
                (float)($d['cost_price']     ?? 0),
                (float)($d['sale_price']     ?? 0),
                (int)($d['stock_qty']        ?? 0),
                (int)($d['reorder_level']    ?? 5),
                (string)($d['unit']          ?? 'pcs'),
                (int)($d['is_active']        ?? 1),
            ]
        );
    }

    public static function update(int $id, array $d): void
    {
        Database::execute(
            "UPDATE products SET
               sku = ?, name = ?, description = ?, category_id = ?, supplier_id = ?,
               cost_price = ?, sale_price = ?, reorder_level = ?, unit = ?, is_active = ?
             WHERE id = ?",
            [
                strtoupper(trim((string)$d['sku'])),
                (string)$d['name'],
                (string)($d['description'] ?? ''),
                self::nullableInt($d['category_id'] ?? null),
                self::nullableInt($d['supplier_id'] ?? null),
                (float)($d['cost_price']     ?? 0),
                (float)($d['sale_price']     ?? 0),
                (int)($d['reorder_level']    ?? 5),
                (string)($d['unit']          ?? 'pcs'),
                (int)($d['is_active']        ?? 1),
                $id,
            ]
        );
    }

    public static function paginate(int $page, int $perPage, string $q, ?int $categoryId): array
    {
        $where  = '1';
        $params = [];
        if ($q !== '') {
            $where .= ' AND (p.name LIKE ? OR p.sku LIKE ?)';
            $params[] = "%{$q}%";
            $params[] = "%{$q}%";
        }
        if ($categoryId) {
            $where   .= ' AND p.category_id = ?';
            $params[] = $categoryId;
        }
        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS c FROM products p WHERE {$where}",
            $params
        )['c'] ?? 0);
        $offset = max(0, ($page - 1) * $perPage);
        $rows   = Database::select(
            "SELECT p.*, c.name AS category_name, s.name AS supplier_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN suppliers  s ON s.id = p.supplier_id
             WHERE {$where}
             ORDER BY p.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        return [
            'rows' => $rows, 'total' => $total,
            'page' => $page, 'per_page' => $perPage,
        ];
    }

    /** Quick search for POS: top 20 matching active products with stock. */
    public static function search(string $q, int $limit = 20): array
    {
        $q = trim($q);
        if ($q === '') {
            return Database::select(
                "SELECT id, sku, name, sale_price, stock_qty
                 FROM products
                 WHERE is_active = 1
                 ORDER BY name ASC
                 LIMIT {$limit}"
            );
        }
        $like = "%{$q}%";
        return Database::select(
            "SELECT id, sku, name, sale_price, stock_qty
             FROM products
             WHERE is_active = 1 AND (name LIKE ? OR sku LIKE ?)
             ORDER BY name ASC
             LIMIT {$limit}",
            [$like, $like]
        );
    }

    public static function lowStock(int $limit = 10): array
    {
        return Database::select(
            "SELECT id, sku, name, stock_qty, reorder_level
             FROM products
             WHERE is_active = 1 AND stock_qty <= reorder_level
             ORDER BY stock_qty ASC
             LIMIT {$limit}"
        );
    }

    public static function adjustStock(int $id, int $delta): void
    {
        Database::execute(
            "UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?",
            [$delta, $id]
        );
    }

    private static function nullableInt(mixed $v): ?int
    {
        if ($v === null || $v === '' || $v === '0') {
            return $v === '0' ? null : null;
        }
        return (int)$v;
    }
}
