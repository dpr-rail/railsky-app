<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

// Stats
$stats = [];
$stats['companies'] = $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn();
$stats['users']     = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['routes']    = $pdo->query("SELECT COUNT(*) FROM routes")->fetchColumn();
$stats['orders']    = $pdo->query("SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL")->fetchColumn();
$stats['orders_open'] = $pdo->query("
    SELECT COUNT(*) FROM orders o
    INNER JOIN (
        SELECT order_id, status
        FROM order_statuses
        WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id)
    ) os ON o.id = os.order_id
    WHERE os.status IN ('bestellt','bearbeitet') AND o.deleted_at IS NULL
")->fetchColumn();

$pageTitle = 'Admin-Dashboard';
include '../includes/header.php';
?>

<div class="container my-4">
    <h1 class="mb-4">Admin-Dashboard</h1>

    <div class="row g-3 mb-5">
        <div class="col-6 col-md-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="fs-1 fw-bold text-primary"><?= $stats['companies'] ?></div>
                    <div class="text-muted">Firmen</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="fs-1 fw-bold text-primary"><?= $stats['users'] ?></div>
                    <div class="text-muted">Benutzer</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="fs-1 fw-bold text-primary"><?= $stats['routes'] ?></div>
                    <div class="text-muted">Strecken</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="fs-1 fw-bold text-primary"><?= $stats['orders_open'] ?> <small class="fs-6 text-muted">/ <?= $stats['orders'] ?></small></div>
                    <div class="text-muted">Offene / Gesamt Bestellungen</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header"><i class="fa fa-users me-2"></i>Benutzer & Firmen</div>
                <div class="list-group list-group-flush">
                    <a href="/admin/users.php" class="list-group-item list-group-item-action"><i class="fa fa-users me-2 text-muted"></i>Benutzer verwalten</a>
                    <a href="/admin/companies.php" class="list-group-item list-group-item-action"><i class="fa fa-building me-2 text-muted"></i>Firmen verwalten</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header"><i class="fa fa-route me-2"></i>Strecken & Formular</div>
                <div class="list-group list-group-flush">
                    <a href="/admin/routes.php" class="list-group-item list-group-item-action"><i class="fa fa-route me-2 text-muted"></i>Strecken verwalten</a>
                    <a href="/admin/fields.php" class="list-group-item list-group-item-action"><i class="fa fa-wpforms me-2 text-muted"></i>Formularfelder verwalten</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header"><i class="fa fa-cog me-2"></i>System</div>
                <div class="list-group list-group-flush">
                    <a href="/admin/settings.php" class="list-group-item list-group-item-action"><i class="fa fa-sliders-h me-2 text-muted"></i>Einstellungen</a>
                    <a href="/admin/webhooks.php" class="list-group-item list-group-item-action"><i class="fa fa-bolt me-2 text-muted"></i>Webhooks</a>
                    <a href="/admin/message.php" class="list-group-item list-group-item-action"><i class="fa fa-envelope me-2 text-muted"></i>Nachricht versenden</a>
                    <a href="/docs/api.php" class="list-group-item list-group-item-action"><i class="fa fa-book me-2 text-muted"></i>API-Dokumentation</a>
                    <a href="/planner/index.php" class="list-group-item list-group-item-action"><i class="fa fa-tasks me-2 text-muted"></i>Planer-Ansicht</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
