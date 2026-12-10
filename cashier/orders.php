<?php
// cashier/orders.php -- a cashier sees ONLY the orders assigned to them
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('cashier');

$me = (int) $_SESSION['user_id'];
$filter = in_array($_GET['status'] ?? '', ORDER_STATUSES, true) ? $_GET['status'] : '';

[$where, $types, $params] = order_filter(['status' => $filter], $me); // forced: cashier_id = me
$orders = q_all(ORDER_LIST_SQL . " WHERE $where ORDER BY FIELD(o.status, 'pending', 'preparing', 'completed', 'cancelled'), o.id DESC LIMIT 200", $types, $params);
$counts = array_column(q_all("SELECT status, COUNT(*) AS c FROM orders WHERE cashier_id = ? GROUP BY status", 'i', [$me]), 'c', 'status');

$next = ['pending' => ['preparing', 'Start preparing', 'warning'], 'preparing' => ['completed', 'Mark completed', 'success']];

$pageTitle = 'My orders';
require __DIR__ . '/../includes/header.php';
?>
<div class="container mt-4">
    <h3 class="mb-1">Orders assigned to me</h3>
    <p class="text-muted">You only see the orders you handle, <?= e($_SESSION['name']) ?>.</p>

    <ul class="nav nav-pills mb-3">
        <li class="nav-item"><a class="nav-link <?= $filter === '' ? 'active' : '' ?>" href="?">All (<?= array_sum($counts) ?>)</a></li>
        <?php foreach (ORDER_STATUSES as $s): ?>
            <li class="nav-item"><a class="nav-link <?= $filter === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?> (<?= (int) ($counts[$s] ?? 0) ?>)</a></li>
        <?php endforeach; ?>
    </ul>

    <?php if (!$orders): ?><div class="alert alert-light border">No orders here.</div><?php endif; ?>
    <div class="row g-3">
    <?php foreach ($orders as $o): ?>
        <div class="col-md-6"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="d-flex justify-content-between">
                <a class="fw-bold text-decoration-none" href="<?= url('order.php?id=' . $o['id']) ?>"><?= e(order_code($o['id'])) ?></a>
                <?= status_badge($o['status']) ?>
            </div>
            <div class="small text-muted"><?= e(date('d M Y H:i', strtotime($o['created_at']))) ?> · <?= e($o['customer_name']) ?></div>
            <div class="my-2"><?= e($o['items']) ?></div>
            <?php if ($o['notes'] !== ''): ?><div class="small fst-italic">“<?= e($o['notes']) ?>”</div><?php endif; ?>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <strong><?= money($o['total']) ?></strong>
                <form method="POST" action="<?= url('order_status.php') ?>" class="d-flex gap-1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                    <?php if (isset($next[$o['status']])): [$ns, $label, $cls] = $next[$o['status']]; ?>
                        <button name="status" value="<?= $ns ?>" class="btn btn-sm btn-<?= $cls ?>"><?= $label ?></button>
                    <?php endif; ?>
                    <?php if (in_array($o['status'], ['pending', 'preparing'], true)): ?>
                        <button name="status" value="cancelled" class="btn btn-sm btn-outline-danger" onclick="return confirm('Cancel this order?')">Cancel</button>
                    <?php endif; ?>
                </form>
            </div>
        </div></div></div>
    <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
