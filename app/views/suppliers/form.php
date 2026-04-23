<?php $r = $row; $isEdit = $r !== null; ?>
<div class="card">
    <form method="post"
          action="<?= $isEdit ? e(url('suppliers/' . $r['id'] . '/update')) : e(url('suppliers')) ?>"
          class="form form-grid">
        <?= csrf_field() ?>
        <label>Name *
            <input type="text" name="name" required value="<?= e($r['name'] ?? '') ?>">
        </label>
        <label>Contact person
            <input type="text" name="contact_person" value="<?= e($r['contact_person'] ?? '') ?>">
        </label>
        <label>Phone
            <input type="text" name="phone" value="<?= e($r['phone'] ?? '') ?>">
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($r['email'] ?? '') ?>">
        </label>
        <label class="full">Address
            <input type="text" name="address" value="<?= e($r['address'] ?? '') ?>">
        </label>
        <div class="form-actions full">
            <a class="btn btn-ghost" href="<?= e(url('suppliers')) ?>">Cancel</a>
            <button class="btn btn-primary" type="submit">
                <?= $isEdit ? 'Save changes' : 'Create supplier' ?>
            </button>
        </div>
    </form>
</div>
