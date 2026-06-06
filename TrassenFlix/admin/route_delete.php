<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    http_response_code(403);
    header('Location: routes.php');
    exit;
}

if (isRailskyActive($pdo)) {
    header('Location: /admin/routes.php?error=railsky_locked');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: routes.php');
    exit;
}

verify_csrf();

$route_id = (int)($_POST['route_id'] ?? 0);
if (!$route_id) {
    header('Location: routes.php?error=invalid_id');
    exit;
}

// Prüfen ob noch Bestellungen auf dieser Route vorhanden
$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE route_id = ?");
$stmt->execute([$route_id]);
if ($stmt->fetchColumn() > 0) {
    header('Location: routes.php?error=route_has_orders');
    exit;
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("DELETE FROM route_locations WHERE route_id = ?");
    $stmt->execute([$route_id]);

    $stmt = $pdo->prepare("DELETE FROM routes WHERE id = ?");
    $stmt->execute([$route_id]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: routes.php?error=delete_failed');
    exit;
}

header('Location: routes.php?success=route_deleted');
exit;
