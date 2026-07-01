<?php
require_once __DIR__ . '/_base.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_error('Metodo non consentito', 405);
}

$body = api_body();
$email    = trim((string) ($body['email']    ?? ''));
$password = trim((string) ($body['password'] ?? ''));

if ($email === '' || $password === '') {
    api_error('Email e password sono obbligatori');
}

$userClass   = new app_User($mydb);
$loginResult = $userClass->login($email, $password);

if (empty($loginResult['response'])) {
    api_error('Credenziali non valide', 401);
}

$user     = $loginResult['user'];
$userId   = (int) $user['id'];
$tipologia = (int) ($user['_tipologia_utente'] ?? 0);

$token = api_createToken($mydb, $userId);

api_success(array(
    'token' => $token,
    'user'  => array(
        'id'               => $userId,
        'email'            => (string) ($user['email']            ?? ''),
        'nome'             => (string) ($user['nome']             ?? ''),
        'cognome'          => (string) ($user['cognome']          ?? ''),
        'ragione_sociale'  => (string) ($user['ragione_sociale']  ?? ''),
        'partita_iva'      => (string) ($user['partita_iva']      ?? ''),
        'tipologia'        => $tipologia,
    ),
));
