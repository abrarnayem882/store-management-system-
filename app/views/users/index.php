<div class="page-actions">
    <form method="get" action="<?= e(url('users')) ?>" class="filter-form">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or email...">
        <button class="btn">Filter</button>
    </form>
    <a class="btn btn-primary" href="<?= e(url('users/new')) ?>">+ New user</a>
</div>

<div class="card">
    <table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Active</th><th>Created</th><th></th></tr></thead>
        <tbody>
        <?php if (count($data['rows']) === 0): ?>
            <tr><td colspan="6" class="muted">No users found.</td></tr>
        <?php else: foreach ($data['rows'] as $u): ?>
            <tr>
                <td><strong><?= e($u['name']) ?></strong></td>
                <td><?= e($u['email']) ?></td>
                <td><span class="chip chip-<?= e($u['role']) ?>"><?= e($u['role']) ?></span></td>
                <td><?= (int)$u['is_active'] === 1 ? 'Yes' : 'No' ?></td>
                <td><?= e(format_date($u['created_at'])) ?></td>
                <td class="right">
                    <a class="btn btn-sm" href="<?= e(url('users/' . $u['id'] . '/edit')) ?>">Edit</a>
                    <?php if ((int)$u['id'] !== \App\Core\Auth::id()): ?>
                    <form method="post" action="<?= e(url('users/' . $u['id'] . '/delete')) ?>"
                          class="inline" onsubmit="return confirm('Delete this user?')">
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
    'base'  => url('users'), 'extra' => ['q' => $q],
]); ?>
