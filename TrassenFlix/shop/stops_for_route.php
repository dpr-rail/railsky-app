<?php
/**
 * AJAX: Gibt alle Halte einer Strecke im Bereich zwischen Start und Ziel zurück,
 * geordnet in Fahrtrichtung. Berücksichtigt Gegenrichtung (depOrder > arrOrder).
 *
 * GET /shop/stops_for_route.php?route_id=1&departure_id=3&arrival_id=7
 * Response: { "stops": [...], "stop_types": [...] }
 */
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$route_id     = (int)($_GET['route_id']     ?? 0);
$departure_id = (int)($_GET['departure_id'] ?? 0);
$arrival_id   = (int)($_GET['arrival_id']   ?? 0);

if (!$route_id || !$departure_id || !$arrival_id || $departure_id === $arrival_id) {
    echo json_encode(['stops' => [], 'stop_types' => []]);
    exit;
}

// Alle Halte der Strecke in geografischer Reihenfolge (sort_order = km_from aus Railsky)
$stmt = $pdo->prepare("
    SELECT id, name, sort_order
    FROM route_locations
    WHERE route_id = ?
    ORDER BY sort_order ASC, id ASC
");
$stmt->execute([$route_id]);
$all = $stmt->fetchAll(PDO::FETCH_ASSOC);

// sort_order der Endpunkte ermitteln
$depOrder = null;
$arrOrder = null;
foreach ($all as $loc) {
    if ((int)$loc['id'] === $departure_id) $depOrder = (int)$loc['sort_order'];
    if ((int)$loc['id'] === $arrival_id)   $arrOrder = (int)$loc['sort_order'];
}

if ($depOrder === null || $arrOrder === null) {
    echo json_encode(['stops' => [], 'stop_types' => []]);
    exit;
}

// Halte im Bereich zwischen Start und Ziel (inkl.)
$minOrder = min($depOrder, $arrOrder);
$maxOrder = max($depOrder, $arrOrder);
$stops = array_values(array_filter(
    $all,
    fn($l) => (int)$l['sort_order'] >= $minOrder && (int)$l['sort_order'] <= $maxOrder
));

// Gegenrichtung: Array umkehren, damit der gewählte Start immer erster Halt ist
if ($depOrder > $arrOrder) {
    $stops = array_reverse($stops);
}

// Fahrtweg-sort_order (1, 2, 3 ...) setzen — unabhängig vom geografischen sort_order
foreach ($stops as $i => &$stop) {
    $stop['travel_order'] = $i + 1;
}
unset($stop);

// Aktive Halttypen
$stStmt = $pdo->prepare("SELECT id, code, name_de FROM stop_types WHERE is_active = 1 ORDER BY sort_order ASC");
$stStmt->execute();
$stopTypes = $stStmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['stops' => $stops, 'stop_types' => $stopTypes]);
