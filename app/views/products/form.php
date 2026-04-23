<?php $r = $row; $isEdit = $r !== null; ?>
<div class="card">
    <form method="post"
          action="<?= $isEdit ? e(url('products/' . $r['id'] . '/update')) : e(url('products')) ?>"
          class="form form-grid">
        <?= csrf_field() ?>
        <label>
            SKU *
            <input type="text" name="sku" maxlength="64" required
                   value="<?= e($r['sku'] ?? '') ?>">
        </label>
        <label>
            Name *
            <input type="text" name="name" maxlength="200" required
                   value="<?= e($r['name'] ?? '') ?>">
        </label>
        <label class="full">
            Description
            <textarea name="description" rows="2"><?= e($r['description'] ?? '') ?></textarea>
        </label>
        <label>
            Category
            <select name="category_id">
                <option value="">— none —</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"
                        <?= (int)($r['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Supplier
            <select name="supplier_id">
                <option value="">— none —</option>
                <?php foreach ($suppliers as $s): ?>
                    <option value="<?= (int)$s['id'] ?>"
                        <?= (int)($r['supplier_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>>
                        <?= e($s['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Cost price
            <input type="number" name="cost_price" step="0.01" min="0"
                   value="<?= e($r['cost_price'] ?? '0.00') ?>">
        </label>
        <label>
            Sale price *
            <input type="number" name="sale_price" step="0.01" min="0" required
                   value="<?= e($r['sale_price'] ?? '0.00') ?>">
        </label>
        <?php if (!$isEdit): ?>
        <label>
            Starting stock
            <input type="number" name="stock_qty" min="0" value="0">
        </label>
        <?php endif; ?>
        <label>
            Reorder level
            <input type="number" name="reorder_level" min="0"
                   value="<?= e($r['reorder_level'] ?? '5') ?>">
        </label>
        <label>
            Unit
            <input type="text" name="unit" maxlength="24"
                   value="<?= e($r['unit'] ?? 'pcs') ?>">
        </label>
        <label class="inline-label">
            <input type="checkbox" name="is_active" value="1"
                <?= (int)($r['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
            Active
        </label>

        <div class="form-actions full">
            <a class="btn btn-ghost" href="<?= e(url('products')) ?>">Cancel</a>
            <button class="btn btn-primary" type="submit">
                <?= $isEdit ? 'Save changes' : 'Create product' ?>
            </button>
        </div>
    </form>
</div>
