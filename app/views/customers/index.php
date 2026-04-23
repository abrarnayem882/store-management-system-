<div class="page-actions">
    <div></div>
    <a class="btn btn-primary" href="<?= e(url('customers/new')) ?>">+ New customer</a>
</div>
<div class="card">
    <table class="table">
        <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th></th></tr></thead>
        <tbody>
        <?php if (count($rows) === 0): ?>
            <tr><td colspan="5" class="muted">No customers yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><strong><?= e($r['name']) ?></strong></td>
                <td><?= e($r['phone']) ?></td>
                <td><?= e($r['email']) ?></td>
                <td><?= e($r['address']) ?></td>
                <td class="right">
                    <a class="btn btn-sm" href="<?= e(url('customers/' . $r['id'] . '/edit')) ?>">Edit</a>
                    <?php if (\App\Core\Auth::hasRole('admin','manager')): ?>
                    <form method="post" action="<?= e(url('customers/' . $r['id'] . '/delete')) ?>"
                          class="inline" onsubmit="return confirm('Delete this customer?')">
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
