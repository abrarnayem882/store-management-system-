<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$errors = [];
$edit = null;
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $name   = trim((string)($_POST['name'] ?? ''));
    $user   = trim((string)($_POST['username'] ?? ''));
    $email  = trim((string)($_POST['email'] ?? ''));
    $role   = ($_POST['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff';
    $pass   = (string)($_POST['password'] ?? '');

    if ($action === 'delete' && $id > 0) {
        if ($id === (int)current_user()['id']) {
            flash('danger','You cannot delete your own account.');
        } else {
            try { $pdo->prepare('DELETE FROM users WHERE id=:id')->execute([':id'=>$id]); flash('success','User deleted.'); }
            catch (PDOException $e) { flash('danger','Cannot delete user (referenced in sales/purchases).'); }
        }
        redirect(base_url('pages/users/index.php'));
    }

    if ($name === '' || $user === '' || $email === '') $errors[] = 'Name, username and email are required.';
    if ($id === 0 && $pass === '')                      $errors[] = 'Password is required for new users.';
    if ($pass !== '' && strlen($pass) < 6)              $errors[] = 'Password must be at least 6 characters.';

    if (!$errors) {
        try {
            if ($id > 0) {
                if ($pass !== '') {
                    $pdo->prepare('UPDATE users SET name=:n,username=:u,email=:e,role=:r,password_hash=:p WHERE id=:id')
                        ->execute([':n'=>$name,':u'=>$user,':e'=>$email,':r'=>$role,':p'=>password_hash($pass,PASSWORD_DEFAULT),':id'=>$id]);
                } else {
                    $pdo->prepare('UPDATE users SET name=:n,username=:u,email=:e,role=:r WHERE id=:id')
                        ->execute([':n'=>$name,':u'=>$user,':e'=>$email,':r'=>$role,':id'=>$id]);
                }
                flash('success','User updated.');
            } else {
                $pdo->prepare('INSERT INTO users (name,username,email,password_hash,role) VALUES (:n,:u,:e,:p,:r)')
                    ->execute([':n'=>$name,':u'=>$user,':e'=>$email,':p'=>password_hash($pass,PASSWORD_DEFAULT),':r'=>$role]);
                flash('success','User added.');
            }
            redirect(base_url('pages/users/index.php'));
        } catch (PDOException $e) {
            $errors[] = str_contains($e->getMessage(),'Duplicate') ? 'Username or email already exists.' : $e->getMessage();
        }
    }
}

if (($_GET['edit'] ?? 0) > 0) {
    $s = $pdo->prepare('SELECT * FROM users WHERE id=:id');
    $s->execute([':id' => (int)$_GET['edit']]);
    $edit = $s->fetch();
}

$rows = $pdo->query('SELECT id,name,username,email,role,created_at FROM users ORDER BY id')->fetchAll();

$pageTitle = 'Users';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-person-gear"></i> Users</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<div class="row g-3">
<div class="col-md-4">
    <div class="card p-3">
        <h6><?= $edit ? 'Edit User' : 'Add User' ?></h6>
        <form method="post" class="row g-2">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
            <div class="col-12"><label class="form-label">Name *</label>
                <input type="text" name="name" required class="form-control" value="<?= e($edit['name'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label">Username *</label>
                <input type="text" name="username" required class="form-control" value="<?= e($edit['username'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label">Email *</label>
                <input type="email" name="email" required class="form-control" value="<?= e($edit['email'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="staff" <?= (($edit['role'] ?? '') === 'staff') ? 'selected' : '' ?>>Staff</option>
                    <option value="admin" <?= (($edit['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin</option>
                </select></div>
            <div class="col-12"><label class="form-label">Password <?= $edit ? '(leave blank to keep current)' : '*' ?></label>
                <input type="password" name="password" class="form-control" <?= $edit ? '' : 'required' ?>></div>
            <div class="col-12">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= e(base_url('pages/users/index.php')) ?>">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>
<div class="col-md-8">
    <div class="card">
        <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['name']) ?></td>
                    <td><?= e($r['username']) ?></td>
                    <td><?= e($r['email']) ?></td>
                    <td><span class="badge bg-secondary"><?= e($r['role']) ?></span></td>
                    <td><?= e(date('Y-m-d', strtotime($r['created_at']))) ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-secondary" href="?edit=<?= (int)$r['id'] ?>"><i class="bi bi-pencil"></i></a>
                        <?php if ((int)$r['id'] !== (int)current_user()['id']): ?>
                        <form class="d-inline" method="post" data-confirm="Delete this user?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
