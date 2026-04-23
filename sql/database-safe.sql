-- =====================================================================
-- Store Management System - SAFE SCHEMA + SEED DATA
-- Use this file when phpMyAdmin reports errno 41 ("Directory not empty")
-- during "DROP DATABASE". It drops tables individually instead of the
-- whole database.
--
-- HOW TO USE:
--   1. In phpMyAdmin left sidebar, click "store_management" (create it
--      first with "New" if it doesn't exist -- see bottom of this file
--      for a line you can uncomment).
--   2. Click the "SQL" tab and paste this entire file.
--   3. Click Go.
-- =====================================================================

-- If store_management does NOT exist yet, uncomment the next line:
-- CREATE DATABASE IF NOT EXISTS store_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE store_management;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS sale_items;
DROP TABLE IF EXISTS sales;
DROP TABLE IF EXISTS purchase_items;
DROP TABLE IF EXISTS purchases;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Users (admin / staff)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    username      VARCHAR(60)  NOT NULL UNIQUE,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Categories
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Suppliers
-- ---------------------------------------------------------------------
CREATE TABLE suppliers (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    phone      VARCHAR(40)  DEFAULT NULL,
    email      VARCHAR(150) DEFAULT NULL,
    address    VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Customers
-- ---------------------------------------------------------------------
CREATE TABLE customers (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    phone      VARCHAR(40)  DEFAULT NULL,
    email      VARCHAR(150) DEFAULT NULL,
    address    VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Products
-- ---------------------------------------------------------------------
CREATE TABLE products (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku           VARCHAR(60)  NOT NULL UNIQUE,
    name          VARCHAR(200) NOT NULL,
    category_id   INT UNSIGNED DEFAULT NULL,
    supplier_id   INT UNSIGNED DEFAULT NULL,
    cost_price    DECIMAL(12,2) NOT NULL DEFAULT 0,
    sell_price    DECIMAL(12,2) NOT NULL DEFAULT 0,
    stock         INT NOT NULL DEFAULT 0,
    low_stock_at  INT NOT NULL DEFAULT 5,
    description   TEXT DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    CONSTRAINT fk_products_supplier
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Sales (header)
-- ---------------------------------------------------------------------
CREATE TABLE sales (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_no   VARCHAR(40) NOT NULL UNIQUE,
    customer_id  INT UNSIGNED DEFAULT NULL,
    user_id      INT UNSIGNED NOT NULL,
    subtotal     DECIMAL(12,2) NOT NULL DEFAULT 0,
    discount     DECIMAL(12,2) NOT NULL DEFAULT 0,
    tax          DECIMAL(12,2) NOT NULL DEFAULT 0,
    total        DECIMAL(12,2) NOT NULL DEFAULT 0,
    paid         DECIMAL(12,2) NOT NULL DEFAULT 0,
    payment_method ENUM('cash','card','mobile','other') NOT NULL DEFAULT 'cash',
    note         VARCHAR(255) DEFAULT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sales_customer
        FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    CONSTRAINT fk_sales_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Sale items
-- ---------------------------------------------------------------------
CREATE TABLE sale_items (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sale_id    INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity   INT NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    line_total DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_sale_items_sale
        FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    CONSTRAINT fk_sale_items_product
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Purchases (header)
-- ---------------------------------------------------------------------
CREATE TABLE purchases (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference_no VARCHAR(40) NOT NULL UNIQUE,
    supplier_id  INT UNSIGNED DEFAULT NULL,
    user_id      INT UNSIGNED NOT NULL,
    total        DECIMAL(12,2) NOT NULL DEFAULT 0,
    note         VARCHAR(255) DEFAULT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_purchases_supplier
        FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    CONSTRAINT fk_purchases_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Purchase items
-- ---------------------------------------------------------------------
CREATE TABLE purchase_items (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    purchase_id  INT UNSIGNED NOT NULL,
    product_id   INT UNSIGNED NOT NULL,
    quantity     INT NOT NULL,
    unit_cost    DECIMAL(12,2) NOT NULL,
    line_total   DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_pi_purchase
        FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
    CONSTRAINT fk_pi_product
        FOREIGN KEY (product_id)  REFERENCES products(id)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- Seed data
-- =====================================================================

-- Default admin login -> username: admin   password: admin123
INSERT INTO users (name, username, email, password_hash, role) VALUES
('Administrator', 'admin', 'admin@example.com',
 '$2y$10$ecqrUnGGKQ3Pf3t61x1WoOHp0Rzbk77rxfaBzp8kTlfPez9.hGzaC', 'admin');

INSERT INTO categories (name, description) VALUES
('Groceries',  'Everyday grocery items'),
('Beverages',  'Cold drinks, juices, water'),
('Stationery', 'Pens, notebooks, paper'),
('Electronics','Small electronic goods');

INSERT INTO suppliers (name, phone, email, address) VALUES
('ABC Traders',   '+8801711111111', 'abc@example.com',   'Dhaka, BD'),
('XYZ Wholesale', '+8801822222222', 'xyz@example.com',   'Chittagong, BD');

INSERT INTO customers (name, phone, email, address) VALUES
('Walk-in Customer', NULL, NULL, NULL),
('Rahim Uddin',      '+8801911111111', 'rahim@example.com', 'Dhaka'),
('Karim Hossain',    '+8801922222222', 'karim@example.com', 'Sylhet');

INSERT INTO products (sku, name, category_id, supplier_id, cost_price, sell_price, stock, low_stock_at, description) VALUES
('SKU-001', 'Rice 5kg',        1, 1,  450.00,  520.00,  40,  5, 'Premium quality rice'),
('SKU-002', 'Sugar 1kg',       1, 1,   95.00,  115.00, 100, 10, 'Refined sugar'),
('SKU-003', 'Cooking Oil 2L',  1, 2,  320.00,  380.00,  25,  5, '2 litre soybean oil'),
('SKU-004', 'Coca-Cola 1.5L',  2, 2,   85.00,  110.00,  60, 10, 'Soft drink'),
('SKU-005', 'Mineral Water 1L',2, 2,   15.00,   25.00, 200, 20, 'Drinking water'),
('SKU-006', 'Ballpoint Pen',   3, 1,    5.00,   10.00, 500, 50, 'Blue ink pen'),
('SKU-007', 'A4 Notebook',     3, 1,   60.00,   95.00,  80, 10, '200 page notebook'),
('SKU-008', 'USB Cable',       4, 2,   80.00,  150.00,  30,  5, 'Type-C 1m');
