<?php
if (!defined('DIGILINK_API_BASE')) {
    define('DIGILINK_API_BASE', true);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../classi/classi.php';
require_once __DIR__ . '/../classi/reseller_logic.php';

function api_ensureTokenTable($mydb) {
    $mydb->query("CREATE TABLE IF NOT EXISTS app_tokens (
        id INT(11) NOT NULL AUTO_INCREMENT,
        user_id INT(11) NOT NULL,
        token VARCHAR(64) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        expires_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY token (token),
        KEY user_id (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function api_generateToken() {
    return bin2hex(random_bytes(32));
}

function api_createToken($mydb, $userId) {
    api_ensureTokenTable($mydb);
    $token = api_generateToken();
    $userId = (int) $userId;
    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
    $mydb->query("INSERT INTO app_tokens (user_id, token, expires_at) VALUES ('$userId', '$token', '$expires')");
    return $token;
}

function api_validateToken($mydb) {
    api_ensureTokenTable($mydb);
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (empty($authHeader)) {
        $authHeader = apache_request_headers()['Authorization'] ?? '';
    }
    if (empty($authHeader) || strpos($authHeader, 'Bearer ') !== 0) {
        api_error('Token mancante', 401);
    }
    $token = substr($authHeader, 7);
    $token = preg_replace('/[^a-f0-9]/', '', $token);
    if (strlen($token) !== 64) {
        api_error('Token non valido', 401);
    }
    $rows = $mydb->get_results("SELECT * FROM app_tokens WHERE token = '$token' AND expires_at > NOW() LIMIT 1");
    if (count($rows) === 0) {
        api_error('Token scaduto o non valido', 401);
    }
    $userId = (int) $rows[0]['user_id'];
    $userClass = new app_User($mydb);
    if (!$userClass->isReseller($userId)) {
        api_error('Accesso reseller non autorizzato', 403);
    }
    return $userId;
}

function api_success($data = array(), $message = '') {
    $response = array('success' => true, 'data' => $data);
    if ($message !== '') $response['message'] = $message;
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_error($message, $code = 400) {
    http_response_code($code);
    echo json_encode(array('success' => false, 'error' => $message), JSON_UNESCAPED_UNICODE);
    exit;
}

function api_body() {
    $raw = file_get_contents('php://input');
    if (empty($raw)) return array();
    $data = json_decode($raw, true);
    return is_array($data) ? $data : array();
}
