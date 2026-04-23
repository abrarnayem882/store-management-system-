<?php
/**
 * Store Management System - Front Controller.
 *
 * All HTTP requests are routed through this file.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// Bootstrap
// ---------------------------------------------------------------------
define('APP_ROOT',    dirname(__DIR__));
define('APP_DIR',     APP_ROOT . '/app');
define('PUBLIC_DIR',  __DIR__);

require APP_DIR . '/core/Autoloader.php';
\App\Core\Autoloader::register(APP_DIR);

require APP_DIR . '/core/helpers.php';

\App\Core\Config::load(APP_DIR . '/config/config.php');

// Error reporting depends on debug flag.
$debug = (bool)\App\Core\Config::get('app.debug', false);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('display_startup_errors', $debug ? '1' : '0');
error_reporting(E_ALL);
date_default_timezone_set((string)\App\Core\Config::get('app.timezone', 'UTC'));

// Start session.
\App\Core\Session::start();

// Load store settings into a global for views (currency symbol, store name).
try {
    $GLOBALS['APP_SETTINGS'] = \App\Models\Setting::get();
} catch (\Throwable $e) {
    // Database likely not yet imported. Show a friendly installer hint.
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Setup required</title>';
    echo '<div style="font-family:system-ui;max-width:720px;margin:64px auto;padding:24px;background:#fff;border:1px solid #eee;border-radius:12px">';
    echo '<h1 style="margin-top:0">Database not ready</h1>';
    echo '<p>The application could not connect to MySQL or the schema has not been imported.</p>';
    echo '<ol><li>Create the database and import <code>database/schema.sql</code>.</li>';
    echo '<li>Check <code>app/config/config.php</code> (or your <code>DB_*</code> env vars).</li></ol>';
    echo '<p><strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '</div>';
    exit;
}

// ---------------------------------------------------------------------
// Routes
// ---------------------------------------------------------------------
use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\CustomerController;
use App\Controllers\DashboardController;
use App\Controllers\ProductController;
use App\Controllers\PurchaseController;
use App\Controllers\ReportController;
use App\Controllers\SaleController;
use App\Controllers\SettingController;
use App\Controllers\SupplierController;
use App\Controllers\UserController;
use App\Core\Router;

$router = new Router();

// Public
$router->get ('/login',  [AuthController::class, 'showLogin']);
$router->post('/login',  [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// Dashboard
$router->get('/', [DashboardController::class, 'index']);

// Products
$router->get ('/products',              [ProductController::class, 'index']);
$router->get ('/products/new',          [ProductController::class, 'createForm']);
$router->post('/products',              [ProductController::class, 'store']);
$router->get ('/products/{id}/edit',    [ProductController::class, 'editForm']);
$router->post('/products/{id}/update',  [ProductController::class, 'update']);
$router->post('/products/{id}/delete',  [ProductController::class, 'destroy']);
$router->get ('/api/products/search',   [ProductController::class, 'apiSearch']);

// Categories
$router->get ('/categories',             [CategoryController::class, 'index']);
$router->get ('/categories/new',         [CategoryController::class, 'createForm']);
$router->post('/categories',             [CategoryController::class, 'store']);
$router->get ('/categories/{id}/edit',   [CategoryController::class, 'editForm']);
$router->post('/categories/{id}/update', [CategoryController::class, 'update']);
$router->post('/categories/{id}/delete', [CategoryController::class, 'destroy']);

// Suppliers
$router->get ('/suppliers',              [SupplierController::class, 'index']);
$router->get ('/suppliers/new',          [SupplierController::class, 'createForm']);
$router->post('/suppliers',              [SupplierController::class, 'store']);
$router->get ('/suppliers/{id}/edit',    [SupplierController::class, 'editForm']);
$router->post('/suppliers/{id}/update',  [SupplierController::class, 'update']);
$router->post('/suppliers/{id}/delete',  [SupplierController::class, 'destroy']);

// Customers
$router->get ('/customers',              [CustomerController::class, 'index']);
$router->get ('/customers/new',          [CustomerController::class, 'createForm']);
$router->post('/customers',              [CustomerController::class, 'store']);
$router->get ('/customers/{id}/edit',    [CustomerController::class, 'editForm']);
$router->post('/customers/{id}/update',  [CustomerController::class, 'update']);
$router->post('/customers/{id}/delete',  [CustomerController::class, 'destroy']);

// Sales (incl. POS)
$router->get ('/sales',         [SaleController::class, 'index']);
$router->get ('/pos',           [SaleController::class, 'pos']);
$router->post('/api/sales',     [SaleController::class, 'storeApi']);
$router->get ('/sales/{id}',    [SaleController::class, 'show']);

// Purchases
$router->get ('/purchases',         [PurchaseController::class, 'index']);
$router->get ('/purchases/new',     [PurchaseController::class, 'createForm']);
$router->post('/purchases',         [PurchaseController::class, 'store']);
$router->get ('/purchases/{id}',    [PurchaseController::class, 'show']);

// Reports
$router->get('/reports/sales',     [ReportController::class, 'sales']);
$router->get('/reports/inventory', [ReportController::class, 'inventory']);

// Users (admin only)
$router->get ('/users',              [UserController::class, 'index']);
$router->get ('/users/new',          [UserController::class, 'createForm']);
$router->post('/users',              [UserController::class, 'store']);
$router->get ('/users/{id}/edit',    [UserController::class, 'editForm']);
$router->post('/users/{id}/update',  [UserController::class, 'update']);
$router->post('/users/{id}/delete',  [UserController::class, 'destroy']);

// Settings
$router->get ('/settings',        [SettingController::class, 'edit']);
$router->post('/settings/update', [SettingController::class, 'update']);

// ---------------------------------------------------------------------
// Dispatch
// ---------------------------------------------------------------------
try {
    $router->dispatch(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $_SERVER['REQUEST_URI']    ?? '/'
    );
} catch (\Throwable $e) {
    http_response_code(500);
    if ($debug) {
        echo '<pre style="font-family:monospace;padding:16px;background:#fff3f3;border:1px solid #f99;border-radius:8px;white-space:pre-wrap">';
        echo htmlspecialchars((string)$e);
        echo '</pre>';
    } else {
        echo '<h1>500 Internal Server Error</h1><p>Please contact the administrator.</p>';
    }
}
