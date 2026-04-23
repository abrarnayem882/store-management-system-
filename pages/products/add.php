<?php
require_once __DIR__ . '/../../includes/auth.php';

$errors = [];
$form = [
    'sku' => '', 'barcode' => '', 'name' => '', 'category_id' => '', 'brand_id' => '', 'supplier_id' => '',
    'unit' => 'pcs', 'cost_price' => '0', 'sell_price' => '0', 'tax_rate' => '0',
    'stock' => '0', 'low_stock_at' => '5', 'description' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($form as $k => $_) $form[$k] = trim((string)($_POST[$k] ?? ''));

    if ($form['sku'] === '')  $errors[] = 'SKU is required.';
    if ($form['name'] === '') $errors[] = 'Name is required.';
    if (!is_numeric($form['cost_price'])) $errors[] = 'Cost price must be a number.';
    if (!is_numeric($form['sell_price'])) $errors[] = 'Sell price must be a number.';
    if (!ctype_digit($form['stock'])) $errors[] = 'Stock must be a whole number.';
    if (!ctype_digit($form['low_stock_at'])) $errors[] = 'Low-stock threshold must be a whole number.';

    $imageName = null;
    if (!$errors && !empty($_FILES['image']['name'])) {
        if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','gif','webp'], true)) {
                $errors[] = 'Image must be JPG, PNG, GIF, or WebP.';
            } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
                $errors[] = 'Image must be under 3 MB.';
            } else {
                $imageName = 'p_' . bin2hex(random_bytes(6)) . '.' . $ext;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], uploads_dir() . '/' . $imageName)) {
                    $errors[] = 'Failed to save uploaded image.';
                }
            }
        }
    }

    if (!$errors) {
        try {
            if ($form['barcode'] === '') $form['barcode'] = 'BC' . str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $stmt = db()->prepare(
                'INSERT INTO products (sku,barcode,name,category_id,brand_id,supplier_id,unit,cost_price,sell_price,tax_rate,stock,low_stock_at,description,image)
                 VALUES (:sku,:bc,:name,:cat,:br,:sup,:unit,:cost,:sell,:tax,:stock,:low,:desc,:img)'
            );
            $stmt->execute([
                ':sku'=>$form['sku'], ':bc'=>$form['barcode'], ':name'=>$form['name'],
                ':cat'=>$form['category_id'] !== '' ? (int)$form['category_id'] : null,
                ':br' =>$form['brand_id']    !== '' ? (int)$form['brand_id']    : null,
                ':sup'=>$form['supplier_id'] !== '' ? (int)$form['supplier_id'] : null,
                ':unit'=>$form['unit'] ?: 'pcs',
                ':cost'=>$form['cost_price'], ':sell'=>$form['sell_price'], ':tax'=>$form['tax_rate'],
                ':stock'=>(int)$form['stock'], ':low'=>(int)$form['low_stock_at'],
                ':desc'=>$form['description'], ':img'=>$imageName,
            ]);
            log_activity('create', 'product', (int)db()->lastInsertId(), $form['name']);
            flash('success', 'Product added successfully.');
            redirect(base_url('pages/products/index.php'));
        } catch (PDOException $e) {
            $errors[] = str_contains($e->getMessage(), 'Duplicate') ? 'SKU or barcode already exists.' : $e->getMessage();
        }
    }
}

$cats    = db()->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$brands  = db()->query('SELECT id,name FROM brands     ORDER BY name')->fetchAll();
$sups    = db()->query('SELECT id,name FROM suppliers  ORDER BY name')->fetchAll();

$pageTitle = 'Add Product';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-plus-square"></i> Add Product</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div><?php endif; ?>

<div class="card p-4">
<form method="post" class="row g-3" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="col-md-3"><label class="form-label">SKU *</label>
        <input type="text" name="sku" class="form-control" required value="<?= e($form['sku']) ?>"></div>
    <div class="col-md-3"><label class="form-label">Barcode</label>
        <input type="text" name="barcode" class="form-control" value="<?= e($form['barcode']) ?>" placeholder="auto-generated if empty"></div>
    <div class="col-md-6"><label class="form-label">Name *</label>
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
                <option value="<?= $u ?>" <?= $form['unit']===$u ? 'selected' : '' ?>><?= $u ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="col-md-2"><label class="form-label">Cost *</label>
        <input type="number" step="0.01" name="cost_price" class="form-control" required value="<?= e($form['cost_price']) ?>"></div>
    <div class="col-md-2"><label class="form-label">Sell *</label>
        <input type="number" step="0.01" name="sell_price" class="form-control" required value="<?= e($form['sell_price']) ?>"></div>
    <div class="col-md-2"><label class="form-label">Tax %</label>
        <input type="number" step="0.01" name="tax_rate" class="form-control" value="<?= e($form['tax_rate']) ?>"></div>
    <div class="col-md-2"><label class="form-label">Stock</label>
        <input type="number" step="1" name="stock" class="form-control" value="<?= e($form['stock']) ?>"></div>
    <div class="col-md-2"><label class="form-label">Low-Stock At</label>
        <input type="number" step="1" name="low_stock_at" class="form-control" value="<?= e($form['low_stock_at']) ?>"></div>

    <div class="col-md-6"><label class="form-label">Image</label>
        <input type="file" name="image" accept="image/*" class="form-control"></div>
    <div class="col-md-6"><label class="form-label">Description</label>
        <input type="text" name="description" class="form-control" value="<?= e($form['description']) ?>"></div>

    <div class="col-12">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Save Product</button>
        <a class="btn btn-outline-secondary" href="<?= e(base_url('pages/products/index.php')) ?>">Cancel</a>
    </div>
</form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
