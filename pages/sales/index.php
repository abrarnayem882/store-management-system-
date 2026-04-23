<?php
require_once __DIR__ . '/../../includes/auth.php';

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$stmt = db()->prepare(
    'SELECT s.*, c.name AS customer_name, u.name AS user_name
     FROM sales s
     LEFT JOIN customers c ON c.id = s.customer_id
     LEFT JOIN users u     ON u.id = s.user_id
     WHERE DATE(s.created_at) BETWEEN :f AND :t
     ORDER BY s.id DESC'
);
$stmt->execute([':f' => $from, ':t' => $to]);
$rows = $stmt->fetchAll();

$total = array_sum(array_map(fn($r) => (float)$r['total'], $rows));

$pageTitle = 'Sales';
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="bi bi-cash-coin"></i> Sales</h3>
    <a href="<?= e(base_url('pages/sales/new.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New Sale</a>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-3"><label class="form-label small mb-1">From</label>
        <input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="col-md-3"><label class="form-label small mb-1">To</label>
        <input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
    <div class="col-md-2 d-flex align-items-end">
        <button class="btn btn-outline-primary w-100"><i class="bi bi-funnel"></i> Filter</button>
    </div>
    <div class="col-md-4 d-flex align-items-end justify-content-end">
        <div class="text-end">
            <div class="text-muted small">Total in range</div>
            <div class="fs-5 fw-semibold"><?= money($total) ?></div>
        </div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Invoice</th><th>Customer</th><th>Cashier</th>
            <th class="text-end">Items</th><th class="text-end">Total</th><th class="text-end">Paid</th>
            <th>Payment</th><th>Date</th><th class="text-end">Actions</th>
        </tr></thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="9" class="text-center text-muted py-4">No sales found.</td></tr>
        <?php else: foreach ($rows as $s):
            $itemCount = (int)db()->query('SELECT COALESCE(SUM(quantity),0) FROM sale_items WHERE sale_id=' . (int)$s['id'])->fetchColumn();
        ?>
            <tr>
                <td><?= e($s['invoice_no']) ?></td>
                <td><?= e($s['customer_name'] ?? 'Walk-in') ?></td>
                <td><?= e($s['user_name']) ?></td>
                <td class="text-end"><?= $itemCount ?></td>
                <td class="text-end"><?= money($s['total']) ?></td>
                <td class="text-end"><?= money($s['paid']) ?></td>
                <td><span class="badge bg-secondary"><?= e($s['payment_method']) ?></span></td>
                <td><?= e(date('Y-m-d H:i', strtotime($s['created_at']))) ?></td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(base_url('pages/sales/view.php?id=' . (int)$s['id'])) ?>"><i class="bi bi-receipt"></i></a>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
