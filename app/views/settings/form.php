<div class="card">
    <form method="post" action="<?= e(url('settings/update')) ?>" class="form form-grid">
        <?= csrf_field() ?>
        <label>Store name
            <input type="text" name="store_name" required value="<?= e($row['store_name']) ?>">
        </label>
        <label>Currency code
            <input type="text" name="currency" maxlength="10" value="<?= e($row['currency']) ?>">
        </label>
        <label>Currency symbol
            <input type="text" name="currency_symbol" maxlength="8" value="<?= e($row['currency_symbol']) ?>">
        </label>
        <label>Default tax %
            <input type="number" name="tax_percent" step="0.01" min="0" value="<?= e($row['tax_percent']) ?>">
        </label>
        <label class="full">Address
            <input type="text" name="address" value="<?= e($row['address'] ?? '') ?>">
        </label>
        <label>Phone
            <input type="text" name="phone" value="<?= e($row['phone'] ?? '') ?>">
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($row['email'] ?? '') ?>">
        </label>
        <div class="form-actions full">
            <button class="btn btn-primary" type="submit">Save settings</button>
        </div>
    </form>
</div>
