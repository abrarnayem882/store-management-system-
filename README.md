# Store Management System

A complete, fully-functional store / inventory / POS management web application built with **HTML, CSS, JavaScript, PHP, and MySQL**. Runs locally on **XAMPP / WAMP / MAMP / LAMP** with a one-click web installer — no SQL import required.

![Tech](https://img.shields.io/badge/PHP-8.x-777bb4) ![DB](https://img.shields.io/badge/MySQL-5.7%2B-00618a) ![UI](https://img.shields.io/badge/Bootstrap-5.3-7952b3)

---

## Features (everything below works end-to-end)

**Core**
- Authentication — bcrypt hashes, CSRF-protected forms, `admin` / `staff` roles
- Dashboard with **Chart.js** visuals — 30-day sales line chart, top-5 products doughnut, expense breakdown bar chart, low-stock banner and KPIs
- Products — full CRUD with SKU, barcode, brand, unit of measurement, category, supplier, cost/sell price, tax rate, stock, low-stock threshold, **product image upload**, search, filter
- Categories, Brands, Customers, Suppliers, Users — CRUD
- Point of Sale — dynamic cart, **barcode/SKU/name scan input**, live totals with percentage-based discount & tax, transactional stock-safe sale, printable receipt
- Purchases / Stock-In — supplier intake, auto increments stock, updates cost price, records supplier payment
- Printable receipts with shop logo, address, phone, invoice barcode

**Advanced**
- **Stock adjustments** — manual in/out with reason (damage, loss, count correction)
- **Sales returns** — return items from a past sale, auto-restock inventory, reference logged
- **Purchase returns** — return items to a supplier, auto-deduct stock
- **Expenses** — categories + expense CRUD with date filtering
- **Customer ledger** — track dues, partial payments, full payment history per customer
- **Supplier ledger** — track payables, payments, history per supplier
- **Profit & Loss report** — revenue − cost of goods sold − expenses, date range
- **Sales report** — date range, daily breakdown, top products
- **Low-stock report** + dashboard alert banner
- **Barcode printing** — select products and print a sheet of scannable barcode labels (jsbarcode.js)
- **Shop settings UI** — edit shop name, logo, address, phone, currency, default tax/discount from the browser (no code editing)
- **Activity log** — full audit trail of create/update/delete actions by user

---

## Super-quick setup (4 steps — no SQL import)

### 1. Install XAMPP
Download from <https://www.apachefriends.org/>. Open **XAMPP Control Panel** → Start **Apache** and **MySQL**.

### 2. Put the project into `htdocs`
Unzip so the path looks like:
- **Windows:** `C:\xampp\htdocs\store-management-system\install.php`
- **macOS:**   `/Applications/XAMPP/htdocs/store-management-system/install.php`
- **Linux:**   `/opt/lampp/htdocs/store-management-system/install.php`

⚠️ Make sure there is only **one** `store-management-system` folder (not nested). `install.php` must sit directly inside it.

### 3. Run the web installer
Open this URL in your browser:
```
http://localhost/store-management-system/install.php
```
Click **Run installer**. It will:
- Connect to MySQL
- Create the `store_db` database
- Create all 21 tables
- Seed admin user + demo categories, brands, customers, suppliers, products, expense categories

Wait for the green **"Installation complete!"** banner → click **Go to Login**.

> If it fails with "Access denied" — enter your MySQL username/password in the installer form before clicking Run. XAMPP default is `root` with an empty password.

### 4. Log in
```
http://localhost/store-management-system/
```
| Field    | Value      |
|----------|------------|
| Username | `admin`    |
| Password | `admin123` |

Once it works: **delete `install.php`** for security, and change the admin password from **Users**.

---

## First-run suggested walkthrough

1. Go to **Settings** — edit shop name, upload logo, set currency + default tax/discount.
2. **Products → Add Product** — add a few products (image, barcode optional, tax rate optional).
3. **Sales → New Sale** — scan/type a barcode or SKU in the top search box to add items to the cart, set discount % and tax %, pick a customer, record paid amount, Save. You'll see a printable receipt with your shop logo and invoice barcode.
4. **Purchases → New Purchase** — restock from a supplier; cost price on products auto-updates.
5. **Stock Adjustments** — record damage / loss.
6. **Returns** — pick a sale → select items to return → stock auto-restored.
7. **Expenses** — log rent, utilities, etc. with a category.
8. **Reports → Profit & Loss** — shows Revenue − COGS − Expenses for a date range.
9. **Reports → Customer / Supplier Ledger** — view dues and record partial payments.
10. **Barcodes** — generate a printable label sheet for selected products.
11. **Activity Log** — audit who did what and when.

---

## Folder structure

```
store-management-system/
├── install.php                       # ← run once to set up the DB
├── config/db.php                     # MySQL connection
├── includes/                         # auth, functions, header, footer
├── assets/css/, assets/js/
├── uploads/                          # product images & shop logo
├── pages/
│   ├── products/  categories/  brands/
│   ├── customers/ suppliers/  users/
│   ├── sales/     sale_returns/
│   ├── purchases/ purchase_returns/
│   ├── stock_adjustments/
│   ├── expenses/  barcodes/
│   ├── reports/   (sales, low_stock, profit_loss, customer_ledger, supplier_ledger)
│   ├── settings.php
│   └── activity_log.php
├── index.php / login.php / logout.php / dashboard.php
└── README.md
```

---

## Prerequisites

| Tool           | Version                        | Notes                                |
|----------------|--------------------------------|--------------------------------------|
| PHP            | **8.1+**                       | Needs `pdo_mysql` + `gd` (for images)|
| MySQL/MariaDB  | **5.7+** / **10.4+**           | Ships with XAMPP                     |
| Web server     | Apache (XAMPP) or PHP built-in |                                      |
| Browser        | Chrome / Edge / Firefox        |                                      |

No Composer, no Node, no build step.

---

## Troubleshooting

### "Access denied for user 'root'@'localhost'"
MySQL has a password. Enter it in the installer form or edit `config/db.php` → `DB_PASS`.

### "Table doesn't exist" / Fatal error on any page
Run the installer: `http://localhost/store-management-system/install.php`.

### "Tablespace for table 'xxx' exists. Please DISCARD..."
Leftover InnoDB files on Windows. Fix:
1. Stop MySQL in XAMPP.
2. Delete `C:\xampp\mysql\data\store_db\` (and any older `store_management\` folder).
3. Start MySQL and re-run `install.php`.

### Nested folder problem
If you unzipped and ended up with `store-management-system\store-management-system\`, just move the inner folder up one level, or use the longer URL with both names.

### Images don't appear after upload
Make sure `uploads/` is writable by the web server (`chmod 755 uploads` on Linux; usually not needed on XAMPP Windows).

### Want a fresh database?
Just re-run `install.php` — it safely drops and recreates all tables.

---

## Default credentials

```
Username: admin
Password: admin123
```
Change these from **Users → Edit** immediately after first login.
"# store-management-system-" 
