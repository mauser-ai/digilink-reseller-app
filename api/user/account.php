<?php
require_once __DIR__ . '/_base.php';

$userId    = api_validateToken($mydb);
$userClass = new app_User($mydb);
$info      = $userClass->getUserInfo($userId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body     = api_body();
    $nome     = $mydb->escape(trim((string) ($body['nome']     ?? '')));
    $cognome  = $mydb->escape(trim((string) ($body['cognome']  ?? '')));
    $telefono = $mydb->escape(trim((string) ($body['telefono'] ?? '')));
    $prefisso = $mydb->escape(trim((string) ($body['prefisso_telefono'] ?? '')));

    $mydb->query("UPDATE utenti SET nome='$nome', cognome='$cognome', telefono='$telefono', prefisso_telefono='$prefisso' WHERE id='$userId'");
    $info = $userClass->getUserInfo($userId);
}

api_success(array(
    'user' => array(
        'id'                => (int)    $userId,
        'email'             => (string) ($info['email']             ?? ''),
        'nome'              => (string) ($info['nome']              ?? ''),
        'cognome'           => (string) ($info['cognome']           ?? ''),
        'telefono'          => (string) ($info['telefono']          ?? ''),
        'prefisso_telefono' => (string) ($info['prefisso_telefono'] ?? ''),
        'codice_fiscale'    => (string) ($info['codice_fiscale']    ?? ''),
        'ragione_sociale'   => (string) ($info['ragione_sociale']   ?? ''),
        'tipologia'         => (int)    ($info['_tipologia_utente'] ?? 0),
    ),
));
