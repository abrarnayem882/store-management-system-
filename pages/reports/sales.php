<?php
require_once __DIR__ . '/../../includes/auth.php';

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$pdo = db();

$summary = $pdo->prepare(
    'SELECT COUNT(*) AS total_sales,
            COALESCE(SUM(subtotal),0) AS subtotal,
            COALESCE(SUM(discount),0) AS discount,
            COALESCE(SUM(tax),0)      AS tax,
            COALESCE(SUM(total),0)    AS total,
            COALESCE(SUM(paid),0)     AS paid
       FROM sales
      WHERE DATE(created_at) BETWEEN :f AND :t'
);
$summary->execute([':f'=>$from,':t'=>$to]);
$sum = $summary->fetch();

$byDay = $pdo->prepare(
    'SELECT DATE(created_at) AS d, COUNT(*) AS c, COALESCE(SUM(total),0) AS total
       FROM sales
      WHERE DATE(created_at) BETWEEN :f AND :t
      GROUP BY DATE(created_at) ORDER BY d DESC'
);
$byDay->execute([':f'=>$from,':t'=>$to]);
$byDay = $byDay->fetchAll();

$topProducts = $pdo->prepare(
    'SELECT p.sku, p.name, SUM(si.quantity) AS qty, SUM(si.line_total) AS total
       FROM sale_items si
       JOIN sales s ON s.id = si.sale_id
       JOIN products p ON p.id = si.product_id
      WHERE DATE(s.created_at) BETWEEN :f AND :t
      GROUP BY si.product_id
      ORDER BY qty DESC LIMIT 10'
);
$topProducts->execute([':f'=>$from,':t'=>$to]);
$topProducts = $topProducts->fetchAll();

$pageTitle = 'Sales Report';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-graph-up"></i> Sales Report</h3>

<div class="mb-3 d-flex flex-wrap gap-2 no-print">
    <a class="btn btn-outline-primary active" href="<?= e(base_url('pages/reports/sales.php')) ?>">Sales</a>
    <a class="btn btn-outline-primary" href="<?= e(base_url('pages/reports/low_stock.php')) ?>">Low Stock</a>
</div>

<form class="row g-2 mb-3 no-print" method="get">
    <div class="col-md-3"><label class="form-label small mb-1">From</label>
        <input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="col-md-3"><label class="form-label small mb-1">To</label>
        <input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
    <div class="col-md-3 d-flex align-items-end">
        <button class="btn btn-primary me-2"><i class="bi bi-funnel"></i> Filter</button>
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Total Sales</div><div class="fs-4 fw-semibold"><?= number_format($sum['total_sales']) ?></div></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Gross Total</div><div class="fs-4 fw-semibold"><?= money($sum['total']) ?></div></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Discount</div><div class="fs-4 fw-semibold"><?= money($sum['discount']) ?></div></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Paid</div><div class="fs-4 fw-semibold"><?= money($sum['paid']) ?></div></div></div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Daily Breakdown</div>
            <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Date</th><th class="text-end">Orders</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php if (!$byDay): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">No data.</td></tr>
                <?php else: foreach ($byDay as $d): ?>
                    <tr><td><?= e($d['d']) ?></td><td class="text-end"><?= (int)$d['c'] ?></td><td class="text-end"><?= money($d['total']) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">Top Products (Qty)</div>
            <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>SKU</th><th>Product</th><th class="text-end">Qty</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php if (!$topProducts): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">No data.</td></tr>
                <?php else: foreach ($topProducts as $p): ?>
                    <tr><td><?= e($p['sku']) ?></td><td><?= e($p['name']) ?></td><td class="text-end"><?= (int)$p['qty'] ?></td><td class="text-end"><?= money($p['total']) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
