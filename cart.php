<?php
// cart.php -- session cart: add / update / remove / clear (POST) and view (GET)
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!can_order()) {
        flash('Owner and cashier accounts cannot place orders.', 'warning');
        redirect(home_for_role());
    }
    $action = $_POST['action'] ?? '';
    $back = safe_next($_POST['back'] ?? '') ?: url('cart.php');
    $cart = $_SESSION['cart'] ?? [];

    if ($action === 'add') {
        $pid = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, min(20, (int) ($_POST['qty'] ?? 1)));
        $p = q_one("SELECT name FROM products WHERE id = ? AND is_available = 1", 'i', [$pid]);
        if ($p) {
            $cart[$pid] = min(99, ($cart[$pid] ?? 0) + $qty);
            flash($p['name'] . ' added to cart.');
        } else {
            flash('Product not available.', 'danger');
        }
    } elseif ($action === 'update') {
        foreach (($_POST['qty'] ?? []) as $pid => $qty) {
            $qty = (int) $qty;
            if ($qty <= 0) { unset($cart[(int) $pid]); }
            elseif (isset($cart[(int) $pid])) { $cart[(int) $pid] = min(99, $qty); }
        }
        $back = url('cart.php');
    } elseif ($action === 'remove') {
        unset($cart[(int) ($_POST['product_id'] ?? 0)]);
        $back = url('cart.php');
    } elseif ($action === 'clear') {
        $cart = [];
        $back = url('cart.php');
    }
    $_SESSION['cart'] = $cart;
    redirect($back);
}

$items = cart_items();
// drop products that became unavailable
$_SESSION['cart'] = array_column($items, 'qty', 'id');
$tot = cart_totals($items);

$pageTitle = 'Your cart';
require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4">
    <h3 class="mb-3">Your cart</h3>
    <?php if (is_owner() || is_cashier()): ?>
        <div class="alert alert-warning">Owner and cashier accounts cannot place orders.</div>
    <?php elseif (!$items): ?>
        <div class="alert alert-light border">Your cart is empty. <a href="<?= url('index.php') ?>">Browse the menu</a>.</div>
    <?php else: ?>
        <?php if (!is_customer()): ?>
            <div class="alert alert-info">You are ordering as a guest (normal price).
                <a href="<?= url('login.php?next=' . urlencode(url('cart.php'))) ?>">Log in</a> or
                <a href="<?= url('register.php') ?>">register</a> to get <strong>10% off</strong>.</div>
        <?php endif; ?>
        <form method="POST" id="cartForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <div class="card shadow-sm"><div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-dark"><tr><th>Product</th><th class="text-end">Price</th><th style="width:110px">Qty</th><th class="text-end">Subtotal</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><img src="<?= e(product_image($it['image'])) ?>" class="thumb me-2" alt=""><?= e($it['name']) ?></td>
                            <td class="text-end"><?= price_html((int) $it['price']) ?></td>
                            <td><input type="number" name="qty[<?= $it['id'] ?>]" value="<?= $it['qty'] ?>" min="0" max="99" class="form-control form-control-sm"></td>
                            <td class="text-end"><?= money($it['line']) ?></td>
                            <td class="text-end">
                                <button type="submit" form="rm<?= $it['id'] ?>" class="btn btn-sm btn-outline-danger">Remove</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div>
            <div class="d-flex justify-content-between mt-3 flex-wrap gap-2">
                <button class="btn btn-outline-secondary">Update quantities</button>
                <div class="text-end">
                    <div>Subtotal: <?= money($tot['subtotal']) ?></div>
                    <?php if ($tot['discount'] > 0): ?><div class="text-success">Member discount (10%): −<?= money($tot['discount']) ?></div><?php endif; ?>
                    <div class="fs-4 fw-bold">Total: <?= money($tot['total']) ?></div>
                    <a href="<?= url('checkout.php') ?>" class="btn btn-coffee btn-lg mt-2">Go to checkout</a>
                </div>
            </div>
        </form>
        <?php foreach ($items as $it): ?>
            <form method="POST" id="rm<?= $it['id'] ?>"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= $it['id'] ?>"></form>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
