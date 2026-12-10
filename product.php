<?php
// product.php -- product detail, ratings and reviews
require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$p = q_one("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?", 'i', [$id]);
if (!$p || (!$p['is_available'] && !is_owner())) {
    http_response_code(404);
    $pageTitle = 'Not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container py-5 text-center"><h3>Product not found.</h3><a href="' . url('index.php') . '" class="btn btn-coffee">Back to menu</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$agg = q_one("SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE product_id = ?", 'i', [$id]);
$reviews = q_all("SELECT r.rating, r.comment, r.created_at, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC", 'i', [$id]);

// A customer may rate a product only after ordering it.
$canReview = false;
$myReview = null;
if (is_customer()) {
    $canReview = (bool) q_one("SELECT 1 FROM orders o JOIN order_items i ON i.order_id = o.id
        WHERE o.user_id = ? AND i.product_id = ? AND o.status <> 'cancelled' LIMIT 1", 'ii', [$_SESSION['user_id'], $id]);
    $myReview = q_one("SELECT rating, comment FROM reviews WHERE product_id = ? AND user_id = ?", 'ii', [$id, $_SESSION['user_id']]);
}

$pageTitle = $p['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4">
    <a href="<?= url('index.php') ?>" class="text-decoration-none">&larr; Back to menu</a>
    <div class="row g-4 mt-1">
        <div class="col-md-5"><img src="<?= e(product_image($p['image'])) ?>" class="img-fluid rounded-4 shadow-sm w-100" alt="<?= e($p['name']) ?>"></div>
        <div class="col-md-7">
            <span class="badge bg-light text-dark border"><?= e($p['category_name']) ?></span>
            <h2 class="mt-2"><?= e($p['name']) ?></h2>
            <div class="mb-3">
                <span class="stars fs-5"><?= stars((float) $agg['avg_rating']) ?></span>
                <span class="text-muted"><?= $agg['cnt'] ? number_format((float) $agg['avg_rating'], 1) . " ({$agg['cnt']} reviews)" : 'No ratings yet' ?></span>
            </div>
            <p><?= nl2br(e($p['description'])) ?></p>
            <div class="fs-4 mb-3"><?= price_html((int) $p['price']) ?></div>
            <?php if (!is_customer() && can_order()): ?>
                <div class="small text-muted mb-2">Guest price. <a href="<?= url('login.php') ?>">Log in</a> or <a href="<?= url('register.php') ?>">register</a> to get 10% off.</div>
            <?php endif; ?>
            <?php if (!$p['is_available']): ?>
                <div class="alert alert-warning">This product is currently unavailable.</div>
            <?php elseif (can_order()): ?>
                <form method="POST" action="<?= url('cart.php') ?>" class="d-flex gap-2" style="max-width: 320px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                    <input type="number" name="qty" value="1" min="1" max="20" class="form-control" style="width: 90px">
                    <button class="btn btn-coffee flex-grow-1">Add to cart</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <h4 class="mt-5">Ratings &amp; reviews</h4>
    <?php if ($canReview): ?>
        <div class="card shadow-sm mb-3"><div class="card-body">
            <form method="POST" action="<?= url('review.php') ?>" class="row g-2 align-items-end">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Your rating</label>
                    <select name="rating" class="form-select" required>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>" <?= ($myReview['rating'] ?? 5) == $i ? 'selected' : '' ?>><?= str_repeat('★', $i) ?> (<?= $i ?>)</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-7">
                    <label class="form-label small mb-1">Comment (optional)</label>
                    <input type="text" name="comment" maxlength="255" class="form-control" value="<?= e($myReview['comment'] ?? '') ?>">
                </div>
                <div class="col-md-2 d-grid"><button class="btn btn-coffee"><?= $myReview ? 'Update' : 'Submit' ?></button></div>
            </form>
        </div></div>
    <?php elseif (is_customer()): ?>
        <p class="text-muted small">Order this product to leave a rating.</p>
    <?php endif; ?>

    <?php foreach ($reviews as $r): ?>
        <div class="card shadow-sm mb-2"><div class="card-body py-2">
            <strong><?= e($r['name']) ?></strong> <span class="stars"><?= stars((float) $r['rating']) ?></span>
            <span class="text-muted small ms-2"><?= e(date('d M Y', strtotime($r['created_at']))) ?></span>
            <?php if ($r['comment']): ?><div><?= e($r['comment']) ?></div><?php endif; ?>
        </div></div>
    <?php endforeach; ?>
    <?php if (!$reviews): ?><p class="text-muted">No reviews yet.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
