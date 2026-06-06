<?php
/**
 * Railsky → TrassenFlix: Dokument/Datei an Bestellung anhängen.
 *
 * POST /api/admin/receive_document.php?admin_token=TOKEN
 * Multipart/form-data: order_id (int), file (binary)
 */
require_once '../../includes/db.php';
require_once '_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Nur POST erlaubt']);
    exit;
}

$orderId = (int)($_POST['order_id'] ?? 0);
if (!$orderId) {
    http_response_code(400);
    echo json_encode(['error' => 'Fehlende order_id']);
    exit;
}

$orderStmt = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND deleted_at IS NULL");
$orderStmt->execute([$orderId]);
if (!$orderStmt->fetch()) {
    http_response_code(404);
    echo json_encode(['error' => 'Bestellung nicht gefunden']);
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

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

$filename = 'order_' . $orderId . '_railsky_' . bin2hex(random_bytes(6)) . '.' . $ext;
$target   = UPLOAD_DIR . $filename;

if (!move_uploaded_file($file['tmp_name'], $target)) {
    http_response_code(500);
    echo json_encode(['error' => 'Datei konnte nicht gespeichert werden']);
    exit;
}

$origName = basename($file['name']);
$pdo->prepare("INSERT INTO order_files (order_id, filename, original_name, uploaded_by, uploaded_at) VALUES (?, ?, ?, 'railsky', NOW())")
    ->execute([$orderId, $filename, $origName]);

$fileId = (int)$pdo->lastInsertId();

echo json_encode(['success' => true, 'file_id' => $fileId, 'original_name' => $origName]);
