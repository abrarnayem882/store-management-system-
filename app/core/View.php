<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    private static string $layout = 'app';
    private static array  $sections = [];
    private static ?string $currentSection = null;

    public static function setLayout(string $layout): void
    {
        self::$layout = $layout;
    }

    /** Render a view file inside a layout. */
    public static function render(string $__view, array $__data = []): void
    {
        extract($__data, EXTR_SKIP);
        $__viewFile = self::resolve($__view);

        // Capture the view output as the "content" section.
        ob_start();
        require $__viewFile;
        $__content = ob_get_clean();
        self::$sections['content'] = $__content;

        $layoutFile = self::resolveLayout(self::$layout);
        require $layoutFile;
    }

    /** Render a partial (no layout). */
    public static function partial(string $__view, array $__data = []): void
    {
        extract($__data, EXTR_SKIP);
        require self::resolve($__view);
    }

    public static function startSection(string $name): void
    {
        self::$currentSection = $name;
        ob_start();
    }

    public static function endSection(): void
    {
        if (self::$currentSection === null) {
            return;
        }
        self::$sections[self::$currentSection] = ob_get_clean();
        self::$currentSection = null;
    }

    public static function yieldSection(string $name, string $default = ''): void
    {
        echo self::$sections[$name] ?? $default;
    }

    private static function resolve(string $view): string
    {
        $base = dirname(__DIR__) . '/views/';
        $file = $base . str_replace('.', '/', $view) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$view}");
        }
        return $file;
    }

    private static function resolveLayout(string $layout): string
    {
        $base = dirname(__DIR__) . '/views/layouts/';
        $file = $base . $layout . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Layout not found: {$layout}");
        }
        return $file;
    }
}
