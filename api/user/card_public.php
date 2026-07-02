<?php
require_once __DIR__ . '/_base.php';

$neutralCards = new app_NeutralCards($mydb);

function app_optionalUserId($mydb) {
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (empty($authHeader) && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }
    if (empty($authHeader) || strpos($authHeader, 'Bearer ') !== 0) {
        return 0;
    }
    $token = preg_replace('/[^a-f0-9]/', '', substr($authHeader, 7));
    if (strlen($token) !== 64) {
        return 0;
    }
    api_ensureTokenTable($mydb);
    $rows = $mydb->get_results("SELECT user_id FROM app_tokens WHERE token = '$token' AND expires_at > NOW() LIMIT 1");
    if (empty($rows)) {
        return 0;
    }
    return (int) $rows[0]['user_id'];
}

function app_contactField($raw, $key, $defaultObject = false) {
    if (!empty($raw[$key])) {
        $decoded = json_decode($raw[$key], false);
        if ($defaultObject) {
            return ($decoded && is_object($decoded)) ? $decoded : new stdClass();
        }
        return ($decoded && is_array($decoded)) ? $decoded : array();
    }
    return $defaultObject ? new stdClass() : array();
}

$inputId = trim((string) ($_GET['id'] ?? ''));
$inputId = preg_replace('/[^a-zA-Z0-9_-]/', '', $inputId);
if ($inputId === '') {
    api_error('Identificativo card mancante');
}

$realId = $neutralCards->checkCardExist($inputId, true);
if (!$realId) {
    $realId = $neutralCards->checkCardExist($inputId);
}
if (!$realId) {
    api_error('Card non trovata', 404);
}

$rows = $mydb->get_results("SELECT * FROM gestione_cards WHERE identificativo = '$realId' LIMIT 1");
if (empty($rows)) {
    api_error('Card non trovata', 404);
}
$card = $rows[0];

$idContatto = $neutralCards->getContactFromCards($realId);
$raw = $idContatto ? $neutralCards->getDataFromContact($idContatto) : array();

$contact = array(
    'anagrafica' => app_contactField($raw, 'anagrafica', true),
    'email' => app_contactField($raw, 'email'),
    'telefono' => app_contactField($raw, 'telefono'),
    'indirizzo' => app_contactField($raw, 'indirizzo'),
    'social' => app_contactField($raw, 'social'),
    'links' => app_contactField($raw, 'links'),
    'extra' => app_contactField($raw, 'extra'),
);

$userId = app_optionalUserId($mydb);
$owner = (int) ($card['_utente'] ?? 0);
$associated = (int) ($card['_utente_associato'] ?? 0);
$canEdit = $userId > 0 && ($owner === $userId || $associated === $userId);

$tapType = (isset($_GET['qr']) && $_GET['qr']) ? 'Qr' : 'Nfc';
$cardLogger = new app_Card($mydb);
$cardLogger->log($realId, $tapType);

api_success(array(
    'identificativo' => $realId,
    'public_url' => APP_URL . '/app/card/' . $inputId,
    'can_edit' => $canEdit,
    'contact' => $contact,
));
