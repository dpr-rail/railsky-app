<?php
/**
 * Datei in den Warenkorb hochladen (verknüpft mit eingeloggtem User).
 * POST /api/cart_upload.php   multipart/form-data: file
 */
session_start();
require_once '../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Nicht eingeloggt']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Nur POST erlaubt']);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'Keine Datei oder Upload-Fehler']);
    exit;
}

$file = $_FILES['file'];

if ($file['size'] > UPLOAD_MAX_SIZE) {
    http_response_code(400);
    echo json_encode(['error' => 'Datei zu groß (max. ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . ' MB)']);
    exit;
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, UPLOAD_ALLOWED, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Dateityp nicht erlaubt. Erlaubt: ' . implode(', ', UPLOAD_ALLOWED)]);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$allowedMimes = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];
$mime = $finfo->file($file['tmp_name']);
if (!isset($allowedMimes[$ext]) || $mime !== $allowedMimes[$ext]) {
    http_response_code(400);
    echo json_encode(['error' => 'Dateityp stimmt nicht mit Inhalt überein']);
    exit;
}

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

$userId   = (int)$_SESSION['user_id'];
$filename = 'cart_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
$target   = UPLOAD_DIR . $filename;

if (!move_uploaded_file($file['tmp_name'], $target)) {
    http_response_code(500);
    echo json_encode(['error' => 'Datei konnte nicht gespeichert werden']);
    exit;
}

$origName = basename($file['name']);
$pdo->prepare("INSERT INTO cart_files (user_id, filename, original_name) VALUES (?, ?, ?)")
    ->execute([$userId, $filename, $origName]);

$fileId = (int)$pdo->lastInsertId();

echo json_encode(['success' => true, 'file_id' => $fileId, 'original_name' => $origName]);
