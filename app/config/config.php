<?php
/**
 * Application configuration.
 *
 * Copy/override any of these values via environment variables if you
 * prefer not to edit this file directly.
 */

declare(strict_types=1);

return [
    // ------------------------------------------------------------------
    // App
    // ------------------------------------------------------------------
    'app' => [
        'name'      => getenv('APP_NAME')     ?: 'Store Management System',
        'env'       => getenv('APP_ENV')      ?: 'local',
        'debug'     => filter_var(getenv('APP_DEBUG') ?: 'true', FILTER_VALIDATE_BOOL),
        'timezone'  => getenv('APP_TIMEZONE') ?: 'UTC',

        // Public base URL path where the app is served.
        // For XAMPP default install under htdocs/store-management-system
        // this should be '/store-management-system/public'. Leave as ''
        // if you point a virtual host directly at /public.
        'base_path' => getenv('APP_BASE_PATH') !== false
            ? getenv('APP_BASE_PATH')
            : '/store-management-system/public',
    ],

    // ------------------------------------------------------------------
    // Database (MySQL / MariaDB via PDO)
    // ------------------------------------------------------------------
    'db' => [
        'host'     => getenv('DB_HOST')     ?: '127.0.0.1',
        'port'     => (int)(getenv('DB_PORT') ?: 3306),
        'name'     => getenv('DB_NAME')     ?: 'store_management',
        'user'     => getenv('DB_USER')     ?: 'root',
        'password' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '',
        'charset'  => 'utf8mb4',
    ],

    // ------------------------------------------------------------------
    // Session
    // ------------------------------------------------------------------
    'session' => [
        'name'     => 'SMS_SESSION',
        'lifetime' => 60 * 60 * 8, // 8 hours
    ],
];
