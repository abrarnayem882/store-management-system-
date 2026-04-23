<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Sale;

final class DashboardController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $today = date('Y-m-d');
        $kpis = [
            'sales_today'   => Sale::salesTotal($today, $today),
            'sales_7d'      => Sale::salesTotal(date('Y-m-d', strtotime('-6 days')), $today),
            'sales_30d'     => Sale::salesTotal(date('Y-m-d', strtotime('-29 days')), $today),
            'products'      => (int)(Database::selectOne("SELECT COUNT(*) AS c FROM products WHERE is_active = 1")['c'] ?? 0),
            'customers'     => (int)(Database::selectOne("SELECT COUNT(*) AS c FROM customers")['c'] ?? 0),
            'invoices_today'=> (int)(Database::selectOne(
                "SELECT COUNT(*) AS c FROM sales WHERE DATE(created_at) = ?",
                [$today]
            )['c'] ?? 0),
        ];

        $this->view('dashboard.index', [
            'title'     => 'Dashboard',
            'kpis'      => $kpis,
            'series'    => Sale::dailySalesSeries(7),
            'low_stock' => Product::lowStock(10),
            'top'       => Sale::topProducts(5),
            'activity'  => ActivityLog::recent(8),
        ]);
    }
}
