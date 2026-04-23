<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Sign in') ?> · <?= e($APP_SETTINGS['store_name'] ?? 'Store Management') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="auth-body">
    <div class="auth-card">
        <div class="auth-brand">
            <h1><?= e($GLOBALS['APP_SETTINGS']['store_name'] ?? 'Store Management') ?></h1>
            <p class="muted">Store Management System</p>
        </div>
        <?php foreach (flash_messages() as $f): ?>
            <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
        <?php \App\Core\View::yieldSection('content'); ?>
    </div>
</body>
</html>
