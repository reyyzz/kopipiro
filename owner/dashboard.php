<?php
// owner/dashboard.php -- sales summary + charts (Chart.js) + latest orders + Excel download
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('owner');

$days = (int) ($_GET['days'] ?? 14);
if (!in_array($days, [7, 14, 30, 90], true)) { $days = 14; }
$since = date('Y-m-d', strtotime('-' . ($days - 1) . ' days')) . ' 00:00:00';

// Daily revenue (cancelled orders are not counted)
$rows = q_all("SELECT DATE(created_at) AS d, SUM(total) AS revenue, COUNT(*) AS orders
    FROM orders WHERE status <> 'cancelled' AND created_at >= ? GROUP BY DATE(created_at)", 's', [$since]);
$byDay = array_column($rows, null, 'd');
$labels = $revenue = $orderCount = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('d M', strtotime($d));
    $revenue[] = (int) ($byDay[$d]['revenue'] ?? 0);
    $orderCount[] = (int) ($byDay[$d]['orders'] ?? 0);
}

$kpi = q_one("SELECT COALESCE(SUM(total), 0) AS revenue, COUNT(*) AS orders, COALESCE(SUM(user_id IS NOT NULL), 0) AS member_orders,
        COALESCE(SUM(discount), 0) AS discounts
    FROM orders WHERE status <> 'cancelled' AND created_at >= ?", 's', [$since]);
$avg = $kpi['orders'] ? (int) round($kpi['revenue'] / $kpi['orders']) : 0;
$pending = q_one("SELECT COUNT(*) AS c FROM orders WHERE status IN ('pending', 'preparing')")['c'];

$byCategory = q_all("SELECT c.name, SUM(i.unit_price * i.qty) AS revenue
    FROM order_items i JOIN orders o ON o.id = i.order_id JOIN products p ON p.id = i.product_id JOIN categories c ON c.id = p.category_id
    WHERE o.status <> 'cancelled' AND o.created_at >= ? GROUP BY c.id, c.name ORDER BY revenue DESC", 's', [$since]);
$top = q_all("SELECT i.product_name, SUM(i.qty) AS qty
    FROM order_items i JOIN orders o ON o.id = i.order_id
    WHERE o.status <> 'cancelled' AND o.created_at >= ? GROUP BY i.product_name ORDER BY qty DESC LIMIT 8", 's', [$since]);
$recent = q_all(ORDER_LIST_SQL . " ORDER BY o.id DESC LIMIT 8");

$chartData = [
    'labels' => $labels, 'revenue' => $revenue, 'orders' => $orderCount,
    'catLabels' => array_column($byCategory, 'name'), 'catValues' => array_map('intval', array_column($byCategory, 'revenue')),
    'topLabels' => array_column($top, 'product_name'), 'topValues' => array_map('intval', array_column($top, 'qty')),
];
$json = json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);

$extraScripts = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const D = $json;
const rp = v => 'Rp ' + Number(v).toLocaleString('id-ID');
const palette = ['#4b2e1e', '#c8873d', '#8d5a34', '#e0b87a', '#6f4528', '#a9744a', '#d9a066', '#3a2216'];
new Chart(document.getElementById('revChart'), {
    data: { labels: D.labels, datasets: [
        { type: 'bar', label: 'Revenue', data: D.revenue, backgroundColor: '#c8873d', yAxisID: 'y', order: 2 },
        { type: 'line', label: 'Orders', data: D.orders, borderColor: '#4b2e1e', backgroundColor: '#4b2e1e', tension: .3, yAxisID: 'y1', order: 1 }
    ]},
    options: { responsive: true, interaction: { mode: 'index', intersect: false },
        scales: { y: { beginAtZero: true, ticks: { callback: rp } }, y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } } },
        plugins: { tooltip: { callbacks: { label: c => c.dataset.label + ': ' + (c.dataset.label === 'Revenue' ? rp(c.parsed.y) : c.parsed.y) } } } }
});
new Chart(document.getElementById('catChart'), {
    type: 'doughnut',
    data: { labels: D.catLabels, datasets: [{ data: D.catValues, backgroundColor: palette }] },
    options: { plugins: { tooltip: { callbacks: { label: c => c.label + ': ' + rp(c.parsed) } } } }
});
new Chart(document.getElementById('topChart'), {
    type: 'bar',
    data: { labels: D.topLabels, datasets: [{ label: 'Qty sold', data: D.topValues, backgroundColor: '#6f4528' }] },
    options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
HTML;

$pageTitle = 'Owner dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h3 class="mb-0">Sales dashboard</h3>
        <div class="d-flex gap-2">
            <form method="GET"><select name="days" class="form-select" onchange="this.form.submit()">
                <?php foreach ([7, 14, 30, 90] as $d): ?><option value="<?= $d ?>" <?= $days === $d ? 'selected' : '' ?>>Last <?= $d ?> days</option><?php endforeach; ?>
            </select></form>
            <a class="btn btn-success" href="<?= url('owner/export.php?from=' . substr($since, 0, 10)) ?>">⬇ Download Excel</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="card kpi shadow-sm"><div class="card-body"><div class="text-muted small">Revenue</div><div class="fs-4 fw-bold"><?= money($kpi['revenue']) ?></div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card kpi shadow-sm"><div class="card-body"><div class="text-muted small">Orders</div><div class="fs-4 fw-bold"><?= (int) $kpi['orders'] ?></div><div class="small text-muted"><?= (int) $pending ?> active now</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card kpi shadow-sm"><div class="card-body"><div class="text-muted small">Average order</div><div class="fs-4 fw-bold"><?= money($avg) ?></div></div></div></div>
        <div class="col-6 col-lg-3"><div class="card kpi shadow-sm"><div class="card-body"><div class="text-muted small">Member orders</div><div class="fs-4 fw-bold"><?= (int) $kpi['member_orders'] ?></div><div class="small text-muted">discounts given: <?= money($kpi['discounts']) ?></div></div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8"><div class="card shadow-sm"><div class="card-body"><h6>Revenue &amp; orders per day</h6><canvas id="revChart" height="110"></canvas></div></div></div>
        <div class="col-lg-4"><div class="card shadow-sm"><div class="card-body"><h6>Revenue by category</h6><canvas id="catChart"></canvas></div></div></div>
        <div class="col-lg-5"><div class="card shadow-sm"><div class="card-body"><h6>Best sellers (qty)</h6><canvas id="topChart"></canvas></div></div></div>
        <div class="col-lg-7"><div class="card shadow-sm"><div class="card-body">
            <div class="d-flex justify-content-between"><h6>Latest orders</h6><a href="<?= url('owner/orders.php') ?>" class="small">See all orders →</a></div>
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Order</th><th>Customer</th><th>Cashier</th><th>Status</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $o): ?>
                    <tr>
                        <td><a href="<?= url('order.php?id=' . $o['id']) ?>"><?= e(order_code($o['id'])) ?></a></td>
                        <td><?= e($o['customer_name']) ?></td>
                        <td><?= e($o['cashier_name'] ?? '-') ?></td>
                        <td><?= status_badge($o['status']) ?></td>
                        <td class="text-end"><?= money($o['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div></div></div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
