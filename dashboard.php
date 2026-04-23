<?php
require_once __DIR__ . '/includes/auth.php';

$pdo = db();

$stats = [
    'products'     => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'stock_units'  => (int)$pdo->query('SELECT COALESCE(SUM(stock),0) FROM products')->fetchColumn(),
    'stock_value'  => (float)$pdo->query('SELECT COALESCE(SUM(stock * cost_price),0) FROM products')->fetchColumn(),
    'low_stock'    => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE stock <= low_stock_at')->fetchColumn(),
    'customers'    => (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
    'suppliers'    => (int)$pdo->query('SELECT COUNT(*) FROM suppliers')->fetchColumn(),
    'sales_today'  => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
    'sales_month'  => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM sales WHERE YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())")->fetchColumn(),
];

$recentSales = $pdo->query(
    'SELECT s.*, c.name AS customer_name, u.name AS user_name
     FROM sales s
     LEFT JOIN customers c ON c.id = s.customer_id
     LEFT JOIN users u ON u.id = s.user_id
     ORDER BY s.id DESC LIMIT 7'
)->fetchAll();

$lowStock = $pdo->query(
    'SELECT * FROM products WHERE stock <= low_stock_at ORDER BY stock ASC LIMIT 7'
)->fetchAll();

// 30-day sales chart data
$rows = $pdo->query(
    "SELECT DATE(created_at) d, COALESCE(SUM(total),0) t
     FROM sales WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
     GROUP BY DATE(created_at)"
)->fetchAll();
$byDate = [];
foreach ($rows as $r) $byDate[$r['d']] = (float)$r['t'];
$chartLabels = []; $chartValues = [];
for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('M j', strtotime($d));
    $chartValues[] = $byDate[$d] ?? 0;
}

// Top 5 products (last 30 days)
$top = $pdo->query(
    "SELECT p.name AS name, COALESCE(SUM(si.quantity),0) qty
     FROM sale_items si
     JOIN products p ON p.id=si.product_id
     JOIN sales s ON s.id=si.sale_id
     WHERE s.created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
     GROUP BY p.id, p.name ORDER BY qty DESC LIMIT 5"
)->fetchAll();

// Expenses (30 days) by category
$exp = $pdo->query(
    "SELECT COALESCE(ec.name,'Uncategorised') AS name, COALESCE(SUM(e.amount),0) amt
     FROM expenses e
     LEFT JOIN expense_categories ec ON ec.id=e.category_id
     WHERE e.spent_on >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
     GROUP BY ec.id, ec.name ORDER BY amt DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<h3 class="mb-4"><i class="bi bi-speedometer2"></i> Dashboard</h3>

<?php if ($stats['low_stock'] > 0): ?>
<div class="alert alert-warning d-flex justify-content-between align-items-center">
    <span><i class="bi bi-exclamation-triangle"></i> <strong><?= (int)$stats['low_stock'] ?></strong> product(s) are at or below their low-stock threshold.</span>
    <a href="<?= e(base_url('pages/reports/low_stock.php')) ?>" class="btn btn-sm btn-warning">View Low-Stock Report</a>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card bg-grad-1 p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="stat-label">Products</div><div class="stat-value"><?= number_format($stats['products']) ?></div></div>
                <i class="bi bi-box-seam"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card bg-grad-2 p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="stat-label">Stock Value</div><div class="stat-value"><?= money($stats['stock_value']) ?></div></div>
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card bg-grad-3 p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="stat-label">Sales Today</div><div class="stat-value"><?= money($stats['sales_today']) ?></div></div>
                <i class="bi bi-graph-up-arrow"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card bg-grad-4 p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="stat-label">Low Stock Items</div><div class="stat-value"><?= number_format($stats['low_stock']) ?></div></div>
                <i class="bi bi-exclamation-triangle"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Total Stock Units</div><div class="fs-4 fw-semibold"><?= number_format($stats['stock_units']) ?></div></div></div>
    <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Customers</div><div class="fs-4 fw-semibold"><?= number_format($stats['customers']) ?></div></div></div>
    <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Sales This Month</div><div class="fs-4 fw-semibold"><?= money($stats['sales_month']) ?></div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card p-3"><h6 class="mb-3"><i class="bi bi-graph-up"></i> Sales — Last 30 Days</h6>
            <canvas id="salesChart" height="110"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card p-3"><h6 class="mb-3"><i class="bi bi-bar-chart-fill"></i> Top Products (30d)</h6>
            <?php if (!$top): ?><div class="text-muted text-center py-4">No sales in the last 30 days.</div>
            <?php else: ?><canvas id="topChart" height="220"></canvas><?php endif; ?>
        </div>
    </div>
</div>

<?php if ($exp): ?>
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card p-3"><h6 class="mb-3"><i class="bi bi-wallet2"></i> Expenses (30d)</h6>
            <canvas id="expChart" height="160"></canvas>
        </div>
    </div>
    <div class="col-lg-6"></div>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history"></i> Recent Sales</span>
                <a class="btn btn-sm btn-primary" href="<?= e(base_url('pages/sales/new.php')) ?>"><i class="bi bi-plus-lg"></i> New Sale</a>
            </div>
            <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Invoice</th><th>Customer</th><th>Cashier</th><th class="text-end">Total</th><th>Date</th></tr></thead>
                <tbody>
                <?php if (!$recentSales): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No sales yet.</td></tr>
                <?php else: foreach ($recentSales as $s): ?>
                    <tr>
                        <td><a href="<?= e(base_url('pages/sales/view.php?id=' . (int)$s['id'])) ?>"><?= e($s['invoice_no']) ?></a></td>
                        <td><?= e($s['customer_name'] ?? 'Walk-in') ?></td>
                        <td><?= e($s['user_name'] ?? '') ?></td>
                        <td class="text-end"><?= money($s['total']) ?></td>
                        <td><?= e(date('Y-m-d H:i', strtotime($s['created_at']))) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-exclamation-triangle text-danger"></i> Low-Stock Alerts</div>
            <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>SKU</th><th>Product</th><th class="text-end">Stock</th><th class="text-end">Threshold</th></tr></thead>
                <tbody>
                <?php if (!$lowStock): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">All products have healthy stock.</td></tr>
                <?php else: foreach ($lowStock as $p): ?>
                    <tr>
                        <td><?= e($p['sku']) ?></td>
                        <td><?= e($p['name']) ?></td>
                        <td class="text-end"><span class="badge badge-low text-white"><?= (int)$p['stock'] ?></span></td>
                        <td class="text-end text-muted"><?= (int)$p['low_stock_at'] ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const SALES_LABELS = <?= json_encode($chartLabels) ?>;
const SALES_VALUES = <?= json_encode($chartValues) ?>;
const TOP_LABELS   = <?= json_encode(array_column($top,'name')) ?>;
const TOP_VALUES   = <?= json_encode(array_map('intval', array_column($top,'qty'))) ?>;
const EXP_LABELS   = <?= json_encode(array_column($exp,'name')) ?>;
const EXP_VALUES   = <?= json_encode(array_map('floatval', array_column($exp,'amt'))) ?>;

if (window.Chart) {
    new Chart(document.getElementById('salesChart'), {
        type: 'line',
        data: { labels: SALES_LABELS, datasets: [{ label:'Sales', data: SALES_VALUES, fill:true, borderColor:'#0d6efd', backgroundColor:'rgba(13,110,253,.15)', tension:.3 }] },
        options: { responsive:true, plugins:{ legend:{display:false} } }
    });
    const tc = document.getElementById('topChart');
    if (tc && TOP_LABELS.length) new Chart(tc, {
        type: 'doughnut',
        data: { labels: TOP_LABELS, datasets:[{ data: TOP_VALUES, backgroundColor:['#0d6efd','#198754','#dc3545','#ffc107','#6f42c1'] }] },
        options: { plugins:{ legend:{position:'bottom'} } }
    });
    const ec = document.getElementById('expChart');
    if (ec && EXP_LABELS.length) new Chart(ec, {
        type: 'bar',
        data: { labels: EXP_LABELS, datasets:[{ label:'Expense', data: EXP_VALUES, backgroundColor:'#dc3545' }] },
        options: { plugins:{ legend:{display:false} } }
    });
}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
