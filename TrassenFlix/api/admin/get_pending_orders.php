<?php
/**
 * GET /api/admin/get_pending_orders.php?admin_token=...&since=2026-01-01+00:00:00
 *
 * Liefert alle Bestellungen, deren Status seit `since` geändert wurde.
 * Ohne `since`: nur Bestellungen mit Status 'bestellt' (Erstabgleich).
 *
 * Authentifizierung: Admin-Token aus der settings-Tabelle (Railsky-Integration).
 */
require_once '../../includes/db.php';
require_once '_auth.php';

$since   = isset($_GET['since'])    ? trim($_GET['since'])    : null;
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($orderId) {
    // Einzelne Bestellung holen (für Reconciliation, inkl. stornierter Trassen)
    $stmt = $pdo->prepare("
        SELECT o.id, o.route_id, o.no_offer, o.created_at,
               u.company_id,
               os.status, os.changed_at
        FROM orders o
        INNER JOIN users u ON u.id = o.user_id
        INNER JOIN (
            SELECT order_id, status, changed_at
            FROM order_statuses
            WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id)
        ) os ON os.order_id = o.id
        WHERE o.deleted_at IS NULL
          AND o.id = ?
    ");
    $stmt->execute([$orderId]);
} elseif ($since) {
    $stmt = $pdo->prepare("
        SELECT o.id, o.route_id, o.no_offer, o.created_at,
               u.company_id,
               os.status, os.changed_at
        FROM orders o
        INNER JOIN users u ON u.id = o.user_id
        INNER JOIN (
            SELECT order_id, status, changed_at
            FROM order_statuses
            WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id)
        ) os ON os.order_id = o.id
        WHERE o.deleted_at IS NULL
          AND os.changed_at > ?
        ORDER BY os.changed_at ASC
    ");
    $stmt->execute([$since]);
} else {
    // Erstabgleich: nur offene Bestellungen
    $stmt = $pdo->query("
        SELECT o.id, o.route_id, o.no_offer, o.created_at,
               u.company_id,
               os.status, os.changed_at
        FROM orders o
        INNER JOIN users u ON u.id = o.user_id
        INNER JOIN (
            SELECT order_id, status, changed_at
            FROM order_statuses
            WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id)
        ) os ON os.order_id = o.id
        WHERE o.deleted_at IS NULL
          AND os.status = 'bestellt'
        ORDER BY os.changed_at ASC
    ");
}

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$result = [];
foreach ($orders as $order) {
    // Trassen mit Trip-Details laden (bei Einzelabfrage auch stornierte)
    $cancelledFilter = $orderId ? '' : 'AND ot.is_cancelled = 0';
    $tStmt = $pdo->prepare("
        SELECT ot.id, ot.operation_date, ot.is_cancelled,
               ot.departure_location_id, ot.arrival_location_id,
               ot.train_number, ot.train_type,
               ot.departure_time, ot.arrival_time, ot.no_offer,
               rl_dep.name AS departure, rl_arr.name AS arrival
        FROM order_trassen ot
        LEFT JOIN route_locations rl_dep ON rl_dep.id = ot.departure_location_id
        LEFT JOIN route_locations rl_arr ON rl_arr.id = ot.arrival_location_id
        WHERE ot.order_id = ? {$cancelledFilter}
        ORDER BY ot.operation_date
    ");
    $tStmt->execute([$order['id']]);
    $trassenRows = $tStmt->fetchAll(PDO::FETCH_ASSOC);

    // operation_dates für Rückwärtskompatibilität (flache Liste aller Daten)
    $operationDates = array_column($trassenRows, 'operation_date');

    // Stops pro Trasse laden
    $stopsStmt = $pdo->prepare("
        SELECT os.sort_order, os.arrival_time, os.departure_time, os.bemerkung,
               os.route_location_id,
               st.railsky_id AS stop_type_railsky_id, st.code AS stop_type_code
        FROM order_stops os
        LEFT JOIN stop_types st ON st.id = os.stop_type_id
        WHERE os.trasse_id = ?
        ORDER BY os.sort_order ASC
    ");

    // Trassen-Array mit vollständigen Trip-Details inkl. Stops
    $trassen = array_map(function($t) use ($stopsStmt) {
        $stopsStmt->execute([(int)$t['id']]);
        $stopRows = $stopsStmt->fetchAll(PDO::FETCH_ASSOC);
        $stops = array_map(fn($s) => [
            'route_location_id'    => (int)$s['route_location_id'],
            'sort_order'           => (int)$s['sort_order'],
            'arrival_time'         => $s['arrival_time'],
            'departure_time'       => $s['departure_time'],
            'stop_type_railsky_id' => $s['stop_type_railsky_id'] ? (int)$s['stop_type_railsky_id'] : null,
            'stop_type_code'       => $s['stop_type_code'],
            'bemerkung'            => $s['bemerkung'],
        ], $stopRows);

        return [
            'id'                    => (int)$t['id'],
            'operation_date'        => $t['operation_date'],
            'is_cancelled'          => (bool)$t['is_cancelled'],
            'departure_location_id' => $t['departure_location_id'] ? (int)$t['departure_location_id'] : null,
            'arrival_location_id'   => $t['arrival_location_id']   ? (int)$t['arrival_location_id']   : null,
            'departure'             => $t['departure'],
            'arrival'               => $t['arrival'],
            'train_number'          => $t['train_number'] ? (int)$t['train_number'] : null,
            'train_type'            => $t['train_type'] ?? 'passenger',
            'departure_time'        => $t['departure_time'],
            'arrival_time'          => $t['arrival_time'],
            'no_offer'              => (bool)$t['no_offer'],
            'stops'                 => $stops,
        ];
    }, $trassenRows);

    // Letzten Kommentar laden
    $cStmt = $pdo->prepare("SELECT comment FROM order_statuses WHERE order_id = ? AND comment IS NOT NULL ORDER BY id DESC LIMIT 1");
    $cStmt->execute([$order['id']]);
    $latestComment = $cStmt->fetchColumn() ?: null;

    // Anhänge laden
    $fStmt = $pdo->prepare("SELECT filename, original_name FROM order_files WHERE order_id = ?");
    $fStmt->execute([$order['id']]);
    $files = $fStmt->fetchAll(PDO::FETCH_ASSOC);

    // Erste Trasse als Summary für Abwärtskompatibilität
    $firstTrasse = $trassen[0] ?? [];

    $result[] = [
        'id'                    => (int)$order['id'],
        'status'                => $order['status'],
        'changed_at'            => $order['changed_at'],
        'latest_comment'        => $latestComment,
        'route_id'              => (int)$order['route_id'],
        'company_id'            => (int)$order['company_id'],
        // Legacy-Felder (erste Trasse als Fallback)
        'departure_location_id' => $firstTrasse['departure_location_id'] ?? null,
        'arrival_location_id'   => $firstTrasse['arrival_location_id']   ?? null,
        'departure'             => $firstTrasse['departure']              ?? null,
        'arrival'               => $firstTrasse['arrival']               ?? null,
        'train_number'          => $firstTrasse['train_number']           ?? null,
        'train_type'            => $firstTrasse['train_type']             ?? 'passenger',
        'no_offer'              => (bool)$order['no_offer'],
        'departure_time'        => $firstTrasse['departure_time']         ?? null,
        'arrival_time'          => $firstTrasse['arrival_time']           ?? null,
        // Stops sind jetzt pro Trasse (in trassen[*].stops)
        'trassen'               => $trassen,
        'operation_dates'       => $operationDates,
        'files'                 => $files,
    ];
}

echo json_encode($result, JSON_UNESCAPED_UNICODE);
