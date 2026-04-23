<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;

final class ProductController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $page     = max(1, (int)$this->input('page', 1));
        $q        = trim((string)$this->input('q', ''));
        $category = (int)$this->input('category_id', 0) ?: null;

        $data = Product::paginate($page, 15, $q, $category);
        $this->view('products.index', [
            'title'      => 'Products',
            'data'       => $data,
            'q'          => $q,
            'category_id'=> $category,
            'categories' => Category::options(),
        ]);
    }

    public function createForm(): void
    {
        Auth::requireRole('admin', 'manager');
        $this->view('products.form', [
            'title'      => 'New Product',
            'row'        => null,
            'categories' => Category::options(),
            'suppliers'  => Supplier::options(),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole('admin', 'manager');
        $this->requireCsrf();
        $d = $this->collect();
        $err = $this->validate($d);
        if ($err) { Flash::error($err); $this->redirect(url('products/new')); }
        try {
            $id = Product::create($d);
            ActivityLog::log('create', 'product', $id, "Created product '{$d['name']}'");
            Flash::success('Product created.');
            $this->redirect(url('products'));
        } catch (\Throwable $e) {
            Flash::error('Failed: ' . $e->getMessage());
            $this->redirect(url('products/new'));
        }
    }

    public function editForm(string $id): void
    {
        Auth::requireRole('admin', 'manager');
        $row = Product::find((int)$id);
        if (!$row) { Flash::error('Not found.'); $this->redirect(url('products')); }
        $this->view('products.form', [
            'title'      => 'Edit Product',
            'row'        => $row,
            'categories' => Category::options(),
            'suppliers'  => Supplier::options(),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole('admin', 'manager');
        $this->requireCsrf();
        $d = $this->collect();
        $err = $this->validate($d);
        if ($err) { Flash::error($err); $this->redirect(url('products/' . $id . '/edit')); }
        try {
            Product::update((int)$id, $d);
            ActivityLog::log('update', 'product', $id, "Updated product '{$d['name']}'");
            Flash::success('Product updated.');
        } catch (\Throwable $e) {
            Flash::error('Failed: ' . $e->getMessage());
        }
        $this->redirect(url('products'));
    }

    public function destroy(string $id): void
    {
        Auth::requireRole('admin', 'manager');
        $this->requireCsrf();
        try {
            Product::delete((int)$id);
            ActivityLog::log('delete', 'product', $id);
            Flash::success('Product deleted.');
        } catch (\Throwable $e) {
            Flash::error('Cannot delete (product may be referenced by sales/purchases).');
        }
        $this->redirect(url('products'));
    }

    public function apiSearch(): void
    {
        Auth::requireLogin();
        $q = trim((string)$this->input('q', ''));
        $this->json(['items' => Product::search($q, 20)]);
    }

    private function collect(): array
    {
        return [
            'sku'           => strtoupper(trim((string)$this->input('sku', ''))),
            'name'          => trim((string)$this->input('name', '')),
            'description'   => trim((string)$this->input('description', '')),
            'category_id'   => $this->input('category_id', null),
            'supplier_id'   => $this->input('supplier_id', null),
            'cost_price'    => (float)$this->input('cost_price', 0),
            'sale_price'    => (float)$this->input('sale_price', 0),
            'stock_qty'     => (int)$this->input('stock_qty', 0),
            'reorder_level' => (int)$this->input('reorder_level', 5),
            'unit'          => trim((string)$this->input('unit', 'pcs')),
            'is_active'     => (int)$this->input('is_active', 1) ? 1 : 0,
        ];
    }

    private function validate(array $d): ?string
    {
        if ($d['sku']  === '') return 'SKU is required.';
        if ($d['name'] === '') return 'Name is required.';
        if ($d['sale_price'] < 0 || $d['cost_price'] < 0) return 'Prices cannot be negative.';
        return null;
    }
}
