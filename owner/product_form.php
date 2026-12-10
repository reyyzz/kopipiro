<?php
// owner/product_form.php -- add / edit a product, including image upload
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('owner');

$id = (int) ($_GET['id'] ?? 0);
$product = $id ? q_one("SELECT * FROM products WHERE id = ?", 'i', [$id]) : null;
if ($id && !$product) { forbidden('Product not found.'); }
$categories = q_all("SELECT id, name FROM categories ORDER BY id");
$errors = [];

/** Validates and stores an uploaded image; returns the relative path or null. */
function save_upload(array $file, array &$errors): ?string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) { return null; }
    if ($file['error'] !== UPLOAD_ERR_OK) { $errors[] = 'Upload failed (error ' . $file['error'] . ').'; return null; }
    if ($file['size'] > 2 * 1024 * 1024) { $errors[] = 'Image must be 2 MB or smaller.'; return null; }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !@getimagesize($file['tmp_name'])) { $errors[] = 'Only JPG, PNG or WEBP images are allowed.'; return null; }

    $name = bin2hex(random_bytes(8)) . '.' . $ext; // never trust the client filename
    if (!move_uploaded_file($file['tmp_name'], ROOT_DIR . '/uploads/' . $name)) { $errors[] = 'Could not save the image.'; return null; }
    return 'uploads/' . $name;
}

$form = $product ?? ['name' => '', 'description' => '', 'price' => '', 'category_id' => $categories[0]['id'], 'is_available' => 1, 'image' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = [
        'name' => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'price' => $_POST['price'] ?? '',
        'category_id' => (int) ($_POST['category_id'] ?? 0),
        'is_available' => isset($_POST['is_available']) ? 1 : 0,
        'image' => $product['image'] ?? null,
    ];
    if ($form['name'] === '' || mb_strlen($form['name']) > 100) { $errors[] = 'Name is required (max 100 characters).'; }
    if (!ctype_digit((string) $form['price']) || (int) $form['price'] < 1000 || (int) $form['price'] > 10000000) { $errors[] = 'Price must be a whole number between 1,000 and 10,000,000.'; }
    if (!q_one("SELECT id FROM categories WHERE id = ?", 'i', [$form['category_id']])) { $errors[] = 'Choose a valid category.'; }

    $newImage = save_upload($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], $errors);

    if (!$errors) {
        $image = $newImage ?? $form['image'];
        if ($product) {
            q("UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, image = ?, is_available = ? WHERE id = ?",
                'issisii', [$form['category_id'], $form['name'], $form['description'], (int) $form['price'], $image, $form['is_available'], $id]);
            if ($newImage && $product['image'] && str_starts_with($product['image'], 'uploads/')) { @unlink(ROOT_DIR . '/' . $product['image']); }
        } else {
            q("INSERT INTO products (category_id, name, description, price, image, is_available) VALUES (?, ?, ?, ?, ?, ?)",
                'issisi', [$form['category_id'], $form['name'], $form['description'], (int) $form['price'], $image, $form['is_available']]);
        }
        flash('Product saved.');
        redirect(url('owner/products.php'));
    }
    if ($newImage) { @unlink(ROOT_DIR . '/' . $newImage); } // validation failed: do not keep the orphan file
}

$pageTitle = $product ? 'Edit product' : 'Add product';
require __DIR__ . '/../includes/header.php';
?>
<div class="container mt-4" style="max-width: 720px">
    <div class="card shadow-sm">
        <div class="card-header <?= $product ? 'bg-warning' : 'bg-success text-white' ?>"><h5 class="mb-0"><?= $product ? 'Edit product' : 'Add product' ?></h5></div>
        <div class="card-body">
            <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
            <form method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" maxlength="100" required value="<?= e($form['name']) ?>"></div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">Category (coffee / non-coffee / food)</label>
                        <select name="category_id" class="form-select"><?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (int) $form['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Price (Rp)</label><input type="number" name="price" class="form-control" min="1000" step="500" required value="<?= e($form['price']) ?>"></div>
                </div>
                <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?= e($form['description']) ?></textarea></div>
                <div class="mb-3">
                    <label class="form-label">Image (JPG / PNG / WEBP, max 2 MB)</label>
                    <?php if ($form['image']): ?><div class="mb-2"><img src="<?= e(product_image($form['image'])) ?>" class="thumb" style="width:90px;height:90px" alt=""> <span class="small text-muted ms-2">Current image. Choose a file to replace it.</span></div><?php endif; ?>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control">
                </div>
                <div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="is_available" id="av" <?= $form['is_available'] ? 'checked' : '' ?>><label class="form-check-label" for="av">Show on the menu</label></div>
                <div class="d-flex justify-content-end gap-2"><a href="<?= url('owner/products.php') ?>" class="btn btn-secondary">Cancel</a><button class="btn btn-coffee">Save product</button></div>
            </form>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
