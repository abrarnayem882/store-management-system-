<div class="page-actions">
    <form method="get" action="<?= e(url('reports/sales')) ?>" class="filter-form">
        <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
        <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
        <button class="btn">Run</button>
    </form>
    <button class="btn" onclick="window.print()">Print</button>
</div>

<div class="grid grid-4 gap mt">
    <div class="card kpi"><div class="kpi-label">Invoices</div><div class="kpi-value"><?= (int)$summary['invoices'] ?></div></div>
    <div class="card kpi"><div class="kpi-label">Subtotal</div><div class="kpi-value"><?= e(money($summary['subtotal'])) ?></div></div>
    <div class="card kpi"><div class="kpi-label">Tax</div><div class="kpi-value"><?= e(money($summary['tax'])) ?></div></div>
    <div class="card kpi"><div class="kpi-label">Grand total</div><div class="kpi-value"><?= e(money($summary['total'])) ?></div></div>
</div>

<div class="grid grid-2 gap mt">
    <div class="card">
        <div class="card-head"><h3>Sales by day</h3></div>
        <table class="table">
            <thead><tr><th>Date</th><th class="right">Invoices</th><th class="right">Total</th></tr></thead>
            <tbody>
            <?php if (count($by_day) === 0): ?>
                <tr><td colspan="3" class="muted">No sales in range.</td></tr>
            <?php else: foreach ($by_day as $r): ?>
                <tr>
                    <td><?= e(format_date($r['d'], 'Y-m-d')) ?></td>
                    <td class="right"><?= (int)$r['invoices'] ?></td>
                    <td class="right"><?= e(money($r['total'])) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card">
        <div class="card-head"><h3>Top products</h3></div>
        <table class="table">
            <thead><tr><th>Product</th><th class="right">Qty</th><th class="right">Revenue</th></tr></thead>
            <tbody>
            <?php if (count($top_products) === 0): ?>
                <tr><td colspan="3" class="muted">No sales in range.</td></tr>
            <?php else: foreach ($top_products as $r): ?>
                <tr>
                    <td><?= e($r['product_name']) ?></td>
                    <td class="right"><?= (int)$r['qty'] ?></td>
                    <td class="right"><?= e(money($r['revenue'])) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
