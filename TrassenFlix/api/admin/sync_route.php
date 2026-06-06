<?php
/**
 * Railsky → TrassenFlix: Stammdaten-Sync für Strecken (routes).
 *
 * POST /api/admin/sync_route.php?admin_token=...
 * Body: { "railsky_id": 12, "name": "Strecke München–Augsburg" }
 * Response: { "route_id": 7, "created": true }
 */
require_once '../../includes/db.php';
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Nur POST erlaubt']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$railskyId = isset($input['railsky_id']) ? (int)$input['railsky_id'] : null;
$name      = trim($input['name'] ?? '');

if (!$railskyId || $name === '') {
    http_response_code(400);
    echo json_encode(['error' => 'railsky_id und name sind erforderlich']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM routes WHERE railsky_id = ?");
$stmt->execute([$railskyId]);
$existing = $stmt->fetch();

if ($existing) {
    $pdo->prepare("UPDATE routes SET name = ? WHERE railsky_id = ?")
        ->execute([$name, $railskyId]);
    echo json_encode(['route_id' => (int)$existing['id'], 'created' => false]);
} else {
    $stmtByName = $pdo->prepare("SELECT id FROM routes WHERE name = ?");
    $stmtByName->execute([$name]);
    $byName = $stmtByName->fetch();

    if ($byName) {
        $pdo->prepare("UPDATE routes SET railsky_id = ? WHERE id = ?")
            ->execute([$railskyId, $byName['id']]);
        echo json_encode(['route_id' => (int)$byName['id'], 'created' => false]);
    } else {
        $pdo->prepare("INSERT INTO routes (name, railsky_id) VALUES (?, ?)")
            ->execute([$name, $railskyId]);
        echo json_encode(['route_id' => (int)$pdo->lastInsertId(), 'created' => true]);
    }
}
