<?php
require_once __DIR__ . '/../../includes/auth.php';

$rows = db()->query(
    'SELECT p.*, c.name AS cat_name, s.name AS sup_name
       FROM products p
       LEFT JOIN categories c ON c.id = p.category_id
       LEFT JOIN suppliers  s ON s.id = p.supplier_id
      WHERE p.stock <= p.low_stock_at
      ORDER BY p.stock ASC'
)->fetchAll();

$pageTitle = 'Low-Stock Report';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-exclamation-triangle"></i> Low-Stock Report</h3>

<div class="mb-3 d-flex flex-wrap gap-2 no-print">
    <a class="btn btn-outline-primary" href="<?= e(base_url('pages/reports/sales.php')) ?>">Sales</a>
    <a class="btn btn-outline-primary active" href="<?= e(base_url('pages/reports/low_stock.php')) ?>">Low Stock</a>
    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>

<div class="card">
    <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr><th>SKU</th><th>Name</th><th>Category</th><th>Supplier</th><th class="text-end">Stock</th><th class="text-end">Threshold</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">No products below their low-stock threshold. </td></tr>
        <?php else: foreach ($rows as $p): ?>
            <tr>
                <td><code><?= e($p['sku']) ?></code></td>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['cat_name'] ?? '-') ?></td>
                <td><?= e($p['sup_name'] ?? '-') ?></td>
                <td class="text-end"><span class="badge badge-low text-white"><?= (int)$p['stock'] ?></span></td>
                <td class="text-end text-muted"><?= (int)$p['low_stock_at'] ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
