<?php
/**
 * Kunde löscht eigene Datei aus einer Bestellung.
 * POST /api/delete_order_file.php  JSON: {file_id, order_id}
 */
session_start();
require_once '../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Nicht eingeloggt']);
    exit;
}

$input   = json_decode(file_get_contents('php://input'), true) ?? [];
$fileId  = (int)($input['file_id']  ?? 0);
$orderId = (int)($input['order_id'] ?? 0);

if (!$fileId || !$orderId) {
    http_response_code(400);
    echo json_encode(['error' => 'Fehlende Parameter']);
    exit;
}

// Bestellung gehört dem User?
$orderStmt = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
$orderStmt->execute([$orderId, $_SESSION['user_id']]);
if (!$orderStmt->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Kein Zugriff']);
    exit;
}

// Datei gehört der Bestellung und wurde vom Kunden hochgeladen?
$fileStmt = $pdo->prepare("SELECT filename FROM order_files WHERE id = ? AND order_id = ? AND uploaded_by = 'customer'");
$fileStmt->execute([$fileId, $orderId]);
$fileRow = $fileStmt->fetch();

if (!$fileRow) {
    http_response_code(404);
    echo json_encode(['error' => 'Datei nicht gefunden oder keine Berechtigung']);
    exit;
}

$path = UPLOAD_DIR . $fileRow['filename'];
if (file_exists($path)) {
    unlink($path);
}

$pdo->prepare("DELETE FROM order_files WHERE id = ?")->execute([$fileId]);

echo json_encode(['success' => true]);
