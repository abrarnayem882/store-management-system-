<?php
require_once __DIR__ . '/../../includes/auth.php';

$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $supplierId = (int)($_POST['supplier_id'] ?? 0) ?: null;
    $paid       = (float)($_POST['paid'] ?? 0);
    $note       = trim((string)($_POST['note'] ?? ''));

    $productIds = $_POST['product_id'] ?? [];
    $qties      = $_POST['quantity']   ?? [];
    $costs      = $_POST['unit_cost']  ?? [];

    $items = [];
    foreach ($productIds as $i => $pid) {
        $pid = (int)$pid;
        $qty = (int)($qties[$i] ?? 0);
        $cost = (float)($costs[$i] ?? 0);
        if ($pid <= 0 || $qty <= 0) continue;
        $items[] = ['product_id'=>$pid, 'quantity'=>$qty, 'unit_cost'=>$cost, 'line_total'=>$qty*$cost];
    }
    if (!$items) $errors[] = 'Add at least one item.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $total = array_sum(array_column($items, 'line_total'));
            $ref   = generate_reference('PO-');

            $pdo->prepare('INSERT INTO purchases (reference_no,supplier_id,user_id,total,paid,note) VALUES (:r,:s,:u,:t,:pd,:n)')
                ->execute([':r'=>$ref, ':s'=>$supplierId, ':u'=>current_user()['id'], ':t'=>$total, ':pd'=>$paid, ':n'=>$note]);
            $pid = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare('INSERT INTO purchase_items (purchase_id,product_id,quantity,unit_cost,line_total) VALUES (:p,:pr,:q,:c,:l)');
            $upd     = $pdo->prepare('UPDATE products SET stock=stock+:q, cost_price=:c WHERE id=:id');
            foreach ($items as $it) {
                $insItem->execute([':p'=>$pid,':pr'=>$it['product_id'],':q'=>$it['quantity'],':c'=>$it['unit_cost'],':l'=>$it['line_total']]);
                $upd->execute([':q'=>$it['quantity'],':c'=>$it['unit_cost'],':id'=>$it['product_id']]);
            }
            if ($supplierId && $paid > 0) {
                $pdo->prepare('INSERT INTO supplier_payments (supplier_id,purchase_id,user_id,amount,method,note) VALUES (:s,:p,:u,:a,:m,:n)')
                    ->execute([':s'=>$supplierId,':p'=>$pid,':u'=>current_user()['id'],':a'=>$paid,':m'=>'cash',':n'=>'Payment with purchase ' . $ref]);
            }
            $pdo->commit();
            log_activity('create','purchase',$pid,$ref.' total '.number_format($total,2));
            flash('success','Purchase ' . $ref . ' recorded and stock updated.');
            redirect(base_url('pages/purchases/index.php'));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

$products  = $pdo->query('SELECT id,sku,name,cost_price,stock,unit FROM products ORDER BY name')->fetchAll();
$suppliers = $pdo->query('SELECT id,name FROM suppliers ORDER BY name')->fetchAll();

$pageTitle = 'New Purchase';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-bag-plus"></i> New Purchase (Stock-In)</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<form method="post" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-md-8">
        <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">Items</h6>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addRow"><i class="bi bi-plus-lg"></i> Add Item</button>
            </div>
            <div class="table-responsive">
            <table class="table align-middle mb-0" id="cart">
                <thead><tr><th style="min-width:260px">Product</th><th style="width:110px">Qty</th><th style="width:140px">Unit Cost</th><th class="text-end" style="width:140px">Line Total</th><th style="width:50px"></th></tr></thead>
                <tbody></tbody>
            </table>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3">
            <h6>Details</h6>
            <div class="mb-2"><label class="form-label">Supplier</label>
                <select name="supplier_id" class="form-select">
                    <option value="0">-- None --</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-2"><label class="form-label">Paid to Supplier</label>
                <input type="number" step="0.01" name="paid" class="form-control" value="0"></div>
            <div class="mb-2"><label class="form-label">Note</label>
                <input type="text" name="note" class="form-control"></div>
            <hr>
            <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span id="sumTot"><?= money(0) ?></span></div>
            <button class="btn btn-success mt-3 w-100"><i class="bi bi-check-circle"></i> Save &amp; Update Stock</button>
            <a href="<?= e(base_url('pages/purchases/index.php')) ?>" class="btn btn-outline-secondary mt-2 w-100">Cancel</a>
        </div>
    </div>
</form>

<script>
const PRODUCTS = <?= json_encode(array_map(fn($p) => [
    'id'=>(int)$p['id'], 'sku'=>$p['sku'], 'name'=>$p['name'],
    'cost'=>(float)$p['cost_price'], 'stock'=>(int)$p['stock'], 'unit'=>$p['unit'] ?? 'pcs'
], $products), JSON_UNESCAPED_UNICODE) ?>;
const CURRENCY = <?= json_encode(currency()) ?>;
const fmt = v => CURRENCY + (Number(v) || 0).toFixed(2);

const tbody = document.querySelector('#cart tbody');
const optsHtml = '<option value="">-- Select product --</option>' +
    PRODUCTS.map(p => `<option value="${p.id}" data-cost="${p.cost}">${p.sku} — ${p.name} (stock: ${p.stock} ${p.unit})</option>`).join('');

function addRow() {
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><select name="product_id[]" class="form-select prod" required>${optsHtml}</select></td>
        <td><input type="number" min="1" step="1" name="quantity[]" class="form-control qty" value="1" required></td>
        <td><input type="number" min="0" step="0.01" name="unit_cost[]" class="form-control cost" value="0" required></td>
        <td class="text-end line">${fmt(0)}</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger rm"><i class="bi bi-x"></i></button></td>`;
    tbody.appendChild(tr);
    recalc();
}
document.getElementById('addRow').addEventListener('click', addRow);
tbody.addEventListener('click', e => { if (e.target.closest('.rm')) { e.target.closest('tr').remove(); recalc(); } });
tbody.addEventListener('input', recalc);
tbody.addEventListener('change', e => {
    if (e.target.matches('.prod')) {
        const opt = e.target.selectedOptions[0];
        const row = e.target.closest('tr');
        row.querySelector('.cost').value = opt?.dataset.cost || 0;
        recalc();
    }
});
function recalc() {
    let tot = 0;
    tbody.querySelectorAll('tr').forEach(row => {
        const q = Number(row.querySelector('.qty').value) || 0;
        const c = Number(row.querySelector('.cost').value) || 0;
        const line = q * c;
        row.querySelector('.line').textContent = fmt(line);
        tot += line;
    });
    document.getElementById('sumTot').textContent = fmt(tot);
}
addRow();
</script>
