<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = db();
$errors = [];

$saleId = (int)($_GET['sale_id'] ?? $_POST['sale_id'] ?? 0);
$sale = null; $items = [];

if ($saleId > 0) {
    $s = $pdo->prepare('SELECT s.*, c.name AS customer_name FROM sales s LEFT JOIN customers c ON c.id=s.customer_id WHERE s.id=:id');
    $s->execute([':id'=>$saleId]);
    $sale = $s->fetch();
    if ($sale) {
        $i = $pdo->prepare(
           "SELECT si.id, si.product_id, si.quantity AS sold_qty, si.unit_price, p.sku, p.name,
                   COALESCE((SELECT SUM(sri.quantity) FROM sale_return_items sri
                             JOIN sale_returns sr ON sr.id=sri.return_id
                             WHERE sri.product_id=si.product_id AND sr.sale_id=:sid1),0) AS returned_qty
            FROM sale_items si JOIN products p ON p.id=si.product_id WHERE si.sale_id=:sid2"
        );
        $i->execute([':sid1'=>$saleId, ':sid2'=>$saleId]);
        $items = $i->fetchAll();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_return']) && $sale) {
    csrf_check();
    $note = trim((string)($_POST['note'] ?? ''));
    $qties = $_POST['qty'] ?? [];  // product_id => qty
    $picks = [];
    foreach ($items as $it) {
        $pid = (int)$it['product_id'];
        $q = (int)($qties[$pid] ?? 0);
        $maxReturnable = (int)$it['sold_qty'] - (int)$it['returned_qty'];
        if ($q > 0) {
            if ($q > $maxReturnable) { $errors[] = "Cannot return more than {$maxReturnable} of {$it['name']}."; continue; }
            $picks[] = ['product_id'=>$pid, 'quantity'=>$q, 'unit_price'=>(float)$it['unit_price'], 'line_total'=>$q*(float)$it['unit_price']];
        }
    }
    if (!$picks) $errors[] = 'Select at least one item to return.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $total = array_sum(array_column($picks,'line_total'));
            $ref   = generate_reference('SR-');
            $pdo->prepare('INSERT INTO sale_returns (reference_no,sale_id,user_id,total,note) VALUES (:r,:s,:u,:t,:n)')
                ->execute([':r'=>$ref,':s'=>$saleId,':u'=>current_user()['id'],':t'=>$total,':n'=>$note]);
            $rid = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO sale_return_items (return_id,product_id,quantity,unit_price,line_total) VALUES (:r,:p,:q,:u,:l)');
            $upd = $pdo->prepare('UPDATE products SET stock=stock+:q WHERE id=:id');
            foreach ($picks as $p) {
                $ins->execute([':r'=>$rid, ':p'=>$p['product_id'], ':q'=>$p['quantity'], ':u'=>$p['unit_price'], ':l'=>$p['line_total']]);
                $upd->execute([':q'=>$p['quantity'], ':id'=>$p['product_id']]);
            }
            $pdo->prepare("UPDATE sales SET status='returned' WHERE id=:id1 AND
                NOT EXISTS (SELECT 1 FROM sale_items si WHERE si.sale_id=:id2
                            AND si.quantity > COALESCE((SELECT SUM(sri.quantity) FROM sale_return_items sri
                                JOIN sale_returns sr ON sr.id=sri.return_id
                                WHERE sri.product_id=si.product_id AND sr.sale_id=:id3),0))")
                ->execute([':id1'=>$saleId, ':id2'=>$saleId, ':id3'=>$saleId]);
            $pdo->commit();
            log_activity('create','sale_return',$rid,'From sale '.$sale['invoice_no']);
            flash('success','Return '.$ref.' processed. Stock restored.');
            redirect(base_url('pages/sale_returns/index.php'));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

$sales = $pdo->query("SELECT id,invoice_no,created_at,total FROM sales WHERE status<>'void' ORDER BY id DESC LIMIT 100")->fetchAll();

$pageTitle = 'New Sale Return';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-arrow-return-left"></i> New Sale Return</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<form method="get" class="card p-3 mb-3">
    <div class="row g-2">
        <div class="col-md-8"><label class="form-label">Select original sale</label>
            <select name="sale_id" class="form-select" onchange="this.form.submit()">
                <option value="0">-- Choose invoice --</option>
                <?php foreach ($sales as $s): ?>
                    <option value="<?= (int)$s['id'] ?>" <?= $saleId===(int)$s['id']?'selected':'' ?>>
                        <?= e($s['invoice_no']) ?> (<?= e(date('Y-m-d', strtotime($s['created_at']))) ?>) — <?= money($s['total']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</form>

<?php if ($sale): ?>
<form method="post" class="card p-3">
    <?= csrf_field() ?>
    <input type="hidden" name="sale_id" value="<?= (int)$saleId ?>">
    <input type="hidden" name="submit_return" value="1">
    <div class="mb-2 text-muted">
        Invoice <strong><?= e($sale['invoice_no']) ?></strong> · Customer: <?= e($sale['customer_name'] ?? 'Walk-in') ?> · Total <?= money($sale['total']) ?>
    </div>
    <div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th>SKU</th><th>Product</th><th class="text-end">Sold</th><th class="text-end">Already Returned</th><th class="text-end">Price</th><th style="width:140px">Return Qty</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): $max = (int)$it['sold_qty'] - (int)$it['returned_qty']; ?>
            <tr>
                <td><code><?= e($it['sku']) ?></code></td>
                <td><?= e($it['name']) ?></td>
                <td class="text-end"><?= (int)$it['sold_qty'] ?></td>
                <td class="text-end"><?= (int)$it['returned_qty'] ?></td>
                <td class="text-end"><?= money($it['unit_price']) ?></td>
                <td><input type="number" min="0" max="<?= $max ?>" name="qty[<?= (int)$it['product_id'] ?>]" class="form-control" value="0" <?= $max<=0 ? 'disabled' : '' ?>></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="mb-3"><label class="form-label">Reason / Note</label>
        <input type="text" name="note" class="form-control" placeholder="e.g. damaged, customer changed mind"></div>
    <div>
        <button class="btn btn-success"><i class="bi bi-check-circle"></i> Process Return &amp; Restock</button>
        <a href="<?= e(base_url('pages/sale_returns/index.php')) ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
