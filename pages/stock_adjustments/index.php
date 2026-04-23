<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $productId = (int)($_POST['product_id'] ?? 0);
    $direction = $_POST['direction'] ?? 'in';
    $qty       = (int)($_POST['quantity'] ?? 0);
    $reason    = trim((string)($_POST['reason'] ?? ''));
    $note      = trim((string)($_POST['note'] ?? ''));

    if ($productId <= 0)            $errors[] = 'Select a product.';
    if ($qty <= 0)                  $errors[] = 'Quantity must be positive.';
    if (!in_array($direction, ['in','out'], true)) $errors[] = 'Invalid direction.';
    if ($reason === '')             $errors[] = 'Reason is required.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $p = $pdo->prepare('SELECT stock, name FROM products WHERE id=:id FOR UPDATE');
            $p->execute([':id'=>$productId]);
            $prod = $p->fetch();
            if (!$prod) throw new RuntimeException('Product not found.');
            if ($direction === 'out' && (int)$prod['stock'] < $qty) {
                throw new RuntimeException('Not enough stock (have ' . $prod['stock'] . ').');
            }
            $delta = $direction === 'in' ? $qty : -$qty;
            $pdo->prepare('UPDATE products SET stock=stock+:d WHERE id=:id')->execute([':d'=>$delta,':id'=>$productId]);
            $pdo->prepare('INSERT INTO stock_adjustments (product_id,user_id,direction,quantity,reason,note) VALUES (:p,:u,:d,:q,:r,:n)')
                ->execute([':p'=>$productId, ':u'=>current_user()['id'], ':d'=>$direction, ':q'=>$qty, ':r'=>$reason, ':n'=>$note]);
            $pdo->commit();
            log_activity('create', 'stock_adjustment', (int)$pdo->lastInsertId(), "{$direction} {$qty} for {$prod['name']}: {$reason}");
            flash('success','Stock adjustment recorded.');
            redirect(base_url('pages/stock_adjustments/index.php'));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

$products = $pdo->query('SELECT id,sku,name,stock,unit FROM products ORDER BY name')->fetchAll();
$rows = $pdo->query(
    "SELECT sa.*, p.name AS product_name, p.sku, u.name AS user_name
     FROM stock_adjustments sa
     JOIN products p ON p.id=sa.product_id
     JOIN users u    ON u.id=sa.user_id
     ORDER BY sa.id DESC LIMIT 200"
)->fetchAll();

$pageTitle = 'Stock Adjustments';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-arrow-down-up"></i> Stock Adjustments</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<div class="row g-3">
<div class="col-md-4">
    <div class="card p-3">
        <h6>New Adjustment</h6>
        <form method="post" class="row g-2">
            <?= csrf_field() ?>
            <div class="col-12"><label class="form-label">Product</label>
                <select name="product_id" class="form-select" required>
                    <option value="">-- Select --</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"><?= e($p['sku']) ?> — <?= e($p['name']) ?> (stock: <?= (int)$p['stock'] ?> <?= e($p['unit']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6"><label class="form-label">Direction</label>
                <select name="direction" class="form-select">
                    <option value="in">Stock In (+)</option>
                    <option value="out">Stock Out (−)</option>
                </select>
            </div>
            <div class="col-6"><label class="form-label">Quantity</label>
                <input type="number" min="1" name="quantity" class="form-control" required value="1"></div>
            <div class="col-12"><label class="form-label">Reason</label>
                <select name="reason" class="form-select" required>
                    <option value="Damage">Damage</option>
                    <option value="Loss">Loss / Theft</option>
                    <option value="Physical Count">Physical Count</option>
                    <option value="Expiry">Expired</option>
                    <option value="Initial">Initial / Transfer-in</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="col-12"><label class="form-label">Note</label>
                <input type="text" name="note" class="form-control"></div>
            <div class="col-12">
                <button class="btn btn-primary w-100"><i class="bi bi-save"></i> Save Adjustment</button>
            </div>
        </form>
    </div>
</div>
<div class="col-md-8">
    <div class="card">
        <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Date</th><th>Product</th><th class="text-end">Qty</th><th>Reason</th><th>By</th><th>Note</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No adjustments yet.</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><?= e(date('Y-m-d H:i', strtotime($r['created_at']))) ?></td>
                    <td><code><?= e($r['sku']) ?></code> <?= e($r['product_name']) ?></td>
                    <td class="text-end"><?= $r['direction']==='in' ? '+' : '−' ?><?= (int)$r['quantity'] ?></td>
                    <td><?= e($r['reason']) ?></td>
                    <td><?= e($r['user_name']) ?></td>
                    <td class="text-muted small"><?= e($r['note']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
