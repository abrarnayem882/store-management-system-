<?php
require_once __DIR__ . '/../../includes/auth.php';

$errors = [];
$edit = null;
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $name   = trim((string)($_POST['name'] ?? ''));

    if ($action === 'delete' && $id > 0) {
        try {
            $pdo->prepare('DELETE FROM brands WHERE id=:id')->execute([':id'=>$id]);
            flash('success','Brand deleted.');
        } catch (PDOException $e) { flash('danger','Cannot delete brand.'); }
        redirect(base_url('pages/brands/index.php'));
    }

    if ($name === '') $errors[] = 'Name is required.';
    if (!$errors) {
        try {
            if ($id > 0) {
                $pdo->prepare('UPDATE brands SET name=:n WHERE id=:id')->execute([':n'=>$name,':id'=>$id]);
                flash('success','Brand updated.');
            } else {
                $pdo->prepare('INSERT INTO brands (name) VALUES (:n)')->execute([':n'=>$name]);
                flash('success','Brand added.');
            }
            redirect(base_url('pages/brands/index.php'));
        } catch (PDOException $e) {
            $errors[] = str_contains($e->getMessage(),'Duplicate') ? 'Name already exists.' : $e->getMessage();
        }
    }
}

if (($_GET['edit'] ?? 0) > 0) {
    $s = $pdo->prepare('SELECT * FROM brands WHERE id=:id');
    $s->execute([':id' => (int)$_GET['edit']]);
    $edit = $s->fetch();
}

$rows = $pdo->query(
    'SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id=b.id) AS product_count
     FROM brands b ORDER BY b.name'
)->fetchAll();

$pageTitle = 'Brands';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-bookmark-star"></i> Brands</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<div class="row g-3">
<div class="col-md-4">
    <div class="card p-3">
        <h6><?= $edit ? 'Edit Brand' : 'Add Brand' ?></h6>
        <form method="post" class="row g-2">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
            <div class="col-12"><label class="form-label">Name *</label>
                <input type="text" name="name" required class="form-control" value="<?= e($edit['name'] ?? '') ?>"></div>
            <div class="col-12">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= e(base_url('pages/brands/index.php')) ?>">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<div class="col-md-8">
    <div class="card">
        <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Name</th><th class="text-end">Products</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="3" class="text-center text-muted py-4">No brands yet.</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['name']) ?></td>
                    <td class="text-end"><?= (int)$r['product_count'] ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-secondary" href="?edit=<?= (int)$r['id'] ?>"><i class="bi bi-pencil"></i></a>
                        <form class="d-inline" method="post" data-confirm="Delete this brand?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
