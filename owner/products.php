<?php
// owner/products.php -- product list + toggle availability + delete (POST)
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('owner');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $p = q_one("SELECT id, name, image, is_available FROM products WHERE id = ?", 'i', [$id]);
    if ($p) {
        if (($_POST['action'] ?? '') === 'toggle') {
            q("UPDATE products SET is_available = ? WHERE id = ?", 'ii', [$p['is_available'] ? 0 : 1, $id]);
            flash($p['name'] . ($p['is_available'] ? ' is now hidden from the menu.' : ' is now on the menu.'));
        } elseif (($_POST['action'] ?? '') === 'delete') {
            try {
                q("DELETE FROM products WHERE id = ?", 'i', [$id]);
                if ($p['image'] && str_starts_with($p['image'], 'uploads/')) { @unlink(ROOT_DIR . '/' . $p['image']); }
                flash($p['name'] . ' deleted.');
            } catch (mysqli_sql_exception $e) {
                // order history references it (FK RESTRICT): hide it instead of breaking old orders
                q("UPDATE products SET is_available = 0 WHERE id = ?", 'i', [$id]);
                flash($p['name'] . ' is used in past orders, so it was hidden instead of deleted.', 'warning');
            }
        }
    }
    redirect(url('owner/products.php'));
}

$products = q_all("SELECT p.*, c.name AS category_name, COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.cnt, 0) AS reviews
    FROM products p JOIN categories c ON c.id = p.category_id
    LEFT JOIN (SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM reviews GROUP BY product_id) r ON r.product_id = p.id
    ORDER BY c.id, p.name");

$pageTitle = 'Products';
require __DIR__ . '/../includes/header.php';
?>
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Products</h3>
        <a href="<?= url('owner/product_form.php') ?>" class="btn btn-success">+ Add product</a>
    </div>
    <div class="card shadow-sm"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-dark"><tr><th></th><th>Name</th><th>Category</th><th class="text-end">Price</th><th>Rating</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr class="<?= $p['is_available'] ? '' : 'table-secondary' ?>">
                    <td><img src="<?= e(product_image($p['image'])) ?>" class="thumb" alt=""></td>
                    <td><?= e($p['name']) ?></td>
                    <td><?= e($p['category_name']) ?></td>
                    <td class="text-end"><?= money($p['price']) ?></td>
                    <td><span class="stars"><?= stars((float) $p['avg_rating']) ?></span> <span class="small text-muted">(<?= (int) $p['reviews'] ?>)</span></td>
                    <td><?= $p['is_available'] ? '<span class="badge bg-success">On menu</span>' : '<span class="badge bg-secondary">Hidden</span>' ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= url('owner/product_form.php?id=' . $p['id']) ?>" class="btn btn-sm btn-warning">Edit</a>
                        <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="toggle">
                            <button class="btn btn-sm btn-outline-secondary"><?= $p['is_available'] ? 'Hide' : 'Show' ?></button></form>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this product?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="delete">
                            <button class="btn btn-sm btn-danger">Delete</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
