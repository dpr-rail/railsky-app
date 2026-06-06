<?php
require_once '../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

$token = $_GET['token'] ?? '';

if (empty($token)) {
    http_response_code(403);
    echo json_encode(['error' => 'Kein Token']);
    exit;
}

// Token prüfen – Besteller (can_order) und Planer/Admin erlaubt
$stmt = $pdo->prepare("
    SELECT u.id AS user_id, u.can_order, u.is_planner, u.is_admin, u.company_id
    FROM api_tokens t
    INNER JOIN users u ON t.user_id = u.id
    WHERE t.token = ? AND (t.expires_at IS NULL OR t.expires_at > NOW())
");
$stmt->execute([$token]);
$authUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$authUser || (!$authUser['can_order'] && !$authUser['is_planner'] && !$authUser['is_admin'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Zugriff verweigert']);
    exit;
}

$company_id  = $authUser['company_id'];
$is_elevated = $authUser['is_planner'] || $authUser['is_admin'];

// Filter-Parameter
$status_filter = $_GET['status']    ?? null;
$date_from     = $_GET['date_from'] ?? null;
$date_to       = $_GET['date_to']   ?? null;
$limit         = min(200, max(1, (int)($_GET['limit'] ?? 50)));

$allowedStatuses = ['bestellt', 'bearbeitet', 'angeboten', 'angenommen', 'abgelehnt', 'storniert'];

$where  = "u.company_id = ?";
$params = [$company_id];

// Besteller sieht nur eigene Bestellungen; Planer/Admin sieht alle der Firma
if (!$is_elevated) {
    $where .= " AND o.user_id = ?";
    $params[] = $authUser['user_id'];
}

if ($status_filter && in_array($status_filter, $allowedStatuses)) {
    $where .= " AND os.status = ?";
    $params[] = $status_filter;
}
if ($date_from) {
    $where .= " AND EXISTS (SELECT 1 FROM order_trassen ot WHERE ot.order_id = o.id AND ot.is_cancelled = 0 AND ot.operation_date >= ?)";
    $params[] = $date_from;
}
if ($date_to) {
    $where .= " AND EXISTS (SELECT 1 FROM order_trassen ot WHERE ot.order_id = o.id AND ot.is_cancelled = 0 AND ot.operation_date <= ?)";
    $params[] = $date_to;
}

$ordersStmt = $pdo->prepare("
    SELECT o.id, r.name AS route,
           COALESCE(rl1.name, 'Unbekannt') AS departure,
           COALESCE(rl2.name, 'Unbekannt') AS arrival,
           ot_first.departure_time, ot_first.arrival_time, ot_first.train_number,
           o.created_at,
           u2.username AS ordered_by,
           os.status AS current_status, os.changed_at AS status_changed_at
    FROM orders o
    INNER JOIN users u  ON o.user_id  = u.id
    INNER JOIN users u2 ON o.user_id  = u2.id
    INNER JOIN routes r ON o.route_id = r.id
    LEFT JOIN order_trassen ot_first ON ot_first.id = (
        SELECT MIN(id) FROM order_trassen WHERE order_id = o.id
    )
    LEFT JOIN route_locations rl1 ON rl1.id = ot_first.departure_location_id
    LEFT JOIN route_locations rl2 ON rl2.id = ot_first.arrival_location_id
    INNER JOIN (
        SELECT order_id, status, changed_at
        FROM order_statuses
        WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id)
    ) os ON o.id = os.order_id
    WHERE $where
    ORDER BY o.created_at DESC
    LIMIT $limit
");
$ordersStmt->execute($params);
$orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

// Dynamische Feldnamen laden
$fieldDefs = $pdo->query("SELECT id, label FROM form_fields ORDER BY field_order")
                 ->fetchAll(PDO::FETCH_KEY_PAIR);

// Trassen und Feldwerte für alle geladenen Bestellungen
$orderIds = array_column($orders, 'id');
$trassenByOrder = [];
$fieldValues    = [];
if (!empty($orderIds)) {
    $in = implode(',', array_fill(0, count($orderIds), '?'));

    $tStmt = $pdo->prepare("SELECT order_id, operation_date, is_rejected, is_cancelled FROM order_trassen WHERE order_id IN ($in) ORDER BY operation_date");
    $tStmt->execute($orderIds);
    foreach ($tStmt->fetchAll(PDO::FETCH_ASSOC) as $t) {
        $trassenByOrder[$t['order_id']][] = $t;
    }

    $fvStmt = $pdo->prepare("SELECT order_id, form_field_id, value FROM order_field_values WHERE order_id IN ($in)");
    $fvStmt->execute($orderIds);
    foreach ($fvStmt->fetchAll() as $row) {
        $label = $fieldDefs[$row['form_field_id']] ?? (string)$row['form_field_id'];
        $fieldValues[$row['order_id']][$label] = $row['value'];
    }
}

$result = array_map(function ($o) use ($fieldValues, $trassenByOrder) {
    $trassen       = $trassenByOrder[$o['id']] ?? [];
    $activeDates   = array_values(array_map(fn($t) => $t['operation_date'], array_filter($trassen, fn($t) => !$t['is_cancelled'])));
    $rejectedDates = array_values(array_map(fn($t) => $t['operation_date'], array_filter($trassen, fn($t) => $t['is_rejected'] && !$t['is_cancelled'])));
    return [
        'id'                => (int)$o['id'],
        'route'             => $o['route'],
        'departure'         => $o['departure'],
        'arrival'           => $o['arrival'],
        'departure_time'    => $o['departure_time'] ? substr($o['departure_time'], 0, 5) : null,
        'arrival_time'      => $o['arrival_time']   ? substr($o['arrival_time'],   0, 5) : null,
        'train_number'      => $o['train_number'] !== null ? (int)$o['train_number'] : null,
        'operation_dates'   => $activeDates,
        'rejected_dates'    => $rejectedDates,
        'current_status'    => $o['current_status'],
        'status_changed_at' => $o['status_changed_at'],
        'ordered_by'        => $o['ordered_by'],
        'created_at'        => $o['created_at'],
        'field_values'      => (object)($fieldValues[$o['id']] ?? []),
    ];
}, $orders);

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
