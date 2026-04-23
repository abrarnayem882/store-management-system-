<div class="card">
    <form method="post" action="<?= e(url('purchases')) ?>" class="form form-grid" id="purchase-form">
        <?= csrf_field() ?>

        <label>Supplier
            <select name="supplier_id">
                <option value="">— none —</option>
                <?php foreach ($suppliers as $s): ?>
                    <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Discount
            <input type="number" name="discount" min="0" step="0.01" value="0">
        </label>
        <label>Tax
            <input type="number" name="tax" min="0" step="0.01" value="0">
        </label>
        <label class="full">Notes
            <input type="text" name="notes" maxlength="255">
        </label>

        <div class="full">
            <h3>Line items</h3>
            <table class="table">
                <thead><tr><th>Product</th><th class="right">Qty</th><th class="right">Unit cost</th><th class="right">Line</th><th></th></tr></thead>
                <tbody id="purchase-lines">
                    <tr class="line-row">
                        <td>
                            <select name="product_id[]" class="line-product" required>
                                <option value="">— select —</option>
                                <?php foreach ($products as $p): ?>
                                    <option value="<?= (int)$p['id'] ?>">
                                        <?= e($p['sku'] . ' — ' . $p['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="right"><input name="quantity[]"  type="number" min="1" value="1" class="sm line-qty"></td>
                        <td class="right"><input name="unit_cost[]" type="number" min="0" step="0.01" value="0" class="sm line-cost"></td>
                        <td class="right line-total">0.00</td>
                        <td><button type="button" class="btn btn-sm btn-danger line-remove">x</button></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr><th colspan="3" class="right">Subtotal</th><th class="right" id="purchase-subtotal">0.00</th><th></th></tr>
                </tfoot>
            </table>
            <button type="button" class="btn btn-sm" id="add-line">+ Add line</button>
        </div>

        <div class="form-actions full">
            <a class="btn btn-ghost" href="<?= e(url('purchases')) ?>">Cancel</a>
            <button class="btn btn-primary" type="submit">Save purchase</button>
        </div>
    </form>
</div>

<script>
(function() {
    const tbody = document.getElementById('purchase-lines');
    const addBtn = document.getElementById('add-line');
    const subtotalEl = document.getElementById('purchase-subtotal');

    function recalc() {
        let total = 0;
        tbody.querySelectorAll('tr.line-row').forEach(row => {
            const qty  = parseFloat(row.querySelector('.line-qty').value)  || 0;
            const cost = parseFloat(row.querySelector('.line-cost').value) || 0;
            const line = qty * cost;
            row.querySelector('.line-total').textContent = line.toFixed(2);
            total += line;
        });
        subtotalEl.textContent = total.toFixed(2);
    }

    function bindRow(row) {
        row.querySelector('.line-qty').addEventListener('input',  recalc);
        row.querySelector('.line-cost').addEventListener('input', recalc);
        row.querySelector('.line-remove').addEventListener('click', () => {
            if (tbody.querySelectorAll('tr.line-row').length > 1) {
                row.remove(); recalc();
            }
        });
    }

    tbody.querySelectorAll('tr.line-row').forEach(bindRow);

    addBtn.addEventListener('click', () => {
        const clone = tbody.querySelector('tr.line-row').cloneNode(true);
        clone.querySelector('.line-qty').value  = 1;
        clone.querySelector('.line-cost').value = 0;
        clone.querySelector('.line-total').textContent = '0.00';
        clone.querySelector('.line-product').value = '';
        tbody.appendChild(clone);
        bindRow(clone);
    });
})();
</script>
