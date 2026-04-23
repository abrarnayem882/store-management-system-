<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;

final class PurchaseController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('admin', 'manager');
        $page = max(1, (int)$this->input('page', 1));
        $this->view('purchases.index', [
            'title' => 'Purchases',
            'data'  => Purchase::paginate($page, 15),
        ]);
    }

    public function createForm(): void
    {
        Auth::requireRole('admin', 'manager');
        $this->view('purchases.form', [
            'title'     => 'New Purchase',
            'suppliers' => Supplier::options(),
            'products'  => Product::search('', 500),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole('admin', 'manager');
        $this->requireCsrf();

        $productIds = $this->input('product_id', []);
        $qtys       = $this->input('quantity',   []);
        $costs      = $this->input('unit_cost',  []);
        if (!is_array($productIds)) $productIds = [];
        if (!is_array($qtys))       $qtys       = [];
        if (!is_array($costs))      $costs      = [];

        $items = [];
        foreach ($productIds as $i => $pid) {
            $q = (int)($qtys[$i]  ?? 0);
            $c = (float)($costs[$i] ?? 0);
            if ((int)$pid > 0 && $q > 0) {
                $items[] = ['product_id' => (int)$pid, 'quantity' => $q, 'unit_cost' => $c];
            }
        }

        if (count($items) === 0) {
            Flash::error('Add at least one line item.');
            $this->redirect(url('purchases/new'));
        }

        try {
            $id = Purchase::createWithItems([
                'supplier_id' => $this->input('supplier_id', null) ?: null,
                'user_id'     => Auth::id(),
                'discount'    => (float)$this->input('discount', 0),
                'tax'         => (float)$this->input('tax',      0),
                'notes'       => (string)$this->input('notes', ''),
                'items'       => $items,
            ]);
            ActivityLog::log('create', 'purchase', $id, 'Created purchase (stock-in).');
            Flash::success('Purchase recorded and stock updated.');
            $this->redirect(url('purchases/' . $id));
        } catch (\Throwable $e) {
            Flash::error('Failed: ' . $e->getMessage());
            $this->redirect(url('purchases/new'));
        }
    }

    public function show(string $id): void
    {
        Auth::requireRole('admin', 'manager');
        $p = Purchase::findWithItems((int)$id);
        if (!$p) { Flash::error('Purchase not found.'); $this->redirect(url('purchases')); }
        $this->view('purchases.show', [
            'title'    => 'Purchase ' . $p['reference_no'],
            'purchase' => $p,
        ]);
    }
}
