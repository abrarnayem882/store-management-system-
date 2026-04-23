<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;
use RuntimeException;

final class Sale extends Model
{
    protected static string $table = 'sales';

    /**
     * Create a sale with items. Handles stock decrement atomically.
     *
     * @param array $data
     *   - customer_id: ?int
     *   - user_id:      int
     *   - discount:     float
     *   - tax:          float
     *   - paid:         float
     *   - payment_method: string
     *   - notes:        ?string
     *   - items: array of ['product_id' => int, 'quantity' => int]
     */
    public static function createWithItems(array $data): int
    {
        $items = $data['items'] ?? [];
        if (!is_array($items) || count($items) === 0) {
            throw new RuntimeException('Cannot create a sale with no items.');
        }

        Database::begin();
        try {
            $subtotal = 0.0;
            $resolvedItems = [];

            foreach ($items as $row) {
                $pid = (int)($row['product_id'] ?? 0);
                $qty = (int)($row['quantity']   ?? 0);
                if ($pid <= 0 || $qty <= 0) {
                    throw new RuntimeException('Invalid line item.');
                }

                $p = Database::selectOne(
                    "SELECT id, sku, name, sale_price, stock_qty
                     FROM products WHERE id = ? FOR UPDATE",
                    [$pid]
                );
                if ($p === null) {
                    throw new RuntimeException("Product {$pid} not found.");
                }
                if ((int)$p['stock_qty'] < $qty) {
                    throw new RuntimeException(
                        "Insufficient stock for '{$p['name']}' (have {$p['stock_qty']}, need {$qty})."
                    );
                }

                $unit      = (float)$p['sale_price'];
                $lineTotal = round($unit * $qty, 2);
                $subtotal += $lineTotal;

                $resolvedItems[] = [
                    'product_id'   => (int)$p['id'],
                    'product_name' => (string)$p['name'],
                    'unit_price'   => $unit,
                    'quantity'     => $qty,
                    'line_total'   => $lineTotal,
                ];
            }

            $discount = max(0.0, (float)($data['discount'] ?? 0));
            $tax      = max(0.0, (float)($data['tax']      ?? 0));
            $total    = round($subtotal - $discount + $tax, 2);
            $paid     = (float)($data['paid'] ?? $total);
            $status   = $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');

            $invoiceNo = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $saleId = Database::insert(
                "INSERT INTO sales
                 (invoice_no, customer_id, user_id, subtotal, discount, tax, total, paid,
                  payment_method, status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $invoiceNo,
                    !empty($data['customer_id']) ? (int)$data['customer_id'] : null,
                    (int)$data['user_id'],
                    $subtotal,
                    $discount,
                    $tax,
                    $total,
                    $paid,
                    (string)($data['payment_method'] ?? 'cash'),
                    $status,
                    (string)($data['notes'] ?? ''),
                ]
            );

            foreach ($resolvedItems as $it) {
                Database::insert(
                    "INSERT INTO sale_items
                     (sale_id, product_id, product_name, unit_price, quantity, line_total)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    [
                        $saleId,
                        $it['product_id'],
                        $it['product_name'],
                        $it['unit_price'],
                        $it['quantity'],
                        $it['line_total'],
                    ]
                );
                Database::execute(
                    "UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?",
                    [$it['quantity'], $it['product_id']]
                );
            }

            Database::commit();
            return $saleId;
        } catch (\Throwable $e) {
            Database::rollback();
            throw $e;
        }
    }

    public static function paginate(int $page, int $perPage, ?string $from, ?string $to): array
    {
        $where  = '1';
        $params = [];
        if ($from) { $where .= ' AND s.created_at >= ?'; $params[] = $from . ' 00:00:00'; }
        if ($to)   { $where .= ' AND s.created_at <= ?'; $params[] = $to   . ' 23:59:59'; }

        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS c FROM sales s WHERE {$where}",
            $params
        )['c'] ?? 0);
        $offset = max(0, ($page - 1) * $perPage);

        $rows = Database::select(
            "SELECT s.*, c.name AS customer_name, u.name AS user_name
             FROM sales s
             LEFT JOIN customers c ON c.id = s.customer_id
             LEFT JOIN users     u ON u.id = s.user_id
             WHERE {$where}
             ORDER BY s.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public static function findWithItems(int $id): ?array
    {
        $sale = Database::selectOne(
            "SELECT s.*, c.name AS customer_name, u.name AS user_name
             FROM sales s
             LEFT JOIN customers c ON c.id = s.customer_id
             LEFT JOIN users     u ON u.id = s.user_id
             WHERE s.id = ? LIMIT 1",
            [$id]
        );
        if ($sale === null) return null;
        $sale['items'] = Database::select(
            "SELECT * FROM sale_items WHERE sale_id = ? ORDER BY id ASC",
            [$id]
        );
        return $sale;
    }

    public static function salesTotal(?string $from, ?string $to): float
    {
        $where  = '1';
        $params = [];
        if ($from) { $where .= ' AND created_at >= ?'; $params[] = $from . ' 00:00:00'; }
        if ($to)   { $where .= ' AND created_at <= ?'; $params[] = $to   . ' 23:59:59'; }
        $row = Database::selectOne("SELECT COALESCE(SUM(total),0) AS s FROM sales WHERE {$where}", $params);
        return (float)($row['s'] ?? 0);
    }

    public static function dailySalesSeries(int $days = 7): array
    {
        return Database::select(
            "SELECT DATE(created_at) AS d, COALESCE(SUM(total),0) AS total
             FROM sales
             WHERE created_at >= (CURRENT_DATE - INTERVAL ? DAY)
             GROUP BY DATE(created_at)
             ORDER BY d ASC",
            [$days]
        );
    }

    public static function topProducts(int $limit = 5): array
    {
        return Database::select(
            "SELECT si.product_name, SUM(si.quantity) AS qty, SUM(si.line_total) AS revenue
             FROM sale_items si
             GROUP BY si.product_name
             ORDER BY revenue DESC
             LIMIT {$limit}"
        );
    }
}
