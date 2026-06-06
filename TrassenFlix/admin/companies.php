<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

$errors = [
    'company_has_users'  => 'Firma kann nicht gelöscht werden: es sind noch Benutzer zugeordnet.',
    'company_has_orders' => 'Firma kann nicht gelöscht werden: es sind noch Bestellungen vorhanden.',
    'not_found'          => 'Firma nicht gefunden.',
    'invalid_id'         => 'Ungültige Firmen-ID.',
    'railsky_locked'     => 'Railsky-Integration aktiv – Stammdaten können nicht manuell bearbeitet werden.',
];
$successMsg = [
    'company_deleted' => 'Firma wurde gelöscht.',
];

$error = isset($_GET['error'])   ? ($errors[$_GET['error']]   ?? '') : '';
$msg   = isset($_GET['success']) ? ($successMsg[$_GET['success']] ?? '') : '';

$companies = $pdo->query("
    SELECT c.id, c.name,
           COUNT(u.id) AS user_count
    FROM companies c
    LEFT JOIN users u ON u.company_id = c.id
    GROUP BY c.id, c.name
    ORDER BY c.name
")->fetchAll();

$railskyActive = isRailskyActive($pdo);
$pageTitle = 'Firmenverwaltung';
include '../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="mb-0">Firmenverwaltung</h1>
    <?php if (!$railskyActive): ?>
    <a href="/admin/company_add.php" class="btn btn-primary btn-sm">
        <i class="fa fa-building me-1"></i>Neue Firma
    </a>
    <?php endif; ?>
</div>

<?php if ($railskyActive): echo railskyLockedBanner(); endif; ?>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="table-responsive">
<table class="table table-sm table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>Firmenname</th>
            <th class="text-center">Benutzer</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($companies)): ?>
        <tr><td colspan="3" class="text-center text-muted py-4">Keine Firmen vorhanden.</td></tr>
    <?php endif; ?>
    <?php foreach ($companies as $c): ?>
        <tr>
            <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
            <td class="text-center">
                <?php if ($c['user_count'] > 0): ?>
                    <a href="/admin/users.php?company_id=<?= (int)$c['id'] ?>" class="badge bg-primary text-decoration-none">
                        <?= (int)$c['user_count'] ?>
                    </a>
                <?php else: ?>
                    <span class="text-muted">0</span>
                <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
                <?php if ($railskyActive): ?>
                    <button class="btn btn-outline-secondary btn-sm" disabled title="Railsky-Integration aktiv"><i class="fa fa-edit"></i></button>
                    <button class="btn btn-outline-danger btn-sm" disabled title="Railsky-Integration aktiv"><i class="fa fa-trash"></i></button>
                <?php else: ?>
                <a href="/admin/edit_company.php?id=<?= (int)$c['id'] ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fa fa-edit"></i>
                </a>
                <?php if ($c['user_count'] == 0): ?>
                <form method="post" action="/admin/company_delete.php" class="d-inline"
                      onsubmit="return confirm('Firma „<?= htmlspecialchars(addslashes($c['name'])) ?>" wirklich löschen?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="company_id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fa fa-trash"></i></button>
                </form>
                <?php else: ?>
                    <button class="btn btn-outline-danger btn-sm" disabled title="Firma hat noch Benutzer"><i class="fa fa-trash"></i></button>
                <?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<div class="text-muted small mt-2"><?= count($companies) ?> Firmen</div>

<?php include '../includes/footer.php'; ?>
