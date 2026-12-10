<?php
// review.php -- save a customer's rating (POST only; must have ordered the product)
require_once __DIR__ . '/includes/bootstrap.php';
require_role('customer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(url('index.php')); }
csrf_check();

$pid = (int) ($_POST['product_id'] ?? 0);
$rating = (int) ($_POST['rating'] ?? 0);
$comment = mb_substr(trim($_POST['comment'] ?? ''), 0, 255);

$bought = q_one("SELECT 1 FROM orders o JOIN order_items i ON i.order_id = o.id
    WHERE o.user_id = ? AND i.product_id = ? AND o.status <> 'cancelled' LIMIT 1", 'ii', [$_SESSION['user_id'], $pid]);

if (!$bought || $rating < 1 || $rating > 5) {
    flash('You can only rate products you have ordered (1-5 stars).', 'danger');
} else {
    q("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = NOW()",
        'iiis', [$pid, $_SESSION['user_id'], $rating, $comment]);
    flash('Thanks for your review!');
}
redirect(url('product.php?id=' . $pid));
