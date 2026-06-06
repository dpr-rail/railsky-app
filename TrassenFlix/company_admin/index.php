<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id']) || (empty($_SESSION['is_company_admin']) && empty($_SESSION['is_admin']))) {
    header('Location: /auth/login.php');
    exit;
}

$company_id = $_SESSION['company_id'];

// Nur eigene Firma (Admin darf auch fremde Firmen verwalten, aber hier immer auf eigene beschränkt)
$company = $pdo->prepare("SELECT name FROM companies WHERE id = ?");
$company->execute([$company_id]);
$company = $company->fetch();

$users = $pdo->prepare("SELECT u.*, c.name AS company_name FROM users u LEFT JOIN companies c ON u.company_id = c.id WHERE u.company_id = ? ORDER BY u.username");
$users->execute([$company_id]);
$users = $users->fetchAll();

$flashError   = $_GET['error'] ?? '';
$flashSuccess = $_GET['success'] ?? '';

$errorMessages = [
    'not_found'          => 'Benutzer nicht gefunden.',
    'cannot_delete_self' => 'Sie können Ihr eigenes Konto nicht löschen.',
    'cannot_delete_admin'=> 'Admin-Konten können nicht gelöscht werden.',
    'foreign_company'    => 'Kein Zugriff auf diesen Benutzer.',
];
$successMessages = [
    'user_deleted' => 'Benutzer erfolgreich gelöscht.',
    'user_saved'   => 'Benutzer erfolgreich gespeichert.',
    'user_added'   => 'Benutzer erfolgreich angelegt.',
];

$pageTitle = 'Firmenverwaltung';
include '../includes/header.php';
?>

<h1>Firmenverwaltung: <?= htmlspecialchars($company['name'] ?? '') ?></h1>

<?php if (!empty($errorMessages[$flashError])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMessages[$flashError]) ?></div>
<?php endif; ?>
<?php if (!empty($successMessages[$flashSuccess])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($successMessages[$flashSuccess]) ?></div>
<?php endif; ?>

<p><a href="user_add.php" class="btn btn-success mb-3">Neuen Benutzer anlegen</a></p>

<table class="table table-striped table-bordered align-middle">
    <thead class="table-dark">
        <tr>
            <th>Benutzername</th>
            <th>E-Mail</th>
            <th>Verifiziert</th>
            <th>Firmen-Admin</th>
            <th>Bestellen</th>
            <th>Aktionen</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($users)): ?>
            <tr><td colspan="6" class="text-center fst-italic">Keine Benutzer</td></tr>
        <?php else: ?>
            <?php foreach ($users as $u): ?>
            <tr>
                <td>
                    <?= htmlspecialchars($u['username']) ?>
                    <?php if ($u['is_admin']): ?>
                        <span class="badge bg-warning text-dark ms-1">Admin</span>
                    <?php elseif ($u['is_planner']): ?>
                        <span class="badge bg-info text-dark ms-1">Planer</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($u['email'] ?? '') ?></td>
                <td><?= $u['is_verified'] ? '<span class="text-success">Ja</span>' : '<span class="text-danger">Nein</span>' ?></td>
                <td><?= !empty($u['is_company_admin']) ? 'Ja' : '–' ?></td>
                <td><?= !empty($u['can_order']) ? 'Ja' : '–' ?></td>
                <td>
                    <?php if (!$u['is_admin']): ?>
                        <a href="edit_user.php?id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-primary">Bearbeiten</a>
                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                        <form method="post" action="user_delete.php" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger"
                                onclick="return confirm('Benutzer <?= htmlspecialchars(addslashes($u['username'])) ?> wirklich löschen?')">
                                Löschen
                            </button>
                        </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="text-muted small">–</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php include '../includes/footer.php'; ?>
