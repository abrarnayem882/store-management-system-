<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;
use RuntimeException;

final class Purchase extends Model
{
    protected static string $table = 'purchases';

    public static function createWithItems(array $data): int
    {
        $items = $data['items'] ?? [];
        if (!is_array($items) || count($items) === 0) {
            throw new RuntimeException('Cannot create a purchase with no items.');
        }

        Database::begin();
        try {
            $subtotal = 0.0;
            $resolved = [];

            foreach ($items as $row) {
                $pid  = (int)($row['product_id'] ?? 0);
                $qty  = (int)($row['quantity']   ?? 0);
                $cost = (float)($row['unit_cost'] ?? 0);
                if ($pid <= 0 || $qty <= 0 || $cost < 0) {
                    throw new RuntimeException('Invalid line item.');
                }
                $p = Database::selectOne(
                    "SELECT id, name FROM products WHERE id = ? FOR UPDATE",
                    [$pid]
                );
                if ($p === null) {
                    throw new RuntimeException("Product {$pid} not found.");
                }
                $line = round($cost * $qty, 2);
                $subtotal += $line;
                $resolved[] = [
                    'product_id' => (int)$p['id'],
                    'name'       => (string)$p['name'],
                    'cost'       => $cost,
                    'qty'        => $qty,
                    'line'       => $line,
                ];
            }

            $discount = max(0.0, (float)($data['discount'] ?? 0));
            $tax      = max(0.0, (float)($data['tax']      ?? 0));
            $total    = round($subtotal - $discount + $tax, 2);
            $ref      = 'PO-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $pid = Database::insert(
                "INSERT INTO purchases
                 (reference_no, supplier_id, user_id, subtotal, discount, tax, total, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $ref,
                    !empty($data['supplier_id']) ? (int)$data['supplier_id'] : null,
                    (int)$data['user_id'],
                    $subtotal,
                    $discount,
                    $tax,
                    $total,
                    (string)($data['notes'] ?? ''),
                ]
            );

            foreach ($resolved as $it) {
                Database::insert(
                    "INSERT INTO purchase_items
                     (purchase_id, product_id, product_name, unit_cost, quantity, line_total)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    [$pid, $it['product_id'], $it['name'], $it['cost'], $it['qty'], $it['line']]
                );
                Database::execute(
                    "UPDATE products
                     SET stock_qty = stock_qty + ?, cost_price = ?
                     WHERE id = ?",
                    [$it['qty'], $it['cost'], $it['product_id']]
                );
            }

            Database::commit();
            return $pid;
        } catch (\Throwable $e) {
            Database::rollback();
            throw $e;
        }
    }

    public static function paginate(int $page, int $perPage): array
    {
        $total = (int)(Database::selectOne("SELECT COUNT(*) AS c FROM purchases")['c'] ?? 0);
        $offset = max(0, ($page - 1) * $perPage);
        $rows = Database::select(
            "SELECT p.*, s.name AS supplier_name, u.name AS user_name
             FROM purchases p
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             LEFT JOIN users     u ON u.id = p.user_id
             ORDER BY p.id DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public static function findWithItems(int $id): ?array
    {
        $purchase = Database::selectOne(
            "SELECT p.*, s.name AS supplier_name, u.name AS user_name
             FROM purchases p
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             LEFT JOIN users     u ON u.id = p.user_id
             WHERE p.id = ? LIMIT 1",
            [$id]
        );
        if ($purchase === null) return null;
        $purchase['items'] = Database::select(
            "SELECT * FROM purchase_items WHERE purchase_id = ? ORDER BY id ASC",
            [$id]
        );
        return $purchase;
    }
}
