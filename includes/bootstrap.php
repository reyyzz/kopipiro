<?php
// includes/bootstrap.php -- loaded first by every page: session, DB, helpers.
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

const DISCOUNT_RATE = 0.10; // 10% member discount (registered + logged-in customers only)
const ORDER_STATUSES = ['pending', 'preparing', 'completed', 'cancelled'];

// ---- Base URL (works in /kopipiro, in a different folder name, or at the web root) ----
define('ROOT_DIR', str_replace('\\', '/', dirname(__DIR__)));
$__doc = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
define('BASE_URL', ($__doc !== '' && stripos(ROOT_DIR, $__doc) === 0) ? substr(ROOT_DIR, strlen($__doc)) : '');

try {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die('Cannot connect to the database. Start MySQL and import database.sql first.');
}
mysqli_set_charset($conn, 'utf8mb4');
mysqli_query($conn, "SET time_zone = '+07:00'");

// ---------------------------------------------------------------- basics
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $to): never { header('Location: ' . $to); exit; }
function money($n): string { return 'Rp ' . number_format((float) $n, 0, ',', '.'); }
function order_code($id): string { return 'KP-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT); }
function stars(float $avg): string { $f = (int) round($avg); return str_repeat('★', $f) . str_repeat('☆', 5 - $f); }

function flash(string $msg, string $type = 'success'): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/** Only allow redirects to a local path (blocks open-redirect). */
function safe_next($next): string
{
    $next = (string) $next;
    if ($next !== '' && $next[0] === '/' && !str_starts_with($next, '//') && !str_contains($next, '\\')) {
        return $next;
    }
    return '';
}

// ---------------------------------------------------------------- database helpers (always prepared)
function q(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    global $conn;
    $st = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($st, $types, ...$params);
    }
    mysqli_stmt_execute($st);
    return $st;
}
function q_all(string $sql, string $types = '', array $params = []): array
{
    return mysqli_fetch_all(mysqli_stmt_get_result(q($sql, $types, $params)), MYSQLI_ASSOC);
}
function q_one(string $sql, string $types = '', array $params = []): ?array
{
    return q_all($sql, $types, $params)[0] ?? null;
}

// ---------------------------------------------------------------- auth
function current_user(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    return ['id' => (int) $_SESSION['user_id'], 'name' => $_SESSION['name'], 'role' => $_SESSION['role']];
}
function is_customer(): bool { return ($_SESSION['role'] ?? '') === 'customer'; }
function is_owner(): bool { return ($_SESSION['role'] ?? '') === 'owner'; }
function is_cashier(): bool { return ($_SESSION['role'] ?? '') === 'cashier'; }
/** Guests and customers can order; owner and cashier accounts cannot. */
function can_order(): bool { return !is_owner() && !is_cashier(); }

function home_for_role(?string $role = null): string
{
    $role = $role ?? ($_SESSION['role'] ?? '');
    return match ($role) {
        'owner' => url('owner/dashboard.php'),
        'cashier' => url('cashier/orders.php'),
        default => url('index.php'),
    };
}

function forbidden(string $msg = 'You do not have access to this page.'): never
{
    http_response_code(403);
    $pageTitle = '403 - Access denied';
    require __DIR__ . '/header.php';
    echo '<div class="container py-5 text-center"><h1 class="display-5">403</h1><p class="lead">' . e($msg) . '</p>'
        . '<a class="btn btn-coffee" href="' . e(home_for_role()) . '">Back to home</a></div>';
    require __DIR__ . '/footer.php';
    exit;
}

/** Server-side role guard (the real protection; hiding buttons is only cosmetic). */
function require_role(string ...$roles): void
{
    if (!current_user()) {
        redirect(url('login.php') . '?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    if (!in_array($_SESSION['role'], $roles, true)) {
        forbidden();
    }
}

// ---------------------------------------------------------------- CSRF
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    $sess = $_SESSION['csrf'] ?? '';
    if ($sess === '' || !hash_equals($sess, (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        die('Invalid or expired form. Go back, refresh the page and try again.');
    }
}

// ---------------------------------------------------------------- pricing
/** Price a visitor actually pays: registered + logged-in customers get 10% off, everyone else pays list price. */
function unit_price(int $price): int
{
    return is_customer() ? (int) round($price * (1 - DISCOUNT_RATE)) : $price;
}
function price_html(int $price): string
{
    $paid = unit_price($price);
    if ($paid === $price) {
        return '<strong>' . money($price) . '</strong>';
    }
    return '<span class="text-decoration-line-through text-muted small">' . money($price) . '</span> <strong class="text-success">' . money($paid) . '</strong>';
}
function product_image(?string $path): string
{
    return url($path ?: 'assets/img/products/default.svg');
}

// ---------------------------------------------------------------- cart (session: product_id => qty)
function cart_count(): int { return array_sum($_SESSION['cart'] ?? []); }

function cart_items(): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) {
        return [];
    }
    $ids = array_map('intval', array_keys($cart));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $rows = q_all("SELECT id, name, price, image FROM products WHERE is_available = 1 AND id IN ($in) ORDER BY name", str_repeat('i', count($ids)), $ids);
    $items = [];
    foreach ($rows as $r) {
        $qty = (int) $cart[$r['id']];
        $unit = unit_price((int) $r['price']);
        $items[] = $r + ['qty' => $qty, 'unit' => $unit, 'line' => $unit * $qty, 'base_line' => (int) $r['price'] * $qty];
    }
    return $items;
}
function cart_totals(array $items): array
{
    $subtotal = array_sum(array_column($items, 'base_line'));
    $total = array_sum(array_column($items, 'line'));
    return ['subtotal' => $subtotal, 'discount' => $subtotal - $total, 'total' => $total];
}

// ---------------------------------------------------------------- orders
function status_badge(string $s): string
{
    $cls = ['pending' => 'warning text-dark', 'preparing' => 'info text-dark', 'completed' => 'success', 'cancelled' => 'secondary'][$s] ?? 'secondary';
    return '<span class="badge bg-' . $cls . '">' . e(ucfirst($s)) . '</span>';
}

function valid_date($d): ?string
{
    $dt = DateTime::createFromFormat('Y-m-d', (string) $d);
    return ($dt && $dt->format('Y-m-d') === $d) ? $d : null;
}

/** Builds the WHERE clause shared by the owner order list, cashier list and Excel export. */
function order_filter(array $g, ?int $forceCashier = null): array
{
    $w = ['1=1'];
    $t = '';
    $p = [];
    if ($forceCashier !== null) {
        $w[] = 'o.cashier_id = ?'; $t .= 'i'; $p[] = $forceCashier;
    }
    if ($from = valid_date($g['from'] ?? '')) {
        $w[] = 'o.created_at >= ?'; $t .= 's'; $p[] = "$from 00:00:00";
    }
    if ($to = valid_date($g['to'] ?? '')) {
        $w[] = 'o.created_at <= ?'; $t .= 's'; $p[] = "$to 23:59:59";
    }
    if (in_array($g['status'] ?? '', ORDER_STATUSES, true)) {
        $w[] = 'o.status = ?'; $t .= 's'; $p[] = $g['status'];
    }
    if ($forceCashier === null && isset($g['cashier']) && $g['cashier'] !== '') {
        if ($g['cashier'] === 'none') {
            $w[] = 'o.cashier_id IS NULL';
        } elseif (ctype_digit((string) $g['cashier'])) {
            $w[] = 'o.cashier_id = ?'; $t .= 'i'; $p[] = (int) $g['cashier'];
        }
    }
    return [implode(' AND ', $w), $t, $p];
}

const ORDER_LIST_SQL = "SELECT o.*, u.name AS cashier_name,
        (SELECT GROUP_CONCAT(CONCAT(i.qty, 'x ', i.product_name) SEPARATOR ', ') FROM order_items i WHERE i.order_id = o.id) AS items
    FROM orders o LEFT JOIN users u ON u.id = o.cashier_id";

/** Can the current visitor open this order? */
function can_view_order(array $order): bool
{
    if (is_owner()) return true;
    if (is_cashier()) return (int) $order['cashier_id'] === (int) $_SESSION['user_id'];
    if (is_customer()) return (int) $order['user_id'] === (int) $_SESSION['user_id'];
    return in_array((int) $order['id'], $_SESSION['guest_orders'] ?? [], true);
}
