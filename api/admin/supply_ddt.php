<?php
require_once __DIR__ . '/_base.php';

$adminId = api_validateToken($mydb);
$logic   = new app_ResellerLogic($mydb);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $resellerId = (int) ($_GET['reseller_id'] ?? 0);
    if ($resellerId <= 0) {
        api_error('reseller_id obbligatorio');
    }
    $movements = $logic->listNeutralSupplyMissingDdt($resellerId);
    api_success(array('movements' => $movements));
}

if ($_SERVER['REQUEST_METHOD'] === 'PATCH' || $_SERVER['REQUEST_METHOD'] === 'PUT') {
    $body       = api_body();
    $movementId = (int) ($body['movement_id'] ?? 0);
    $ddtCode    = trim((string) ($body['ddt_code'] ?? ''));

    if ($movementId <= 0) {
        api_error('movement_id obbligatorio');
    }

    $result = $logic->updateNeutralSupplyDdt($movementId, $ddtCode);
    if (!($result['success'] ?? false)) {
        api_error($result['error'] ?? 'Errore aggiornamento DDT');
    }
    api_success(array(), 'DDT aggiornato');
}

api_error('Metodo non supportato', 405);
