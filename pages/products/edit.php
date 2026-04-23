<?php
require_once __DIR__ . '/../../includes/auth.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) { flash('danger','Invalid product id.'); redirect(base_url('pages/products/index.php')); }

$stmt = db()->prepare('SELECT * FROM products WHERE id = :id');
$stmt->execute([':id' => $id]);
$p = $stmt->fetch();
if (!$p) { flash('danger','Product not found.'); redirect(base_url('pages/products/index.php')); }

$errors = [];
$form = $p;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['sku','barcode','name','category_id','brand_id','supplier_id','unit','cost_price','sell_price','tax_rate','stock','low_stock_at','description'] as $k) {
        $form[$k] = trim((string)($_POST[$k] ?? ''));
    }
    if ($form['sku'] === '')  $errors[] = 'SKU is required.';
    if ($form['name'] === '') $errors[] = 'Name is required.';

    $imageName = $p['image'];
    if (!$errors && !empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'], true) && $_FILES['image']['size'] <= 3*1024*1024) {
            $imageName = 'p_' . bin2hex(random_bytes(6)) . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], uploads_dir() . '/' . $imageName);
            if ($p['image']) { @unlink(uploads_dir() . '/' . $p['image']); }
        } else {
            $errors[] = 'Invalid image.';
        }
    }

    if (!$errors) {
        try {
            $u = db()->prepare(
                'UPDATE products SET sku=:sku,barcode=:bc,name=:name,category_id=:cat,brand_id=:br,supplier_id=:sup,
                 unit=:unit,cost_price=:cost,sell_price=:sell,tax_rate=:tax,stock=:stock,low_stock_at=:low,description=:desc,image=:img
                 WHERE id=:id'
            );
            $u->execute([
                ':sku'=>$form['sku'], ':bc'=>$form['barcode'] ?: null, ':name'=>$form['name'],
                ':cat'=>$form['category_id'] !== '' ? (int)$form['category_id'] : null,
                ':br' =>$form['brand_id']    !== '' ? (int)$form['brand_id']    : null,
                ':sup'=>$form['supplier_id'] !== '' ? (int)$form['supplier_id'] : null,
                ':unit'=>$form['unit'] ?: 'pcs',
                ':cost'=>$form['cost_price'], ':sell'=>$form['sell_price'], ':tax'=>$form['tax_rate'] ?: 0,
                ':stock'=>(int)$form['stock'], ':low'=>(int)$form['low_stock_at'],
                ':desc'=>$form['description'], ':img'=>$imageName, ':id'=>$id,
            ]);
            log_activity('update', 'product', $id, $form['name']);
            flash('success','Product updated.');
            redirect(base_url('pages/products/index.php'));
        } catch (PDOException $e) {
            $errors[] = str_contains($e->getMessage(),'Duplicate') ? 'SKU or barcode already exists.' : $e->getMessage();
        }
    }
}

$cats   = db()->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$brands = db()->query('SELECT id,name FROM brands     ORDER BY name')->fetchAll();
$sups   = db()->query('SELECT id,name FROM suppliers ORDER BY name')->fetchAll();

$pageTitle = 'Edit Product';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-pencil-square"></i> Edit Product</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div><?php endif; ?>

<div class="card p-4">
<form method="post" class="row g-3" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">
    <?php if (!empty($p['image'])): ?>
        <div class="col-md-2 text-center">
            <img src="<?= e(uploads_url($p['image'])) ?>" class="img-thumbnail" style="max-height:120px;object-fit:cover">
            <div class="text-muted small">Current image</div>
        </div>
    <?php endif; ?>
    <div class="col-md-<?= !empty($p['image']) ? 3 : 3 ?>"><label class="form-label">SKU *</label>
        <input type="text" name="sku" class="form-control" required value="<?= e($form['sku']) ?>"></div>
    <div class="col-md-3"><label class="form-label">Barcode</label>
        <input type="text" name="barcode" class="form-control" value="<?= e($form['barcode'] ?? '') ?>"></div>
    <div class="col-md-<?= !empty($p['image']) ? 4 : 6 ?>"><label class="form-label">Name *</label>
        <input type="text" name="name" class="form-control" required value="<?= e($form['name']) ?>"></div>

    <div class="col-md-4"><label class="form-label">Category</label>
        <select name="category_id" class="form-select">
            <option value="">-- None --</option>
            <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (string)$form['category_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
    <div class="col-md-4"><label class="form-label">Brand</label>
        <select name="brand_id" class="form-select">
            <option value="">-- None --</option>
            <?php foreach ($brands as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (string)$form['brand_id'] === (string)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?>
        </select></div>
    <div class="col-md-4"><label class="form-label">Supplier</label>
        <select name="supplier_id" class="form-select">
            <option value="">-- None --</option>
            <?php foreach ($sups as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (string)$form['supplier_id'] === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
        </select></div>

    <div class="col-md-2"><label class="form-label">Unit</label>
        <select name="unit" class="form-select">
            <?php foreach (['pcs','kg','g','ltr','ml','box','pack','m','cm'] as $u): ?>
                <option value="<?= $u ?>" <?= ($form['unit'] ?? 'pcs')===$u ? 'selected' : '' ?>><?= $u ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="col-md-2"><label class="form-label">Cost *</label>
        <input type="number" step="0.01" name="cost_price" class="form-control" required value="<?= e($form['cost_price']) ?>"></div>
    <div class="col-md-2"><label class="form-label">Sell *</label>
        <input type="number" step="0.01" name="sell_price" class="form-control" required value="<?= e($form['sell_price']) ?>"></div>
    <div class="col-md-2"><label class="form-label">Tax %</label>
        <input type="number" step="0.01" name="tax_rate" class="form-control" value="<?= e($form['tax_rate'] ?? 0) ?>"></div>
    <div class="col-md-2"><label class="form-label">Stock</label>
        <input type="number" step="1" name="stock" class="form-control" value="<?= e($form['stock']) ?>"></div>
    <div class="col-md-2"><label class="form-label">Low-Stock At</label>
        <input type="number" step="1" name="low_stock_at" class="form-control" value="<?= e($form['low_stock_at']) ?>"></div>

    <div class="col-md-6"><label class="form-label">Replace image</label>
        <input type="file" name="image" accept="image/*" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Description</label>
        <input type="text" name="description" class="form-control" value="<?= e($form['description'] ?? '') ?>"></div>

    <div class="col-12">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Update</button>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('pages/products/index.php')) ?>">Cancel</a>
    </div>
</form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
