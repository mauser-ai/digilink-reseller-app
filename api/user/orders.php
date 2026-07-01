<?php
require_once __DIR__ . '/_base.php';

$userId     = api_validateToken($mydb);
$orderClass = new app_Order($mydb);

$raw  = $orderClass->getAllOrders($userId);
$list = array();

foreach ((array) $raw as $v) {
    $card_type = (int) ($v['_card'] ?? 0);
    if ($card_type == 1) {
        $tipologia = 'Neutro';
    } elseif ($card_type == 2) {
        $tipologia = 'Logo';
    } else {
        $tipologia = 'Personalizzata';
    }

    $stato  = (int) ($v['stato'] ?? 0);
    $totale = (float) ($v['totale'] ?? 0);
    $totale_iva = $totale + ($totale * 0.22);

    $list[] = array(
        'id'             => (int)    ($v['id']            ?? 0),
        'numero_ordine'  => (string) ($v['numero_ordine'] ?? ''),
        'data'           => (string) ($v['data']          ?? ''),
        'quantita'       => (int)    ($v['quantita']      ?? 0),
        'tipologia'      => $tipologia,
        'stato_nome'     => (string) $orderClass->getStateName($stato),
        'stato_colore'   => (string) $orderClass->getStateColor($stato),
        'importo'        => round($totale_iva, 2),
    );
}

api_success(array('orders' => $list));
