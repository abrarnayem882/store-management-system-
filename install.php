<?php
/**
 * One-click web-based installer for the Store Management System.
 *
 *   1. Put the whole project folder in your web-root (e.g. htdocs).
 *   2. Visit:  http://localhost/store-management-system/install.php
 *   3. Click "Run installer".
 *
 * Creates the database, all tables, and seed data.
 * Safe to run multiple times — it drops existing tables first.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

$messages = [];
$errors   = [];
$done     = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $host = trim((string)($_POST['host'] ?? DB_HOST)) ?: DB_HOST;
    $port = (int)($_POST['port'] ?? DB_PORT) ?: DB_PORT;
    $user = trim((string)($_POST['user'] ?? DB_USER));
    $pass = (string)($_POST['pass'] ?? DB_PASS);
    $name = trim((string)($_POST['name'] ?? DB_NAME)) ?: DB_NAME;

    try {
        $pdo  = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $messages[] = "Connected to MySQL server at {$host}:{$port}.";

        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$name}`");
        $messages[] = "Database <code>{$name}</code> is ready.";

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $dropTables = [
            'activity_log','supplier_payments','customer_payments',
            'expenses','expense_categories',
            'purchase_return_items','purchase_returns',
            'sale_return_items','sale_returns',
            'stock_adjustments',
            'sale_items','sales','purchase_items','purchases',
            'products','brands','categories','suppliers','customers',
            'settings','users'
        ];
        foreach ($dropTables as $t) { $pdo->exec("DROP TABLE IF EXISTS `{$t}`"); }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        $messages[] = 'Old tables removed (if they existed).';

        $schema = [
            "CREATE TABLE users (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                username VARCHAR(60) NOT NULL UNIQUE,
                email VARCHAR(150) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE settings (
                k VARCHAR(60) NOT NULL PRIMARY KEY,
                v TEXT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE categories (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL UNIQUE,
                description VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE brands (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL UNIQUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE suppliers (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                phone VARCHAR(40) DEFAULT NULL,
                email VARCHAR(150) DEFAULT NULL,
                address VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE customers (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                phone VARCHAR(40) DEFAULT NULL,
                email VARCHAR(150) DEFAULT NULL,
                address VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE products (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                sku VARCHAR(60) NOT NULL UNIQUE,
                barcode VARCHAR(60) DEFAULT NULL UNIQUE,
                name VARCHAR(200) NOT NULL,
                category_id INT UNSIGNED DEFAULT NULL,
                brand_id INT UNSIGNED DEFAULT NULL,
                supplier_id INT UNSIGNED DEFAULT NULL,
                unit VARCHAR(20) NOT NULL DEFAULT 'pcs',
                cost_price DECIMAL(12,2) NOT NULL DEFAULT 0,
                sell_price DECIMAL(12,2) NOT NULL DEFAULT 0,
                tax_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
                stock INT NOT NULL DEFAULT 0,
                low_stock_at INT NOT NULL DEFAULT 5,
                image VARCHAR(255) DEFAULT NULL,
                description TEXT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
                CONSTRAINT fk_products_brand    FOREIGN KEY (brand_id)    REFERENCES brands(id)    ON DELETE SET NULL,
                CONSTRAINT fk_products_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE sales (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                invoice_no VARCHAR(40) NOT NULL UNIQUE,
                customer_id INT UNSIGNED DEFAULT NULL,
                user_id INT UNSIGNED NOT NULL,
                subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
                discount DECIMAL(12,2) NOT NULL DEFAULT 0,
                tax DECIMAL(12,2) NOT NULL DEFAULT 0,
                total DECIMAL(12,2) NOT NULL DEFAULT 0,
                paid DECIMAL(12,2) NOT NULL DEFAULT 0,
                payment_method ENUM('cash','card','mobile','other') NOT NULL DEFAULT 'cash',
                note VARCHAR(255) DEFAULT NULL,
                status ENUM('active','returned','void') NOT NULL DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
                CONSTRAINT fk_sales_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE sale_items (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                sale_id INT UNSIGNED NOT NULL,
                product_id INT UNSIGNED NOT NULL,
                quantity INT NOT NULL,
                unit_price DECIMAL(12,2) NOT NULL,
                cost_price DECIMAL(12,2) NOT NULL DEFAULT 0,
                line_total DECIMAL(12,2) NOT NULL,
                CONSTRAINT fk_sale_items_sale    FOREIGN KEY (sale_id)    REFERENCES sales(id)    ON DELETE CASCADE,
                CONSTRAINT fk_sale_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE purchases (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reference_no VARCHAR(40) NOT NULL UNIQUE,
                supplier_id INT UNSIGNED DEFAULT NULL,
                user_id INT UNSIGNED NOT NULL,
                total DECIMAL(12,2) NOT NULL DEFAULT 0,
                paid DECIMAL(12,2) NOT NULL DEFAULT 0,
                note VARCHAR(255) DEFAULT NULL,
                status ENUM('active','returned','void') NOT NULL DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_purchases_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
                CONSTRAINT fk_purchases_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE purchase_items (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                purchase_id INT UNSIGNED NOT NULL,
                product_id INT UNSIGNED NOT NULL,
                quantity INT NOT NULL,
                unit_cost DECIMAL(12,2) NOT NULL,
                line_total DECIMAL(12,2) NOT NULL,
                CONSTRAINT fk_pi_purchase FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
                CONSTRAINT fk_pi_product  FOREIGN KEY (product_id)  REFERENCES products(id)  ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE stock_adjustments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                product_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                direction ENUM('in','out') NOT NULL,
                quantity INT NOT NULL,
                reason VARCHAR(120) NOT NULL,
                note VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_sa_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                CONSTRAINT fk_sa_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE sale_returns (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reference_no VARCHAR(40) NOT NULL UNIQUE,
                sale_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                total DECIMAL(12,2) NOT NULL DEFAULT 0,
                note VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_sr_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
                CONSTRAINT fk_sr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE sale_return_items (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                return_id INT UNSIGNED NOT NULL,
                product_id INT UNSIGNED NOT NULL,
                quantity INT NOT NULL,
                unit_price DECIMAL(12,2) NOT NULL,
                line_total DECIMAL(12,2) NOT NULL,
                CONSTRAINT fk_sri_return  FOREIGN KEY (return_id)  REFERENCES sale_returns(id) ON DELETE CASCADE,
                CONSTRAINT fk_sri_product FOREIGN KEY (product_id) REFERENCES products(id)     ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE purchase_returns (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reference_no VARCHAR(40) NOT NULL UNIQUE,
                purchase_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                total DECIMAL(12,2) NOT NULL DEFAULT 0,
                note VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_pr_purchase FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
                CONSTRAINT fk_pr_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE purchase_return_items (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                return_id INT UNSIGNED NOT NULL,
                product_id INT UNSIGNED NOT NULL,
                quantity INT NOT NULL,
                unit_cost DECIMAL(12,2) NOT NULL,
                line_total DECIMAL(12,2) NOT NULL,
                CONSTRAINT fk_pri_return  FOREIGN KEY (return_id)  REFERENCES purchase_returns(id) ON DELETE CASCADE,
                CONSTRAINT fk_pri_product FOREIGN KEY (product_id) REFERENCES products(id)         ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE expense_categories (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL UNIQUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE expenses (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                category_id INT UNSIGNED DEFAULT NULL,
                user_id INT UNSIGNED NOT NULL,
                title VARCHAR(150) NOT NULL,
                amount DECIMAL(12,2) NOT NULL,
                spent_on DATE NOT NULL,
                note VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_exp_cat FOREIGN KEY (category_id) REFERENCES expense_categories(id) ON DELETE SET NULL,
                CONSTRAINT fk_exp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE customer_payments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                customer_id INT UNSIGNED NOT NULL,
                sale_id INT UNSIGNED DEFAULT NULL,
                user_id INT UNSIGNED NOT NULL,
                amount DECIMAL(12,2) NOT NULL,
                method ENUM('cash','card','mobile','other') NOT NULL DEFAULT 'cash',
                note VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_cp_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
                CONSTRAINT fk_cp_sale     FOREIGN KEY (sale_id)     REFERENCES sales(id)     ON DELETE SET NULL,
                CONSTRAINT fk_cp_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE supplier_payments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                supplier_id INT UNSIGNED NOT NULL,
                purchase_id INT UNSIGNED DEFAULT NULL,
                user_id INT UNSIGNED NOT NULL,
                amount DECIMAL(12,2) NOT NULL,
                method ENUM('cash','card','mobile','other') NOT NULL DEFAULT 'cash',
                note VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_sp_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE,
                CONSTRAINT fk_sp_purchase FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE SET NULL,
                CONSTRAINT fk_sp_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE activity_log (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED DEFAULT NULL,
                action VARCHAR(50) NOT NULL,
                entity VARCHAR(50) DEFAULT NULL,
                entity_id INT UNSIGNED DEFAULT NULL,
                description VARCHAR(255) DEFAULT NULL,
                ip VARCHAR(45) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_al_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_al_created (created_at),
                INDEX idx_al_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ];
        foreach ($schema as $sql) { $pdo->exec($sql); }
        $messages[] = count($schema) . ' tables created.';

        // Seed
        $pdo->exec(
            "INSERT INTO users (name, username, email, password_hash, role) VALUES
             ('Administrator','admin','admin@example.com',
              '" . password_hash('admin123', PASSWORD_DEFAULT) . "','admin')"
        );

        $settingsSeed = [
            'shop_name'        => 'My Store',
            'shop_phone'       => '+880 1700 000000',
            'shop_email'       => 'store@example.com',
            'shop_address'     => '123 Main Street, Dhaka, BD',
            'shop_logo'        => '',
            'currency'         => '৳',
            'default_tax_rate' => '0',
            'default_discount' => '0',
            'receipt_footer'   => 'Thank you for shopping with us!',
        ];
        $st = $pdo->prepare("INSERT INTO settings (k, v) VALUES (:k, :v)");
        foreach ($settingsSeed as $k => $v) { $st->execute([':k' => $k, ':v' => $v]); }

        $pdo->exec("INSERT INTO categories (name, description) VALUES
            ('Groceries','Everyday grocery items'),
            ('Beverages','Cold drinks, juices, water'),
            ('Stationery','Pens, notebooks, paper'),
            ('Electronics','Small electronic goods')");

        $pdo->exec("INSERT INTO brands (name) VALUES
            ('Generic'),('Pran'),('Coca-Cola'),('Unilever'),('Samsung')");

        $pdo->exec("INSERT INTO suppliers (name, phone, email, address) VALUES
            ('ABC Traders','+8801711111111','abc@example.com','Dhaka, BD'),
            ('XYZ Wholesale','+8801822222222','xyz@example.com','Chittagong, BD')");

        $pdo->exec("INSERT INTO customers (name, phone, email, address) VALUES
            ('Walk-in Customer',NULL,NULL,NULL),
            ('Rahim Uddin','+8801911111111','rahim@example.com','Dhaka'),
            ('Karim Hossain','+8801922222222','karim@example.com','Sylhet')");

        $pdo->exec("INSERT INTO products (sku,barcode,name,category_id,brand_id,supplier_id,unit,cost_price,sell_price,tax_rate,stock,low_stock_at,description) VALUES
            ('SKU-001','8901001', 'Rice 5kg',        1,1,1,'kg' , 450.00, 520.00, 0.00,  40, 5,'Premium quality rice'),
            ('SKU-002','8901002', 'Sugar 1kg',       1,1,1,'kg' ,  95.00, 115.00, 0.00, 100,10,'Refined sugar'),
            ('SKU-003','8901003', 'Cooking Oil 2L',  1,2,2,'ltr', 320.00, 380.00, 0.00,  25, 5,'2 litre soybean oil'),
            ('SKU-004','8901004', 'Coca-Cola 1.5L',  2,3,2,'ltr',  85.00, 110.00, 0.00,  60,10,'Soft drink'),
            ('SKU-005','8901005', 'Mineral Water 1L',2,1,2,'ltr',  15.00,  25.00, 0.00, 200,20,'Drinking water'),
            ('SKU-006','8901006', 'Ballpoint Pen',   3,1,1,'pcs',   5.00,  10.00, 0.00, 500,50,'Blue ink pen'),
            ('SKU-007','8901007', 'A4 Notebook',     3,1,1,'pcs',  60.00,  95.00, 0.00,  80,10,'200 page notebook'),
            ('SKU-008','8901008', 'USB Cable',       4,5,2,'pcs',  80.00, 150.00, 0.00,  30, 5,'Type-C 1m')");

        $pdo->exec("INSERT INTO expense_categories (name) VALUES
            ('Rent'),('Utilities'),('Salaries'),('Transport'),('Supplies'),('Misc')");

        $messages[] = 'Seed data inserted (admin user, shop settings, categories, brands, suppliers, customers, products, expense categories).';

        $done = true;
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Installer — Store Management System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
body{background:linear-gradient(135deg,#1e3c72,#2a5298);min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:'Segoe UI',sans-serif}
.card{max-width:620px;width:100%;border:0;border-radius:14px;box-shadow:0 20px 60px rgba(0,0,0,.25)}
code{background:#eef1f5;padding:2px 6px;border-radius:4px}
</style>
</head>
<body>
<div class="card p-4">
    <div class="text-center mb-3">
        <i class="bi bi-shop display-4 text-primary"></i>
        <h3 class="mt-2 fw-bold">Store Management System</h3>
        <p class="text-muted small mb-0">Installation Wizard</p>
    </div>

    <?php if ($done): ?>
        <div class="alert alert-success">
            <strong>Installation complete!</strong>
            <ul class="mb-0 small">
                <?php foreach ($messages as $m) echo '<li>' . $m . '</li>'; ?>
            </ul>
        </div>
        <div class="alert alert-warning small mb-3">
            Log in with:
            <ul class="mb-1">
                <li>Username: <code>admin</code></li>
                <li>Password: <code>admin123</code></li>
            </ul>
            For security, <strong>delete this <code>install.php</code> file</strong> after you finish, and change the admin password from the Users page.
        </div>
        <div class="d-grid">
            <a class="btn btn-primary btn-lg" href="login.php"><i class="bi bi-box-arrow-in-right"></i> Go to Login</a>
        </div>
    <?php else: ?>
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <strong>Installation failed:</strong>
                <ul class="mb-0 small">
                    <?php foreach ($errors as $er) echo '<li>' . htmlspecialchars($er) . '</li>'; ?>
                </ul>
            </div>
        <?php endif; ?>

        <p>This wizard will:</p>
        <ol>
            <li>Create the <code><?= htmlspecialchars(DB_NAME) ?></code> database.</li>
            <li>Create all tables for products, sales, purchases, returns, expenses, ledgers, etc.</li>
            <li>Insert demo data and the default <code>admin</code> user.</li>
        </ol>

        <form method="post">
            <p class="text-muted small mb-2">Confirm or adjust your MySQL connection:</p>
            <div class="row g-2 mb-3">
                <div class="col-6"><label class="form-label small mb-1">Host</label>
                    <input type="text" name="host" class="form-control form-control-sm" value="<?= htmlspecialchars(DB_HOST) ?>"></div>
                <div class="col-6"><label class="form-label small mb-1">Port</label>
                    <input type="number" name="port" class="form-control form-control-sm" value="<?= (int)DB_PORT ?>"></div>
                <div class="col-6"><label class="form-label small mb-1">User</label>
                    <input type="text" name="user" class="form-control form-control-sm" value="<?= htmlspecialchars(DB_USER) ?>"></div>
                <div class="col-6"><label class="form-label small mb-1">Password</label>
                    <input type="password" name="pass" class="form-control form-control-sm" value="<?= htmlspecialchars(DB_PASS) ?>"
                           placeholder="empty for default XAMPP"></div>
                <div class="col-12"><label class="form-label small mb-1">Database name</label>
                    <input type="text" name="name" class="form-control form-control-sm" value="<?= htmlspecialchars(DB_NAME) ?>"></div>
            </div>
            <div class="d-grid">
                <button class="btn btn-success btn-lg"><i class="bi bi-play-circle"></i> Run installer</button>
            </div>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
