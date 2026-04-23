<div class="page-actions">
    <div>
        <strong>Total at cost:</strong> <?= e(money($total_cost)) ?> ·
        <strong>Total at retail:</strong> <?= e(money($total_retail)) ?>
    </div>
    <button class="btn" onclick="window.print()">Print</button>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr><th>SKU</th><th>Name</th><th>Category</th>
                <th class="right">Stock</th><th class="right">Reorder</th>
                <th class="right">Cost</th><th class="right">Price</th>
                <th class="right">Stock value (cost)</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $p): ?>
            <tr>
                <td><code><?= e($p['sku']) ?></code></td>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['category_name'] ?? '—') ?></td>
                <td class="right">
                    <?php if ((int)$p['stock_qty'] <= (int)$p['reorder_level']): ?>
                        <span class="chip chip-warning"><?= (int)$p['stock_qty'] ?></span>
                    <?php else: ?>
                        <?= (int)$p['stock_qty'] ?>
                    <?php endif; ?>
                    <small class="muted"><?= e($p['unit']) ?></small>
                </td>
                <td class="right"><?= (int)$p['reorder_level'] ?></td>
                <td class="right"><?= e(money($p['cost_price'])) ?></td>
                <td class="right"><?= e(money($p['sale_price'])) ?></td>
                <td class="right"><?= e(money($p['stock_value_cost'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
