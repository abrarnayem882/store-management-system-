<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    /** @var array<string,mixed>|null */
    private static ?array $data = null;

    public static function load(string $path): void
    {
        self::$data = require $path;
    }

    /** Dot-notation getter, e.g. Config::get('db.host'). */
    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$data === null) {
            return $default;
        }

        $segments = explode('.', $key);
        $value    = self::$data;
        foreach ($segments as $seg) {
            if (!is_array($value) || !array_key_exists($seg, $value)) {
                return $default;
            }
            $value = $value[$seg];
        }
        return $value;
    }
}
