<?php
require_once '../includes/db.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id']) || (empty($_SESSION['is_planner']) && empty($_SESSION['is_admin']))) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Zugriff verweigert']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Methode nicht erlaubt']);
    exit;
}

$csrfToken    = $_POST['csrf_token']    ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';
if (!$sessionToken || !hash_equals($sessionToken, $csrfToken)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'CSRF-Fehler']);
    exit;
}

$user_id  = (int)$_SESSION['user_id'];
$file_id  = (int)($_POST['file_id']  ?? 0);
$order_id = (int)($_POST['order_id'] ?? 0);

if (!$file_id || !$order_id) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Ungültige Parameter']);
    exit;
}

// Datei laden + prüfen ob sie zu dieser Bestellung gehört
$stmt = $pdo->prepare("SELECT id, filename FROM order_files WHERE id = ? AND order_id = ?");
$stmt->execute([$file_id, $order_id]);
$file = $stmt->fetch();

if (!$file) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Datei nicht gefunden']);
    exit;
}

// Planer-Berechtigung für die Route dieser Bestellung prüfen
if (empty($_SESSION['is_admin'])) {
    $chk = $pdo->prepare("
        SELECT COUNT(*) FROM orders o
        JOIN user_route_permissions urp ON urp.route_id = o.route_id AND urp.user_id = ? AND urp.can_plan = 1
        WHERE o.id = ?
    ");
    $chk->execute([$user_id, $order_id]);
    if (!$chk->fetchColumn()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Keine Berechtigung für diese Bestellung']);
        exit;
    }
}

// Löschen
$pdo->prepare("DELETE FROM order_files WHERE id = ? AND order_id = ?")->execute([$file_id, $order_id]);

$path = UPLOAD_DIR . $file['filename'];
if (file_exists($path)) {
    unlink($path);
}

echo json_encode(['ok' => true]);
exit;
