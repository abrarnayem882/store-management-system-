<?php


declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


function settings(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = [];
    try {
        $rows = db()->query('SELECT k, v FROM settings')->fetchAll();
        foreach ($rows as $r) { $cache[$r['k']] = $r['v']; }
    } catch (Throwable $e) {
        $cache = [];
    }
    return $cache;
}

function setting(string $k, ?string $default = null): ?string
{
    $s = settings();
    return $s[$k] ?? $default;
}

function save_setting(string $k, string $v): void
{
    $st = db()->prepare('INSERT INTO settings (k, v) VALUES (:k, :v) ON DUPLICATE KEY UPDATE v = VALUES(v)');
    $st->execute([':k' => $k, ':v' => $v]);
}


function currency(): string
{
    return setting('currency', APP_CURRENCY) ?: APP_CURRENCY;
}


function money($amount): string
{
    return currency() . number_format((float)$amount, 2);
}


function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
            http_response_code(419);
            die('Invalid CSRF token. Please reload the page and try again.');
        }
    }
}


function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_render(): string
{
    if (empty($_SESSION['flash'])) return '';
    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $type = in_array($f['type'], ['success','danger','warning','info'], true) ? $f['type'] : 'info';
        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
              . e($f['msg'])
              . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
              . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}


function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}


function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

        $appRootDisk = str_replace('\\', '/', dirname(__DIR__));
        $docRoot     = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/') : '';

        $urlPath = '';
        if ($docRoot !== '' && strpos($appRootDisk, $docRoot) === 0) {
            $urlPath = substr($appRootDisk, strlen($docRoot));
        }
        $urlPath = '/' . ltrim($urlPath, '/');
        if ($urlPath === '/') $urlPath = '';
        $base = $scheme . '://' . $host . $urlPath;
    }
    return $base . ($path !== '' ? '/' . ltrim($path, '/') : '');
}


function uploads_url(string $filename = ''): string
{
    return base_url('uploads/' . ltrim($filename, '/'));
}

function uploads_dir(): string
{
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    return $dir;
}


function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        redirect(base_url('login.php'));
    }
}

function require_role(string $role): void
{
    require_login();
    $u = current_user();
    if (!$u || $u['role'] !== $role) {
        http_response_code(403);
        die('403 Forbidden — admin access required.');
    }
}


function generate_reference(string $prefix): string
{
    return $prefix . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}


function log_activity(string $action, ?string $entity = null, ?int $entityId = null, ?string $description = null): void
{
    try {
        $u = current_user();
        $st = db()->prepare('INSERT INTO activity_log (user_id, action, entity, entity_id, description, ip) VALUES (:u,:a,:e,:eid,:d,:ip)');
        $st->execute([
            ':u'   => $u['id'] ?? null,
            ':a'   => $action,
            ':e'   => $entity,
            ':eid' => $entityId,
            ':d'   => $description,
            ':ip'  => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) { /* ignore */ }
}


function customer_due(int $customerId): float
{
    $st = db()->prepare(
        "SELECT COALESCE(SUM(total),0) - COALESCE(SUM(paid),0)
           - COALESCE((SELECT SUM(amount) FROM customer_payments WHERE customer_id=:c AND sale_id IS NULL),0)
         FROM sales WHERE customer_id=:c AND status='active'"
    );
    $st->execute([':c' => $customerId]);
    return (float)$st->fetchColumn();
}


function supplier_due(int $supplierId): float
{
    $st = db()->prepare(
        "SELECT COALESCE(SUM(total),0) - COALESCE(SUM(paid),0)
           - COALESCE((SELECT SUM(amount) FROM supplier_payments WHERE supplier_id=:s AND purchase_id IS NULL),0)
         FROM purchases WHERE supplier_id=:s AND status='active'"
    );
    $st->execute([':s' => $supplierId]);
    return (float)$st->fetchColumn();
}
