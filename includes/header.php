<?php
require_once __DIR__ . '/functions.php';
$u = current_user();
$current = $_SERVER['REQUEST_URI'] ?? '';
function nav_active(string $needle, string $current): string {
    return strpos($current, $needle) !== false ? 'active' : '';
}
$shopName = setting('shop_name', APP_NAME) ?: APP_NAME;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? $shopName) ?> &mdash; <?= e($shopName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark border-bottom border-primary border-3">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?= e(base_url('dashboard.php')) ?>">
            <i class="bi bi-shop"></i> <?= e($shopName) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <?php if ($u): ?>
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link <?= nav_active('dashboard.php',$current) ?>" href="<?= e(base_url('dashboard.php')) ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= nav_active('/products/',$current) ?: (nav_active('/categories/',$current) ?: (nav_active('/brands/',$current) ?: nav_active('/barcodes',$current))) ?>" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-box-seam"></i> Catalog
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/products/index.php')) ?>"><i class="bi bi-box"></i> Products</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/categories/index.php')) ?>"><i class="bi bi-tags"></i> Categories</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/brands/index.php')) ?>"><i class="bi bi-bookmark-star"></i> Brands</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/barcodes/index.php')) ?>"><i class="bi bi-upc-scan"></i> Print Barcodes</a></li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= nav_active('/sales/',$current) ?: nav_active('/sale_returns/',$current) ?>" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-cash-coin"></i> Sell
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/sales/new.php')) ?>"><i class="bi bi-cart-plus"></i> New Sale (POS)</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/sales/index.php')) ?>"><i class="bi bi-receipt"></i> Sales List</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/sale_returns/index.php')) ?>"><i class="bi bi-arrow-return-left"></i> Sale Returns</a></li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= nav_active('/purchases/',$current) ?: (nav_active('/purchase_returns/',$current) ?: nav_active('/stock_adjustments/',$current)) ?>" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-bag-plus"></i> Stock
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/purchases/new.php')) ?>"><i class="bi bi-plus-square"></i> New Purchase</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/purchases/index.php')) ?>"><i class="bi bi-list-ul"></i> Purchases List</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/purchase_returns/index.php')) ?>"><i class="bi bi-arrow-return-right"></i> Purchase Returns</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/stock_adjustments/index.php')) ?>"><i class="bi bi-arrow-down-up"></i> Stock Adjustments</a></li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= nav_active('/customers/',$current) ?: nav_active('/suppliers/',$current) ?>" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-people"></i> People
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/customers/index.php')) ?>"><i class="bi bi-person"></i> Customers</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/suppliers/index.php')) ?>"><i class="bi bi-truck"></i> Suppliers</a></li>
                    </ul>
                </li>

                <li class="nav-item"><a class="nav-link <?= nav_active('/expenses/',$current) ?>" href="<?= e(base_url('pages/expenses/index.php')) ?>"><i class="bi bi-wallet2"></i> Expenses</a></li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= nav_active('/reports/',$current) ?>" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-graph-up"></i> Reports
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/reports/sales.php')) ?>">Sales Report</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/reports/profit_loss.php')) ?>">Profit &amp; Loss</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/reports/low_stock.php')) ?>">Low Stock</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/reports/customer_ledger.php')) ?>">Customer Ledger</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/reports/supplier_ledger.php')) ?>">Supplier Ledger</a></li>
                    </ul>
                </li>

                <?php if ($u['role'] === 'admin'): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= nav_active('/users/',$current) ?: (nav_active('/settings.php',$current) ?: nav_active('/activity',$current)) ?>" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-gear"></i> Admin
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/users/index.php')) ?>"><i class="bi bi-person-gear"></i> Users</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/settings.php')) ?>"><i class="bi bi-sliders"></i> Shop Settings</a></li>
                        <li><a class="dropdown-item" href="<?= e(base_url('pages/activity_log.php')) ?>"><i class="bi bi-clock-history"></i> Activity Log</a></li>
                    </ul>
                </li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#">
                        <i class="bi bi-person-circle"></i> <?= e($u['name']) ?>
                        <span class="badge bg-primary ms-1"><?= e($u['role']) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= e(base_url('logout.php')) ?>"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                    </ul>
                </li>
            </ul>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="container-fluid py-4">
<?= flash_render() ?>
