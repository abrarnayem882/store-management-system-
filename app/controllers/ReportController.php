<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;

final class ReportController extends Controller
{
    public function sales(): void
    {
        Auth::requireRole('admin', 'manager');
        $from = trim((string)$this->input('from', date('Y-m-01')));
        $to   = trim((string)$this->input('to',   date('Y-m-d')));

        $summary = Database::selectOne(
            "SELECT COUNT(*) AS invoices,
                    COALESCE(SUM(subtotal),0) AS subtotal,
                    COALESCE(SUM(discount),0) AS discount,
                    COALESCE(SUM(tax),0)      AS tax,
                    COALESCE(SUM(total),0)    AS total
             FROM sales
             WHERE created_at BETWEEN ? AND ?",
            [$from . ' 00:00:00', $to . ' 23:59:59']
        );

        $byDay = Database::select(
            "SELECT DATE(created_at) AS d,
                    COUNT(*) AS invoices,
                    COALESCE(SUM(total),0) AS total
             FROM sales
             WHERE created_at BETWEEN ? AND ?
             GROUP BY DATE(created_at)
             ORDER BY d ASC",
            [$from . ' 00:00:00', $to . ' 23:59:59']
        );

        $topProducts = Database::select(
            "SELECT si.product_name,
                    SUM(si.quantity)   AS qty,
                    SUM(si.line_total) AS revenue
             FROM sale_items si
             JOIN sales s ON s.id = si.sale_id
             WHERE s.created_at BETWEEN ? AND ?
             GROUP BY si.product_name
             ORDER BY revenue DESC
             LIMIT 10",
            [$from . ' 00:00:00', $to . ' 23:59:59']
        );

        $this->view('reports.sales', [
            'title'        => 'Sales Report',
            'from'         => $from,
            'to'           => $to,
            'summary'      => $summary,
            'by_day'       => $byDay,
            'top_products' => $topProducts,
        ]);
    }

    public function inventory(): void
    {
        Auth::requireRole('admin', 'manager');
        $rows = Database::select(
            "SELECT p.id, p.sku, p.name, p.unit, p.stock_qty, p.reorder_level,
                    p.cost_price, p.sale_price,
                    (p.stock_qty * p.cost_price) AS stock_value_cost,
                    c.name AS category_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1
             ORDER BY p.name ASC"
        );

        $totalCost = 0.0;
        $totalRetail = 0.0;
        foreach ($rows as $r) {
            $totalCost   += (float)$r['stock_qty'] * (float)$r['cost_price'];
            $totalRetail += (float)$r['stock_qty'] * (float)$r['sale_price'];
        }

        $this->view('reports.inventory', [
            'title'        => 'Inventory Report',
            'rows'         => $rows,
            'total_cost'   => $totalCost,
            'total_retail' => $totalRetail,
        ]);
    }
}
