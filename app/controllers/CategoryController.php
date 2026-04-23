<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\ActivityLog;
use App\Models\Category;

final class CategoryController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('admin', 'manager');
        $this->view('categories.index', [
            'title' => 'Categories',
            'rows'  => Category::all('name ASC'),
        ]);
    }

    public function createForm(): void
    {
        Auth::requireRole('admin', 'manager');
        $this->view('categories.form', ['title' => 'New Category', 'row' => null]);
    }

    public function store(): void
    {
        Auth::requireRole('admin', 'manager');
        $this->requireCsrf();
        $name = trim((string)$this->input('name', ''));
        if ($name === '') {
            Flash::error('Name is required.');
            $this->redirect(url('categories/new'));
        }
        try {
            $id = Category::create([
                'name'        => $name,
                'description' => trim((string)$this->input('description', '')),
            ]);
            ActivityLog::log('create', 'category', $id, "Created category '{$name}'");
            Flash::success('Category created.');
        } catch (\Throwable $e) {
            Flash::error('Failed to create: ' . $e->getMessage());
        }
        $this->redirect(url('categories'));
    }

    public function editForm(string $id): void
    {
        Auth::requireRole('admin', 'manager');
        $row = Category::find((int)$id);
        if ($row === null) { Flash::error('Not found.'); $this->redirect(url('categories')); }
        $this->view('categories.form', ['title' => 'Edit Category', 'row' => $row]);
    }

    public function update(string $id): void
    {
        Auth::requireRole('admin', 'manager');
        $this->requireCsrf();
        $name = trim((string)$this->input('name', ''));
        if ($name === '') { Flash::error('Name is required.'); $this->redirect(url('categories/' . $id . '/edit')); }
        try {
            Category::update((int)$id, [
                'name'        => $name,
                'description' => trim((string)$this->input('description', '')),
            ]);
            ActivityLog::log('update', 'category', $id, "Updated category '{$name}'");
            Flash::success('Category updated.');
        } catch (\Throwable $e) {
            Flash::error('Failed to update: ' . $e->getMessage());
        }
        $this->redirect(url('categories'));
    }

    public function destroy(string $id): void
    {
        Auth::requireRole('admin', 'manager');
        $this->requireCsrf();
        try {
            Category::delete((int)$id);
            ActivityLog::log('delete', 'category', $id);
            Flash::success('Category deleted.');
        } catch (\Throwable $e) {
            Flash::error('Cannot delete: ' . $e->getMessage());
        }
        $this->redirect(url('categories'));
    }
}
