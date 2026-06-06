<?php
/**
 * Railsky → TrassenFlix: Stammdaten-Sync für EVU-Kunden (companies).
 *
 * POST /api/admin/sync_company.php?admin_token=...
 * Body: { "railsky_id": 5, "name": "DB Cargo GmbH" }
 * Response: { "company_id": 3, "created": true }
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

// Prüfen ob bereits nach railsky_id vorhanden
$stmt = $pdo->prepare("SELECT id FROM companies WHERE railsky_id = ?");
$stmt->execute([$railskyId]);
$existing = $stmt->fetch();

if ($existing) {
    // Aktualisieren
    $pdo->prepare("UPDATE companies SET name = ? WHERE railsky_id = ?")
        ->execute([$name, $railskyId]);
    echo json_encode(['company_id' => (int)$existing['id'], 'created' => false]);
} else {
    // Neu anlegen (name muss unique sein – bei Konflikt mit railsky_id verknüpfen)
    $stmtByName = $pdo->prepare("SELECT id FROM companies WHERE name = ?");
    $stmtByName->execute([$name]);
    $byName = $stmtByName->fetch();

    if ($byName) {
        $pdo->prepare("UPDATE companies SET railsky_id = ? WHERE id = ?")
            ->execute([$railskyId, $byName['id']]);
        echo json_encode(['company_id' => (int)$byName['id'], 'created' => false]);
    } else {
        $pdo->prepare("INSERT INTO companies (name, railsky_id) VALUES (?, ?)")
            ->execute([$name, $railskyId]);
        echo json_encode(['company_id' => (int)$pdo->lastInsertId(), 'created' => true]);
    }
}
