<?php
require_once __DIR__ . '/_base.php';

$userId       = api_validateToken($mydb);
$userClass    = new app_User($mydb);
$neutralCards = new app_NeutralCards($mydb);
$orderClass   = new app_Order($mydb);

function buildCardItem($row, $neutralCards, $orderClass, $mydb) {
    $identificativo = (string) ($row['identificativo'] ?? '');
    $id_contatto    = $neutralCards->getContactFromCards($identificativo);
    $contactData    = $id_contatto ? $neutralCards->getDataFromContact($id_contatto) : array();

    $nome_display = '';
    if (!empty($contactData['anagrafica'])) {
        $ana = json_decode($contactData['anagrafica'], true);
        $nome_display = trim(($ana['nome'] ?? '') . ' ' . ($ana['cognome'] ?? ''));
        if ($nome_display === '' && !empty($ana['azienda'])) {
            $nome_display = $ana['azienda'];
        }
    }

    $typecard    = $orderClass->getCardType((int) ($row['_ordine'] ?? 0));
    $order_info  = $orderClass->getOrderInfo((int) ($row['_ordine'] ?? 0));
    $order_num   = $order_info['numero_ordine'] ?? '';

    $type_label = 'Neutro';
    if ($typecard == 2) $type_label = 'Logo';
    if ($typecard == 3) $type_label = 'Personalizzata';

    $is_linked = ($row['_utente_associato'] !== null && $row['_utente_associato'] !== '');

    return array(
        'identificativo'   => $identificativo,
        'nome_display'     => $nome_display,
        'tipo'             => $type_label,
        'is_linked'        => $is_linked,
        'order_number'     => (string) $order_num,
    );
}

$mycards_raw  = $userClass->getUserCardsAll($userId, 'mycards', 0);
$mycards      = array();
foreach ((array) $mycards_raw as $row) {
    $mycards[] = buildCardItem($row, $neutralCards, $orderClass, $mydb);
}

$waiting_raw  = $userClass->getUserCardsAll($userId, 'waiting', 0);
$waiting      = array();
foreach ((array) $waiting_raw as $row) {
    $waiting[] = array(
        'numero_ordine' => (string) ($row['numero'] ?? ''),
        'quantita'      => (int)    ($row['qt']     ?? 0),
    );
}

$admins     = $userClass->getAdmins($userId);
$assoc_groups = array();
foreach ((array) $admins as $admin) {
    $admin_id   = (int) ($admin['_utente'] ?? 0);
    $adminInfo  = $userClass->getUserInfo($admin_id);
    $admin_name = !empty($adminInfo['ragione_sociale'])
        ? $adminInfo['ragione_sociale']
        : trim(($adminInfo['nome'] ?? '') . ' ' . ($adminInfo['cognome'] ?? ''));

    $assoc_cards_raw = $userClass->getUserCardsAll($userId, 'assoc', $admin_id);
    $assoc_cards     = array();
    foreach ((array) $assoc_cards_raw as $row) {
        $assoc_cards[] = buildCardItem($row, $neutralCards, $orderClass, $mydb);
    }

    if (!empty($assoc_cards)) {
        $assoc_groups[] = array(
            'admin_name' => $admin_name,
            'cards'      => $assoc_cards,
        );
    }
}

api_success(array(
    'mycards'      => $mycards,
    'waiting'      => $waiting,
    'assoc_groups' => $assoc_groups,
));
