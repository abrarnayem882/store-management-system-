<?php
require_once __DIR__ . '/../../includes/auth.php';

$errors = [];
$edit = null;
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    $phone= trim((string)($_POST['phone'] ?? ''));
    $email= trim((string)($_POST['email'] ?? ''));
    $addr = trim((string)($_POST['address'] ?? ''));

    if ($action === 'delete' && $id > 0) {
        try { $pdo->prepare('DELETE FROM customers WHERE id=:id')->execute([':id'=>$id]); flash('success','Customer deleted.'); }
        catch (PDOException $e) { flash('danger','Cannot delete customer.'); }
        redirect(base_url('pages/customers/index.php'));
    }

    if ($name === '') $errors[] = 'Name is required.';
    if (!$errors) {
        if ($id > 0) {
            $pdo->prepare('UPDATE customers SET name=:n,phone=:p,email=:e,address=:a WHERE id=:id')
                ->execute([':n'=>$name,':p'=>$phone,':e'=>$email,':a'=>$addr,':id'=>$id]);
            flash('success','Customer updated.');
        } else {
            $pdo->prepare('INSERT INTO customers (name,phone,email,address) VALUES (:n,:p,:e,:a)')
                ->execute([':n'=>$name,':p'=>$phone,':e'=>$email,':a'=>$addr]);
            flash('success','Customer added.');
        }
        redirect(base_url('pages/customers/index.php'));
    }
}

if (($_GET['edit'] ?? 0) > 0) {
    $s = $pdo->prepare('SELECT * FROM customers WHERE id=:id');
    $s->execute([':id' => (int)$_GET['edit']]);
    $edit = $s->fetch();
}

$rows = $pdo->query('SELECT * FROM customers ORDER BY id DESC')->fetchAll();

$pageTitle = 'Customers';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-people"></i> Customers</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<div class="row g-3">
<div class="col-md-4">
    <div class="card p-3">
        <h6><?= $edit ? 'Edit Customer' : 'Add Customer' ?></h6>
        <form method="post" class="row g-2">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
            <div class="col-12"><label class="form-label">Name *</label>
                <input type="text" name="name" required class="form-control" value="<?= e($edit['name'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= e($edit['phone'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($edit['email'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label">Address</label>
                <textarea name="address" class="form-control"><?= e($edit['address'] ?? '') ?></textarea></div>
            <div class="col-12">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= e(base_url('pages/customers/index.php')) ?>">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<div class="col-md-8">
    <div class="card">
        <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">No customers yet.</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['name']) ?></td>
                    <td><?= e($r['phone']) ?></td>
                    <td><?= e($r['email']) ?></td>
                    <td class="text-muted"><?= e($r['address']) ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-secondary" href="?edit=<?= (int)$r['id'] ?>"><i class="bi bi-pencil"></i></a>
                        <form class="d-inline" method="post" data-confirm="Delete this customer?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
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
