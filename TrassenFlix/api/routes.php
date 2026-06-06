<?php
require_once '../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

$token = $_GET['token'] ?? '';

if (empty($token)) {
    http_response_code(403);
    echo json_encode(['error' => 'Kein Token']);
    exit;
}

// Token prüfen – alle authentifizierten Benutzer (Besteller, Planer, Admin)
$stmt = $pdo->prepare("
    SELECT u.id AS user_id, u.can_order, u.is_planner, u.is_admin,
           u.company_id, u.order_all_routes
    FROM api_tokens t
    INNER JOIN users u ON t.user_id = u.id
    WHERE t.token = ? AND (t.expires_at IS NULL OR t.expires_at > NOW())
");
$stmt->execute([$token]);
$authUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$authUser || (!$authUser['can_order'] && !$authUser['is_planner'] && !$authUser['is_admin'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Zugriff verweigert']);
    exit;
}

// Strecken ermitteln, für die der User Bestell-Berechtigung hat
if ($authUser['is_admin']) {
    // Admin sieht alle Strecken
    $routesStmt = $pdo->query("SELECT id, name FROM routes ORDER BY name");
    $routes = $routesStmt->fetchAll(PDO::FETCH_ASSOC);
} elseif ($authUser['is_planner']) {
    // Planer sieht alle Strecken seiner Firma (über user_route_permissions)
    $routesStmt = $pdo->prepare("
        SELECT DISTINCT r.id, r.name
        FROM routes r
        INNER JOIN user_route_permissions urp ON urp.route_id = r.id
        WHERE urp.user_id = ?
        ORDER BY r.name
    ");
    $routesStmt->execute([$authUser['user_id']]);
    $routes = $routesStmt->fetchAll(PDO::FETCH_ASSOC);
} elseif (!empty($authUser['order_all_routes'])) {
    // Besteller mit Zugriff auf alle Strecken
    $routesStmt = $pdo->query("SELECT id, name FROM routes ORDER BY name");
    $routes = $routesStmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Besteller mit eingeschränkten Strecken
    $routesStmt = $pdo->prepare("
        SELECT r.id, r.name
        FROM routes r
        INNER JOIN user_route_permissions urp ON urp.route_id = r.id
        WHERE urp.user_id = ? AND urp.can_order = 1
        ORDER BY r.name
    ");
    $routesStmt->execute([$authUser['user_id']]);
    $routes = $routesStmt->fetchAll(PDO::FETCH_ASSOC);
}

if (empty($routes)) {
    echo json_encode([]);
    exit;
}

// Orte für alle gefundenen Strecken laden
$routeIds = array_column($routes, 'id');
$in = implode(',', array_fill(0, count($routeIds), '?'));
$locsStmt = $pdo->prepare("SELECT id, route_id, name FROM route_locations WHERE route_id IN ($in) ORDER BY name");
$locsStmt->execute($routeIds);

$locationsByRoute = [];
foreach ($locsStmt->fetchAll(PDO::FETCH_ASSOC) as $loc) {
    $locationsByRoute[$loc['route_id']][] = [
        'id'   => (int)$loc['id'],
        'name' => $loc['name'],
    ];
}

// Ausgabe zusammenbauen
$result = array_map(function ($r) use ($locationsByRoute) {
    return [
        'id'        => (int)$r['id'],
        'name'      => $r['name'],
        'locations' => $locationsByRoute[$r['id']] ?? [],
    ];
}, $routes);

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
