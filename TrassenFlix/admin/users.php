<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

$errors = [
    'cannot_delete_self'  => 'Sie können Ihr eigenes Konto nicht löschen.',
    'cannot_delete_admin' => 'Admin-Konten können nicht gelöscht werden.',
    'not_found'           => 'Benutzer nicht gefunden.',
    'invalid_id'          => 'Ungültige Benutzer-ID.',
];
$successMsg = [
    'user_deleted' => 'Benutzer wurde gelöscht.',
];

$error = isset($_GET['error'])   ? ($errors[$_GET['error']]   ?? '') : '';
$msg   = isset($_GET['success']) ? ($successMsg[$_GET['success']] ?? '') : '';

$search    = trim($_GET['q'] ?? '');
$compFilter = (int)($_GET['company_id'] ?? 0);

$sql = "
    SELECT u.id, u.username, u.email, u.is_admin, u.is_planner, u.is_company_admin,
           u.is_verified, u.can_order, u.totp_secret, u.force_pw_change,
           c.name AS company_name
    FROM users u
    LEFT JOIN companies c ON u.company_id = c.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (u.username LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($compFilter > 0) {
    $sql .= " AND u.company_id = ?";
    $params[] = $compFilter;
}
$sql .= " ORDER BY u.username";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$companies = $pdo->query("SELECT id, name FROM companies ORDER BY name")->fetchAll();

$pageTitle = 'Benutzerverwaltung';
include '../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="mb-0">Benutzerverwaltung</h1>
    <a href="/admin/user_add.php" class="btn btn-primary btn-sm">
        <i class="fa fa-user-plus me-1"></i>Neuer Benutzer
    </a>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success py-2"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form class="row g-2 mb-3" method="get">
    <div class="col-sm-5">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Suche nach Name / E-Mail"
               value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-sm-4">
        <select name="company_id" class="form-select form-select-sm">
            <option value="">Alle Firmen</option>
            <?php foreach ($companies as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $compFilter === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-secondary btn-sm">Filtern</button>
        <?php if ($search !== '' || $compFilter > 0): ?>
            <a href="/admin/users.php" class="btn btn-outline-secondary btn-sm">Zurücksetzen</a>
        <?php endif; ?>
    </div>
</form>

<div class="table-responsive">
<table class="table table-sm table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>Benutzername</th>
            <th>E-Mail</th>
            <th>Firma</th>
            <th>Rollen</th>
            <th class="text-center">2FA</th>
            <th class="text-center">Status</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($users)): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">Keine Benutzer gefunden.</td></tr>
    <?php endif; ?>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
            <td class="text-muted small"><?= htmlspecialchars($u['email'] ?? '–') ?></td>
            <td class="small"><?= htmlspecialchars($u['company_name'] ?? '–') ?></td>
            <td>
                <?php if ($u['is_admin']): ?>
                    <span class="badge bg-warning text-dark">Admin</span>
                <?php endif; ?>
                <?php if ($u['is_planner']): ?>
                    <span class="badge bg-info text-dark">Planer</span>
                <?php endif; ?>
                <?php if ($u['is_company_admin']): ?>
                    <span class="badge bg-primary">Firmen-Admin</span>
                <?php endif; ?>
                <?php if ($u['can_order'] && !$u['is_admin'] && !$u['is_planner']): ?>
                    <span class="badge bg-secondary">Besteller</span>
                <?php endif; ?>
            </td>
            <td class="text-center">
                <?php if (!empty($u['totp_secret'])): ?>
                    <span class="badge bg-success" title="2FA aktiv"><i class="fa fa-shield-alt"></i></span>
                <?php else: ?>
                    <span class="text-muted">–</span>
                <?php endif; ?>
            </td>
            <td class="text-center">
                <?php if ($u['is_verified']): ?>
                    <span class="badge bg-success">Aktiv</span>
                <?php else: ?>
                    <span class="badge bg-secondary">Gesperrt</span>
                <?php endif; ?>
                <?php if ($u['force_pw_change']): ?>
                    <span class="badge bg-warning text-dark" title="Muss Passwort ändern"><i class="fa fa-key"></i></span>
                <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
                <a href="/admin/edit_user.php?id=<?= (int)$u['id'] ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fa fa-edit"></i>
                </a>
                <?php if ((int)$u['id'] !== (int)$_SESSION['user_id'] && !$u['is_admin']): ?>
                <form method="post" action="/admin/user_delete.php" class="d-inline"
                      onsubmit="return confirm('Benutzer „<?= htmlspecialchars(addslashes($u['username'])) ?>" wirklich löschen?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fa fa-trash"></i></button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<div class="text-muted small mt-2"><?= count($users) ?> Benutzer</div>

<?php include '../includes/footer.php'; ?>
