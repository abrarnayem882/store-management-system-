<?php $GLOBALS['_extra_js'] = 'pos'; ?>
<div class="pos">
    <div class="pos-left card">
        <div class="pos-search">
            <input id="pos-search" type="search" placeholder="Search product by name or SKU..." autofocus>
        </div>
        <div id="pos-results" class="pos-results"></div>
    </div>

    <div class="pos-right card">
        <div class="form-row">
            <label class="full">
                Customer
                <select id="pos-customer">
                    <option value="">— Walk-in —</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <table class="table pos-cart">
            <thead><tr><th>Item</th><th class="right">Price</th><th class="right">Qty</th><th class="right">Line</th><th></th></tr></thead>
            <tbody id="pos-cart"></tbody>
            <tfoot>
                <tr><th colspan="3" class="right">Subtotal</th><th class="right" id="pos-subtotal">0.00</th><th></th></tr>
                <tr>
                    <th colspan="3" class="right">Discount</th>
                    <th class="right"><input id="pos-discount" type="number" min="0" step="0.01" value="0" class="sm"></th>
                    <th></th>
                </tr>
                <tr>
                    <th colspan="3" class="right">Tax</th>
                    <th class="right"><input id="pos-tax" type="number" min="0" step="0.01" value="0" class="sm"></th>
                    <th></th>
                </tr>
                <tr class="total"><th colspan="3" class="right">Total</th><th class="right" id="pos-total">0.00</th><th></th></tr>
                <tr>
                    <th colspan="3" class="right">Paid</th>
                    <th class="right"><input id="pos-paid" type="number" min="0" step="0.01" value="0" class="sm"></th>
                    <th></th>
                </tr>
                <tr>
                    <th colspan="3" class="right">Method</th>
                    <th class="right">
                        <select id="pos-method">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="mobile">Mobile</option>
                            <option value="other">Other</option>
                        </select>
                    </th>
                    <th></th>
                </tr>
            </tfoot>
        </table>

        <div class="form-actions">
            <button class="btn btn-ghost" id="pos-clear" type="button">Clear</button>
            <button class="btn btn-primary" id="pos-checkout" type="button">Complete sale</button>
        </div>
        <div id="pos-status" class="muted small"></div>
    </div>
</div>

<script>
    window.POS_CFG = {
        currencySymbol: <?= json_encode($GLOBALS['APP_SETTINGS']['currency_symbol'] ?? '$') ?>,
        searchUrl: <?= json_encode(url('api/products/search')) ?>,
        submitUrl: <?= json_encode(url('api/sales')) ?>,
    };
</script>
