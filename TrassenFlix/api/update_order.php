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

$input = json_decode(file_get_contents('php://input'), true);

$operation_date = $input['operation_date'] ?? null;
$train_number   = isset($input['train_number']) ? (int)$input['train_number'] : null;

if (!$operation_date || !$train_number) {
    http_response_code(400);
    echo json_encode(['error' => 'operation_date und train_number erforderlich']);
    exit;
}

$route_id              = isset($input['route_id']) ? (int)$input['route_id'] : null;
$departure_location_id = isset($input['departure_location_id']) ? (int)$input['departure_location_id'] : null;
$departure_time        = isset($input['departure_time']) ? $input['departure_time'] . ":00" : null;
$arrival_location_id   = isset($input['arrival_location_id']) ? (int)$input['arrival_location_id'] : null;
$arrival_time          = isset($input['arrival_time']) ? $input['arrival_time'] . ":00" : null;
$status                = $input['status'] ?? 'bearbeitet';
$allowedStatuses       = ['bearbeitet', 'angeboten', 'angenommen', 'abgelehnt', 'storniert'];

$operation_date = (new DateTime($operation_date))->format('Y-m-d');

// Bestellung suchen – firmenbegrenzt, Datum in order_trassen
$stmt = $pdo->prepare("
    SELECT o.id
    FROM orders o
    INNER JOIN users u ON o.user_id = u.id
    WHERE EXISTS (SELECT 1 FROM order_trassen ot WHERE ot.order_id = o.id AND ot.operation_date = ? AND ot.is_cancelled = 0)
      AND o.train_number = ?
      AND u.company_id = ?
");
$stmt->execute([$operation_date, $train_number, $company_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    http_response_code(404);
    echo json_encode(['error' => 'Bestellung nicht gefunden']);
    exit;
}

$order_id = $order['id'];

$pdo->prepare("
    UPDATE orders
    SET route_id = ?, departure_location_id = ?, departure_time = ?, arrival_location_id = ?, arrival_time = ?
    WHERE id = ?
")->execute([$route_id, $departure_location_id, $departure_time, $arrival_location_id, $arrival_time, $order_id]);

triggerWebhooks('order.modified', $order_id);

echo json_encode(['success' => true, 'order_id' => $order_id, 'status' => $status]);
