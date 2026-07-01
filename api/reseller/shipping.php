<?php
require_once __DIR__ . '/_base.php';

$resellerId = api_validateToken($mydb);
$logic = new app_ResellerLogic($mydb);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $zip     = trim((string) ($_GET['zip'] ?? ''));
    $country = strtoupper(trim((string) ($_GET['country'] ?? 'IT')));
    if ($country === '' || $country === 'ITALIA') {
        $country = 'IT';
    }
    if ($zip === '') {
        api_error('CAP obbligatorio', 400);
    }
    $result = $logic->getShippingOptions($zip, $country);
    if (empty($result['success'])) {
        api_error((string) ($result['error'] ?? 'Nessun corriere disponibile'), 400);
    }
    api_success(array('options' => $result['options']));
}

api_error('Metodo non consentito', 405);
