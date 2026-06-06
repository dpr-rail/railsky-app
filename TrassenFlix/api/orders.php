<?php
require_once '../includes/db.php';
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Nicht eingeloggt']);
    exit;
}

$userId  = $_SESSION['user_id'];
$isAdmin = !empty($_SESSION['is_admin']);
$method  = $_SERVER['REQUEST_METHOD'];

// GET: Bestellung abrufen
if ($method === 'GET') {
    $orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if (!$orderId) {
        http_response_code(400);
        echo json_encode(['error' => 'Bestellungs-ID fehlt']);
        exit;
    }

    if ($isAdmin) {
        $stmt = $pdo->prepare("SELECT o.*, u.username FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ? AND o.deleted_at IS NULL");
        $stmt->execute([$orderId]);
    } else {
        $stmt = $pdo->prepare("SELECT o.*, u.username FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ? AND o.user_id = ? AND o.deleted_at IS NULL");
        $stmt->execute([$orderId, $userId]);
    }
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        http_response_code(404);
        echo json_encode(['error' => 'Bestellung nicht gefunden']);
        exit;
    }

    // Status-Verlauf anhängen
    $sStmt = $pdo->prepare("SELECT status, changed_at, changed_by FROM order_statuses WHERE order_id = ? ORDER BY changed_at ASC");
    $sStmt->execute([$orderId]);
    $order['status_history'] = $sStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($order);
    exit;
}

// Andere Methoden nicht erlaubt (Bestellungen werden über shop/cart.php aufgegeben)
http_response_code(405);
echo json_encode(['error' => 'Methode nicht erlaubt']);
exit;
