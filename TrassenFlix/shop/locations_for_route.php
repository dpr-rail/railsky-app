<?php
header('Content-Type: application/json');
require_once '../includes/db.php';

session_start();

if (empty($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$route_id = (int)($_GET['route_id'] ?? 0);
if (!$route_id) {
    echo json_encode([]);
    exit;
}

// Zugriffsprüfung: Admins und "alle Strecken"-User dürfen alles
if (empty($_SESSION['is_admin'])) {
    $userRow = $pdo->prepare("SELECT can_order, order_all_routes FROM users WHERE id = ?");
    $userRow->execute([$_SESSION['user_id']]);
    $userPerms = $userRow->fetch();

    if (empty($userPerms['order_all_routes'])) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM user_route_permissions WHERE user_id = ? AND route_id = ? AND can_order = 1");
        $chk->execute([$_SESSION['user_id'], $route_id]);
        if (!$chk->fetchColumn()) {
            echo json_encode([]);
            exit;
        }
    }
}

$stmt = $pdo->prepare("SELECT id, name FROM route_locations WHERE route_id = ? ORDER BY name");
$stmt->execute([$route_id]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
exit;
