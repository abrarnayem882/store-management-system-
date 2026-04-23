<div class="page-actions">
    <div></div>
    <a class="btn btn-primary" href="<?= e(url('suppliers/new')) ?>">+ New supplier</a>
</div>
<div class="card">
    <table class="table">
        <thead><tr><th>Name</th><th>Contact</th><th>Phone</th><th>Email</th><th></th></tr></thead>
        <tbody>
        <?php if (count($rows) === 0): ?>
            <tr><td colspan="5" class="muted">No suppliers yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><strong><?= e($r['name']) ?></strong><br><small class="muted"><?= e($r['address']) ?></small></td>
                <td><?= e($r['contact_person']) ?></td>
                <td><?= e($r['phone']) ?></td>
                <td><?= e($r['email']) ?></td>
                <td class="right">
                    <a class="btn btn-sm" href="<?= e(url('suppliers/' . $r['id'] . '/edit')) ?>">Edit</a>
                    <form method="post" action="<?= e(url('suppliers/' . $r['id'] . '/delete')) ?>"
                          class="inline" onsubmit="return confirm('Delete this supplier?')">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
