<?php
require_once __DIR__ . '/../../includes/auth.php';

$pdo = db();
$errors = [];
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'delete' && $id > 0) {
        $pdo->prepare('DELETE FROM expenses WHERE id=:id')->execute([':id'=>$id]);
        log_activity('delete','expense',$id);
        flash('success','Expense deleted.');
        redirect(base_url('pages/expenses/index.php'));
    }

    if ($action === 'add_category') {
        $name = trim((string)($_POST['cat_name'] ?? ''));
        if ($name !== '') {
            try {
                $pdo->prepare('INSERT INTO expense_categories (name) VALUES (:n)')->execute([':n'=>$name]);
                flash('success','Category added.');
            } catch (PDOException $e) { flash('danger','Category already exists.'); }
        }
        redirect(base_url('pages/expenses/index.php'));
    }

    $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
    $title      = trim((string)($_POST['title'] ?? ''));
    $amount     = (float)($_POST['amount'] ?? 0);
    $spent_on   = $_POST['spent_on'] ?? date('Y-m-d');
    $note       = trim((string)($_POST['note'] ?? ''));

    if ($title === '')  $errors[] = 'Title is required.';
    if ($amount <= 0)    $errors[] = 'Amount must be positive.';

    if (!$errors) {
        if ($id > 0) {
            $pdo->prepare('UPDATE expenses SET category_id=:c,title=:t,amount=:a,spent_on=:d,note=:n WHERE id=:id')
                ->execute([':c'=>$categoryId, ':t'=>$title, ':a'=>$amount, ':d'=>$spent_on, ':n'=>$note, ':id'=>$id]);
            log_activity('update','expense',$id,$title);
            flash('success','Expense updated.');
        } else {
            $pdo->prepare('INSERT INTO expenses (category_id,user_id,title,amount,spent_on,note) VALUES (:c,:u,:t,:a,:d,:n)')
                ->execute([':c'=>$categoryId,':u'=>current_user()['id'],':t'=>$title,':a'=>$amount,':d'=>$spent_on,':n'=>$note]);
            log_activity('create','expense',(int)$pdo->lastInsertId(),$title);
            flash('success','Expense added.');
        }
        redirect(base_url('pages/expenses/index.php'));
    }
}

if (($_GET['edit'] ?? 0) > 0) {
    $s = $pdo->prepare('SELECT * FROM expenses WHERE id=:id');
    $s->execute([':id'=>(int)$_GET['edit']]);
    $edit = $s->fetch();
}

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$categories = $pdo->query('SELECT * FROM expense_categories ORDER BY name')->fetchAll();
$rows = $pdo->prepare(
    "SELECT e.*, ec.name AS category_name, u.name AS user_name
     FROM expenses e LEFT JOIN expense_categories ec ON ec.id=e.category_id
     JOIN users u ON u.id=e.user_id
     WHERE e.spent_on BETWEEN :f AND :t
     ORDER BY e.spent_on DESC, e.id DESC"
);
$rows->execute([':f'=>$from, ':t'=>$to]);
$rows = $rows->fetchAll();
$total = array_sum(array_column($rows, 'amount'));

$pageTitle = 'Expenses';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-wallet2"></i> Expenses</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<div class="row g-3">
<div class="col-md-4">
    <div class="card p-3 mb-3">
        <h6><?= $edit ? 'Edit Expense' : 'Add Expense' ?></h6>
        <form method="post" class="row g-2">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
            <div class="col-12"><label class="form-label">Title *</label>
                <input type="text" name="title" class="form-control" required value="<?= e($edit['title'] ?? '') ?>"></div>
            <div class="col-6"><label class="form-label">Amount *</label>
                <input type="number" step="0.01" name="amount" class="form-control" required value="<?= e($edit['amount'] ?? '') ?>"></div>
            <div class="col-6"><label class="form-label">Date *</label>
                <input type="date" name="spent_on" class="form-control" required value="<?= e($edit['spent_on'] ?? date('Y-m-d')) ?>"></div>
            <div class="col-12"><label class="form-label">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">-- None --</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (int)($edit['category_id'] ?? 0) === (int)$c['id'] ? 'selected':'' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12"><label class="form-label">Note</label>
                <input type="text" name="note" class="form-control" value="<?= e($edit['note'] ?? '') ?>"></div>
            <div class="col-12">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= e(base_url('pages/expenses/index.php')) ?>">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card p-3">
        <h6>Add Category</h6>
        <form method="post" class="d-flex gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_category">
            <input type="text" name="cat_name" class="form-control" placeholder="New category" required>
            <button class="btn btn-outline-primary"><i class="bi bi-plus"></i></button>
        </form>
        <?php if ($categories): ?>
            <div class="mt-2 small text-muted">
                <?= e(implode(', ', array_column($categories,'name'))) ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="col-md-8">
    <form class="row g-2 mb-2" method="get">
        <div class="col-md-4"><label class="form-label small mb-0">From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
        <div class="col-md-4"><label class="form-label small mb-0">To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary w-100"><i class="bi bi-funnel"></i></button></div>
        <div class="col-md-2 d-flex align-items-end justify-content-end">
            <div><small class="text-muted">Total</small><div class="fw-bold"><?= money($total) ?></div></div>
        </div>
    </form>
    <div class="card">
        <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Date</th><th>Title</th><th>Category</th><th>By</th><th class="text-end">Amount</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No expenses in this range.</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['spent_on']) ?></td>
                    <td><?= e($r['title']) ?><?php if($r['note']): ?><br><small class="text-muted"><?= e($r['note']) ?></small><?php endif; ?></td>
                    <td><?= e($r['category_name'] ?? '-') ?></td>
                    <td><?= e($r['user_name']) ?></td>
                    <td class="text-end"><?= money($r['amount']) ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-secondary" href="?edit=<?= (int)$r['id'] ?>"><i class="bi bi-pencil"></i></a>
                        <form class="d-inline" method="post" data-confirm="Delete this expense?">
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
