<?php
require_once __DIR__ . '/../../includes/auth.php';

$rows = db()->query(
    'SELECT p.*, s.name AS supplier_name, u.name AS user_name,
            (SELECT COALESCE(SUM(quantity),0) FROM purchase_items pi WHERE pi.purchase_id=p.id) AS item_count
     FROM purchases p
     LEFT JOIN suppliers s ON s.id=p.supplier_id
     LEFT JOIN users u     ON u.id=p.user_id
     ORDER BY p.id DESC'
)->fetchAll();

$pageTitle = 'Purchases';
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="bi bi-bag-plus"></i> Purchases / Stock-In</h3>
    <a href="<?= e(base_url('pages/purchases/new.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New Purchase</a>
</div>

<div class="card">
    <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Reference</th><th>Supplier</th><th>By</th>
            <th class="text-end">Items</th><th class="text-end">Total</th><th>Date</th>
        </tr></thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">No purchases yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['reference_no']) ?></td>
                <td><?= e($r['supplier_name'] ?? '-') ?></td>
                <td><?= e($r['user_name']) ?></td>
                <td class="text-end"><?= (int)$r['item_count'] ?></td>
                <td class="text-end"><?= money($r['total']) ?></td>
                <td><?= e(date('Y-m-d H:i', strtotime($r['created_at']))) ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
