<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = db();

$rows = $pdo->query(
    "SELECT pr.*, p.reference_no AS purchase_ref, u.name AS user_name, s.name AS supplier_name
     FROM purchase_returns pr
     JOIN purchases p ON p.id=pr.purchase_id
     JOIN users u ON u.id=pr.user_id
     LEFT JOIN suppliers s ON s.id=p.supplier_id
     ORDER BY pr.id DESC LIMIT 200"
)->fetchAll();

$pageTitle = 'Purchase Returns';
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="bi bi-arrow-return-right"></i> Purchase Returns</h3>
    <a href="<?= e(base_url('pages/purchase_returns/new.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New Return</a>
</div>
<div class="card">
    <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr><th>Ref</th><th>Purchase</th><th>Supplier</th><th>By</th><th>Note</th><th class="text-end">Credit</th><th>Date</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No purchase returns yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['reference_no']) ?></td>
                <td><?= e($r['purchase_ref']) ?></td>
                <td><?= e($r['supplier_name'] ?? '-') ?></td>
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
