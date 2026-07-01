<?php
require_once __DIR__ . '/_base.php';

$resellerId = api_validateToken($mydb);
$userClass = new app_User($mydb);
$logic = new app_ResellerLogic($mydb);

$userInfo = $userClass->getUserInfo($resellerId);
$billingStatus = $logic->getResellerBillingRequirementStatus($resellerId);
$settlements = $logic->listSettlements($resellerId);
$paymentMethods = $logic->listPaymentMethods($resellerId);
$publicLink = $logic->getPublicRequestLink($resellerId);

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

$settlementsMapped = array();
foreach (array_slice($settlements, 0, 12) as $s) {
    $settlementsMapped[] = array(
        'month_key' => (string) ($s['month_key'] ?? ''),
        'gross_total' => (float) ($s['gross_total'] ?? 0),
        'discount_amount' => (float) ($s['discount_amount'] ?? 0),
        'net_due_company' => (float) ($s['net_due_company'] ?? 0),
        'reseller_margin' => (float) ($s['reseller_margin'] ?? 0),
        'total_cards' => (int) ($s['total_cards'] ?? 0),
        'discount_percent' => (float) ($s['discount_percent'] ?? 0),
        'status' => (string) ($s['status'] ?? ''),
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = api_body();
    $nome            = addslashes(trim((string) ($body['nome']            ?? '')));
    $cognome         = addslashes(trim((string) ($body['cognome']         ?? '')));
    $telefono        = addslashes(trim((string) ($body['telefono']        ?? '')));
    $ragione_sociale = addslashes(trim((string) ($body['ragione_sociale'] ?? '')));
    $partita_iva     = addslashes(trim((string) ($body['partita_iva']     ?? '')));
    $pec             = addslashes(trim((string) ($body['pec']             ?? '')));
    $sdi             = addslashes(trim((string) ($body['sdi']             ?? '')));

    $mydb->query("UPDATE utenti SET
        nome             = '$nome',
        cognome          = '$cognome',
        telefono         = '$telefono',
        ragione_sociale  = '$ragione_sociale',
        partita_iva      = '$partita_iva',
        pec              = '$pec',
        sdi              = '$sdi'
    WHERE id = '$resellerId'");

    if ($ragione_sociale !== '') {
        $mydb->query("DELETE FROM reseller_public_slugs WHERE reseller_id = '$resellerId'");
        $logic->getOrCreatePublicRequestSlug($resellerId);
    }

    api_success(array(), 'Dati aggiornati con successo');
}

api_success(array(
    'user' => array(
        'id' => $resellerId,
        'email' => (string) ($userInfo['email'] ?? ''),
        'nome' => (string) ($userInfo['nome'] ?? ''),
        'cognome' => (string) ($userInfo['cognome'] ?? ''),
        'ragione_sociale' => (string) ($userInfo['ragione_sociale'] ?? ''),
        'partita_iva' => (string) ($userInfo['partita_iva'] ?? ''),
        'pec' => (string) ($userInfo['pec'] ?? ''),
        'sdi' => (string) ($userInfo['sdi'] ?? ''),
        'telefono' => (string) ($userInfo['telefono'] ?? ''),
    ),
    'billing_complete' => !empty($billingStatus['complete']),
    'billing_message' => (string) ($billingStatus['message'] ?? ''),
    'payment_methods' => $pmMapped,
    'public_link' => $publicLink,
    'settlements' => $settlementsMapped,
));
