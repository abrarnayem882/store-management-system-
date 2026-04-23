<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = db();
$errors = [];

$customerId = (int)($_GET['customer_id'] ?? $_POST['customer_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment'])) {
    csrf_check();
    $cid = (int)($_POST['customer_id'] ?? 0);
    $sid = (int)($_POST['sale_id'] ?? 0) ?: null;
    $amt = (float)($_POST['amount'] ?? 0);
    $met = in_array($_POST['method'] ?? 'cash', ['cash','card','mobile','other'], true) ? $_POST['method'] : 'cash';
    $nt  = trim((string)($_POST['note'] ?? ''));
    if ($cid <= 0) $errors[] = 'Customer required.';
    if ($amt <= 0) $errors[] = 'Amount must be positive.';
    if (!$errors) {
        $pdo->prepare('INSERT INTO customer_payments (customer_id,sale_id,user_id,amount,method,note) VALUES (:c,:s,:u,:a,:m,:n)')
            ->execute([':c'=>$cid, ':s'=>$sid, ':u'=>current_user()['id'], ':a'=>$amt, ':m'=>$met, ':n'=>$nt]);
        if ($sid) $pdo->prepare('UPDATE sales SET paid=paid+:a WHERE id=:id')->execute([':a'=>$amt, ':id'=>$sid]);
        log_activity('create','customer_payment',(int)$pdo->lastInsertId(),'Customer payment '.number_format($amt,2));
        flash('success','Payment recorded.');
        redirect(base_url('pages/reports/customer_ledger.php?customer_id=' . $cid));
    }
}

$customers = $pdo->query('SELECT id,name,phone FROM customers ORDER BY name')->fetchAll();
$customer = null; $sales = []; $payments = []; $summary = null;
if ($customerId > 0) {
    $c = $pdo->prepare('SELECT * FROM customers WHERE id=:id');
    $c->execute([':id'=>$customerId]);
    $customer = $c->fetch();
    if ($customer) {
        $s = $pdo->prepare("SELECT id,invoice_no,created_at,total,paid,status FROM sales WHERE customer_id=:c ORDER BY id DESC");
        $s->execute([':c'=>$customerId]);
        $sales = $s->fetchAll();
        $p = $pdo->prepare("SELECT cp.*, s.invoice_no FROM customer_payments cp LEFT JOIN sales s ON s.id=cp.sale_id WHERE cp.customer_id=:c ORDER BY cp.id DESC");
        $p->execute([':c'=>$customerId]);
        $payments = $p->fetchAll();

        $totalSales = array_sum(array_column($sales,'total'));
        $totalPaid  = array_sum(array_column($payments,'amount'));
        $summary = [
            'total_sales' => $totalSales,
            'total_paid'  => $totalPaid,
            'due'         => max(0, $totalSales - $totalPaid),
        ];
    }
}

$pageTitle = 'Customer Ledger';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-person-lines-fill"></i> Customer Ledger</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<form class="card p-3 mb-3" method="get">
    <label class="form-label">Select customer</label>
    <select name="customer_id" class="form-select" onchange="this.form.submit()">
        <option value="0">-- Choose --</option>
        <?php foreach ($customers as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $customerId===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?><?php if ($c['phone']): ?> (<?= e($c['phone']) ?>)<?php endif; ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($customer): ?>
    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Total Sales</div><div class="fw-bold fs-4"><?= money($summary['total_sales']) ?></div></div></div>
        <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Total Received</div><div class="fw-bold fs-4 text-success"><?= money($summary['total_paid']) ?></div></div></div>
        <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Outstanding Due</div><div class="fw-bold fs-4 text-danger"><?= money($summary['due']) ?></div></div></div>
        <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Customer</div><div class="fw-bold"><?= e($customer['name']) ?></div><div class="text-muted small"><?= e($customer['phone']) ?></div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header">Sales</div>
                <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>Invoice</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Due</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (!$sales): ?><tr><td colspan="6" class="text-center text-muted py-4">No sales for this customer.</td></tr>
                    <?php else: foreach ($sales as $s): $due = max(0, (float)$s['total'] - (float)$s['paid']); ?>
                        <tr>
                            <td><a href="<?= e(base_url('pages/sales/view.php?id=' . (int)$s['id'])) ?>"><?= e($s['invoice_no']) ?></a></td>
                            <td><?= e(date('Y-m-d', strtotime($s['created_at']))) ?></td>
                            <td class="text-end"><?= money($s['total']) ?></td>
                            <td class="text-end"><?= money($s['paid']) ?></td>
                            <td class="text-end <?= $due>0?'text-danger':'' ?>"><?= money($due) ?></td>
                            <td><span class="badge bg-<?= $s['status']==='active'?'primary':($s['status']==='returned'?'warning':'secondary') ?>"><?= e($s['status']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="card p-3 mb-3">
                <h6>Record Payment</h6>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="add_payment" value="1">
                    <input type="hidden" name="customer_id" value="<?= (int)$customerId ?>">
                    <div class="mb-2"><label class="form-label">Against Sale (optional)</label>
                        <select name="sale_id" class="form-select">
                            <option value="0">-- General payment --</option>
                            <?php foreach ($sales as $s): $due = max(0, (float)$s['total'] - (float)$s['paid']); if ($due<=0) continue; ?>
                                <option value="<?= (int)$s['id'] ?>"><?= e($s['invoice_no']) ?> — due <?= money($due) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label">Amount</label><input type="number" step="0.01" name="amount" class="form-control" required></div>
                        <div class="col-6"><label class="form-label">Method</label>
                            <select name="method" class="form-select">
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="mobile">Mobile</option>
                                <option value="other">Other</option>
                            </select></div>
                        <div class="col-12"><label class="form-label">Note</label><input type="text" name="note" class="form-control"></div>
                        <div class="col-12"><button class="btn btn-primary w-100"><i class="bi bi-save"></i> Record Payment</button></div>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-header">Payment History</div>
                <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Date</th><th>Against</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    <?php if (!$payments): ?><tr><td colspan="4" class="text-center text-muted py-3">No payments yet.</td></tr>
                    <?php else: foreach ($payments as $p): ?>
                        <tr>
                            <td class="small"><?= e(date('Y-m-d', strtotime($p['created_at']))) ?></td>
                            <td><?= e($p['invoice_no'] ?? 'General') ?></td>
                            <td class="small"><?= e(ucfirst($p['method'])) ?></td>
                            <td class="text-end text-success"><?= money($p['amount']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
