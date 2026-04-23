<div class="grid grid-4 gap">
    <div class="card kpi">
        <div class="kpi-label">Sales today</div>
        <div class="kpi-value"><?= e(money($kpis['sales_today'])) ?></div>
        <div class="kpi-sub"><?= (int)$kpis['invoices_today'] ?> invoice(s)</div>
    </div>
    <div class="card kpi">
        <div class="kpi-label">Sales (7 days)</div>
        <div class="kpi-value"><?= e(money($kpis['sales_7d'])) ?></div>
    </div>
    <div class="card kpi">
        <div class="kpi-label">Sales (30 days)</div>
        <div class="kpi-value"><?= e(money($kpis['sales_30d'])) ?></div>
    </div>
    <div class="card kpi">
        <div class="kpi-label">Active products</div>
        <div class="kpi-value"><?= (int)$kpis['products'] ?></div>
        <div class="kpi-sub"><?= (int)$kpis['customers'] ?> customers</div>
    </div>
</div>

<div class="grid grid-2 gap mt">
    <div class="card">
        <div class="card-head">
            <h3>Sales — last 7 days</h3>
        </div>
        <?php
            $max = 0.0;
            foreach ($series as $s) { $max = max($max, (float)$s['total']); }
        ?>
        <div class="barchart">
            <?php if (count($series) === 0): ?>
                <p class="muted">No sales recorded yet.</p>
            <?php else: ?>
                <?php foreach ($series as $s):
                    $pct = $max > 0 ? round((float)$s['total'] / $max * 100) : 0;
                ?>
                <div class="bar-row">
                    <div class="bar-label"><?= e(format_date($s['d'], 'M j')) ?></div>
                    <div class="bar-track"><div class="bar-fill" style="width: <?= $pct ?>%"></div></div>
                    <div class="bar-value"><?= e(money($s['total'])) ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-head">
            <h3>Top products</h3>
        </div>
        <table class="table">
            <thead><tr><th>Product</th><th class="right">Qty</th><th class="right">Revenue</th></tr></thead>
            <tbody>
            <?php if (count($top) === 0): ?>
                <tr><td colspan="3" class="muted">No data yet.</td></tr>
            <?php else: foreach ($top as $t): ?>
                <tr>
                    <td><?= e($t['product_name']) ?></td>
                    <td class="right"><?= (int)$t['qty'] ?></td>
                    <td class="right"><?= e(money($t['revenue'])) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid-2 gap mt">
    <div class="card">
        <div class="card-head">
            <h3>Low stock</h3>
            <a class="btn btn-sm" href="<?= e(url('products')) ?>">View all</a>
        </div>
        <table class="table">
            <thead><tr><th>SKU</th><th>Name</th><th class="right">Stock</th><th class="right">Reorder</th></tr></thead>
            <tbody>
            <?php if (count($low_stock) === 0): ?>
                <tr><td colspan="4" class="muted">All products above reorder level.</td></tr>
            <?php else: foreach ($low_stock as $p): ?>
                <tr>
                    <td><code><?= e($p['sku']) ?></code></td>
                    <td><?= e($p['name']) ?></td>
                    <td class="right"><span class="chip chip-warning"><?= (int)$p['stock_qty'] ?></span></td>
                    <td class="right"><?= (int)$p['reorder_level'] ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card">
        <div class="card-head">
            <h3>Recent activity</h3>
        </div>
        <table class="table">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
            <tbody>
            <?php if (count($activity) === 0): ?>
                <tr><td colspan="4" class="muted">No activity yet.</td></tr>
            <?php else: foreach ($activity as $a): ?>
                <tr>
                    <td><?= e(format_date($a['created_at'])) ?></td>
                    <td><?= e($a['user_name'] ?? '—') ?></td>
                    <td><span class="chip"><?= e($a['action']) ?></span>
                        <?php if (!empty($a['entity'])): ?><small class="muted"><?= e($a['entity']) ?></small><?php endif; ?>
                    </td>
                    <td><?= e($a['message']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
