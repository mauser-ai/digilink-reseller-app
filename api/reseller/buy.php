<?php
require_once __DIR__ . '/_base.php';

$resellerId = api_validateToken($mydb);
$logic = new app_ResellerLogic($mydb);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $prices = $logic->getPriceList();
    $neutralStock = $logic->getNeutralStockAvailable($resellerId);
    $paymentMethods = $logic->listPaymentMethods($resellerId);
    $defaultPm = $logic->getDefaultPaymentMethod($resellerId);

    $pmMapped = array();
    foreach ($paymentMethods as $pm) {
        $pmMapped[] = array(
            'id' => (int) ($pm['id'] ?? 0),
            'provider' => (string) ($pm['provider'] ?? ''),
            'label' => $logic->getPaymentMethodLabel($pm),
            'is_default' => !empty($pm['is_default']),
            'last4' => (string) ($pm['last4'] ?? ''),
            'brand' => (string) ($pm['brand'] ?? ''),
        );
    }

    api_success(array(
        'prices' => $prices,
        'neutral_stock' => $neutralStock,
        'payment_methods' => $pmMapped,
        'default_payment_method_id' => $defaultPm ? (int) ($defaultPm['id'] ?? 0) : 0,
    ));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = api_body();
    $billingStatus = $logic->getResellerBillingRequirementStatus($resellerId);
    if (empty($billingStatus['complete'])) {
        api_error((string) ($billingStatus['message'] ?? 'Completa i dati fiscali prima di procedere'));
    }

    // Map app payload → existing createSale format
    $cardType = trim((string) ($body['card_type'] ?? 'neutral'));
    $quantity = max(1, (int) ($body['quantity'] ?? 1));
    $customerEmail = trim((string) ($body['customer_email'] ?? ''));
    $paymentMethodId = (int) ($body['payment_method_id'] ?? 0);

    $payload = array(
        'neutral_qty' => $cardType === 'neutral' ? $quantity : 0,
        'logo_qty' => $cardType === 'logo' ? $quantity : 0,
        'custom_qty' => $cardType === 'custom' ? $quantity : 0,
        'customer_email' => $customerEmail,
        'payment_method_id' => $paymentMethodId,
        'require_neutral_identifiers' => false,
        'shipping_address' => is_array($body['shipping_address'] ?? null) ? $body['shipping_address'] : array(),
        'shipping_amount' => isset($body['shipping_amount']) ? (float) $body['shipping_amount'] : 0.0,
    );

    $result = $logic->createSale($resellerId, $payload);
    if (empty($result['success'])) {
        api_error((string) ($result['error'] ?? 'Errore durante la creazione della vendita'));
    }
    api_success($result, 'Vendita creata con successo');
}

api_error('Metodo non consentito', 405);
