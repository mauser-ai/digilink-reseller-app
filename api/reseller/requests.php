<?php
require_once __DIR__ . '/_base.php';

$resellerId = api_validateToken($mydb);
$logic = new app_ResellerLogic($mydb);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = api_body();
    $action = trim((string) ($body['action'] ?? ''));
    $requestCode = trim((string) ($body['request_code'] ?? ''));

    if ($requestCode === '') {
        api_error('Codice richiesta mancante');
    }

    if ($action === 'confirm') {
        $paymentMethodId = (int) ($body['payment_method_id'] ?? 0);
        $neutralIds = (array) ($body['neutral_identifiers'] ?? array());
        $result = $logic->confirmPurchaseRequest($resellerId, $requestCode, $paymentMethodId, $neutralIds);
        if (empty($result['success'])) {
            api_error((string) ($result['error'] ?? 'Errore durante la conferma'));
        }
        api_success($result, 'Richiesta confermata');
    }

    if ($action === 'cancel') {
        $request = $logic->getPurchaseRequestByCode($resellerId, $requestCode);
        if (!$request) {
            api_error('Richiesta non trovata', 404);
        }
        if ((string) ($request['status'] ?? '') !== 'new') {
            api_error('Puoi annullare solo richieste nuove');
        }
        $logic->markPurchaseRequestStatus($resellerId, $requestCode, 'cancelled');
        api_success(array('request_code' => $requestCode), 'Richiesta annullata');
    }

    api_error('Azione non valida');
}

$status = trim((string) ($_GET['status'] ?? 'all'));
$requests = $logic->listPurchaseRequests($resellerId, $status === 'all' ? null : $status);

$mapped = array();
foreach ($requests as $row) {
    $mapped[] = array(
        'request_code' => (string) ($row['request_code'] ?? ''),
        'created_at' => (string) ($row['created_at'] ?? ''),
        'card_type' => (string) ($row['card_type'] ?? ''),
        'quantity' => (int) ($row['quantity'] ?? 0),
        'customer_name' => (string) ($row['customer_name'] ?? ''),
        'customer_email' => (string) ($row['customer_email'] ?? ''),
        'customer_phone' => (string) ($row['customer_phone'] ?? ''),
        'notes' => (string) ($row['notes'] ?? ''),
        'status' => (string) ($row['status'] ?? 'new'),
        'total_amount' => (float) ($row['total_amount'] ?? 0),
        'confirmed_at' => (string) ($row['confirmed_at'] ?? ''),
    );
}

api_success(array('requests' => $mapped, 'total' => count($mapped)));
