<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Flash;

/** Escape a value for HTML output. */
function e(mixed $value): string
{
    if ($value === null) return '';
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an absolute URL relative to the configured base path. */
function url(string $path = ''): string
{
    $base = rtrim((string)Config::get('app.base_path', ''), '/');
    $path = '/' . ltrim($path, '/');
    return $base . $path;
}

/** Asset URL helper. */
function asset(string $path): string
{
    $base = rtrim((string)Config::get('app.base_path', ''), '/');
    return $base . '/assets/' . ltrim($path, '/');
}

/** CSRF hidden input. */
function csrf_field(): string
{
    return Csrf::field();
}

function csrf_token(): string
{
    return Csrf::token();
}

/** Current authenticated user (array) or null. */
function current_user(): ?array
{
    return Auth::user();
}

/** Pull flash messages (and clear). */
function flash_messages(): array
{
    return Flash::pull();
}

function old(string $key, mixed $default = ''): mixed
{
    $bag = $_SESSION['_old'] ?? [];
    return $bag[$key] ?? $default;
}

function remember_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

/** Format money using configured currency symbol. */
function money(float|int|string|null $amount): string
{
    $symbol = $GLOBALS['APP_SETTINGS']['currency_symbol'] ?? '$';
    $amt    = (float)($amount ?? 0);
    return $symbol . number_format($amt, 2);
}

function format_date(string|int|null $value, string $fmt = 'Y-m-d H:i'): string
{
    if ($value === null || $value === '') return '';
    $ts = is_numeric($value) ? (int)$value : strtotime((string)$value);
    return $ts ? date($fmt, $ts) : '';
}

function active_if(bool $cond, string $class = 'active'): string
{
    return $cond ? $class : '';
}

function request_path(): string
{
    $uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
    $base = rtrim((string)Config::get('app.base_path', ''), '/');
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    return '/' . trim($uri, '/');
}
