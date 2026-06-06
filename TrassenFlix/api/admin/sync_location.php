<?php
/**
 * Railsky → TrassenFlix: Stammdaten-Sync für Betriebsstellen (route_locations).
 *
 * POST /api/admin/sync_location.php?admin_token=...
 * Body: { "railsky_id": 88, "route_id": 7, "name": "München Hbf" }
 * Response: { "location_id": 42, "created": true }
 */
require_once '../../includes/db.php';
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Nur POST erlaubt']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$railskyId  = isset($input['railsky_id'])  ? (int)$input['railsky_id']  : null;
$routeId    = isset($input['route_id'])    ? (int)$input['route_id']    : null;
$name       = trim($input['name'] ?? '');
$sortOrder  = isset($input['sort_order'])  ? (int)$input['sort_order']  : 0;

if (!$railskyId || !$routeId || $name === '') {
    http_response_code(400);
    echo json_encode(['error' => 'railsky_id, route_id und name sind erforderlich']);
    exit;
}

// Strecke muss existieren
$routeCheck = $pdo->prepare("SELECT id FROM routes WHERE id = ?");
$routeCheck->execute([$routeId]);
if (!$routeCheck->fetch()) {
    http_response_code(404);
    echo json_encode(['error' => 'route_id nicht gefunden']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM route_locations WHERE railsky_id = ?");
$stmt->execute([$railskyId]);
$existing = $stmt->fetch();

if ($existing) {
    $pdo->prepare("UPDATE route_locations SET name = ?, route_id = ?, sort_order = ? WHERE railsky_id = ?")
        ->execute([$name, $routeId, $sortOrder, $railskyId]);
    echo json_encode(['location_id' => (int)$existing['id'], 'created' => false]);
} else {
    // Prüfen ob nach name + route_id bereits vorhanden
    $stmtByName = $pdo->prepare("SELECT id FROM route_locations WHERE route_id = ? AND name = ?");
    $stmtByName->execute([$routeId, $name]);
    $byName = $stmtByName->fetch();

    if ($byName) {
        $pdo->prepare("UPDATE route_locations SET railsky_id = ?, sort_order = ? WHERE id = ?")
            ->execute([$railskyId, $sortOrder, $byName['id']]);
        echo json_encode(['location_id' => (int)$byName['id'], 'created' => false]);
    } else {
        $pdo->prepare("INSERT INTO route_locations (route_id, name, railsky_id, sort_order) VALUES (?, ?, ?, ?)")
            ->execute([$routeId, $name, $railskyId, $sortOrder]);
        echo json_encode(['location_id' => (int)$pdo->lastInsertId(), 'created' => true]);
    }
}
