<?php
// owner/orders.php -- ALL orders (owner only) with filters, cashier assignment and Excel export
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('owner');

[$where, $types, $params] = order_filter($_GET);
$orders = q_all(ORDER_LIST_SQL . " WHERE $where ORDER BY o.id DESC LIMIT 300", $types, $params);
$cashiers = q_all("SELECT id, name FROM users WHERE role = 'cashier' ORDER BY name");
$sum = 0;
foreach ($orders as $o) { if ($o['status'] !== 'cancelled') { $sum += $o['total']; } }
$qs = http_build_query(array_filter($_GET, fn($v) => $v !== ''));

$pageTitle = 'All orders';
require __DIR__ . '/../includes/header.php';
?>
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h3 class="mb-0">All orders</h3>
        <a class="btn btn-success" href="<?= url('owner/export.php' . ($qs ? '?' . $qs : '')) ?>">⬇ Download Excel<?= $qs ? ' (filtered)' : '' ?></a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-2"><input type="date" name="from" class="form-control" value="<?= e($_GET['from'] ?? '') ?>" title="From"></div>
        <div class="col-md-2"><input type="date" name="to" class="form-control" value="<?= e($_GET['to'] ?? '') ?>" title="To"></div>
        <div class="col-md-2">
            <select name="status" class="form-select"><option value="">All statuses</option>
                <?php foreach (ORDER_STATUSES as $s): ?><option value="<?= $s ?>" <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="cashier" class="form-select"><option value="">All cashiers</option><option value="none" <?= ($_GET['cashier'] ?? '') === 'none' ? 'selected' : '' ?>>Not assigned</option>
                <?php foreach ($cashiers as $c): ?><option value="<?= $c['id'] ?>" <?= ($_GET['cashier'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2"><button class="btn btn-coffee flex-grow-1">Filter</button><a href="<?= url('owner/orders.php') ?>" class="btn btn-outline-secondary">Reset</a></div>
    </form>

    <div class="card shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark"><tr><th>Order</th><th>Date</th><th>Customer</th><th>Items</th><th>Cashier</th><th>Status</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><a href="<?= url('order.php?id=' . $o['id']) ?>"><?= e(order_code($o['id'])) ?></a></td>
                    <td class="small"><?= e(date('d M H:i', strtotime($o['created_at']))) ?></td>
                    <td><?= e($o['customer_name']) ?> <?= $o['user_id'] ? '<span class="badge bg-success">member</span>' : '' ?></td>
                    <td class="small text-muted"><?= e(mb_strimwidth((string) $o['items'], 0, 60, '…')) ?></td>
                    <td>
                        <form method="POST" action="<?= url('order_status.php') ?>" class="d-flex gap-1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                            <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                            <select name="cashier_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">— none —</option>
                                <?php foreach ($cashiers as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $o['cashier_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td><?= status_badge($o['status']) ?></td>
                    <td class="text-end"><?= money($o['total']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?><tr><td colspan="7" class="text-center text-muted py-4">No orders match the filter.</td></tr><?php endif; ?>
            </tbody>
            <tfoot><tr><td colspan="6" class="text-end fw-bold">Revenue shown (excl. cancelled)</td><td class="text-end fw-bold"><?= money($sum) ?></td></tr></tfoot>
        </table>
    </div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
