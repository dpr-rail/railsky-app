<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    http_response_code(403);
    header('Location: index.php');
    exit;
}

if (isRailskyActive($pdo)) {
    header('Location: /admin/routes.php?error=railsky_locked');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

verify_csrf();

$location_id = (int)($_POST['location_id'] ?? 0);
if (!$location_id) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Prüfen ob Standort als Abfahrt oder Ankunft in Bestellungen verwendet wird
$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE departure_location_id = ? OR arrival_location_id = ?");
$stmt->execute([$location_id, $location_id]);
if ($stmt->fetchColumn() > 0) {
    header('Location: index.php?error=location_has_orders');
    exit;
}

$stmt = $pdo->prepare("DELETE FROM route_locations WHERE id = ?");
$stmt->execute([$location_id]);

header('Location: index.php?success=location_deleted');
exit;
