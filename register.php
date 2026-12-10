<?php
// register.php -- customer self-registration (role is always "customer")
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) { redirect(home_for_role()); }

$errors = [];
$old = ['name' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $old = ['name' => $name, 'username' => $username];

    if ($name === '' || mb_strlen($name) > 100) { $errors[] = 'Name is required (max 100 characters).'; }
    if (!preg_match('/^[a-z0-9_.]{3,30}$/', $username)) { $errors[] = 'Username: 3-30 characters, only a-z, 0-9, "_" and ".".'; }
    if (strlen($password) < 6) { $errors[] = 'Password must be at least 6 characters.'; }
    if ($password !== ($_POST['password2'] ?? '')) { $errors[] = 'Passwords do not match.'; }

    if (!$errors) {
        try {
            q("INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, 'customer')",
                'sss', [$name, $username, password_hash($password, PASSWORD_DEFAULT)]);
            $id = mysqli_insert_id($conn);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $id;
            $_SESSION['name'] = $name;
            $_SESSION['role'] = 'customer';
            flash('Welcome, ' . $name . '! Member prices (10% off) are now active.');
            redirect(url('index.php'));
        } catch (mysqli_sql_exception $e) {
            $errors[] = 'Username is already taken.'; // 1062 duplicate key
        }
    }
}

$pageTitle = 'Register';
require __DIR__ . '/includes/header.php';
?>
<div class="container"><div class="row justify-content-center" style="margin-top: 6vh"><div class="col-md-5">
    <div class="card shadow-sm">
        <div class="card-header kp-nav text-white text-center"><h5 class="mb-0">Create an account · get 10% off</h5></div>
        <div class="card-body">
            <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
            <form method="POST">
                <?= csrf_field() ?>
                <div class="mb-3"><label class="form-label">Full name</label><input type="text" name="name" class="form-control" maxlength="100" required value="<?= e($old['name']) ?>"></div>
                <div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" class="form-control" maxlength="30" required value="<?= e($old['username']) ?>"></div>
                <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" minlength="6" required></div>
                <div class="mb-3"><label class="form-label">Confirm password</label><input type="password" name="password2" class="form-control" minlength="6" required></div>
                <div class="d-grid"><button class="btn btn-coffee">Register</button></div>
            </form>
            <div class="text-center small mt-3">Already registered? <a href="<?= url('login.php') ?>">Login</a></div>
        </div>
    </div>
</div></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
