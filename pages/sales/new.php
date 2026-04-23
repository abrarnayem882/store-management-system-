<?php
require_once __DIR__ . '/../../includes/auth.php';

$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $customerId = (int)($_POST['customer_id'] ?? 0) ?: null;
    $discount   = (float)($_POST['discount'] ?? 0);
    $tax        = (float)($_POST['tax'] ?? 0);
    $paid       = (float)($_POST['paid'] ?? 0);
    $payment    = in_array($_POST['payment_method'] ?? '', ['cash','card','mobile','other'], true) ? $_POST['payment_method'] : 'cash';
    $note       = trim((string)($_POST['note'] ?? ''));

    $productIds = $_POST['product_id'] ?? [];
    $qties      = $_POST['quantity']   ?? [];
    $prices     = $_POST['unit_price'] ?? [];

    $items = [];
    foreach ($productIds as $i => $pid) {
        $pid = (int)$pid;
        $qty = (int)($qties[$i] ?? 0);
        $price = (float)($prices[$i] ?? 0);
        if ($pid <= 0 || $qty <= 0) continue;
        $items[] = ['product_id' => $pid, 'quantity' => $qty, 'unit_price' => $price];
    }

    if (!$items) $errors[] = 'Add at least one product to the cart.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $subtotal = 0;
            foreach ($items as &$it) {
                $s = $pdo->prepare('SELECT stock, sell_price, cost_price, name FROM products WHERE id=:id FOR UPDATE');
                $s->execute([':id' => $it['product_id']]);
                $prod = $s->fetch();
                if (!$prod) throw new RuntimeException('Product not found.');
                if ((int)$prod['stock'] < $it['quantity']) {
                    throw new RuntimeException('Not enough stock for ' . $prod['name'] . ' (have ' . $prod['stock'] . ').');
                }
                if ($it['unit_price'] <= 0) $it['unit_price'] = (float)$prod['sell_price'];
                $it['cost_price'] = (float)$prod['cost_price'];
                $it['line_total'] = $it['quantity'] * $it['unit_price'];
                $subtotal += $it['line_total'];
            }
            unset($it);

            $total = max(0, $subtotal - $discount + $tax);

            $invoice = generate_reference('INV-');
            $pdo->prepare(
                'INSERT INTO sales (invoice_no,customer_id,user_id,subtotal,discount,tax,total,paid,payment_method,note)
                 VALUES (:inv,:c,:u,:sub,:dis,:tax,:tot,:paid,:pm,:note)'
            )->execute([
                ':inv'=>$invoice, ':c'=>$customerId, ':u'=>current_user()['id'],
                ':sub'=>$subtotal, ':dis'=>$discount, ':tax'=>$tax, ':tot'=>$total,
                ':paid'=>$paid, ':pm'=>$payment, ':note'=>$note,
            ]);
            $saleId = (int)$pdo->lastInsertId();

            $insItem  = $pdo->prepare('INSERT INTO sale_items (sale_id,product_id,quantity,unit_price,cost_price,line_total) VALUES (:s,:p,:q,:u,:c,:l)');
            $decStock = $pdo->prepare('UPDATE products SET stock = stock - :q WHERE id = :id');
            foreach ($items as $it) {
                $insItem->execute([':s'=>$saleId, ':p'=>$it['product_id'], ':q'=>$it['quantity'], ':u'=>$it['unit_price'], ':c'=>$it['cost_price'], ':l'=>$it['line_total']]);
                $decStock->execute([':q'=>$it['quantity'], ':id'=>$it['product_id']]);
            }

            if ($customerId && $paid > 0) {
                $pdo->prepare('INSERT INTO customer_payments (customer_id,sale_id,user_id,amount,method,note) VALUES (:c,:s,:u,:a,:m,:n)')
                    ->execute([':c'=>$customerId,':s'=>$saleId,':u'=>current_user()['id'],':a'=>$paid,':m'=>$payment,':n'=>'Payment with sale ' . $invoice]);
            }

            $pdo->commit();
            log_activity('create','sale',$saleId,$invoice.' total '.number_format($total,2));
            flash('success', 'Sale ' . $invoice . ' recorded.');
            redirect(base_url('pages/sales/view.php?id=' . $saleId));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

$products  = $pdo->query('SELECT id,sku,barcode,name,sell_price,stock,unit,tax_rate FROM products ORDER BY name')->fetchAll();
$customers = $pdo->query('SELECT id,name FROM customers ORDER BY name')->fetchAll();
$defaultTax      = (float)(setting('default_tax_rate','0'));
$defaultDiscount = (float)(setting('default_discount','0'));

$pageTitle = 'New Sale';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-cart-plus"></i> New Sale (POS)</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<form method="post" id="saleForm" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-md-8">
        <div class="card p-3 mb-2">
            <label class="form-label mb-1"><i class="bi bi-upc-scan"></i> Scan / type barcode or SKU then press Enter</label>
            <input type="text" id="barcodeInput" class="form-control form-control-lg" placeholder="Barcode, SKU, or part of name..." autocomplete="off">
            <small class="text-muted">Searches barcode, SKU, and name. Scanners work directly.</small>
        </div>
        <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">Cart</h6>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addRow"><i class="bi bi-plus-lg"></i> Add Item</button>
            </div>
            <div class="table-responsive">
            <table class="table align-middle mb-0" id="cart">
                <thead><tr><th style="min-width:260px">Product</th><th style="width:110px">Qty</th><th style="width:140px">Unit Price</th><th class="text-end" style="width:140px">Line Total</th><th style="width:50px"></th></tr></thead>
                <tbody></tbody>
            </table>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3">
            <h6>Summary</h6>
            <div class="mb-2"><label class="form-label">Customer</label>
                <select name="customer_id" class="form-select">
                    <option value="0">Walk-in</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row g-2">
                <div class="col-6"><label class="form-label">Discount %</label>
                    <input type="number" step="0.01" id="discount_pct" class="form-control" value="<?= e(number_format($defaultDiscount,2,'.','')) ?>"></div>
                <div class="col-6"><label class="form-label">Tax %</label>
                    <input type="number" step="0.01" id="tax_pct" class="form-control" value="<?= e(number_format($defaultTax,2,'.','')) ?>"></div>
                <input type="hidden" name="discount" id="discount" value="0">
                <input type="hidden" name="tax" id="tax" value="0">
                <div class="col-12"><label class="form-label">Paid</label>
                    <input type="number" step="0.01" name="paid" id="paid" class="form-control" value="0"></div>
                <div class="col-12"><label class="form-label">Payment</label>
                    <select name="payment_method" class="form-select">
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="mobile">Mobile</option>
                        <option value="other">Other</option>
                    </select></div>
                <div class="col-12"><label class="form-label">Note</label>
                    <input type="text" name="note" class="form-control"></div>
            </div>
            <hr>
            <div class="d-flex justify-content-between"><span>Subtotal</span><span id="sumSub"><?= money(0) ?></span></div>
            <div class="d-flex justify-content-between"><span>Discount</span><span id="sumDis"><?= money(0) ?></span></div>
            <div class="d-flex justify-content-between"><span>Tax</span><span id="sumTax"><?= money(0) ?></span></div>
            <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span id="sumTot"><?= money(0) ?></span></div>
            <button class="btn btn-success mt-3 w-100"><i class="bi bi-check-circle"></i> Complete Sale</button>
            <a href="<?= e(base_url('pages/sales/index.php')) ?>" class="btn btn-outline-secondary mt-2 w-100">Cancel</a>
        </div>
    </div>
</form>

<script>
const PRODUCTS = <?= json_encode(array_map(fn($p) => [
    'id'=>(int)$p['id'], 'sku'=>$p['sku'], 'barcode'=>$p['barcode'] ?? '', 'name'=>$p['name'],
    'price'=>(float)$p['sell_price'], 'stock'=>(int)$p['stock'], 'unit'=>$p['unit'] ?? 'pcs'
], $products), JSON_UNESCAPED_UNICODE) ?>;
const CURRENCY = <?= json_encode(currency()) ?>;
const fmt = v => CURRENCY + (Number(v) || 0).toFixed(2);

const tbody = document.querySelector('#cart tbody');
const optsHtml = '<option value="">-- Select product --</option>' +
    PRODUCTS.map(p => `<option value="${p.id}" data-price="${p.price}" data-stock="${p.stock}">${p.sku} — ${p.name} (${p.stock} ${p.unit})</option>`).join('');

function addRow(pid = 0) {
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><select name="product_id[]" class="form-select prod" required>${optsHtml}</select></td>
        <td><input type="number" min="1" step="1" name="quantity[]" class="form-control qty" value="1" required></td>
        <td><input type="number" min="0" step="0.01" name="unit_price[]" class="form-control price" value="0" required></td>
        <td class="text-end line">${fmt(0)}</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger rm"><i class="bi bi-x"></i></button></td>`;
    tbody.appendChild(tr);
    if (pid) {
        const sel = tr.querySelector('.prod'); sel.value = String(pid);
        sel.dispatchEvent(new Event('change', {bubbles:true}));
    }
    recalc();
    return tr;
}
document.getElementById('addRow').addEventListener('click', () => addRow());
tbody.addEventListener('click', e => { if (e.target.closest('.rm')) { e.target.closest('tr').remove(); recalc(); } });
tbody.addEventListener('input', recalc);
tbody.addEventListener('change', e => {
    if (e.target.matches('.prod')) {
        const opt = e.target.selectedOptions[0];
        const row = e.target.closest('tr');
        row.querySelector('.price').value = opt?.dataset.price || 0;
        recalc();
    }
});
['discount_pct','tax_pct'].forEach(id => document.getElementById(id).addEventListener('input', recalc));

function recalc() {
    let sub = 0;
    tbody.querySelectorAll('tr').forEach(row => {
        const q = Number(row.querySelector('.qty').value) || 0;
        const p = Number(row.querySelector('.price').value) || 0;
        const line = q * p;
        row.querySelector('.line').textContent = fmt(line);
        sub += line;
    });
    const disPct = Number(document.getElementById('discount_pct').value) || 0;
    const taxPct = Number(document.getElementById('tax_pct').value) || 0;
    const dis = sub * disPct / 100;
    const taxable = Math.max(0, sub - dis);
    const tax = taxable * taxPct / 100;
    document.getElementById('discount').value = dis.toFixed(2);
    document.getElementById('tax').value      = tax.toFixed(2);
    document.getElementById('sumSub').textContent = fmt(sub);
    document.getElementById('sumDis').textContent = fmt(dis);
    document.getElementById('sumTax').textContent = fmt(tax);
    document.getElementById('sumTot').textContent = fmt(Math.max(0, sub - dis + tax));
}

// Barcode / SKU quick-add
const barcodeInput = document.getElementById('barcodeInput');
barcodeInput.addEventListener('keydown', ev => {
    if (ev.key !== 'Enter') return;
    ev.preventDefault();
    const q = barcodeInput.value.trim().toLowerCase();
    if (!q) return;
    const hit = PRODUCTS.find(p =>
        (p.barcode || '').toLowerCase() === q ||
        (p.sku || '').toLowerCase() === q
    ) || PRODUCTS.find(p =>
        (p.name || '').toLowerCase().includes(q)
    );
    if (!hit) { barcodeInput.classList.add('is-invalid'); return; }
    barcodeInput.classList.remove('is-invalid');
    // if already in cart, increment qty
    const existing = Array.from(tbody.querySelectorAll('tr')).find(tr => tr.querySelector('.prod').value === String(hit.id));
    if (existing) {
        const qty = existing.querySelector('.qty');
        qty.value = (Number(qty.value)||0) + 1;
        recalc();
    } else {
        addRow(hit.id);
    }
    barcodeInput.value = '';
    barcodeInput.focus();
});
addRow();
barcodeInput.focus();
</script>
