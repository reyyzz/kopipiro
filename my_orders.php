<?php
// my_orders.php -- order history of the logged-in customer
require_once __DIR__ . '/includes/bootstrap.php';
require_role('customer');

$orders = q_all(ORDER_LIST_SQL . " WHERE o.user_id = ? ORDER BY o.id DESC", 'i', [$_SESSION['user_id']]);
$pageTitle = 'My orders';
require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4">
    <h3 class="mb-3">My orders</h3>
    <?php if (!$orders): ?><div class="alert alert-light border">No orders yet. <a href="<?= url('index.php') ?>">Order something!</a></div><?php endif; ?>
    <?php foreach ($orders as $o): ?>
        <a href="<?= url('order.php?id=' . $o['id']) ?>" class="text-decoration-none text-reset">
            <div class="card shadow-sm mb-2"><div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <strong><?= e(order_code($o['id'])) ?></strong> <?= status_badge($o['status']) ?>
                    <div class="small text-muted"><?= e(date('d M Y H:i', strtotime($o['created_at']))) ?> · <?= e($o['items']) ?></div>
                </div>
                <div class="fw-bold"><?= money($o['total']) ?></div>
            </div></div>
        </a>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
