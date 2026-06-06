<?php
/**
 * Gemeinsame Admin-Token-Prüfung für alle Railsky-Admin-API-Endpunkte.
 * Einbinden mit: require_once __DIR__ . '/_auth.php';
 *
 * Das Token wird in der settings-Tabelle unter dem Key 'railsky_admin_token'
 * gespeichert und ist über Admin → Einstellungen konfigurierbar.
 */

$settings = getSettings($pdo);
$expectedToken = $settings['railsky_admin_token'] ?? '';

if (empty($expectedToken)) {
    http_response_code(503);
    echo json_encode(['error' => 'Railsky-Integration nicht konfiguriert (kein Admin-Token in Einstellungen)']);
    exit;
}

$providedToken = $_GET['admin_token'] ?? '';
if (!hash_equals($expectedToken, $providedToken)) {
    http_response_code(401);
    echo json_encode(['error' => 'Ungültiger Admin-Token']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
