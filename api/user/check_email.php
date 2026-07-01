<?php
// Public endpoint — no token required.
// Returns the tipologia for the given email so the app can adapt its branding before login.
require_once __DIR__ . '/_base.php';

$email = trim($_GET['email'] ?? '');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    api_success(['tipologia' => null]);
}

// FILTER_VALIDATE_EMAIL guarantees no injectionable chars; addslashes for belt-and-suspenders.
$safe = addslashes($email);
$rows = $mydb->get_results(
    "SELECT _tipologia_utente FROM utenti WHERE email = '$safe' AND attivo = 1 LIMIT 1"
);

if (empty($rows)) {
    api_success(['tipologia' => null]);
}

api_success(['tipologia' => (int) $rows[0]['_tipologia_utente']]);
