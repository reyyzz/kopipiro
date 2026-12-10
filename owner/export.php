<?php
// owner/export.php -- download orders as Excel (.xlsx). Honors the same filters as owner/orders.php.
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/xlsx.php';
require_role('owner');

[$where, $types, $params] = order_filter($_GET);

$orders = q_all("SELECT o.*, u.name AS cashier_name FROM orders o LEFT JOIN users u ON u.id = o.cashier_id WHERE $where ORDER BY o.id", $types, $params);
$items = q_all("SELECT i.*, o.created_at, o.status FROM order_items i JOIN orders o ON o.id = i.order_id WHERE $where ORDER BY i.order_id, i.id", $types, $params);

$sheetOrders = [['Order', 'Date', 'Customer', 'Type', 'Cashier', 'Status', 'Subtotal', 'Discount', 'Total', 'Notes']];
$revenue = 0;
foreach ($orders as $o) {
    $sheetOrders[] = [order_code($o['id']), date('Y-m-d H:i', strtotime($o['created_at'])), $o['customer_name'],
        $o['user_id'] ? 'Member' : 'Guest', $o['cashier_name'] ?? '-', ucfirst($o['status']),
        ['m', $o['subtotal']], ['m', $o['discount']], ['m', $o['total']], $o['notes']];
    if ($o['status'] !== 'cancelled') { $revenue += $o['total']; }
}
$sheetOrders[] = ['', '', '', '', '', 'Revenue (excl. cancelled)', '', '', ['m', $revenue], ''];

$sheetItems = [['Order', 'Date', 'Status', 'Product', 'Qty', 'List price', 'Price paid', 'Line total']];
$byProduct = [];
foreach ($items as $i) {
    $sheetItems[] = [order_code($i['order_id']), date('Y-m-d H:i', strtotime($i['created_at'])), ucfirst($i['status']), $i['product_name'],
        (int) $i['qty'], ['m', $i['base_price']], ['m', $i['unit_price']], ['m', $i['unit_price'] * $i['qty']]];
    if ($i['status'] !== 'cancelled') {
        $byProduct[$i['product_name']]['qty'] = ($byProduct[$i['product_name']]['qty'] ?? 0) + $i['qty'];
        $byProduct[$i['product_name']]['rev'] = ($byProduct[$i['product_name']]['rev'] ?? 0) + $i['unit_price'] * $i['qty'];
    }
}
uasort($byProduct, fn($a, $b) => $b['rev'] <=> $a['rev']);
$sheetProducts = [['Product', 'Qty sold', 'Revenue']];
foreach ($byProduct as $name => $v) {
    $sheetProducts[] = [$name, (int) $v['qty'], ['m', $v['rev']]];
}

xlsx_download('kopipiro-orders-' . date('Ymd-His') . '.xlsx', [
    'Orders' => $sheetOrders,
    'Order items' => $sheetItems,
    'Sales by product' => $sheetProducts,
]);
