<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = db();
$errors = [];

$purchaseId = (int)($_GET['purchase_id'] ?? $_POST['purchase_id'] ?? 0);
$purchase = null; $items = [];

if ($purchaseId > 0) {
    $s = $pdo->prepare('SELECT p.*, s.name AS supplier_name FROM purchases p LEFT JOIN suppliers s ON s.id=p.supplier_id WHERE p.id=:id');
    $s->execute([':id'=>$purchaseId]);
    $purchase = $s->fetch();
    if ($purchase) {
        $i = $pdo->prepare(
           "SELECT pi.id, pi.product_id, pi.quantity AS bought_qty, pi.unit_cost, p.sku, p.name, p.stock,
                   COALESCE((SELECT SUM(pri.quantity) FROM purchase_return_items pri
                             JOIN purchase_returns pr ON pr.id=pri.return_id
                             WHERE pri.product_id=pi.product_id AND pr.purchase_id=:pid1),0) AS returned_qty
            FROM purchase_items pi JOIN products p ON p.id=pi.product_id WHERE pi.purchase_id=:pid2"
        );
        $i->execute([':pid1'=>$purchaseId, ':pid2'=>$purchaseId]);
        $items = $i->fetchAll();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_return']) && $purchase) {
    csrf_check();
    $note = trim((string)($_POST['note'] ?? ''));
    $qties = $_POST['qty'] ?? [];
    $picks = [];
    foreach ($items as $it) {
        $pid = (int)$it['product_id'];
        $q = (int)($qties[$pid] ?? 0);
        $maxReturnable = (int)$it['bought_qty'] - (int)$it['returned_qty'];
        if ($q > 0) {
            if ($q > $maxReturnable) { $errors[] = "Cannot return more than {$maxReturnable} of {$it['name']}."; continue; }
            if ($q > (int)$it['stock']) { $errors[] = "Cannot return {$q} of {$it['name']} — only {$it['stock']} in stock."; continue; }
            $picks[] = ['product_id'=>$pid, 'quantity'=>$q, 'unit_cost'=>(float)$it['unit_cost'], 'line_total'=>$q*(float)$it['unit_cost']];
        }
    }
    if (!$picks && !$errors) $errors[] = 'Select at least one item to return.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $total = array_sum(array_column($picks,'line_total'));
            $ref   = generate_reference('PR-');
            $pdo->prepare('INSERT INTO purchase_returns (reference_no,purchase_id,user_id,total,note) VALUES (:r,:p,:u,:t,:n)')
                ->execute([':r'=>$ref,':p'=>$purchaseId,':u'=>current_user()['id'],':t'=>$total,':n'=>$note]);
            $rid = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO purchase_return_items (return_id,product_id,quantity,unit_cost,line_total) VALUES (:r,:p,:q,:c,:l)');
            $upd = $pdo->prepare('UPDATE products SET stock=stock-:q WHERE id=:id');
            foreach ($picks as $p) {
                $ins->execute([':r'=>$rid, ':p'=>$p['product_id'], ':q'=>$p['quantity'], ':c'=>$p['unit_cost'], ':l'=>$p['line_total']]);
                $upd->execute([':q'=>$p['quantity'], ':id'=>$p['product_id']]);
            }
            $pdo->commit();
            log_activity('create','purchase_return',$rid,'From purchase '.$purchase['reference_no']);
            flash('success','Return '.$ref.' processed. Stock decremented.');
            redirect(base_url('pages/purchase_returns/index.php'));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

$purchases = $pdo->query("SELECT id,reference_no,created_at,total FROM purchases WHERE status<>'void' ORDER BY id DESC LIMIT 100")->fetchAll();

$pageTitle = 'New Purchase Return';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-arrow-return-right"></i> New Purchase Return</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<form method="get" class="card p-3 mb-3">
    <div class="row g-2">
        <div class="col-md-8"><label class="form-label">Select original purchase</label>
            <select name="purchase_id" class="form-select" onchange="this.form.submit()">
                <option value="0">-- Choose purchase --</option>
                <?php foreach ($purchases as $s): ?>
                    <option value="<?= (int)$s['id'] ?>" <?= $purchaseId===(int)$s['id']?'selected':'' ?>>
                        <?= e($s['reference_no']) ?> (<?= e(date('Y-m-d', strtotime($s['created_at']))) ?>) — <?= money($s['total']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</form>

<?php if ($purchase): ?>
<form method="post" class="card p-3">
    <?= csrf_field() ?>
    <input type="hidden" name="purchase_id" value="<?= (int)$purchaseId ?>">
    <input type="hidden" name="submit_return" value="1">
    <div class="mb-2 text-muted">
        Purchase <strong><?= e($purchase['reference_no']) ?></strong> · Supplier: <?= e($purchase['supplier_name'] ?? '-') ?> · Total <?= money($purchase['total']) ?>
    </div>
    <div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th>SKU</th><th>Product</th><th class="text-end">Bought</th><th class="text-end">Already Returned</th><th class="text-end">Stock</th><th class="text-end">Cost</th><th style="width:140px">Return Qty</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): $max = min((int)$it['bought_qty'] - (int)$it['returned_qty'], (int)$it['stock']); ?>
            <tr>
                <td><code><?= e($it['sku']) ?></code></td>
                <td><?= e($it['name']) ?></td>
                <td class="text-end"><?= (int)$it['bought_qty'] ?></td>
                <td class="text-end"><?= (int)$it['returned_qty'] ?></td>
                <td class="text-end"><?= (int)$it['stock'] ?></td>
                <td class="text-end"><?= money($it['unit_cost']) ?></td>
                <td><input type="number" min="0" max="<?= $max ?>" name="qty[<?= (int)$it['product_id'] ?>]" class="form-control" value="0" <?= $max<=0 ? 'disabled' : '' ?>></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="mb-3"><label class="form-label">Reason / Note</label>
        <input type="text" name="note" class="form-control" placeholder="e.g. defective, wrong shipment"></div>
    <div>
        <button class="btn btn-success"><i class="bi bi-check-circle"></i> Process Return &amp; Adjust Stock</button>
        <a href="<?= e(base_url('pages/purchase_returns/index.php')) ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
