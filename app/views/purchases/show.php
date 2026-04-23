<div class="card invoice">
    <div class="invoice-head">
        <div>
            <h2 class="mb0">Purchase Order</h2>
            <div class="muted"><?= e($GLOBALS['APP_SETTINGS']['store_name'] ?? '') ?></div>
        </div>
        <div class="right">
            <div class="invoice-no"><?= e($purchase['reference_no']) ?></div>
            <div class="muted"><?= e(format_date($purchase['created_at'])) ?></div>
            <div>Supplier: <strong><?= e($purchase['supplier_name'] ?? '—') ?></strong></div>
            <div>Recorded by: <strong><?= e($purchase['user_name']) ?></strong></div>
        </div>
    </div>
    <table class="table">
        <thead><tr><th>Item</th><th class="right">Unit cost</th><th class="right">Qty</th><th class="right">Line total</th></tr></thead>
        <tbody>
        <?php foreach ($purchase['items'] as $it): ?>
            <tr>
                <td><?= e($it['product_name']) ?></td>
                <td class="right"><?= e(money($it['unit_cost'])) ?></td>
                <td class="right"><?= (int)$it['quantity'] ?></td>
                <td class="right"><?= e(money($it['line_total'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><th colspan="3" class="right">Subtotal</th><th class="right"><?= e(money($purchase['subtotal'])) ?></th></tr>
            <tr><th colspan="3" class="right">Discount</th><th class="right">- <?= e(money($purchase['discount'])) ?></th></tr>
            <tr><th colspan="3" class="right">Tax</th><th class="right"><?= e(money($purchase['tax'])) ?></th></tr>
            <tr class="total"><th colspan="3" class="right">Total</th><th class="right"><?= e(money($purchase['total'])) ?></th></tr>
        </tfoot>
    </table>
    <?php if (!empty($purchase['notes'])): ?>
        <p class="muted"><strong>Notes:</strong> <?= e($purchase['notes']) ?></p>
    <?php endif; ?>
    <div class="invoice-actions no-print">
        <a class="btn btn-ghost" href="<?= e(url('purchases')) ?>">Back</a>
        <button class="btn btn-primary" onclick="window.print()">Print</button>
    </div>
</div>
