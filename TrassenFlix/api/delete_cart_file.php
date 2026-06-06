<?php
/**
 * Warenkorb-Dateianhang löschen.
 * POST /api/delete_cart_file.php   JSON: {file_id}
 */
session_start();
require_once '../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Nicht eingeloggt']);
    exit;
}

$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$fileId = (int)($input['file_id'] ?? 0);
if (!$fileId) {
    http_response_code(400);
    echo json_encode(['error' => 'Fehlende file_id']);
    exit;
}

$stmt = $pdo->prepare("SELECT filename FROM cart_files WHERE id = ? AND user_id = ?");
$stmt->execute([$fileId, (int)$_SESSION['user_id']]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'Datei nicht gefunden']);
    exit;
}

$path = UPLOAD_DIR . $row['filename'];
if (file_exists($path)) {
    unlink($path);
}
$pdo->prepare("DELETE FROM cart_files WHERE id = ?")->execute([$fileId]);

echo json_encode(['success' => true]);
