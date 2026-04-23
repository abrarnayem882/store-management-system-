<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $keys = ['shop_name','shop_phone','shop_email','shop_address','currency',
             'default_tax_rate','default_discount','receipt_footer'];
    foreach ($keys as $k) {
        $v = trim((string)($_POST[$k] ?? ''));
        save_setting($k, $v);
    }

    if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp','svg'], true) && $_FILES['logo']['size'] <= 2*1024*1024) {
            $name = 'logo_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], uploads_dir() . '/' . $name)) {
                $old = setting('shop_logo');
                if ($old) @unlink(uploads_dir() . '/' . $old);
                save_setting('shop_logo', $name);
            }
        } else {
            $errors[] = 'Logo must be an image under 2 MB.';
        }
    }

    log_activity('update', 'settings', null, 'Shop settings updated');
    if (!$errors) flash('success', 'Settings saved.');
    redirect(base_url('pages/settings.php'));
}

$s = settings();
$pageTitle = 'Shop Settings';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-sliders"></i> Shop Settings</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<div class="card p-4" style="max-width:820px">
<form method="post" class="row g-3" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="col-md-6"><label class="form-label">Shop Name</label>
        <input type="text" name="shop_name" class="form-control" value="<?= e($s['shop_name'] ?? '') ?>"></div>
    <div class="col-md-6"><label class="form-label">Phone</label>
        <input type="text" name="shop_phone" class="form-control" value="<?= e($s['shop_phone'] ?? '') ?>"></div>

    <div class="col-md-6"><label class="form-label">Email</label>
        <input type="email" name="shop_email" class="form-control" value="<?= e($s['shop_email'] ?? '') ?>"></div>
    <div class="col-md-6"><label class="form-label">Currency Symbol</label>
        <input type="text" name="currency" class="form-control" maxlength="5" value="<?= e($s['currency'] ?? APP_CURRENCY) ?>"></div>

    <div class="col-12"><label class="form-label">Address</label>
        <textarea name="shop_address" class="form-control" rows="2"><?= e($s['shop_address'] ?? '') ?></textarea></div>

    <div class="col-md-4"><label class="form-label">Default Tax Rate (%)</label>
        <input type="number" step="0.01" name="default_tax_rate" class="form-control" value="<?= e($s['default_tax_rate'] ?? '0') ?>"></div>
    <div class="col-md-4"><label class="form-label">Default Discount (%)</label>
        <input type="number" step="0.01" name="default_discount" class="form-control" value="<?= e($s['default_discount'] ?? '0') ?>"></div>
    <div class="col-md-4"><label class="form-label">Logo (image)</label>
        <input type="file" name="logo" accept="image/*" class="form-control">
        <?php if (!empty($s['shop_logo'])): ?><img src="<?= e(uploads_url($s['shop_logo'])) ?>" class="mt-2" style="max-height:60px"><?php endif; ?>
    </div>

    <div class="col-12"><label class="form-label">Receipt Footer</label>
        <input type="text" name="receipt_footer" class="form-control" value="<?= e($s['receipt_footer'] ?? '') ?>"></div>

    <div class="col-12">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Save Settings</button>
    </div>
</form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
