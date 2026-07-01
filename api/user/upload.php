<?php
require_once __DIR__ . '/_base.php';

$userId       = api_validateToken($mydb);
$neutralCards = new app_NeutralCards($mydb);

$cardId = $_POST['card_id'] ?? '';
$type   = $_POST['type']    ?? 'profile'; // 'profile' or 'media'

if ($cardId === '') api_error('card_id mancante');

$realId = $neutralCards->checkCardExist($cardId);
if (!$realId) api_error('Card non trovata', 404);

$cardRow = $mydb->get_results("SELECT * FROM gestione_cards WHERE identificativo = '$realId' LIMIT 1");
if (empty($cardRow)) api_error('Card non trovata', 404);
$card = $cardRow[0];

$owner      = (int) ($card['_utente']          ?? 0);
$associated = (int) ($card['_utente_associato'] ?? 0);
if ($owner !== $userId && $associated !== $userId) api_error('Non autorizzato', 403);

if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    api_error('File mancante o errore di upload');
}

$file = $_FILES['file'];
$ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

$allowedImages = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$allowedVideo  = ['mp4', 'mov', 'avi', 'mkv'];

if ($type === 'profile') {
    if (!in_array($ext, $allowedImages)) api_error('Solo immagini per la foto profilo (jpg, png, webp)');
} else {
    if (!in_array($ext, array_merge($allowedImages, $allowedVideo))) api_error('Formato non supportato');
}

// Max 10 MB
if ($file['size'] > 10 * 1024 * 1024) api_error('File troppo grande (max 10 MB)');

$uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/api/uploads/' . $realId . '/';
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) api_error('Impossibile creare la directory di upload');
}

$filename   = $type . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$targetPath = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    api_error('Errore nel salvataggio del file');
}

$url = rtrim(APP_URL, '/') . '/api/uploads/' . $realId . '/' . $filename;

api_success(['url' => $url, 'type' => $type]);
