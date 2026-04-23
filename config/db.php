<?php
/**
 * Database connection (PDO)
 * -------------------------------------------------------------
 * Edit these values to match your local MySQL/MariaDB server.
 * Default values match a fresh XAMPP / WAMP / MAMP install.
 */

declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'store_db';
const DB_USER = 'root';
const DB_PASS = '';          // XAMPP default is empty. Change if needed.

const APP_NAME     = 'Store Management System';
const APP_CURRENCY = '৳';    // Change to $, €, etc. as needed.
const APP_TIMEZONE = 'Asia/Dhaka';

date_default_timezone_set(APP_TIMEZONE);

/**
 * Returns a shared PDO connection.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST
         . ';port='     . DB_PORT
         . ';dbname='   . DB_NAME
         . ';charset=utf8mb4';

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        die(
            '<h2>Database connection failed</h2>'
            . '<p>' . htmlspecialchars($e->getMessage()) . '</p>'
            . '<p>Check your settings in <code>config/db.php</code> and make sure '
            . 'you imported <code>sql/database.sql</code>.</p>'
        );
    }

    return $pdo;
}
