<?php
// index.php -- explore products (coffee and non-coffee): description, rating, price
require_once __DIR__ . '/includes/bootstrap.php';

$cat = (int) ($_GET['cat'] ?? 0);
$search = trim($_GET['q'] ?? '');

$where = 'p.is_available = 1';
$types = '';
$params = [];
if ($cat > 0) { $where .= ' AND p.category_id = ?'; $types .= 'i'; $params[] = $cat; }
if ($search !== '') { $where .= ' AND (p.name LIKE ? OR p.description LIKE ?)'; $types .= 'ss'; $params[] = "%$search%"; $params[] = "%$search%"; }

$products = q_all("SELECT p.*, c.name AS category_name, COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.cnt, 0) AS reviews
    FROM products p
    JOIN categories c ON c.id = p.category_id
    LEFT JOIN (SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM reviews GROUP BY product_id) r ON r.product_id = p.id
    WHERE $where ORDER BY c.id, p.name", $types, $params);
$categories = q_all("SELECT id, name FROM categories ORDER BY id");

$pageTitle = 'Menu';
require __DIR__ . '/includes/header.php';
?>
<div class="container mt-4">
    <div class="hero p-4 p-md-5 mb-4">
        <h1 class="fw-bold">Fresh coffee, toast &amp; more.</h1>
        <?php if (is_customer()): ?>
            <p class="lead mb-0">Member prices are active: you get <strong>10% off</strong> every item.</p>
        <?php elseif (!current_user()): ?>
            <p class="lead mb-2">Order as a guest at normal price, or <strong>register &amp; log in to get 10% off</strong> every order.</p>
            <a href="<?= url('register.php') ?>" class="btn btn-warning">Register free</a>
            <a href="<?= url('login.php') ?>" class="btn btn-outline-light">Login</a>
        <?php else: ?>
            <p class="lead mb-0">Signed in as <?= e($_SESSION['role']) ?>. Use the menu above to manage the shop.</p>
        <?php endif; ?>
    </div>

    <form class="row g-2 mb-4" method="GET">
        <div class="col-md-5"><input type="search" name="q" class="form-control" placeholder="Search menu..." value="<?= e($search) ?>"></div>
        <div class="col-md-4">
            <select name="cat" class="form-select" onchange="this.form.submit()">
                <option value="0">All categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-grid"><button class="btn btn-coffee">Search</button></div>
    </form>

    <?php if (!$products): ?>
        <div class="alert alert-light border">No products found.</div>
    <?php endif; ?>

    <div class="row g-4">
        <?php foreach ($products as $p): ?>
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="card product-card shadow-sm h-100">
                    <a href="<?= url('product.php?id=' . $p['id']) ?>"><img src="<?= e(product_image($p['image'])) ?>" class="card-img-top" alt="<?= e($p['name']) ?>"></a>
                    <div class="card-body d-flex flex-column">
                        <span class="badge bg-light text-dark border align-self-start mb-2"><?= e($p['category_name']) ?></span>
                        <h5 class="card-title mb-1"><a class="text-decoration-none text-reset" href="<?= url('product.php?id=' . $p['id']) ?>"><?= e($p['name']) ?></a></h5>
                        <div class="small mb-2">
                            <span class="stars"><?= stars((float) $p['avg_rating']) ?></span>
                            <span class="text-muted"><?= $p['reviews'] ? number_format((float) $p['avg_rating'], 1) . " ({$p['reviews']})" : 'No ratings yet' ?></span>
                        </div>
                        <p class="card-text small text-muted flex-grow-1"><?= e(mb_strimwidth($p['description'], 0, 90, '…')) ?></p>
                        <div class="mb-2"><?= price_html((int) $p['price']) ?></div>
                        <?php if (can_order()): ?>
                            <form method="POST" action="<?= url('cart.php') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                                <button class="btn btn-coffee w-100">Add to cart</button>
                            </form>
                        <?php elseif (is_owner()): ?>
                            <a href="<?= url('owner/product_form.php?id=' . $p['id']) ?>" class="btn btn-outline-secondary w-100">Edit product</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
