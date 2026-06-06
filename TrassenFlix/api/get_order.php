<?php
require_once '../includes/db.php';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    http_response_code(403);
    echo "Zugriff verweigert (kein Token).";
    exit;
}

// Token prüfen inkl. Ablaufdatum
$stmt = $pdo->prepare("
    SELECT u.id AS user_id, u.is_planner, u.company_id
    FROM api_tokens t
    INNER JOIN users u ON t.user_id = u.id
    WHERE t.token = ? AND (t.expires_at IS NULL OR t.expires_at > NOW())
");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user['is_planner'] !== 1) {
    http_response_code(403);
    echo json_encode(['error' => 'Zugriff verweigert']);
    exit;
}

$company_id = $user['company_id'];

// Parameter auslesen
$trainNumber   = $_GET['train_number']   ?? '';
$operationDate = $_GET['operation_date'] ?? ''; // Format: YYYY-MM-DD

if (empty($trainNumber) || empty($operationDate)) {
    http_response_code(400);
    echo "0";
    exit;
}

// Prüfen ob Bestellung existiert – firmenbegrenzt, Datum in order_trassen
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM orders o
    INNER JOIN users u ON o.user_id = u.id
    WHERE o.train_number = ?
      AND EXISTS (SELECT 1 FROM order_trassen ot WHERE ot.order_id = o.id AND ot.operation_date = ? AND ot.is_cancelled = 0)
      AND u.company_id = ?
");
$stmt->execute([$trainNumber, $operationDate, $company_id]);
$count = $stmt->fetchColumn();

echo ($count > 0) ? "1" : "0";
