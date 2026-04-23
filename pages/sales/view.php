<?php
require_once __DIR__ . '/../../includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { redirect(base_url('pages/sales/index.php')); }

$pdo = db();
$s = $pdo->prepare('SELECT s.*, c.name AS customer_name, c.phone AS customer_phone, u.name AS user_name
                    FROM sales s
                    LEFT JOIN customers c ON c.id=s.customer_id
                    LEFT JOIN users u     ON u.id=s.user_id
                    WHERE s.id=:id');
$s->execute([':id'=>$id]);
$sale = $s->fetch();
if (!$sale) { flash('danger','Sale not found.'); redirect(base_url('pages/sales/index.php')); }

$items = $pdo->prepare('SELECT si.*, p.sku, p.name, p.unit FROM sale_items si JOIN products p ON p.id=si.product_id WHERE si.sale_id=:id');
$items->execute([':id'=>$id]);
$items = $items->fetchAll();

$shopName    = setting('shop_name', APP_NAME) ?: APP_NAME;
$shopPhone   = setting('shop_phone', '');
$shopAddr    = setting('shop_address', '');
$shopEmail   = setting('shop_email', '');
$shopLogo    = setting('shop_logo', '');
$footer      = setting('receipt_footer', 'Thank you for your purchase!');

$pageTitle = 'Sale ' . $sale['invoice_no'];
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between mb-3 no-print">
    <a href="<?= e(base_url('pages/sales/index.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    <div>
        <a href="<?= e(base_url('pages/sale_returns/new.php?sale_id=' . (int)$sale['id'])) ?>" class="btn btn-warning"><i class="bi bi-arrow-return-left"></i> Process Return</a>
        <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print Receipt</button>
        <a href="<?= e(base_url('pages/sales/new.php')) ?>" class="btn btn-success"><i class="bi bi-plus-lg"></i> New Sale</a>
    </div>
</div>

<div class="card p-4 mx-auto receipt" style="max-width:720px">
    <div class="text-center mb-3">
        <?php if ($shopLogo): ?><img src="<?= e(uploads_url($shopLogo)) ?>" alt="logo" style="max-height:60px" class="mb-2"><br><?php endif; ?>
        <h4 class="mb-0"><?= e($shopName) ?></h4>
        <?php if ($shopAddr): ?><div class="small text-muted"><?= e($shopAddr) ?></div><?php endif; ?>
        <?php if ($shopPhone || $shopEmail): ?><div class="small text-muted">
            <?= e($shopPhone) ?><?php if ($shopPhone && $shopEmail) echo ' · '; ?><?= e($shopEmail) ?>
        </div><?php endif; ?>
        <div class="fw-bold mt-1">Sales Receipt</div>
    </div>
    <div class="row mb-3">
        <div class="col-6"><strong>Invoice:</strong> <?= e($sale['invoice_no']) ?><br>
            <strong>Date:</strong> <?= e(date('Y-m-d H:i', strtotime($sale['created_at']))) ?></div>
        <div class="col-6 text-end">
            <strong>Customer:</strong> <?= e($sale['customer_name'] ?? 'Walk-in') ?><br>
            <strong>Cashier:</strong> <?= e($sale['user_name']) ?>
        </div>
    </div>

    <table class="table">
        <thead><tr><th>#</th><th>SKU</th><th>Item</th><th class="text-end">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr></thead>
        <tbody>
        <?php $i=1; foreach ($items as $it): ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><?= e($it['sku']) ?></td>
                <td><?= e($it['name']) ?></td>
                <td class="text-end"><?= (int)$it['quantity'] ?> <small class="text-muted"><?= e($it['unit']) ?></small></td>
                <td class="text-end"><?= money($it['unit_price']) ?></td>
                <td class="text-end"><?= money($it['line_total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="row">
        <div class="col-6 text-muted small">
            <?php if ($sale['note']): ?><strong>Note:</strong> <?= e($sale['note']) ?><br><?php endif; ?>
            <strong>Payment:</strong> <?= e(ucfirst($sale['payment_method'])) ?><br>
            <strong>Status:</strong> <?= e(ucfirst($sale['status'])) ?>
        </div>
        <div class="col-6">
            <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= money($sale['subtotal']) ?></span></div>
            <div class="d-flex justify-content-between"><span>Discount</span><span><?= money($sale['discount']) ?></span></div>
            <div class="d-flex justify-content-between"><span>Tax</span><span><?= money($sale['tax']) ?></span></div>
            <hr class="my-1">
            <div class="d-flex justify-content-between fw-bold fs-5"><span>Total</span><span><?= money($sale['total']) ?></span></div>
            <div class="d-flex justify-content-between"><span>Paid</span><span><?= money($sale['paid']) ?></span></div>
            <div class="d-flex justify-content-between"><span>Due</span><span><?= money(max(0, $sale['total'] - $sale['paid'])) ?></span></div>
        </div>
    </div>

    <div class="text-center mt-4">
        <svg id="invBarcode"></svg>
        <p class="text-muted small mt-2 mb-0"><?= e($footer) ?></p>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
try { JsBarcode("#invBarcode", <?= json_encode($sale['invoice_no']) ?>, {format:'CODE128',height:40,fontSize:12,margin:0}); } catch(e) {}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
