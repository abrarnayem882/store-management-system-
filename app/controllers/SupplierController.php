<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\ActivityLog;
use App\Models\Supplier;

final class SupplierController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('admin', 'manager');
        $this->view('suppliers.index', [
            'title' => 'Suppliers',
            'rows'  => Supplier::all('name ASC'),
        ]);
    }

    public function createForm(): void
    {
        Auth::requireRole('admin', 'manager');
        $this->view('suppliers.form', ['title' => 'New Supplier', 'row' => null]);
    }

    public function store(): void
    {
        Auth::requireRole('admin', 'manager');
        $this->requireCsrf();
        $d = $this->collect();
        if ($d['name'] === '') { Flash::error('Name is required.'); $this->redirect(url('suppliers/new')); }
        try {
            $id = Supplier::create($d);
            ActivityLog::log('create', 'supplier', $id, "Created supplier '{$d['name']}'");
            Flash::success('Supplier created.');
        } catch (\Throwable $e) {
            Flash::error('Failed: ' . $e->getMessage());
        }
        $this->redirect(url('suppliers'));
    }

    public function editForm(string $id): void
    {
        Auth::requireRole('admin', 'manager');
        $row = Supplier::find((int)$id);
        if (!$row) { Flash::error('Not found.'); $this->redirect(url('suppliers')); }
        $this->view('suppliers.form', ['title' => 'Edit Supplier', 'row' => $row]);
    }

    public function update(string $id): void
    {
        Auth::requireRole('admin', 'manager');
        $this->requireCsrf();
        $d = $this->collect();
        if ($d['name'] === '') { Flash::error('Name is required.'); $this->redirect(url('suppliers/' . $id . '/edit')); }
        try {
            Supplier::update((int)$id, $d);
            ActivityLog::log('update', 'supplier', $id, "Updated supplier '{$d['name']}'");
            Flash::success('Supplier updated.');
        } catch (\Throwable $e) {
            Flash::error('Failed: ' . $e->getMessage());
        }
        $this->redirect(url('suppliers'));
    }

    public function destroy(string $id): void
    {
        Auth::requireRole('admin', 'manager');
        $this->requireCsrf();
        try {
            Supplier::delete((int)$id);
            ActivityLog::log('delete', 'supplier', $id);
            Flash::success('Supplier deleted.');
        } catch (\Throwable $e) {
            Flash::error('Cannot delete: ' . $e->getMessage());
        }
        $this->redirect(url('suppliers'));
    }

    private function collect(): array
    {
        return [
            'name'           => trim((string)$this->input('name', '')),
            'contact_person' => trim((string)$this->input('contact_person', '')),
            'phone'          => trim((string)$this->input('phone', '')),
            'email'          => trim((string)$this->input('email', '')),
            'address'        => trim((string)$this->input('address', '')),
        ];
    }
}
