<?php
// order.php -- order receipt / detail with role-based access
require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$order = q_one("SELECT o.*, u.name AS cashier_name FROM orders o LEFT JOIN users u ON u.id = o.cashier_id WHERE o.id = ?", 'i', [$id]);
if (!$order || !can_view_order($order)) {
    forbidden('This order does not exist or you are not allowed to see it.');
}
$items = q_all("SELECT * FROM order_items WHERE order_id = ? ORDER BY id", 'i', [$id]);
$cashiers = is_owner() ? q_all("SELECT id, name FROM users WHERE role = 'cashier' ORDER BY name") : [];

$pageTitle = 'Order ' . order_code($id);
require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4" style="max-width: 860px">
    <div class="card shadow-sm"><div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
                <h3 class="mb-0">Order <?= e(order_code($id)) ?></h3>
                <div class="text-muted small"><?= e(date('d M Y H:i', strtotime($order['created_at']))) ?></div>
            </div>
            <div class="fs-5"><?= status_badge($order['status']) ?></div>
        </div>
        <hr>
        <div class="row small mb-3">
            <div class="col-md-4"><div class="text-muted">Customer</div><?= e($order['customer_name']) ?> <?= $order['user_id'] ? '<span class="badge bg-success">member</span>' : '<span class="badge bg-secondary">guest</span>' ?></div>
            <div class="col-md-4"><div class="text-muted">Handled by cashier</div><?= $order['cashier_name'] ? e($order['cashier_name']) : '<em>not assigned</em>' ?></div>
            <div class="col-md-4"><div class="text-muted">Notes</div><?= $order['notes'] !== '' ? e($order['notes']) : '-' ?></div>
        </div>
        <table class="table align-middle">
            <thead class="table-light"><tr><th>Product</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= e($it['product_name']) ?></td>
                    <td class="text-center"><?= $it['qty'] ?></td>
                    <td class="text-end">
                        <?php if ($it['unit_price'] < $it['base_price']): ?><span class="text-decoration-line-through text-muted small"><?= money($it['base_price']) ?></span><?php endif; ?>
                        <?= money($it['unit_price']) ?>
                    </td>
                    <td class="text-end"><?= money($it['unit_price'] * $it['qty']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="3" class="text-end">Subtotal</td><td class="text-end"><?= money($order['subtotal']) ?></td></tr>
                <?php if ($order['discount'] > 0): ?><tr class="text-success"><td colspan="3" class="text-end">Member discount (10%)</td><td class="text-end">−<?= money($order['discount']) ?></td></tr><?php endif; ?>
                <tr class="fw-bold fs-5"><td colspan="3" class="text-end">Total</td><td class="text-end"><?= money($order['total']) ?></td></tr>
            </tfoot>
        </table>

        <?php if (is_owner() || is_cashier()): ?>
            <form method="POST" action="<?= url('order_status.php') ?>" class="row g-2 align-items-end border-top pt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= $id ?>">
                <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                <div class="col-md-4">
                    <label class="form-label small mb-1">Status</label>
                    <select name="status" class="form-select">
                        <?php foreach (ORDER_STATUSES as $s): ?><option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <?php if (is_owner()): ?>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Assign cashier</label>
                        <select name="cashier_id" class="form-select">
                            <option value="">— none —</option>
                            <?php foreach ($cashiers as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $order['cashier_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-md-4 d-grid"><button class="btn btn-coffee">Save changes</button></div>
            </form>
        <?php endif; ?>
    </div></div>
    <div class="mt-3"><a href="<?= e(is_owner() ? url('owner/orders.php') : (is_cashier() ? url('cashier/orders.php') : (is_customer() ? url('my_orders.php') : url('index.php')))) ?>" class="btn btn-outline-secondary">&larr; Back</a></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
