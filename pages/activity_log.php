<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = db();
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-7 days'));
$to   = $_GET['to']   ?? date('Y-m-d');
$user = (int)($_GET['user'] ?? 0);
$action = trim((string)($_GET['action'] ?? ''));

$sql = "SELECT al.*, u.name AS user_name FROM activity_log al LEFT JOIN users u ON u.id=al.user_id
        WHERE DATE(al.created_at) BETWEEN :f AND :t";
$args = [':f'=>$from, ':t'=>$to];
if ($user > 0) { $sql .= ' AND al.user_id = :u'; $args[':u'] = $user; }
if ($action !== '') { $sql .= ' AND al.action = :a'; $args[':a'] = $action; }
$sql .= ' ORDER BY al.id DESC LIMIT 500';

$stmt = $pdo->prepare($sql); $stmt->execute($args); $rows = $stmt->fetchAll();
$users = $pdo->query('SELECT id,name FROM users ORDER BY name')->fetchAll();
$actions = $pdo->query('SELECT DISTINCT action FROM activity_log ORDER BY action')->fetchAll();

$pageTitle = 'Activity Log';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-clock-history"></i> Activity Log</h3>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-2"><label class="form-label small mb-0">From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="col-md-2"><label class="form-label small mb-0">To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
    <div class="col-md-3"><label class="form-label small mb-0">User</label>
        <select name="user" class="form-select">
            <option value="0">-- All users --</option>
            <?php foreach ($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= $user===(int)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3"><label class="form-label small mb-0">Action</label>
        <select name="action" class="form-select">
            <option value="">-- Any --</option>
            <?php foreach ($actions as $a): ?><option value="<?= e($a['action']) ?>" <?= $action===$a['action']?'selected':'' ?>><?= e($a['action']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary w-100"><i class="bi bi-funnel"></i> Filter</button></div>
</form>

<div class="card">
    <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>Description</th><th>IP</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No activity in this range.</td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td class="small"><?= e(date('Y-m-d H:i:s', strtotime($r['created_at']))) ?></td>
                <td><?= e($r['user_name'] ?? '-') ?></td>
                <td><span class="badge bg-secondary"><?= e($r['action']) ?></span></td>
                <td><?= e($r['entity'] ?? '') ?><?php if ($r['entity_id']): ?> #<?= (int)$r['entity_id'] ?><?php endif; ?></td>
                <td class="small"><?= e($r['description']) ?></td>
                <td class="small text-muted"><?= e($r['ip']) ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
