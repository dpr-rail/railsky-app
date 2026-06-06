<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Zugängliche Strecken mit Dokumenten-Link laden
if (!empty($_SESSION['is_admin'])) {
    $stmt = $pdo->query("SELECT id, name, docs_url FROM routes WHERE docs_url IS NOT NULL AND docs_url != '' ORDER BY name");
    $routes = $stmt->fetchAll();
} else {
    $userRow = $pdo->prepare("SELECT order_all_routes FROM users WHERE id = ?");
    $userRow->execute([$user_id]);
    $perms = $userRow->fetch();

    if (!empty($perms['order_all_routes'])) {
        $stmt = $pdo->query("SELECT id, name, docs_url FROM routes WHERE docs_url IS NOT NULL AND docs_url != '' ORDER BY name");
        $routes = $stmt->fetchAll();
    } else {
        $stmt = $pdo->prepare("
            SELECT r.id, r.name, r.docs_url
            FROM routes r
            JOIN user_route_permissions urp ON urp.route_id = r.id
            WHERE urp.user_id = ?
              AND urp.can_order = 1
              AND r.docs_url IS NOT NULL
              AND r.docs_url != ''
            ORDER BY r.name
        ");
        $stmt->execute([$user_id]);
        $routes = $stmt->fetchAll();
    }
}

$pageTitle = 'Betriebliche Unterlagen';
include '../includes/header.php';
?>

<h1>Betriebliche Unterlagen</h1>
<p class="text-muted">Direktlinks zu den betrieblichen Unterlagen Ihrer verfügbaren Strecken.</p>

<?php if (empty($routes)): ?>
    <div class="alert alert-info">
        Für Ihre Strecken sind derzeit keine betrieblichen Unterlagen hinterlegt.
    </div>
<?php else: ?>
    <div class="list-group">
        <?php foreach ($routes as $route): ?>
            <a href="<?= htmlspecialchars($route['docs_url']) ?>"
               target="_blank" rel="noopener noreferrer"
               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <span>
                    <i class="fa fa-file-alt me-2 text-muted"></i>
                    <strong><?= htmlspecialchars($route['name']) ?></strong>
                </span>
                <span class="text-muted small">
                    <?= htmlspecialchars($route['docs_url']) ?>
                    <i class="fa fa-external-link-alt ms-1"></i>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
