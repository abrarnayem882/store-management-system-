<?php
require_once __DIR__ . '/../../includes/auth.php';

$q   = trim((string)($_GET['q'] ?? ''));
$cat = (int)($_GET['cat'] ?? 0);
$br  = (int)($_GET['brand'] ?? 0);

$sql = 'SELECT p.*, c.name AS cat_name, b.name AS brand_name, s.name AS sup_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN brands     b ON b.id = p.brand_id
        LEFT JOIN suppliers  s ON s.id = p.supplier_id
        WHERE 1=1';
$args = [];
if ($q !== '') {
    $sql .= ' AND (p.name LIKE :q OR p.sku LIKE :q OR p.barcode LIKE :q)';
    $args[':q'] = '%' . $q . '%';
}
if ($cat > 0) { $sql .= ' AND p.category_id = :cat'; $args[':cat'] = $cat; }
if ($br > 0)  { $sql .= ' AND p.brand_id = :br';    $args[':br']  = $br; }
$sql .= ' ORDER BY p.id DESC';

$stmt = db()->prepare($sql);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$cats   = db()->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$brands = db()->query('SELECT id,name FROM brands ORDER BY name')->fetchAll();

$pageTitle = 'Products';
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="bi bi-box-seam"></i> Products</h3>
    <a href="<?= e(base_url('pages/products/add.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Product</a>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-4">
        <input type="text" class="form-control" name="q" placeholder="Search by name, SKU or barcode..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-3">
        <select class="form-select" name="cat">
            <option value="0">-- All categories --</option>
            <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <select class="form-select" name="brand">
            <option value="0">-- All brands --</option>
            <?php foreach ($brands as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $br === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <button class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Filter</button>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead>
            <tr>
                <th style="width:54px"></th>
                <th>SKU / Barcode</th><th>Name</th><th>Category</th><th>Brand</th>
                <th class="text-end">Cost</th><th class="text-end">Price</th>
                <th class="text-end">Stock</th><th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="9" class="text-center text-muted py-4">No products found.</td></tr>
        <?php else: foreach ($rows as $p): ?>
            <tr>
                <td>
                    <?php if (!empty($p['image'])): ?>
                        <img src="<?= e(uploads_url($p['image'])) ?>" style="width:44px;height:44px;object-fit:cover;border-radius:6px;border:1px solid #dee2e6">
                    <?php else: ?>
                        <div class="text-muted text-center" style="width:44px;height:44px;line-height:44px;border-radius:6px;background:#f1f3f5"><i class="bi bi-image"></i></div>
                    <?php endif; ?>
                </td>
                <td><code><?= e($p['sku']) ?></code><br><small class="text-muted"><?= e($p['barcode'] ?? '') ?></small></td>
                <td><?= e($p['name']) ?><br><small class="text-muted">Unit: <?= e($p['unit']) ?></small></td>
                <td><?= e($p['cat_name'] ?? '-') ?></td>
                <td><?= e($p['brand_name'] ?? '-') ?></td>
                <td class="text-end"><?= money($p['cost_price']) ?></td>
                <td class="text-end"><?= money($p['sell_price']) ?></td>
                <td class="text-end">
                    <?php if ((int)$p['stock'] <= (int)$p['low_stock_at']): ?>
                        <span class="badge bg-danger text-white"><?= (int)$p['stock'] ?></span>
                    <?php else: ?>
                        <span class="badge bg-success text-white"><?= (int)$p['stock'] ?></span>
                    <?php endif; ?>
                </td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('pages/products/edit.php?id=' . (int)$p['id'])) ?>"><i class="bi bi-pencil"></i></a>
                    <form class="d-inline" method="post" action="<?= e(base_url('pages/products/delete.php')) ?>" data-confirm="Delete this product?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
