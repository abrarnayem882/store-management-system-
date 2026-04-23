<div class="page-actions">
    <div></div>
    <a class="btn btn-primary" href="<?= e(url('purchases/new')) ?>">+ New purchase</a>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr><th>Reference</th><th>Date</th><th>Supplier</th><th>Recorded by</th>
                <th class="right">Items</th><th class="right">Total</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (count($data['rows']) === 0): ?>
            <tr><td colspan="7" class="muted">No purchases yet.</td></tr>
        <?php else: foreach ($data['rows'] as $p): ?>
            <tr>
                <td><code><?= e($p['reference_no']) ?></code></td>
                <td><?= e(format_date($p['created_at'])) ?></td>
                <td><?= e($p['supplier_name'] ?? '—') ?></td>
                <td><?= e($p['user_name']) ?></td>
                <td class="right">
                    <?php $cnt = (int)(App\Core\Database::selectOne(
                        "SELECT COUNT(*) AS c FROM purchase_items WHERE purchase_id = ?",
                        [$p['id']]
                    )['c'] ?? 0); ?>
                    <?= $cnt ?>
                </td>
                <td class="right"><?= e(money($p['total'])) ?></td>
                <td class="right"><a class="btn btn-sm" href="<?= e(url('purchases/' . $p['id'])) ?>">View</a></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php \App\Core\View::partial('partials.pagination', [
    'total' => $data['total'], 'page' => $data['page'], 'per_page' => $data['per_page'],
    'base'  => url('purchases'), 'extra' => [],
]); ?>
