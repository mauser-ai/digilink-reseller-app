<?php
require_once __DIR__ . '/_base.php';

$resellerId = api_validateToken($mydb);
$logic = new app_ResellerLogic($mydb);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_error('Metodo non consentito', 405);
}

// Stock neutre disponibili (non ancora vendute al cliente)
$neutralStock = $logic->getNeutralStockAvailable($resellerId);

// Totale neutre assegnate al rivenditore
$hasRivenditore = (bool) $mydb->get_var("SHOW COLUMNS FROM gestione_cards LIKE '_rivenditore'");
$resellerCol    = $hasRivenditore ? "_rivenditore" : "_utente";
$totalNeutral   = (int) $mydb->get_var(
    "SELECT COUNT(id) FROM gestione_cards
     WHERE _card = 1 AND $resellerCol = '$resellerId'"
);
$soldNeutral = max(0, $totalNeutral - $neutralStock);

// Ultimi rifornimenti ricevuti dagli admin
$movements = array();
if ($mydb->get_var("SHOW TABLES LIKE 'reseller_neutral_stock_movements'")) {
    $rawMovements = $mydb->get_results(
        "SELECT id, qty, reference_code, ddt_code, delivery_type, notes, created_at
         FROM reseller_neutral_stock_movements
         WHERE reseller_id = '$resellerId'
           AND movement_type = 'assign'
           AND qty > 0
         ORDER BY created_at DESC, id DESC
         LIMIT 20"
    );
    foreach ($rawMovements as $m) {
        $movements[] = array(
            'id'            => (int)    ($m['id']            ?? 0),
            'qty'           => (int)    ($m['qty']           ?? 0),
            'reference'     => (string) ($m['reference_code'] ?? ''),
            'ddt_code'      => (string) ($m['ddt_code']      ?? ''),
            'delivery_type' => (string) ($m['delivery_type'] ?? 'shipment'),
            'notes'         => (string) ($m['notes']         ?? ''),
            'date'          => (string) ($m['created_at']    ?? ''),
        );
    }
}

// Card neutre già vendute ai clienti (assegnate automaticamente dalla piattaforma)
$soldCards = array();
$rawSold = $mydb->get_results(
    "SELECT gc.identificativo, gc.reseller_assigned_at,
            o.codice AS order_code, o.created_at AS sold_at,
            u.user_email AS customer_email
     FROM gestione_cards gc
     LEFT JOIN ordini o ON o.id = gc._ordine
     LEFT JOIN wp_users u ON u.ID = gc._utente_associato
     WHERE gc._card = 1
       AND gc.$resellerCol = '$resellerId'
       AND gc._utente_associato IS NOT NULL
       AND gc._utente_associato != '0'
     ORDER BY gc.reseller_assigned_at DESC, gc.id DESC
     LIMIT 30"
);
foreach ($rawSold as $r) {
    $soldCards[] = array(
        'identifier'     => (string) ($r['identificativo']  ?? ''),
        'order_code'     => (string) ($r['order_code']      ?? ''),
        'customer_email' => (string) ($r['customer_email']  ?? ''),
        'sold_at'        => (string) ($r['sold_at'] ?: ($r['reseller_assigned_at'] ?? '')),
    );
}

api_success(array(
    'neutral_stock'    => $neutralStock,
    'total_neutral'    => $totalNeutral,
    'sold_neutral'     => $soldNeutral,
    'supply_movements' => $movements,
    'sold_cards'       => $soldCards,
));
