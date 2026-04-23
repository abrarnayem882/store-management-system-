<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = db();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$sales = $pdo->prepare("SELECT COALESCE(SUM(total),0) AS revenue, COALESCE(SUM(discount),0) AS discount,
                               COALESCE(SUM(tax),0) AS tax, COALESCE(SUM(subtotal),0) AS subtotal
                        FROM sales WHERE DATE(created_at) BETWEEN :f AND :t AND status<>'void'");
$sales->execute([':f'=>$from, ':t'=>$to]);
$salesRow = $sales->fetch();

$cogs = $pdo->prepare(
    "SELECT COALESCE(SUM(si.quantity * p.cost_price),0) AS cogs
     FROM sale_items si JOIN sales s ON s.id=si.sale_id JOIN products p ON p.id=si.product_id
     WHERE DATE(s.created_at) BETWEEN :f AND :t AND s.status<>'void'"
);
$cogs->execute([':f'=>$from, ':t'=>$to]);
$cogsAmt = (float)$cogs->fetchColumn();

$ret = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM sale_returns WHERE DATE(created_at) BETWEEN :f AND :t");
$ret->execute([':f'=>$from, ':t'=>$to]);
$returnsAmt = (float)$ret->fetchColumn();

$exp = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE spent_on BETWEEN :f AND :t");
$exp->execute([':f'=>$from, ':t'=>$to]);
$expensesAmt = (float)$exp->fetchColumn();

$expBreak = $pdo->prepare(
    "SELECT COALESCE(ec.name,'Uncategorized') AS cat, SUM(e.amount) AS amt
     FROM expenses e LEFT JOIN expense_categories ec ON ec.id=e.category_id
     WHERE e.spent_on BETWEEN :f AND :t GROUP BY ec.name ORDER BY amt DESC"
);
$expBreak->execute([':f'=>$from, ':t'=>$to]);
$expBreak = $expBreak->fetchAll();

$revenue = (float)$salesRow['revenue'] - $returnsAmt;
$grossProfit = $revenue - $cogsAmt;
$netProfit   = $grossProfit - $expensesAmt;

$pageTitle = 'Profit & Loss';
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h3 class="mb-0"><i class="bi bi-graph-up-arrow"></i> Profit &amp; Loss</h3>
    <button class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>

<form class="row g-2 mb-3 no-print" method="get">
    <div class="col-md-3"><label class="form-label small mb-0">From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="col-md-3"><label class="form-label small mb-0">To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary w-100"><i class="bi bi-funnel"></i></button></div>
</form>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card p-4">
            <h6 class="text-muted">Revenue &amp; Costs</h6>
            <table class="table mb-0">
                <tr><td>Gross Sales</td><td class="text-end"><?= money($salesRow['revenue']) ?></td></tr>
                <tr><td>Less: Returns</td><td class="text-end text-danger">− <?= money($returnsAmt) ?></td></tr>
                <tr class="table-light"><td><strong>Net Revenue</strong></td><td class="text-end"><strong><?= money($revenue) ?></strong></td></tr>
                <tr><td>Cost of Goods Sold</td><td class="text-end text-danger">− <?= money($cogsAmt) ?></td></tr>
                <tr class="table-info"><td><strong>Gross Profit</strong></td><td class="text-end"><strong><?= money($grossProfit) ?></strong></td></tr>
                <tr><td>Operating Expenses</td><td class="text-end text-danger">− <?= money($expensesAmt) ?></td></tr>
                <tr class="<?= $netProfit>=0?'table-success':'table-danger' ?>"><td><strong>Net Profit</strong></td><td class="text-end fw-bold fs-5"><?= money($netProfit) ?></td></tr>
            </table>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-4">
            <h6 class="text-muted">Expense Breakdown</h6>
            <table class="table mb-0">
                <?php if (!$expBreak): ?>
                    <tr><td class="text-muted">No expenses in range.</td></tr>
                <?php else: foreach ($expBreak as $b): ?>
                    <tr><td><?= e($b['cat']) ?></td><td class="text-end"><?= money($b['amt']) ?></td></tr>
                <?php endforeach; endif; ?>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
