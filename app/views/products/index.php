<div class="page-actions">
    <form method="get" action="<?= e(url('products')) ?>" class="filter-form">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or SKU...">
        <select name="category_id">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= ((int)$category_id === (int)$c['id']) ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button class="btn">Filter</button>
        <a class="btn btn-ghost" href="<?= e(url('products')) ?>">Reset</a>
    </form>
    <?php if (\App\Core\Auth::hasRole('admin','manager')): ?>
        <a class="btn btn-primary" href="<?= e(url('products/new')) ?>">+ New product</a>
    <?php endif; ?>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>SKU</th><th>Name</th><th>Category</th><th>Supplier</th>
                <th class="right">Cost</th><th class="right">Price</th><th class="right">Stock</th>
                <th>Status</th><th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (count($data['rows']) === 0): ?>
            <tr><td colspan="9" class="muted">No products found.</td></tr>
        <?php else: foreach ($data['rows'] as $p): ?>
            <tr>
                <td><code><?= e($p['sku']) ?></code></td>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['category_name'] ?? '—') ?></td>
                <td><?= e($p['supplier_name'] ?? '—') ?></td>
                <td class="right"><?= e(money($p['cost_price'])) ?></td>
                <td class="right"><?= e(money($p['sale_price'])) ?></td>
                <td class="right">
                    <?php if ((int)$p['stock_qty'] <= (int)$p['reorder_level']): ?>
                        <span class="chip chip-warning"><?= (int)$p['stock_qty'] ?></span>
                    <?php else: ?>
                        <?= (int)$p['stock_qty'] ?>
                    <?php endif; ?>
                    <small class="muted"><?= e($p['unit']) ?></small>
                </td>
                <td>
                    <?php if ((int)$p['is_active'] === 1): ?>
                        <span class="chip chip-success">Active</span>
                    <?php else: ?>
                        <span class="chip">Inactive</span>
                    <?php endif; ?>
                </td>
                <td class="right">
                    <?php if (\App\Core\Auth::hasRole('admin','manager')): ?>
                        <a class="btn btn-sm" href="<?= e(url('products/' . $p['id'] . '/edit')) ?>">Edit</a>
                        <form method="post" action="<?= e(url('products/' . $p['id'] . '/delete')) ?>"
                              class="inline" onsubmit="return confirm('Delete this product?')">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php \App\Core\View::partial('partials.pagination', [
    'total' => $data['total'], 'page' => $data['page'], 'per_page' => $data['per_page'],
    'base' => url('products'),
    'extra' => ['q' => $q, 'category_id' => $category_id],
]); ?>
