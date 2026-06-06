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
    SELECT u.id AS user_id, u.can_order, u.is_planner, u.is_admin, u.company_id, u.order_all_routes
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
$method      = $_SERVER['REQUEST_METHOD'];

// ─── GET: Einzelne Bestellung ─────────────────────────────────────────────────
if ($method === 'GET') {
    $order_id = (int)($_GET['id'] ?? 0);
    if (!$order_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Parameter id fehlt']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT o.id, r.name AS route,
               COALESCE(rl1.name, 'Unbekannt') AS departure,
               COALESCE(rl2.name, 'Unbekannt') AS arrival,
               ot_first.departure_time, ot_first.arrival_time, ot_first.train_number,
               o.created_at, u2.username AS ordered_by
        FROM orders o
        INNER JOIN users u  ON o.user_id  = u.id
        INNER JOIN users u2 ON o.user_id  = u2.id
        INNER JOIN routes r ON o.route_id = r.id
        LEFT JOIN order_trassen ot_first ON ot_first.id = (
            SELECT MIN(id) FROM order_trassen WHERE order_id = o.id
        )
        LEFT JOIN route_locations rl1 ON rl1.id = ot_first.departure_location_id
        LEFT JOIN route_locations rl2 ON rl2.id = ot_first.arrival_location_id
        WHERE o.id = ? AND u.company_id = ?
    ");
    $stmt->execute([$order_id, $company_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        http_response_code(404);
        echo json_encode(['error' => 'Bestellung nicht gefunden']);
        exit;
    }

    // Besteller darf nur eigene Bestellungen abrufen
    if (!$is_elevated) {
        $ownerCheck = $pdo->prepare("SELECT user_id FROM orders WHERE id = ?");
        $ownerCheck->execute([$order_id]);
        if ((int)$ownerCheck->fetchColumn() !== (int)$authUser['user_id']) {
            http_response_code(403);
            echo json_encode(['error' => 'Zugriff verweigert']);
            exit;
        }
    }

    // Trassen laden
    $tStmt = $pdo->prepare("SELECT operation_date, is_cancelled, is_rejected, planner_note FROM order_trassen WHERE order_id = ? ORDER BY operation_date");
    $tStmt->execute([$order_id]);
    $trassen       = $tStmt->fetchAll(PDO::FETCH_ASSOC);
    $activeDates   = array_values(array_map(fn($t) => $t['operation_date'], array_filter($trassen, fn($t) => !$t['is_cancelled'])));
    $rejectedDates = array_values(array_map(fn($t) => $t['operation_date'], array_filter($trassen, fn($t) => $t['is_rejected'] && !$t['is_cancelled'])));

    // Status-Verlauf
    $histStmt = $pdo->prepare("
        SELECT os.status, os.changed_at, os.comment, u.username AS changed_by
        FROM order_statuses os
        LEFT JOIN users u ON os.changed_by = u.id
        WHERE os.order_id = ?
        ORDER BY os.changed_at ASC
    ");
    $histStmt->execute([$order_id]);
    $history = $histStmt->fetchAll(PDO::FETCH_ASSOC);

    // Dynamische Feldwerte
    $fieldDefs = $pdo->query("SELECT id, label FROM form_fields ORDER BY field_order")->fetchAll(PDO::FETCH_KEY_PAIR);
    $fvStmt = $pdo->prepare("SELECT form_field_id, value FROM order_field_values WHERE order_id = ?");
    $fvStmt->execute([$order_id]);
    $fieldValues = [];
    foreach ($fvStmt->fetchAll() as $row) {
        $label = $fieldDefs[$row['form_field_id']] ?? (string)$row['form_field_id'];
        $fieldValues[$label] = $row['value'];
    }

    echo json_encode([
        'id'             => (int)$order['id'],
        'route'          => $order['route'],
        'departure'      => $order['departure'],
        'arrival'        => $order['arrival'],
        'departure_time' => $order['departure_time'] ? substr($order['departure_time'], 0, 5) : null,
        'arrival_time'   => $order['arrival_time']   ? substr($order['arrival_time'],   0, 5) : null,
        'train_number'   => $order['train_number'] !== null ? (int)$order['train_number'] : null,
        'operation_dates'=> $activeDates,
        'rejected_dates' => $rejectedDates,
        'ordered_by'     => $order['ordered_by'],
        'created_at'     => $order['created_at'],
        'field_values'   => (object)$fieldValues,
        'status_history' => array_map(fn($h) => [
            'status'     => $h['status'],
            'changed_by' => $h['changed_by'],
            'changed_at' => $h['changed_at'],
            'comment'    => $h['comment'] ?? '',
        ], $history),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// ─── POST: Neue Bestellung aufgeben ───────────────────────────────────────────
if ($method === 'POST') {
    if (!$authUser['can_order'] && !$authUser['is_admin']) {
        http_response_code(403);
        echo json_encode(['error' => 'Keine Bestell-Berechtigung']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['error' => 'Ungültiges JSON']);
        exit;
    }

    $route_id              = isset($input['route_id'])              ? (int)$input['route_id']              : 0;
    $departure_location_id = isset($input['departure_location_id']) ? (int)$input['departure_location_id'] : 0;
    $arrival_location_id   = isset($input['arrival_location_id'])   ? (int)$input['arrival_location_id']   : 0;
    $departure_time        = isset($input['departure_time'])        ? $input['departure_time'] . ':00'      : null;
    $arrival_time          = isset($input['arrival_time'])          ? $input['arrival_time'] . ':00'        : null;
    $operation_date_raw    = $input['operation_date']               ?? null;
    $train_number          = isset($input['train_number'])          ? (int)$input['train_number']           : null;
    $no_offer              = !empty($input['no_offer'])             ? 1                                     : 0;
    $field_values_input    = is_array($input['field_values'] ?? null) ? $input['field_values'] : [];

    $missing = [];
    if (!$route_id)              $missing[] = 'route_id';
    if (!$departure_location_id) $missing[] = 'departure_location_id';
    if (!$arrival_location_id)   $missing[] = 'arrival_location_id';
    if (!$departure_time)        $missing[] = 'departure_time';
    if (!$arrival_time)          $missing[] = 'arrival_time';
    if (!$operation_date_raw)    $missing[] = 'operation_date';

    if (!empty($missing)) {
        http_response_code(400);
        echo json_encode(['error' => 'Pflichtfelder fehlen', 'missing_fields' => $missing]);
        exit;
    }

    // operation_date normalisieren → JSON-Array
    if (is_array($operation_date_raw)) {
        $dates = array_map(fn($d) => date('Y-m-d', strtotime($d)), $operation_date_raw);
    } else {
        $decoded = json_decode($operation_date_raw, true);
        $dates   = is_array($decoded) ? $decoded : [date('Y-m-d', strtotime($operation_date_raw))];
    }
    sort($dates);
    $operation_date_json = json_encode($dates);

    // Strecken-Berechtigung prüfen (außer Admins)
    if (!$authUser['is_admin']) {
        if (empty($authUser['order_all_routes'])) {
            $permCheck = $pdo->prepare("SELECT can_order FROM user_route_permissions WHERE user_id = ? AND route_id = ?");
            $permCheck->execute([$authUser['user_id'], $route_id]);
            $perm = $permCheck->fetch();
            if (!$perm || !$perm['can_order']) {
                http_response_code(403);
                echo json_encode(['error' => 'Keine Berechtigung für diese Strecke']);
                exit;
            }
        }
    }

    // Strecke und Orte gehören zur Route validieren
    $routeCheck = $pdo->prepare("SELECT id FROM routes WHERE id = ?");
    $routeCheck->execute([$route_id]);
    if (!$routeCheck->fetch()) {
        http_response_code(400);
        echo json_encode(['error' => 'Strecke nicht gefunden']);
        exit;
    }
    $locCheck = $pdo->prepare("SELECT id FROM route_locations WHERE id IN (?,?) AND route_id = ?");
    $locCheck->execute([$departure_location_id, $arrival_location_id, $route_id]);
    if ($locCheck->rowCount() < 2) {
        http_response_code(400);
        echo json_encode(['error' => 'Abfahrts- oder Ankunftsort gehört nicht zur gewählten Strecke']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, route_id, departure_location_id, departure_time,
                                arrival_location_id, arrival_time, train_number, no_offer, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $authUser['user_id'], $route_id, $departure_location_id, $departure_time,
            $arrival_location_id, $arrival_time, $train_number, $no_offer
        ]);
        $order_id = $pdo->lastInsertId();

        $stmtTrasse = $pdo->prepare("INSERT INTO order_trassen (order_id, operation_date) VALUES (?, ?)");
        foreach ($dates as $d) {
            $stmtTrasse->execute([$order_id, $d]);
        }

        $pdo->prepare("INSERT INTO order_statuses (order_id, status, changed_by, changed_at) VALUES (?, 'bestellt', ?, NOW())")
            ->execute([$order_id, $authUser['user_id']]);

        // Dynamische Feldwerte speichern (key = form_field_id)
        if (!empty($field_values_input)) {
            $fvStmt = $pdo->prepare("INSERT INTO order_field_values (order_id, form_field_id, value) VALUES (?,?,?)");
            foreach ($field_values_input as $field_id => $value) {
                $fvStmt->execute([$order_id, (int)$field_id, (string)$value]);
            }
        }

        $pdo->commit();
        triggerWebhooks('order.placed', $order_id);

        http_response_code(201);
        echo json_encode([
            'success'  => true,
            'order_id' => $order_id,
            'status'   => 'bestellt',
            'dates'    => $dates,
        ], JSON_UNESCAPED_UNICODE);

    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Interner Fehler']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Methode nicht erlaubt. Erlaubt: GET, POST']);
