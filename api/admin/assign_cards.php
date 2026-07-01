<?php
require_once __DIR__ . '/_base.php';

$adminId = api_validateToken($mydb);
$logic   = new app_ResellerLogic($mydb);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $search = trim((string) ($_GET['search'] ?? ''));

    $baseCond = "_card = '1' AND (_utente_associato IS NULL OR _utente_associato = '0')
        AND (_rivenditore IS NULL OR _rivenditore = '0' OR _rivenditore = '')";

    $extraCond = '';
    if ($search !== '') {
        $searchEsc = addslashes($search);
        $extraCond .= " AND identificativo LIKE '%$searchEsc%'";
    }

    $rows = $mydb->get_results("SELECT identificativo FROM gestione_cards WHERE $baseCond$extraCond ORDER BY id DESC LIMIT 20");

    $cards = array();
    foreach ($rows as $row) {
        $cards[] = (string) ($row['identificativo'] ?? '');
    }
    api_success(array('cards' => $cards));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body       = api_body();
    $resellerId = (int) ($body['reseller_id'] ?? 0);
    $identifiers = $body['identifiers'] ?? array();
    $ddtCode    = trim((string) ($body['ddt_code'] ?? ''));
    $notes      = trim((string) ($body['notes'] ?? ''));

    if ($resellerId <= 0) {
        api_error('Rivenditore non specificato');
    }
    if (!is_array($identifiers) || count($identifiers) === 0) {
        api_error('Nessuna card da assegnare');
    }

    $assigned = 0;
    $errors   = array();

    foreach ($identifiers as $identifier) {
        $identifier = trim((string) $identifier);
        if ($identifier === '') continue;
        $result = $logic->assignNeutralCardToResellerByIdentifier(
            $resellerId,
            $identifier,
            $adminId,
            $notes,
            $ddtCode,
            'manual'
        );
        if ($result['success'] ?? false) {
            $assigned++;
        } else {
            $errors[] = array(
                'identifier' => $identifier,
                'error'      => (string) ($result['error'] ?? 'Errore sconosciuto'),
            );
        }
    }

    api_success(
        array('assigned' => $assigned, 'errors' => $errors),
        $assigned > 0 ? "Assegnate $assigned card" : 'Nessuna card assegnata'
    );
}

api_error('Metodo non supportato', 405);
