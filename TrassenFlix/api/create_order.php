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

$token_user_id = $user['user_id'];
$company_id    = $user['company_id'];

// Eingabedaten
$input = json_decode(file_get_contents('php://input'), true);

$user_id               = isset($input['user_id']) ? (int)$input['user_id'] : 0;
$route_id              = isset($input['route_id']) ? (int)$input['route_id'] : 0;
$departure_location_id = isset($input['departure_location_id']) ? (int)$input['departure_location_id'] : 0;
$departure_time        = isset($input['departure_time']) ? $input['departure_time'].":00" : null;
$arrival_location_id   = isset($input['arrival_location_id']) ? (int)$input['arrival_location_id'] : 0;
$arrival_time          = isset($input['arrival_time']) ? $input['arrival_time'].":00" : null;
$operation_date        = $input['operation_date'] ?? null;
$train_number          = isset($input['train_number']) ? (int)$input['train_number'] : null;
$status                = $input['status'] ?? 'bearbeitet';

$allowedStatuses = ['bearbeitet', 'angeboten', 'angenommen', 'abgelehnt', 'storniert'];

$missing_fields = [];
if (!$user_id)               $missing_fields[] = 'user_id';
if (!$route_id)              $missing_fields[] = 'route_id';
if (!$departure_location_id) $missing_fields[] = 'departure_location_id';
if (!$arrival_location_id)   $missing_fields[] = 'arrival_location_id';
if (!$departure_time)        $missing_fields[] = 'departure_time';
if (!$arrival_time)          $missing_fields[] = 'arrival_time';
if (!$operation_date)        $missing_fields[] = 'operation_date';

if (count($missing_fields) > 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Pflichtfelder fehlen', 'missing_fields' => $missing_fields]);
    exit;
}

if (!in_array($status, $allowedStatuses)) {
    http_response_code(400);
    echo json_encode(['error' => 'Ungültiger Status']);
    exit;
}

// user_id muss zur Firma des Token-Inhabers gehören
$userCheck = $pdo->prepare("SELECT id FROM users WHERE id = ? AND company_id = ?");
$userCheck->execute([$user_id, $company_id]);
if (!$userCheck->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'user_id gehört nicht zur eigenen Firma']);
    exit;
}

// operation_date normalisieren → Array von Datumstrings
if (is_array($operation_date)) {
    $dates = array_map(fn($d) => date('Y-m-d', strtotime($d)), $operation_date);
} else {
    $decoded = json_decode($operation_date, true);
    $dates   = is_array($decoded) ? $decoded : [date('Y-m-d', strtotime($operation_date))];
}
sort($dates);

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("
        INSERT INTO orders (user_id, route_id, departure_location_id, departure_time, arrival_location_id, arrival_time, train_number, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $user_id, $route_id, $departure_location_id, $departure_time,
        $arrival_location_id, $arrival_time, $train_number
    ]);
    $order_id = $pdo->lastInsertId();

    $stmtTrasse = $pdo->prepare("INSERT INTO order_trassen (order_id, operation_date) VALUES (?, ?)");
    foreach ($dates as $d) {
        $stmtTrasse->execute([$order_id, $d]);
    }

    $pdo->prepare("INSERT INTO order_statuses (order_id, status, changed_by, changed_at) VALUES (?, ?, ?, NOW())")
        ->execute([$order_id, $status, $token_user_id]);

    $pdo->commit();
    triggerWebhooks('order.placed', $order_id);

    echo json_encode(['success' => true, 'order_id' => $order_id, 'status' => $status, 'dates' => $dates]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Interner Fehler']);
}
