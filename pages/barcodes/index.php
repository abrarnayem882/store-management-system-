<?php
require_once __DIR__ . '/../../includes/auth.php';

$products = db()->query('SELECT id,sku,name,barcode,sell_price FROM products WHERE barcode IS NOT NULL AND barcode<>"" ORDER BY name')->fetchAll();

// Handle print view
$ids  = $_GET['ids'] ?? null;
$qty  = max(1, min(20, (int)($_GET['qty'] ?? 1)));

if ($ids && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $ids = array_map('intval', (array)$ids);
    if ($ids) {
        $shopName = setting('shop_name', APP_NAME) ?: APP_NAME;
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare("SELECT id,sku,name,barcode,sell_price FROM products WHERE id IN ($in)");
        $st->execute($ids);
        $selected = $st->fetchAll();
        ?>
        <!doctype html><html><head><meta charset="utf-8"><title>Barcodes</title>
        <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
        <style>
        body{font-family:sans-serif;margin:10px}
        .label{display:inline-block;border:1px dashed #999;width:220px;margin:4px;padding:6px;text-align:center;vertical-align:top}
        .label .shop{font-size:11px;color:#555}
        .label .pname{font-size:12px;font-weight:bold;margin:2px 0}
        .label svg{width:100%;height:50px}
        .label .price{font-weight:bold;font-size:13px;margin-top:2px}
        @media print{ .no-print{display:none!important} }
        </style></head><body>
        <div class="no-print" style="margin-bottom:10px">
            <button onclick="window.print()">Print</button>
            <a href="<?= e(base_url('pages/barcodes/index.php')) ?>">&larr; Back</a>
        </div>
        <?php foreach ($selected as $p): for ($i = 0; $i < $qty; $i++): ?>
            <div class="label">
                <div class="shop"><?= e($shopName) ?></div>
                <div class="pname"><?= e($p['name']) ?></div>
                <svg class="bc" data-code="<?= e($p['barcode']) ?>"></svg>
                <div class="price"><?= money($p['sell_price']) ?></div>
            </div>
        <?php endfor; endforeach; ?>
        <script>
        document.querySelectorAll('.bc').forEach(el => {
            try { JsBarcode(el, el.dataset.code, {format:'CODE128',height:40,displayValue:true,fontSize:12,margin:0}); } catch(e) {}
        });
        </script></body></html>
        <?php
        return;
    }
}

$pageTitle = 'Print Barcodes';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-upc-scan"></i> Print Barcode Labels</h3>
<form method="get" class="card p-3">
    <div class="mb-3">
        <label class="form-label">Copies per product</label>
        <input type="number" name="qty" min="1" max="20" value="<?= $qty ?>" class="form-control" style="max-width:120px">
    </div>
    <div class="mb-3">
        <label class="form-label">Select products</label>
        <div class="table-responsive" style="max-height:450px;overflow:auto">
            <table class="table table-sm table-hover mb-0">
                <thead><tr><th style="width:40px"><input type="checkbox" id="selAll"></th><th>SKU</th><th>Name</th><th>Barcode</th><th class="text-end">Price</th></tr></thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="<?= (int)$p['id'] ?>"></td>
                        <td><code><?= e($p['sku']) ?></code></td>
                        <td><?= e($p['name']) ?></td>
                        <td><?= e($p['barcode']) ?></td>
                        <td class="text-end"><?= money($p['sell_price']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <button class="btn btn-primary"><i class="bi bi-printer"></i> Generate Labels</button>
</form>
<script>
document.getElementById('selAll').addEventListener('change', e => {
    document.querySelectorAll('input[name="ids[]"]').forEach(c => c.checked = e.target.checked);
});
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
