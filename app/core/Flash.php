<?php
declare(strict_types=1);

namespace App\Core;

/**
 * One-shot session messages (success / error / info / warning).
 */
final class Flash
{
    private const KEY = '_flash';

    public static function set(string $type, string $message): void
    {
        $bag = Session::get(self::KEY, []);
        $bag[] = ['type' => $type, 'message' => $message];
        Session::put(self::KEY, $bag);
    }

    public static function success(string $m): void { self::set('success', $m); }
    public static function error(string $m): void   { self::set('error',   $m); }
    public static function info(string $m): void    { self::set('info',    $m); }
    public static function warning(string $m): void { self::set('warning', $m); }

    /** Returns all messages and clears them. */
    public static function pull(): array
    {
        $bag = Session::get(self::KEY, []);
        Session::forget(self::KEY);
        return $bag;
    }
}
