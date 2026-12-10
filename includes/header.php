<?php
// includes/header.php -- <head> + navbar + flash messages. Set $pageTitle before including.
require_once __DIR__ . '/bootstrap.php';
$u = current_user();
$pageTitle = $pageTitle ?? 'Kopipiro';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · Kopipiro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark kp-nav sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= url('index.php') ?>">☕ Kopipiro</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                <?php if (is_cashier()): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('cashier/orders.php') ?>">My Orders</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('index.php') ?>">Menu</a></li>
                <?php endif; ?>
                <?php if (is_customer()): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('my_orders.php') ?>">My Orders</a></li>
                <?php endif; ?>
                <?php if (is_owner()): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('owner/dashboard.php') ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('owner/orders.php') ?>">All Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('owner/products.php') ?>">Products</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('owner/cashiers.php') ?>">Cashiers</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if (can_order()): ?>
                    <a href="<?= url('cart.php') ?>" class="btn btn-outline-light btn-sm">🛒 Cart
                        <span class="badge bg-warning text-dark"><?= cart_count() ?></span></a>
                <?php endif; ?>
                <?php if ($u): ?>
                    <span class="text-white small"><?= e($u['name']) ?> <span class="badge bg-secondary"><?= e($u['role']) ?></span></span>
                    <a href="<?= url('logout.php') ?>" class="btn btn-danger btn-sm">Logout</a>
                <?php else: ?>
                    <a href="<?= url('login.php') ?>" class="btn btn-outline-light btn-sm">Login</a>
                    <a href="<?= url('register.php') ?>" class="btn btn-warning btn-sm">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<?php foreach (take_flash() as [$type, $msg]): ?>
    <div class="container mt-3"><div class="alert alert-<?= e($type) ?> mb-0"><?= e($msg) ?></div></div>
<?php endforeach; ?>
