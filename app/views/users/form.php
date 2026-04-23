<?php $r = $row; $isEdit = $r !== null; ?>
<div class="card">
    <form method="post"
          action="<?= $isEdit ? e(url('users/' . $r['id'] . '/update')) : e(url('users')) ?>"
          class="form form-grid">
        <?= csrf_field() ?>
        <label>Name *
            <input type="text" name="name" required value="<?= e($r['name'] ?? '') ?>">
        </label>
        <label>Email *
            <input type="email" name="email" required value="<?= e($r['email'] ?? '') ?>">
        </label>
        <label>Role *
            <select name="role">
                <?php foreach (['admin','manager','cashier'] as $role): ?>
                    <option value="<?= $role ?>" <?= ($r['role'] ?? 'cashier') === $role ? 'selected' : '' ?>>
                        <?= $role ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Password <?= $isEdit ? '(leave blank to keep)' : '*' ?>
            <input type="password" name="password" <?= $isEdit ? '' : 'required' ?> minlength="6">
        </label>
        <label class="inline-label">
            <input type="checkbox" name="is_active" value="1"
                <?= (int)($r['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
            Active
        </label>
        <div class="form-actions full">
            <a class="btn btn-ghost" href="<?= e(url('users')) ?>">Cancel</a>
            <button class="btn btn-primary" type="submit">
                <?= $isEdit ? 'Save changes' : 'Create user' ?>
            </button>
        </div>
    </form>
</div>
