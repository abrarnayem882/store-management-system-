<?php
require_once __DIR__ . '/../../includes/auth.php';
$pdo = db();
$errors = [];

$supplierId = (int)($_GET['supplier_id'] ?? $_POST['supplier_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment'])) {
    csrf_check();
    $sid = (int)($_POST['supplier_id'] ?? 0);
    $pid = (int)($_POST['purchase_id'] ?? 0) ?: null;
    $amt = (float)($_POST['amount'] ?? 0);
    $met = in_array($_POST['method'] ?? 'cash', ['cash','card','mobile','other'], true) ? $_POST['method'] : 'cash';
    $nt  = trim((string)($_POST['note'] ?? ''));
    if ($sid <= 0) $errors[] = 'Supplier required.';
    if ($amt <= 0) $errors[] = 'Amount must be positive.';
    if (!$errors) {
        $pdo->prepare('INSERT INTO supplier_payments (supplier_id,purchase_id,user_id,amount,method,note) VALUES (:s,:p,:u,:a,:m,:n)')
            ->execute([':s'=>$sid,':p'=>$pid,':u'=>current_user()['id'],':a'=>$amt,':m'=>$met,':n'=>$nt]);
        if ($pid) $pdo->prepare('UPDATE purchases SET paid=paid+:a WHERE id=:id')->execute([':a'=>$amt,':id'=>$pid]);
        log_activity('create','supplier_payment',(int)$pdo->lastInsertId(),'Supplier payment '.number_format($amt,2));
        flash('success','Payment recorded.');
        redirect(base_url('pages/reports/supplier_ledger.php?supplier_id=' . $sid));
    }
}

$suppliers = $pdo->query('SELECT id,name,phone FROM suppliers ORDER BY name')->fetchAll();
$supplier = null; $purchases = []; $payments = []; $summary = null;
if ($supplierId > 0) {
    $c = $pdo->prepare('SELECT * FROM suppliers WHERE id=:id');
    $c->execute([':id'=>$supplierId]);
    $supplier = $c->fetch();
    if ($supplier) {
        $s = $pdo->prepare("SELECT id,reference_no,created_at,total,paid,status FROM purchases WHERE supplier_id=:s ORDER BY id DESC");
        $s->execute([':s'=>$supplierId]);
        $purchases = $s->fetchAll();
        $p = $pdo->prepare("SELECT sp.*, pu.reference_no FROM supplier_payments sp LEFT JOIN purchases pu ON pu.id=sp.purchase_id WHERE sp.supplier_id=:s ORDER BY sp.id DESC");
        $p->execute([':s'=>$supplierId]);
        $payments = $p->fetchAll();

        $totalPurchases = array_sum(array_column($purchases,'total'));
        $totalPaid      = array_sum(array_column($payments,'amount'));
        $summary = [
            'total_purchases' => $totalPurchases,
            'total_paid'      => $totalPaid,
            'due'             => max(0, $totalPurchases - $totalPaid),
        ];
    }
}

$pageTitle = 'Supplier Ledger';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-truck"></i> Supplier Ledger</h3>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er) echo '<div>'.e($er).'</div>'; ?></div><?php endif; ?>

<form class="card p-3 mb-3" method="get">
    <label class="form-label">Select supplier</label>
    <select name="supplier_id" class="form-select" onchange="this.form.submit()">
        <option value="0">-- Choose --</option>
        <?php foreach ($suppliers as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $supplierId===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?><?php if ($c['phone']): ?> (<?= e($c['phone']) ?>)<?php endif; ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($supplier): ?>
    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Total Purchases</div><div class="fw-bold fs-4"><?= money($summary['total_purchases']) ?></div></div></div>
        <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Total Paid</div><div class="fw-bold fs-4 text-success"><?= money($summary['total_paid']) ?></div></div></div>
        <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Payable</div><div class="fw-bold fs-4 text-danger"><?= money($summary['due']) ?></div></div></div>
        <div class="col-md-3"><div class="card p-3"><div class="text-muted small">Supplier</div><div class="fw-bold"><?= e($supplier['name']) ?></div><div class="text-muted small"><?= e($supplier['phone']) ?></div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header">Purchases</div>
                <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>Reference</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Due</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (!$purchases): ?><tr><td colspan="6" class="text-center text-muted py-4">No purchases from this supplier.</td></tr>
                    <?php else: foreach ($purchases as $s): $due = max(0, (float)$s['total'] - (float)$s['paid']); ?>
                        <tr>
                            <td><?= e($s['reference_no']) ?></td>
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
                    <input type="hidden" name="supplier_id" value="<?= (int)$supplierId ?>">
                    <div class="mb-2"><label class="form-label">Against Purchase (optional)</label>
                        <select name="purchase_id" class="form-select">
                            <option value="0">-- General payment --</option>
                            <?php foreach ($purchases as $s): $due = max(0, (float)$s['total'] - (float)$s['paid']); if ($due<=0) continue; ?>
                                <option value="<?= (int)$s['id'] ?>"><?= e($s['reference_no']) ?> — due <?= money($due) ?></option>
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
                            <td><?= e($p['reference_no'] ?? 'General') ?></td>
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
