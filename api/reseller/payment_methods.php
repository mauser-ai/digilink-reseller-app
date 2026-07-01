<?php
require_once __DIR__ . '/_base.php';

$resellerId = api_validateToken($mydb);
$logic = new app_ResellerLogic($mydb);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $methods = $logic->listPaymentMethods($resellerId);
    $mapped = array();
    foreach ($methods as $pm) {
        $mapped[] = array(
            'id'         => (int)    ($pm['id']         ?? 0),
            'provider'   => (string) ($pm['provider']   ?? ''),
            'label'      => $logic->getPaymentMethodLabel($pm),
            'is_default' => !empty($pm['is_default']),
            'last4'      => (string) ($pm['last4']       ?? ''),
            'brand'      => (string) ($pm['brand']       ?? ''),
        );
    }
    api_success(array(
        'payment_methods' => $mapped,
        'stripe_pk'       => STRIPE_API_PK,
    ));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body   = api_body();
    $action = trim((string) ($body['action'] ?? ''));

    if ($action === 'setup_intent') {
        $result = $logic->createStripeSetupIntent($resellerId);
        if (empty($result['success'])) {
            api_error((string) ($result['error'] ?? 'Errore durante la preparazione'));
        }
        api_success($result);
    }

    if ($action === 'confirm') {
        $setupIntentId = trim((string) ($body['setup_intent_id'] ?? ''));
        $setDefault    = !empty($body['set_default']);
        if ($setupIntentId === '') {
            api_error('setup_intent_id mancante');
        }
        $result = $logic->saveStripePaymentMethodFromSetupIntent($resellerId, $setupIntentId, '', $setDefault);
        if (empty($result['success'])) {
            api_error((string) ($result['error'] ?? 'Errore durante il salvataggio'));
        }
        api_success($result, 'Carta salvata con successo');
    }

    if ($action === 'set_default') {
        $pmId   = (int) ($body['id'] ?? 0);
        $result = $logic->setDefaultPaymentMethod($resellerId, $pmId);
        if (empty($result['success'])) {
            api_error((string) ($result['error'] ?? 'Errore'));
        }
        api_success($result, 'Metodo predefinito aggiornato');
    }

    api_error('Azione non valida');
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $body   = api_body();
    $pmId   = (int) ($body['id'] ?? 0);
    $result = $logic->deletePaymentMethod($resellerId, $pmId);
    if (empty($result['success'])) {
        api_error((string) ($result['error'] ?? 'Errore durante la rimozione'));
    }
    api_success($result, 'Metodo rimosso');
}

api_error('Metodo non consentito', 405);
