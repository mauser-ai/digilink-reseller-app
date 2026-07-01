<?php
require_once __DIR__ . '/_base.php';

$resellerId = api_validateToken($mydb);
$logic = new app_ResellerLogic($mydb);

$monthKey = trim((string) ($_GET['month'] ?? ''));
$orderCode = trim((string) ($_GET['code'] ?? ''));

if ($orderCode !== '') {
    $order = $logic->getOrderByCode($resellerId, $orderCode);
    if (!$order) {
        api_error('Ordine non trovato', 404);
    }
    api_success(array('order' => $order));
}

$orders = $logic->listOrders($resellerId, $monthKey ?: null);

$mapped = array();
foreach ($orders as $row) {
    $neutralQty = (int) ($row['neutral_qty'] ?? 0);
    $logoQty = (int) ($row['logo_qty'] ?? 0);
    $customQty = (int) ($row['custom_qty'] ?? 0);
    $mapped[] = array(
        'order_code' => (string) ($row['order_code'] ?? ''),
        'created_at' => (string) ($row['created_at'] ?? ''),
        'neutral_qty' => $neutralQty,
        'logo_qty' => $logoQty,
        'custom_qty' => $customQty,
        'total_cards' => $neutralQty + $logoQty + $customQty,
        'total_amount' => (float) ($row['total_amount'] ?? 0),
        'shipping_amount' => (float) ($row['shipping_amount'] ?? 0),
        'customer_email' => (string) ($row['customer_email'] ?? ''),
        'teamleader_sync_status' => (string) ($row['teamleader_sync_status'] ?? ''),
        'status' => (string) ($row['status'] ?? 'paid'),
        'month_key' => (string) ($row['month_key'] ?? ''),
    );
}

api_success(array('orders' => $mapped, 'total' => count($mapped)));
