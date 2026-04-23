<?php
/** @var string $title */
$u = current_user();
$path = request_path();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'Store Management') ?> · <?= e($GLOBALS['APP_SETTINGS']['store_name'] ?? 'Store Management') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-mark">SMS</div>
            <div>
                <div class="brand-name"><?= e($GLOBALS['APP_SETTINGS']['store_name'] ?? 'Store') ?></div>
                <div class="brand-sub">Management</div>
            </div>
        </div>
        <nav class="nav">
            <a class="nav-item <?= active_if($path === '/') ?>" href="<?= e(url('/')) ?>">
                <span class="icon">■</span> Dashboard
            </a>
            <a class="nav-item <?= active_if(str_starts_with($path, '/pos')) ?>" href="<?= e(url('pos')) ?>">
                <span class="icon">●</span> Point of Sale
            </a>
            <a class="nav-item <?= active_if(str_starts_with($path, '/sales')) ?>" href="<?= e(url('sales')) ?>">
                <span class="icon">▦</span> Sales
            </a>
            <a class="nav-item <?= active_if(str_starts_with($path, '/products')) ?>" href="<?= e(url('products')) ?>">
                <span class="icon">▤</span> Products
            </a>
            <?php if (\App\Core\Auth::hasRole('admin','manager')): ?>
            <a class="nav-item <?= active_if(str_starts_with($path, '/categories')) ?>" href="<?= e(url('categories')) ?>">
                <span class="icon">❏</span> Categories
            </a>
            <a class="nav-item <?= active_if(str_starts_with($path, '/suppliers')) ?>" href="<?= e(url('suppliers')) ?>">
                <span class="icon">⛃</span> Suppliers
            </a>
            <a class="nav-item <?= active_if(str_starts_with($path, '/purchases')) ?>" href="<?= e(url('purchases')) ?>">
                <span class="icon">▥</span> Purchases
            </a>
            <?php endif; ?>
            <a class="nav-item <?= active_if(str_starts_with($path, '/customers')) ?>" href="<?= e(url('customers')) ?>">
                <span class="icon">☺</span> Customers
            </a>
            <?php if (\App\Core\Auth::hasRole('admin','manager')): ?>
            <div class="nav-section">Reports</div>
            <a class="nav-item <?= active_if($path === '/reports/sales') ?>" href="<?= e(url('reports/sales')) ?>">
                <span class="icon">⟐</span> Sales Report
            </a>
            <a class="nav-item <?= active_if($path === '/reports/inventory') ?>" href="<?= e(url('reports/inventory')) ?>">
                <span class="icon">⌘</span> Inventory
            </a>
            <?php endif; ?>
            <?php if (\App\Core\Auth::hasRole('admin')): ?>
            <div class="nav-section">Admin</div>
            <a class="nav-item <?= active_if(str_starts_with($path, '/users')) ?>" href="<?= e(url('users')) ?>">
                <span class="icon">☰</span> Users
            </a>
            <a class="nav-item <?= active_if(str_starts_with($path, '/settings')) ?>" href="<?= e(url('settings')) ?>">
                <span class="icon">⚙</span> Settings
            </a>
            <?php endif; ?>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="topbar-title"><?= e($title ?? '') ?></div>
            <div class="topbar-user">
                <?php if ($u): ?>
                    <span class="muted">Signed in as</span>
                    <strong><?= e($u['name']) ?></strong>
                    <span class="chip chip-<?= e($u['role']) ?>"><?= e($u['role']) ?></span>
                    <form method="post" action="<?= e(url('logout')) ?>" class="inline">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost" type="submit">Sign out</button>
                    </form>
                <?php endif; ?>
            </div>
        </header>

        <?php foreach (flash_messages() as $f): ?>
            <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>

        <main class="content">
            <?php \App\Core\View::yieldSection('content'); ?>
        </main>

        <footer class="footer">
            <small>&copy; <?= date('Y') ?> <?= e($GLOBALS['APP_SETTINGS']['store_name'] ?? 'Store') ?>
                · Store Management System</small>
        </footer>
    </div>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (($GLOBALS['_extra_js'] ?? null) === 'pos'): ?>
<script src="<?= e(asset('js/pos.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
