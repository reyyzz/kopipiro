<?php
// order_status.php -- change status (owner + cashier) and assign cashier (owner only). POST only.
require_once __DIR__ . '/includes/bootstrap.php';
require_role('owner', 'cashier');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(home_for_role()); }
csrf_check();

$id = (int) ($_POST['order_id'] ?? 0);
$order = q_one("SELECT id, cashier_id FROM orders WHERE id = ?", 'i', [$id]);
if (!$order) { forbidden('Order not found.'); }
// A cashier may only touch orders assigned to them.
if (is_cashier() && (int) $order['cashier_id'] !== (int) $_SESSION['user_id']) {
    forbidden('This order is not assigned to you.');
}

if (isset($_POST['status'])) {
    $status = $_POST['status'];
    if (in_array($status, ORDER_STATUSES, true)) {
        q("UPDATE orders SET status = ? WHERE id = ?", 'si', [$status, $id]);
    }
}
if (is_owner() && array_key_exists('cashier_id', $_POST)) {
    $cid = $_POST['cashier_id'] === '' ? null : (int) $_POST['cashier_id'];
    if ($cid === null || q_one("SELECT id FROM users WHERE id = ? AND role = 'cashier'", 'i', [$cid])) {
        q("UPDATE orders SET cashier_id = ? WHERE id = ?", 'ii', [$cid, $id]);
    }
}
flash('Order ' . order_code($id) . ' updated.');
redirect(safe_next($_POST['back'] ?? '') ?: home_for_role());
