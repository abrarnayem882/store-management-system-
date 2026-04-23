<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\ActivityLog;
use App\Models\Customer;

final class CustomerController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $this->view('customers.index', [
            'title' => 'Customers',
            'rows'  => Customer::all('name ASC'),
        ]);
    }

    public function createForm(): void
    {
        Auth::requireLogin();
        $this->view('customers.form', ['title' => 'New Customer', 'row' => null]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        $this->requireCsrf();
        $d = $this->collect();
        if ($d['name'] === '') { Flash::error('Name is required.'); $this->redirect(url('customers/new')); }
        try {
            $id = Customer::create($d);
            ActivityLog::log('create', 'customer', $id, "Created customer '{$d['name']}'");
            Flash::success('Customer created.');
        } catch (\Throwable $e) {
            Flash::error('Failed: ' . $e->getMessage());
        }
        $this->redirect(url('customers'));
    }

    public function editForm(string $id): void
    {
        Auth::requireLogin();
        $row = Customer::find((int)$id);
        if (!$row) { Flash::error('Not found.'); $this->redirect(url('customers')); }
        $this->view('customers.form', ['title' => 'Edit Customer', 'row' => $row]);
    }

    public function update(string $id): void
    {
        Auth::requireLogin();
        $this->requireCsrf();
        $d = $this->collect();
        if ($d['name'] === '') { Flash::error('Name is required.'); $this->redirect(url('customers/' . $id . '/edit')); }
        try {
            Customer::update((int)$id, $d);
            ActivityLog::log('update', 'customer', $id, "Updated customer '{$d['name']}'");
            Flash::success('Customer updated.');
        } catch (\Throwable $e) {
            Flash::error('Failed: ' . $e->getMessage());
        }
        $this->redirect(url('customers'));
    }

    public function destroy(string $id): void
    {
        Auth::requireRole('admin', 'manager');
        $this->requireCsrf();
        try {
            Customer::delete((int)$id);
            ActivityLog::log('delete', 'customer', $id);
            Flash::success('Customer deleted.');
        } catch (\Throwable $e) {
            Flash::error('Cannot delete: ' . $e->getMessage());
        }
        $this->redirect(url('customers'));
    }

    private function collect(): array
    {
        return [
            'name'    => trim((string)$this->input('name', '')),
            'phone'   => trim((string)$this->input('phone', '')),
            'email'   => trim((string)$this->input('email', '')),
            'address' => trim((string)$this->input('address', '')),
        ];
    }
}
