<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = db();

$rows = $pdo->query(
    "SELECT sr.*, s.invoice_no, u.name AS user_name, c.name AS customer_name
     FROM sale_returns sr
     JOIN sales s ON s.id=sr.sale_id
     JOIN users u ON u.id=sr.user_id
     LEFT JOIN customers c ON c.id=s.customer_id
     ORDER BY sr.id DESC LIMIT 200"
)->fetchAll();

$pageTitle = 'Sale Returns';
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="bi bi-arrow-return-left"></i> Sale Returns</h3>
    <a href="<?= e(base_url('pages/sale_returns/new.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New Return</a>
</div>
<div class="card">
    <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr><th>Ref</th><th>Invoice</th><th>Customer</th><th>By</th><th>Note</th><th class="text-end">Refund</th><th>Date</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No returns yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['reference_no']) ?></td>
                <td><a href="<?= e(base_url('pages/sales/view.php?id=' . (int)$r['sale_id'])) ?>"><?= e($r['invoice_no']) ?></a></td>
                <td><?= e($r['customer_name'] ?? 'Walk-in') ?></td>
                <td><?= e($r['user_name']) ?></td>
                <td class="text-muted small"><?= e($r['note']) ?></td>
                <td class="text-end"><?= money($r['total']) ?></td>
                <td><?= e(date('Y-m-d H:i', strtotime($r['created_at']))) ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
