<div class="card invoice">
    <div class="invoice-head">
        <div>
            <h2 class="mb0"><?= e($GLOBALS['APP_SETTINGS']['store_name'] ?? 'Store') ?></h2>
            <div class="muted"><?= e($GLOBALS['APP_SETTINGS']['address'] ?? '') ?></div>
            <div class="muted">
                <?= e($GLOBALS['APP_SETTINGS']['phone'] ?? '') ?>
                <?php if (!empty($GLOBALS['APP_SETTINGS']['email'])): ?>
                    · <?= e($GLOBALS['APP_SETTINGS']['email']) ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="right">
            <div class="invoice-no"><?= e($sale['invoice_no']) ?></div>
            <div class="muted"><?= e(format_date($sale['created_at'])) ?></div>
            <div>Cashier: <strong><?= e($sale['user_name']) ?></strong></div>
            <div>Customer: <strong><?= e($sale['customer_name'] ?? 'Walk-in') ?></strong></div>
        </div>
    </div>

    <table class="table">
        <thead><tr><th>Item</th><th class="right">Unit</th><th class="right">Qty</th><th class="right">Line total</th></tr></thead>
        <tbody>
        <?php foreach ($sale['items'] as $it): ?>
            <tr>
                <td><?= e($it['product_name']) ?></td>
                <td class="right"><?= e(money($it['unit_price'])) ?></td>
                <td class="right"><?= (int)$it['quantity'] ?></td>
                <td class="right"><?= e(money($it['line_total'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><th colspan="3" class="right">Subtotal</th><th class="right"><?= e(money($sale['subtotal'])) ?></th></tr>
            <tr><th colspan="3" class="right">Discount</th><th class="right">- <?= e(money($sale['discount'])) ?></th></tr>
            <tr><th colspan="3" class="right">Tax</th><th class="right"><?= e(money($sale['tax'])) ?></th></tr>
            <tr class="total"><th colspan="3" class="right">Total</th><th class="right"><?= e(money($sale['total'])) ?></th></tr>
            <tr><th colspan="3" class="right">Paid (<?= e($sale['payment_method']) ?>)</th><th class="right"><?= e(money($sale['paid'])) ?></th></tr>
            <tr><th colspan="3" class="right">Status</th><th class="right"><span class="chip chip-<?= e($sale['status']) ?>"><?= e($sale['status']) ?></span></th></tr>
        </tfoot>
    </table>

    <?php if (!empty($sale['notes'])): ?>
        <p class="muted"><strong>Notes:</strong> <?= e($sale['notes']) ?></p>
    <?php endif; ?>

    <div class="invoice-actions no-print">
        <a class="btn btn-ghost" href="<?= e(url('sales')) ?>">Back to sales</a>
        <button class="btn btn-primary" onclick="window.print()">Print</button>
    </div>
</div>
