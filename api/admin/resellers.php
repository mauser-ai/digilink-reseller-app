<?php
require_once __DIR__ . '/_base.php';

$adminId = api_validateToken($mydb);
$logic   = new app_ResellerLogic($mydb);

$resellers = $logic->listAllResellersWithStats();

$data = array();
foreach ($resellers as $r) {
    $stats = $r['stats'] ?? array();
    $data[] = array(
        'id'               => (int) ($r['id'] ?? 0),
        'label'            => (string) ($r['label'] ?? ''),
        'email'            => (string) ($r['email'] ?? ''),
        'phone'            => (string) ($r['phone'] ?? ''),
        'partita_iva'      => (string) ($r['partita_iva'] ?? ''),
        'public_link'      => (string) ($r['public_link'] ?? ''),
        'neutral_stock'    => (int) ($stats['neutral_stock_available'] ?? 0),
        'cards_assigned'   => (int) ($stats['cards_in_stock'] ?? 0),
        'pending_requests' => (int) ($r['pending_requests'] ?? 0),
        'recent_orders'    => (int) ($r['recent_orders_count'] ?? 0),
        'payment_label'    => (string) ($r['payment_label'] ?? ''),
        'payment_provider' => (string) ($r['payment_provider'] ?? ''),
    );
}

api_success($data);
