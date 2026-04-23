<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\ActivityLog;
use App\Models\User;

final class UserController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('admin');
        $page = max(1, (int)$this->input('page', 1));
        $q    = trim((string)$this->input('q', ''));
        $this->view('users.index', [
            'title' => 'Users',
            'data'  => User::paginate($page, 15, $q),
            'q'     => $q,
        ]);
    }

    public function createForm(): void
    {
        Auth::requireRole('admin');
        $this->view('users.form', ['title' => 'New User', 'row' => null]);
    }

    public function store(): void
    {
        Auth::requireRole('admin');
        $this->requireCsrf();
        $d = $this->collect();
        $err = $this->validate($d, true);
        if ($err) { Flash::error($err); $this->redirect(url('users/new')); }
        try {
            $id = User::create($d);
            ActivityLog::log('create', 'user', $id, "Created user '{$d['email']}'");
            Flash::success('User created.');
        } catch (\Throwable $e) {
            Flash::error('Failed: ' . $e->getMessage());
        }
        $this->redirect(url('users'));
    }

    public function editForm(string $id): void
    {
        Auth::requireRole('admin');
        $row = User::find((int)$id);
        if (!$row) { Flash::error('Not found.'); $this->redirect(url('users')); }
        $this->view('users.form', ['title' => 'Edit User', 'row' => $row]);
    }

    public function update(string $id): void
    {
        Auth::requireRole('admin');
        $this->requireCsrf();
        $d = $this->collect();
        $err = $this->validate($d, false);
        if ($err) { Flash::error($err); $this->redirect(url('users/' . $id . '/edit')); }
        try {
            User::update((int)$id, $d);
            ActivityLog::log('update', 'user', $id, "Updated user '{$d['email']}'");
            Flash::success('User updated.');
        } catch (\Throwable $e) {
            Flash::error('Failed: ' . $e->getMessage());
        }
        $this->redirect(url('users'));
    }

    public function destroy(string $id): void
    {
        Auth::requireRole('admin');
        $this->requireCsrf();
        if ((int)$id === Auth::id()) {
            Flash::error('You cannot delete your own account.');
            $this->redirect(url('users'));
        }
        try {
            User::delete((int)$id);
            ActivityLog::log('delete', 'user', $id);
            Flash::success('User deleted.');
        } catch (\Throwable $e) {
            Flash::error('Cannot delete (user may have associated sales).');
        }
        $this->redirect(url('users'));
    }

    private function collect(): array
    {
        return [
            'name'      => trim((string)$this->input('name', '')),
            'email'     => trim((string)$this->input('email', '')),
            'password'  => (string)$this->input('password', ''),
            'role'      => (string)$this->input('role', 'cashier'),
            'is_active' => (int)$this->input('is_active', 1) ? 1 : 0,
        ];
    }

    private function validate(array $d, bool $isCreate): ?string
    {
        if ($d['name']  === '') return 'Name is required.';
        if ($d['email'] === '' || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Valid email is required.';
        }
        if (!in_array($d['role'], ['admin', 'manager', 'cashier'], true)) {
            return 'Invalid role.';
        }
        if ($isCreate && strlen($d['password']) < 6) {
            return 'Password must be at least 6 characters.';
        }
        if (!$isCreate && $d['password'] !== '' && strlen($d['password']) < 6) {
            return 'Password must be at least 6 characters.';
        }
        return null;
    }
}
