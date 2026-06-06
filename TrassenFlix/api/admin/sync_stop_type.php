<?php
/**
 * Railsky → TrassenFlix: Stammdaten-Sync für Halttypen.
 *
 * POST /api/admin/sync_stop_type.php?admin_token=...
 * Body: { "railsky_id": 1, "code": "Hp", "name_de": "Planmäßiger Halt", "name_en": "...",
 *          "sort_order": 10, "is_active": 1 }
 * Response: { "stop_type_id": 3 }
 */
require_once '../../includes/db.php';
require_once __DIR__ . '/_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Nur POST erlaubt']);
    exit;
}

$input      = json_decode(file_get_contents('php://input'), true);
$railsky_id = isset($input['railsky_id']) ? (int)$input['railsky_id'] : null;
$code       = trim($input['code'] ?? '');
$name_de    = trim($input['name_de'] ?? '');
$name_en    = trim($input['name_en'] ?? '') ?: null;
$sort_order = (int)($input['sort_order'] ?? 0);
$is_active  = (int)($input['is_active'] ?? 1);

if (!$railsky_id || $code === '' || $name_de === '') {
    http_response_code(400);
    echo json_encode(['error' => 'railsky_id, code und name_de sind erforderlich']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM stop_types WHERE railsky_id = ? OR code = ? LIMIT 1");
$stmt->execute([$railsky_id, $code]);
$existing = $stmt->fetchColumn();

if ($existing) {
    $pdo->prepare("UPDATE stop_types SET railsky_id=?, code=?, name_de=?, name_en=?, sort_order=?, is_active=? WHERE id=?")
        ->execute([$railsky_id, $code, $name_de, $name_en, $sort_order, $is_active, $existing]);
    echo json_encode(['stop_type_id' => (int)$existing, 'created' => false]);
} else {
    $pdo->prepare("INSERT INTO stop_types (railsky_id, code, name_de, name_en, sort_order, is_active) VALUES (?,?,?,?,?,?)")
        ->execute([$railsky_id, $code, $name_de, $name_en, $sort_order, $is_active]);
    echo json_encode(['stop_type_id' => (int)$pdo->lastInsertId(), 'created' => true]);
}
