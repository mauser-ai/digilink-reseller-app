<?php
require_once __DIR__ . '/_base.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_error('Metodo non consentito', 405);
}

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (empty($authHeader)) {
    $authHeader = apache_request_headers()['Authorization'] ?? '';
}
if (!empty($authHeader) && strpos($authHeader, 'Bearer ') === 0) {
    $token = substr($authHeader, 7);
    $token = preg_replace('/[^a-f0-9]/', '', $token);
    if (strlen($token) === 64) {
        $mydb->query("DELETE FROM app_tokens WHERE token = '$token'");
    }
}

api_success(array(), 'Logout effettuato');
