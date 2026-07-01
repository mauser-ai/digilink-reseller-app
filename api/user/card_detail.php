<?php
require_once __DIR__ . '/_base.php';

$userId       = api_validateToken($mydb);
$neutralCards = new app_NeutralCards($mydb);
$userClass    = new app_User($mydb);

$identificativo = trim((string) ($_GET['id'] ?? (api_body()['id'] ?? '')));
if ($identificativo === '') {
    api_error('Identificativo card mancante');
}

$realId = $neutralCards->checkCardExist($identificativo);
if (!$realId) {
    api_error('Card non trovata', 404);
}

$cardRow = $mydb->get_results("SELECT * FROM gestione_cards WHERE identificativo = '$realId' LIMIT 1");
if (empty($cardRow)) {
    api_error('Card non trovata', 404);
}
$card = $cardRow[0];

$owner      = (int) ($card['_utente']          ?? 0);
$associated = (int) ($card['_utente_associato'] ?? 0);
if ($owner !== $userId && $associated !== $userId) {
    api_error('Non autorizzato', 403);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = api_body();
    $contactData = $body['contact'] ?? null;
    if ($contactData === null) {
        api_error('Dati contatto mancanti');
    }
    $json = json_encode($contactData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $neutralCards->saveContactToCards($realId, $json);
}

$id_contatto = $neutralCards->getContactFromCards($realId);
$raw         = $id_contatto ? $neutralCards->getDataFromContact($id_contatto) : array();

// anagrafica is a JSON object ({}), everything else is a JSON array ([])
$contact = array();
if (!empty($raw['anagrafica'])) {
    $dec = json_decode($raw['anagrafica'], false);
    $contact['anagrafica'] = ($dec && is_object($dec)) ? $dec : new stdClass();
} else {
    $contact['anagrafica'] = new stdClass();
}
$array_types = array('email', 'telefono', 'indirizzo', 'social', 'links', 'extra');
foreach ($array_types as $t) {
    if (!empty($raw[$t])) {
        $dec = json_decode($raw[$t], false);
        $contact[$t] = ($dec && is_array($dec)) ? $dec : array();
    } else {
        $contact[$t] = array();
    }
}

api_success(array(
    'identificativo' => $realId,
    'contact'        => $contact,
));
