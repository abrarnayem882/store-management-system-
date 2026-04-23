<?php $r = $row; $isEdit = $r !== null; ?>
<div class="card">
    <form method="post"
          action="<?= $isEdit ? e(url('categories/' . $r['id'] . '/update')) : e(url('categories')) ?>"
          class="form">
        <?= csrf_field() ?>
        <label>Name *
            <input type="text" name="name" required maxlength="120"
                   value="<?= e($r['name'] ?? '') ?>">
        </label>
        <label>Description
            <input type="text" name="description" maxlength="255"
                   value="<?= e($r['description'] ?? '') ?>">
        </label>
        <div class="form-actions">
            <a class="btn btn-ghost" href="<?= e(url('categories')) ?>">Cancel</a>
            <button class="btn btn-primary" type="submit">
                <?= $isEdit ? 'Save changes' : 'Create category' ?>
            </button>
        </div>
    </form>
</div>
