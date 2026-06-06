<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

$routes = $pdo->query("
    SELECT r.id, r.name, r.docs_url, COUNT(rl.id) AS location_count
    FROM routes r
    LEFT JOIN route_locations rl ON rl.route_id = r.id
    GROUP BY r.id, r.name, r.docs_url
    ORDER BY r.name
")->fetchAll();

$msg   = $_GET['success'] ?? '';
$errorMessages = [
    'railsky_locked' => 'Railsky-Integration aktiv – Stammdaten können nicht manuell bearbeitet werden.',
    'route_has_orders' => 'Die Strecke kann nicht gelöscht werden, da noch Bestellungen darauf existieren.',
    'delete_failed' => 'Löschen fehlgeschlagen.',
];
$error = $_GET['error'] ?? '';
$railskyActive = isRailskyActive($pdo);

$pageTitle = 'Strecken';
include '../includes/header.php';
?>

<div class="container my-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="mb-0">Strecken</h1>
        <?php if (!$railskyActive): ?>
        <a href="/admin/route_add.php" class="btn btn-primary">Neue Strecke anlegen</a>
        <?php endif; ?>
    </div>

    <?php if ($railskyActive): echo railskyLockedBanner(); endif; ?>

    <?php if ($msg === 'route_deleted'): ?>
        <div class="alert alert-success">Strecke gelöscht.</div>
    <?php elseif (isset($errorMessages[$error])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMessages[$error]) ?></div>
    <?php endif; ?>

    <?php if (empty($routes)): ?>
        <div class="alert alert-info">Noch keine Strecken vorhanden.</div>
    <?php else: ?>
    <table class="table table-bordered table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>Name</th>
                <th>Orte</th>
                <th>Unterlagen-Link</th>
                <th class="text-end">Aktionen</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($routes as $route): ?>
            <tr>
                <td><?= htmlspecialchars($route['name']) ?></td>
                <td><?= (int)$route['location_count'] ?></td>
                <td>
                    <?php if ($route['docs_url']): ?>
                        <a href="<?= htmlspecialchars($route['docs_url']) ?>" target="_blank" rel="noopener" class="text-truncate d-inline-block" style="max-width:260px">
                            <?= htmlspecialchars($route['docs_url']) ?>
                        </a>
                    <?php else: ?>
                        <span class="text-muted">–</span>
                    <?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                    <?php if ($railskyActive): ?>
                        <button class="btn btn-sm btn-secondary" disabled title="Railsky-Integration aktiv">Bearbeiten</button>
                        <button class="btn btn-sm btn-danger" disabled title="Railsky-Integration aktiv">Löschen</button>
                    <?php else: ?>
                    <a href="/admin/edit_route.php?id=<?= (int)$route['id'] ?>" class="btn btn-sm btn-secondary">Bearbeiten</a>
                    <form method="post" action="/admin/route_delete.php" style="display:inline"
                          onsubmit="return confirm('Strecke „<?= htmlspecialchars($route['name'], ENT_QUOTES) ?>" wirklich löschen?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="route_id" value="<?= (int)$route['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Löschen</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
