<?php
// login.php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) { redirect(home_for_role()); }

$error = '';
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $user = q_one("SELECT id, name, password, role FROM users WHERE username = ?", 's', [$username]);

    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true); // prevent session fixation (cart is kept)
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        redirect($user['role'] === 'customer' && $next ? $next : home_for_role($user['role']));
    }
    $error = 'Incorrect username or password.'; // deliberately vague
}

$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>
<div class="container"><div class="row justify-content-center" style="margin-top: 8vh"><div class="col-md-4">
    <div class="card shadow-sm">
        <div class="card-header kp-nav text-white text-center"><h5 class="mb-0">Login</h5></div>
        <div class="card-body">
            <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" class="form-control" required autofocus></div>
                <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
                <div class="d-grid"><button class="btn btn-coffee">Login</button></div>
            </form>
            <div class="text-center small mt-3">No account? <a href="<?= url('register.php') ?>">Register</a> to get 10% off.</div>
        </div>
    </div>
</div></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
