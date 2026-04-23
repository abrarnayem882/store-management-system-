<div class="page-actions">
    <form method="get" action="<?= e(url('sales')) ?>" class="filter-form">
        <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
        <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
        <button class="btn">Filter</button>
        <a class="btn btn-ghost" href="<?= e(url('sales')) ?>">Reset</a>
    </form>
    <a class="btn btn-primary" href="<?= e(url('pos')) ?>">+ New sale (POS)</a>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Cashier</th>
                <th class="right">Items</th><th class="right">Total</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (count($data['rows']) === 0): ?>
            <tr><td colspan="8" class="muted">No sales found.</td></tr>
        <?php else: foreach ($data['rows'] as $s): ?>
            <tr>
                <td><code><?= e($s['invoice_no']) ?></code></td>
                <td><?= e(format_date($s['created_at'])) ?></td>
                <td><?= e($s['customer_name'] ?? 'Walk-in') ?></td>
                <td><?= e($s['user_name']) ?></td>
                <td class="right">
                    <?php $cnt = (int)(App\Core\Database::selectOne(
                        "SELECT COUNT(*) AS c FROM sale_items WHERE sale_id = ?",
                        [$s['id']]
                    )['c'] ?? 0); ?>
                    <?= $cnt ?>
                </td>
                <td class="right"><?= e(money($s['total'])) ?></td>
                <td><span class="chip chip-<?= e($s['status']) ?>"><?= e($s['status']) ?></span></td>
                <td class="right"><a class="btn btn-sm" href="<?= e(url('sales/' . $s['id'])) ?>">View</a></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php \App\Core\View::partial('partials.pagination', [
    'total' => $data['total'], 'page' => $data['page'], 'per_page' => $data['per_page'],
    'base'  => url('sales'), 'extra' => ['from' => $from, 'to' => $to],
]); ?>
