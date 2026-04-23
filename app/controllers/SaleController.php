<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Sale;

final class SaleController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $page = max(1, (int)$this->input('page', 1));
        $from = trim((string)$this->input('from', '')) ?: null;
        $to   = trim((string)$this->input('to',   '')) ?: null;
        $this->view('sales.index', [
            'title' => 'Sales',
            'data'  => Sale::paginate($page, 15, $from, $to),
            'from'  => $from,
            'to'    => $to,
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireLogin();
        $sale = Sale::findWithItems((int)$id);
        if (!$sale) { Flash::error('Sale not found.'); $this->redirect(url('sales')); }
        $this->view('sales.show', [
            'title' => 'Invoice ' . $sale['invoice_no'],
            'sale'  => $sale,
        ]);
    }

    public function pos(): void
    {
        Auth::requireLogin();
        $this->view('sales.pos', [
            'title'     => 'Point of Sale',
            'customers' => Customer::options(),
        ]);
    }

    public function storeApi(): void
    {
        Auth::requireLogin();

        $raw = file_get_contents('php://input') ?: '';
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $this->json(['ok' => false, 'error' => 'Invalid payload.'], 400);
        }

        if (!\App\Core\Csrf::check((string)($payload['_token'] ?? ''))) {
            $this->json(['ok' => false, 'error' => 'CSRF token mismatch.'], 419);
        }

        try {
            $id = Sale::createWithItems([
                'customer_id'    => $payload['customer_id'] ?? null,
                'user_id'        => Auth::id(),
                'discount'       => (float)($payload['discount'] ?? 0),
                'tax'            => (float)($payload['tax']      ?? 0),
                'paid'           => (float)($payload['paid']     ?? 0),
                'payment_method' => (string)($payload['payment_method'] ?? 'cash'),
                'notes'          => (string)($payload['notes']          ?? ''),
                'items'          => $payload['items'] ?? [],
            ]);
            ActivityLog::log('create', 'sale', $id, 'Created sale via POS.');
            $this->json(['ok' => true, 'id' => $id, 'redirect' => url('sales/' . $id)]);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }
}
