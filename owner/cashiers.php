<?php
// owner/cashiers.php -- the owner creates / removes cashier accounts
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('owner');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'add') {
        $name = trim($_POST['name'] ?? '');
        $username = strtolower(trim($_POST['username'] ?? ''));
        $password = $_POST['password'] ?? '';
        if ($name === '' || mb_strlen($name) > 100) { $errors[] = 'Name is required.'; }
        if (!preg_match('/^[a-z0-9_.]{3,30}$/', $username)) { $errors[] = 'Username: 3-30 characters, only a-z, 0-9, "_" and ".".'; }
        if (strlen($password) < 6) { $errors[] = 'Password must be at least 6 characters.'; }
        if (!$errors) {
            try {
                q("INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, 'cashier')", 'sss', [$name, $username, password_hash($password, PASSWORD_DEFAULT)]);
                flash('Cashier account created.');
                redirect(url('owner/cashiers.php'));
            } catch (mysqli_sql_exception $e) {
                $errors[] = 'Username is already taken.';
            }
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        // orders keep existing (cashier_id becomes NULL via ON DELETE SET NULL)
        q("DELETE FROM users WHERE id = ? AND role = 'cashier'", 'i', [(int) ($_POST['id'] ?? 0)]);
        flash('Cashier removed. Their orders are now unassigned.');
        redirect(url('owner/cashiers.php'));
    }
}

$cashiers = q_all("SELECT u.id, u.name, u.username, u.created_at,
        (SELECT COUNT(*) FROM orders o WHERE o.cashier_id = u.id AND o.status IN ('pending', 'preparing')) AS active,
        (SELECT COUNT(*) FROM orders o WHERE o.cashier_id = u.id) AS total
    FROM users u WHERE u.role = 'cashier' ORDER BY u.name");

$pageTitle = 'Cashiers';
require __DIR__ . '/../includes/header.php';
?>
<div class="container mt-4">
    <div class="row g-4">
        <div class="col-md-4"><div class="card shadow-sm">
            <div class="card-header bg-success text-white"><h5 class="mb-0">Add cashier</h5></div>
            <div class="card-body">
                <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
                <form method="POST">
                    <?= csrf_field() ?><input type="hidden" name="action" value="add">
                    <div class="mb-3"><label class="form-label">Full name</label><input type="text" name="name" class="form-control" maxlength="100" required></div>
                    <div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" class="form-control" maxlength="30" required></div>
                    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" minlength="6" required></div>
                    <div class="d-grid"><button class="btn btn-success">Save cashier</button></div>
                </form>
            </div>
        </div></div>
        <div class="col-md-8"><div class="card shadow-sm">
            <div class="card-header kp-nav text-white"><h5 class="mb-0">Cashiers</h5></div>
            <div class="card-body">
                <p class="small text-muted">New orders are automatically assigned to the cashier with the fewest active orders. You can reassign any order from <a href="<?= url('owner/orders.php') ?>">All orders</a>.</p>
                <table class="table align-middle mb-0">
                    <thead><tr><th>Name</th><th>Username</th><th class="text-center">Active</th><th class="text-center">All-time</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($cashiers as $c): ?>
                        <tr>
                            <td><?= e($c['name']) ?></td><td><?= e($c['username']) ?></td>
                            <td class="text-center"><?= (int) $c['active'] ?></td><td class="text-center"><?= (int) $c['total'] ?></td>
                            <td class="text-end"><form method="POST" onsubmit="return confirm('Remove this cashier?')"><?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Remove</button></form></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$cashiers): ?><tr><td colspan="5" class="text-muted text-center">No cashiers yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
