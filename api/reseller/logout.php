<?php
require_once __DIR__ . '/_base.php';

$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? (apache_request_headers()['Authorization'] ?? '');
if (!empty($authHeader) && strpos($authHeader, 'Bearer ') === 0) {
    $token = substr($authHeader, 7);
    $token = preg_replace('/[^a-f0-9]/', '', $token);
    if (strlen($token) === 64) {
        $mydb->query("DELETE FROM app_tokens WHERE token = '$token'");
    }
}

api_success(array(), 'Logout effettuato');
