<div class="page-actions">
    <div></div>
    <a class="btn btn-primary" href="<?= e(url('categories/new')) ?>">+ New category</a>
</div>
<div class="card">
    <table class="table">
        <thead><tr><th>Name</th><th>Description</th><th></th></tr></thead>
        <tbody>
        <?php if (count($rows) === 0): ?>
            <tr><td colspan="3" class="muted">No categories yet.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><strong><?= e($r['name']) ?></strong></td>
                <td><?= e($r['description']) ?></td>
                <td class="right">
                    <a class="btn btn-sm" href="<?= e(url('categories/' . $r['id'] . '/edit')) ?>">Edit</a>
                    <form method="post" action="<?= e(url('categories/' . $r['id'] . '/delete')) ?>"
                          class="inline" onsubmit="return confirm('Delete this category?')">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
