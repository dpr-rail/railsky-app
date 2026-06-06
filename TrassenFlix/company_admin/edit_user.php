<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id']) || (empty($_SESSION['is_company_admin']) && empty($_SESSION['is_admin']))) {
    header('Location: /auth/login.php');
    exit;
}

$company_id = $_SESSION['company_id'];
$userId = (int)($_GET['id'] ?? 0);

if (!$userId) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND company_id = ?");
$stmt->execute([$userId, $company_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: index.php?error=foreign_company');
    exit;
}

// Firmen-Admins dürfen keine globalen Admins oder Planer bearbeiten
if ($user['is_admin'] || $user['is_planner']) {
    header('Location: index.php?error=cannot_delete_admin');
    exit;
}

$errors  = [];
$success = false;

// Strecken laden
$routes = $pdo->query("SELECT id, name FROM routes ORDER BY name")->fetchAll();

// Aktuelle Strecken-Berechtigungen
$permStmt = $pdo->prepare("SELECT route_id, can_order FROM user_route_permissions WHERE user_id = ?");
$permStmt->execute([$userId]);
$existingPerms = [];
foreach ($permStmt->fetchAll() as $row) {
    $existingPerms[$row['route_id']] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $is_verified      = isset($_POST['is_verified'])      ? 1 : 0;
    $is_company_admin = isset($_POST['is_company_admin']) ? 1 : 0;
    $force_pw_change  = isset($_POST['force_pw_change'])  ? 1 : 0;
    $can_order        = isset($_POST['can_order'])        ? 1 : 0;
    $order_all_routes = ($can_order && isset($_POST['order_all_routes']) && $_POST['order_all_routes'] === '1') ? 1 : 0;

    // Passwort nur ändern wenn ausgefüllt
    $newPassword = $_POST['new_password'] ?? '';
    if ($newPassword !== '' && strlen($newPassword) < 8) {
        $errors[] = 'Neues Passwort muss mindestens 8 Zeichen haben.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            if ($newPassword !== '') {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET is_verified=?, is_company_admin=?, force_pw_change=?, can_order=?, order_all_routes=?, password_hash=? WHERE id=?")
                    ->execute([$is_verified, $is_company_admin, $force_pw_change, $can_order, $order_all_routes, $hash, $userId]);
            } else {
                $pdo->prepare("UPDATE users SET is_verified=?, is_company_admin=?, force_pw_change=?, can_order=?, order_all_routes=? WHERE id=?")
                    ->execute([$is_verified, $is_company_admin, $force_pw_change, $can_order, $order_all_routes, $userId]);
            }

            $pdo->prepare("DELETE FROM user_route_permissions WHERE user_id = ?")->execute([$userId]);
            $insStmt = $pdo->prepare("INSERT INTO user_route_permissions (user_id, route_id, can_plan, can_order) VALUES (?, ?, 0, ?)");
            $routePerms = $_POST['route_perms'] ?? [];
            foreach ($routePerms as $routeId => $perms) {
                $co = isset($perms['can_order']) ? 1 : 0;
                if ($co) {
                    $insStmt->execute([$userId, (int)$routeId, $co]);
                }
            }

            $pdo->commit();
            header('Location: index.php?success=user_saved');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Fehler beim Speichern.';
        }
    }
}

$pageTitle = 'Benutzer bearbeiten: ' . $user['username'];
include '../includes/header.php';
?>

<h1>Benutzer bearbeiten: <?= htmlspecialchars($user['username']) ?></h1>

<?php foreach ($errors as $e): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<form method="post">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-5">
            <dl class="row mb-3">
                <dt class="col-sm-4">Benutzername</dt>
                <dd class="col-sm-8"><?= htmlspecialchars($user['username']) ?></dd>
                <dt class="col-sm-4">E-Mail</dt>
                <dd class="col-sm-8"><?= htmlspecialchars($user['email'] ?? '–') ?></dd>
            </dl>

            <div class="mb-2">
                <label class="form-label">Neues Passwort <small class="text-muted">(leer lassen = unverändert)</small></label>
                <input type="password" name="new_password" class="form-control" minlength="8" placeholder="mind. 8 Zeichen">
            </div>

            <hr>
            <div class="form-check mb-2">
                <input type="checkbox" name="is_verified" id="is_verified" class="form-check-input" <?= $user['is_verified'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="is_verified">Freigeschaltet</label>
            </div>
            <div class="form-check mb-2">
                <input type="checkbox" name="force_pw_change" id="force_pw_change" class="form-check-input" <?= $user['force_pw_change'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="force_pw_change">Passwortänderung beim nächsten Login erzwingen</label>
            </div>
            <div class="form-check mb-2">
                <input type="checkbox" name="is_company_admin" id="is_company_admin" class="form-check-input" <?= !empty($user['is_company_admin']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="is_company_admin">Firmen-Admin</label>
            </div>

            <hr>
            <div class="form-check mb-2">
                <input type="checkbox" name="can_order" id="can_order" class="form-check-input"
                       <?= !empty($user['can_order']) ? 'checked' : '' ?>
                       onchange="document.getElementById('routeBox').style.display=this.checked?'block':'none'">
                <label class="form-check-label" for="can_order">Darf Bestellungen aufgeben</label>
            </div>
            <div id="routeBox" style="<?= empty($user['can_order']) ? 'display:none' : '' ?>">
                <div class="ms-4 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="order_all_routes" id="order_all" value="1"
                               <?= !empty($user['order_all_routes']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="order_all">Alle Strecken</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="order_all_routes" id="order_restricted" value="0"
                               <?= empty($user['order_all_routes']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="order_restricted">Nur zugewiesene Strecken</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <h5>Strecken-Berechtigungen (Bestellen)</h5>
            <?php if (empty($routes)): ?>
                <p class="text-muted">Keine Strecken vorhanden.</p>
            <?php else: ?>
                <table class="table table-sm table-bordered">
                    <thead class="table-dark"><tr><th>Strecke</th><th class="text-center">Bestellen</th></tr></thead>
                    <tbody>
                        <?php foreach ($routes as $route): ?>
                        <?php $perm = $existingPerms[$route['id']] ?? []; ?>
                        <tr>
                            <td><?= htmlspecialchars($route['name']) ?></td>
                            <td class="text-center">
                                <input type="checkbox" name="route_perms[<?= (int)$route['id'] ?>][can_order]"
                                       value="1" <?= !empty($perm['can_order']) ? 'checked' : '' ?>>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <button type="submit" class="btn btn-primary">Speichern</button>
    <a href="index.php" class="btn btn-secondary">Zurück</a>
</form>

<?php include '../includes/footer.php'; ?>
