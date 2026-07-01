<?php
require_once __DIR__ . '/_base.php';

$resellerId = api_validateToken($mydb);

$logic = new app_ResellerLogic($mydb);
$userClass = new app_User($mydb);

$stats = $logic->getDashboardStats($resellerId);
$monthKey = $stats['month_key'];
$orders = $logic->listOrders($resellerId, $monthKey);
$pendingRequests = $logic->countPurchaseRequestsByStatus($resellerId, 'new');
$publicLink = $logic->getPublicRequestLink($resellerId);
$billingStatus = $logic->getResellerBillingRequirementStatus($resellerId);
$userInfo = $userClass->getUserInfo($resellerId);

$neutralSold = 0;
$logoSold = 0;
$customSold = 0;
$recentOrders = array();

foreach ($orders as $row) {
    $neutralSold += (int) ($row['neutral_qty'] ?? 0);
    $logoSold += (int) ($row['logo_qty'] ?? 0);
    $customSold += (int) ($row['custom_qty'] ?? 0);
}

$recentOrders = array_slice($orders, 0, 10);
$recentOrdersMapped = array();
foreach ($recentOrders as $row) {
    $recentOrdersMapped[] = array(
        'order_code' => (string) ($row['order_code'] ?? ''),
        'created_at' => (string) ($row['created_at'] ?? ''),
        'neutral_qty' => (int) ($row['neutral_qty'] ?? 0),
        'logo_qty' => (int) ($row['logo_qty'] ?? 0),
        'custom_qty' => (int) ($row['custom_qty'] ?? 0),
        'total_amount' => (float) ($row['total_amount'] ?? 0),
        'customer_email' => (string) ($row['customer_email'] ?? ''),
        'shipping_amount' => (float) ($row['shipping_amount'] ?? 0),
        'teamleader_sync_status' => (string) ($row['teamleader_sync_status'] ?? ''),
        'status' => (string) ($row['status'] ?? 'paid'),
    );
}

$cardsSold = (int) $stats['month_cards_sold'];
$progressWidth = 0;
if ($cardsSold <= 50) {
    $progressWidth = min(33.33, ($cardsSold / 50) * 33.33);
} elseif ($cardsSold <= 100) {
    $progressWidth = 33.33 + ((($cardsSold - 50) / 50) * 33.33);
} else {
    $progressWidth = min(100, 66.66 + min(1, (($cardsSold - 100) / 100)) * 33.34);
}

api_success(array(
    'stats' => $stats,
    'distribution' => array(
        'neutral' => $neutralSold,
        'logo' => $logoSold,
        'custom' => $customSold,
    ),
    'progress_width' => round($progressWidth, 2),
    'pending_requests' => (int) $pendingRequests,
    'public_link' => $publicLink,
    'billing_complete' => !empty($billingStatus['complete']),
    'billing_message' => (string) ($billingStatus['message'] ?? ''),
    'recent_orders' => $recentOrdersMapped,
    'user' => array(
        'id' => $resellerId,
        'nome' => (string) ($userInfo['nome'] ?? ''),
        'cognome' => (string) ($userInfo['cognome'] ?? ''),
        'ragione_sociale' => (string) ($userInfo['ragione_sociale'] ?? ''),
        'email' => (string) ($userInfo['email'] ?? ''),
    ),
));
