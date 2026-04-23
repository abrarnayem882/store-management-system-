<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    private const KEY = '_auth_user';

    public static function attempt(string $email, string $password): bool
    {
        $user = User::findByEmail($email);
        if ($user === null || (int)$user['is_active'] !== 1) {
            return false;
        }
        if (!password_verify($password, (string)$user['password_hash'])) {
            return false;
        }

        Session::regenerate();
        Session::put(self::KEY, [
            'id'    => (int)$user['id'],
            'name'  => (string)$user['name'],
            'email' => (string)$user['email'],
            'role'  => (string)$user['role'],
        ]);
        return true;
    }

    public static function logout(): void
    {
        Session::forget(self::KEY);
        Session::regenerate();
    }

    public static function check(): bool
    {
        return is_array(Session::get(self::KEY));
    }

    /** @return array{id:int,name:string,email:string,role:string}|null */
    public static function user(): ?array
    {
        $u = Session::get(self::KEY);
        return is_array($u) ? $u : null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function hasRole(string ...$roles): bool
    {
        $r = self::role();
        return $r !== null && in_array($r, $roles, true);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Flash::error('Please sign in to continue.');
            Response::redirect(url('login'));
        }
    }

    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        if (!self::hasRole(...$roles)) {
            http_response_code(403);
            echo '<h1>403 Forbidden</h1><p>You do not have permission to view this page.</p>';
            exit;
        }
    }
}
