<?php
// checkout.php -- list of products with discounted prices, then place the order
require_once __DIR__ . '/includes/bootstrap.php';

if (!can_order()) {
    flash('Owner and cashier accounts cannot place orders.', 'warning');
    redirect(home_for_role());
}
$items = cart_items();
if (!$items) {
    flash('Your cart is empty.', 'warning');
    redirect(url('cart.php'));
}
$tot = cart_totals($items);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = is_customer() ? $_SESSION['name'] : trim($_POST['customer_name'] ?? '');
    $notes = mb_substr(trim($_POST['notes'] ?? ''), 0, 255);

    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Please enter your name (max 100 characters).';
    } else {
        mysqli_begin_transaction($conn);
        try {
            // Auto-assign to the cashier with the fewest active orders (owner can reassign later).
            $c = q_one("SELECT u.id FROM users u
                LEFT JOIN orders o ON o.cashier_id = u.id AND o.status IN ('pending', 'preparing')
                WHERE u.role = 'cashier' GROUP BY u.id ORDER BY COUNT(o.id), u.id LIMIT 1");
            $cashierId = $c['id'] ?? null;
            $userId = is_customer() ? (int) $_SESSION['user_id'] : null;

            $st = q("INSERT INTO orders (user_id, customer_name, notes, cashier_id, status, subtotal, discount, total)
                     VALUES (?, ?, ?, ?, 'pending', ?, ?, ?)",
                'issiiii', [$userId, $name, $notes, $cashierId, $tot['subtotal'], $tot['discount'], $tot['total']]);
            $orderId = mysqli_stmt_insert_id($st);

            foreach ($items as $it) {
                q("INSERT INTO order_items (order_id, product_id, product_name, base_price, unit_price, qty) VALUES (?, ?, ?, ?, ?, ?)",
                    'iisiii', [$orderId, $it['id'], $it['name'], $it['price'], $it['unit'], $it['qty']]);
            }
            mysqli_commit($conn);
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            http_response_code(500);
            die('Could not place the order. Please try again.');
        }
        $_SESSION['guest_orders'][] = $orderId; // lets a guest open their own receipt
        $_SESSION['cart'] = [];
        flash('Order placed! Your order number is ' . order_code($orderId) . '.');
        redirect(url('order.php?id=' . $orderId));
    }
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4">
    <h3 class="mb-3">Checkout</h3>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm"><div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-dark"><tr><th>Product</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><?= e($it['name']) ?></td>
                            <td class="text-center"><?= $it['qty'] ?></td>
                            <td class="text-end"><?= price_html((int) $it['price']) ?></td>
                            <td class="text-end"><?= money($it['line']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3" class="text-end">Subtotal</td><td class="text-end"><?= money($tot['subtotal']) ?></td></tr>
                        <?php if ($tot['discount'] > 0): ?>
                            <tr class="text-success"><td colspan="3" class="text-end">Member discount (10%)</td><td class="text-end">−<?= money($tot['discount']) ?></td></tr>
                        <?php endif; ?>
                        <tr class="fw-bold fs-5"><td colspan="3" class="text-end">Total</td><td class="text-end"><?= money($tot['total']) ?></td></tr>
                    </tfoot>
                </table>
            </div></div>
            <a href="<?= url('cart.php') ?>" class="btn btn-link px-0 mt-2">&larr; Edit cart</a>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm"><div class="card-body">
                <?php if (!is_customer()): ?>
                    <div class="alert alert-info py-2 small">Ordering as guest at normal price. <a href="<?= url('login.php?next=' . urlencode(url('checkout.php'))) ?>">Log in</a> to get 10% off.</div>
                <?php endif; ?>
                <form method="POST">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <?php if (is_customer()): ?>
                            <input type="text" class="form-control" value="<?= e($_SESSION['name']) ?>" disabled>
                        <?php else: ?>
                            <input type="text" name="customer_name" class="form-control" maxlength="100" required value="<?= e($_POST['customer_name'] ?? '') ?>">
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes (table number, less sugar, ...)</label>
                        <textarea name="notes" class="form-control" rows="2" maxlength="255"><?= e($_POST['notes'] ?? '') ?></textarea>
                    </div>
                    <div class="d-grid"><button class="btn btn-coffee btn-lg">Place order · <?= money($tot['total']) ?></button></div>
                </form>
            </div></div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
