<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal PSR-4 autoloader mapping the "App\" namespace to /app.
 */
final class Autoloader
{
    public static function register(string $appDir): void
    {
        spl_autoload_register(static function (string $class) use ($appDir): void {
            $prefix = 'App\\';
            if (!str_starts_with($class, $prefix)) {
                return;
            }
            $relative = substr($class, strlen($prefix));
            // Map sub-namespace to lowercased directory segments, except class name.
            $parts = explode('\\', $relative);
            $className = array_pop($parts);
            $dir = implode('/', array_map('strtolower', $parts));
            $path = rtrim($appDir, '/') . '/' . ($dir === '' ? '' : $dir . '/') . $className . '.php';
            if (is_file($path)) {
                require $path;
            }
        });
    }
}
