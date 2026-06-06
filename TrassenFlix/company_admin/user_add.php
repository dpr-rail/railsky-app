<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id']) || (empty($_SESSION['is_company_admin']) && empty($_SESSION['is_admin']))) {
    header('Location: /auth/login.php');
    exit;
}

$company_id = $_SESSION['company_id'];
$errors  = [];
$success = false;

// Alle Strecken für Berechtigungen
$routes = $pdo->query("SELECT id, name FROM routes ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username        = trim($_POST['username']  ?? '');
    $email           = trim($_POST['email']     ?? '');
    $password        = $_POST['password']       ?? '';
    $is_verified     = isset($_POST['is_verified'])     ? 1 : 0;
    $is_company_admin= isset($_POST['is_company_admin']) ? 1 : 0;
    $force_pw_change = isset($_POST['force_pw_change'])  ? 1 : 0;
    $can_order       = isset($_POST['can_order'])        ? 1 : 0;
    $order_all_routes= ($can_order && isset($_POST['order_all_routes']) && $_POST['order_all_routes'] === '1') ? 1 : 0;

    if ($username === '') $errors[] = 'Benutzername ist erforderlich.';
    if ($email === '')    $errors[] = 'E-Mail ist erforderlich.';
    if (strlen($password) < 8) $errors[] = 'Passwort muss mindestens 8 Zeichen haben.';

    if (empty($errors)) {
        // Dubletten-Check
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetch()) $errors[] = 'Benutzername bereits vergeben.';
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password_hash, company_id, is_verified, is_company_admin,
                                   force_pw_change, can_order, order_all_routes, is_admin, is_planner)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0)
            ");
            $stmt->execute([$username, $email, $hash, $company_id, $is_verified, $is_company_admin,
                             $force_pw_change, $can_order, $order_all_routes]);
            $newUserId = $pdo->lastInsertId();

            // Strecken-Berechtigungen
            $routePerms = $_POST['route_perms'] ?? [];
            $insStmt = $pdo->prepare("INSERT INTO user_route_permissions (user_id, route_id, can_plan, can_order) VALUES (?, ?, 0, ?)");
            foreach ($routePerms as $routeId => $perms) {
                $co = isset($perms['can_order']) ? 1 : 0;
                if ($co) {
                    $insStmt->execute([$newUserId, (int)$routeId, $co]);
                }
            }

            $pdo->commit();
            header('Location: index.php?success=user_added');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Fehler beim Speichern.';
        }
    }
}

$pageTitle = 'Neuen Benutzer anlegen';
include '../includes/header.php';
?>

<h1>Neuen Benutzer anlegen</h1>

<?php foreach ($errors as $e): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<form method="post">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label">Benutzername *</label>
                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">E-Mail *</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Passwort * <small class="text-muted">(mind. 8 Zeichen)</small></label>
                <input type="password" name="password" class="form-control" required minlength="8">
            </div>

            <hr>
            <div class="form-check mb-2">
                <input type="checkbox" name="is_verified" id="is_verified" class="form-check-input" checked>
                <label class="form-check-label" for="is_verified">Sofort freischalten</label>
            </div>
            <div class="form-check mb-2">
                <input type="checkbox" name="force_pw_change" id="force_pw_change" class="form-check-input" checked>
                <label class="form-check-label" for="force_pw_change">Passwortänderung beim ersten Login erzwingen</label>
            </div>
            <div class="form-check mb-2">
                <input type="checkbox" name="is_company_admin" id="is_company_admin" class="form-check-input">
                <label class="form-check-label" for="is_company_admin">Firmen-Admin <small class="text-muted">(Benutzerverwaltung)</small></label>
            </div>

            <hr>
            <div class="form-check mb-2">
                <input type="checkbox" name="can_order" id="can_order" class="form-check-input"
                       onchange="document.getElementById('routeBox').style.display=this.checked?'block':'none'">
                <label class="form-check-label" for="can_order">Darf Bestellungen aufgeben</label>
            </div>
            <div id="routeBox" style="display:none">
                <div class="ms-4 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="order_all_routes" id="order_all" value="1">
                        <label class="form-check-label" for="order_all">Alle Strecken</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="order_all_routes" id="order_restricted" value="0" checked>
                        <label class="form-check-label" for="order_restricted">Nur zugewiesene Strecken</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <h5>Strecken-Berechtigungen (Bestellen)</h5>
            <?php if (empty($routes)): ?>
                <p class="text-muted">Keine Strecken vorhanden.</p>
            <?php else: ?>
                <table class="table table-sm table-bordered">
                    <thead class="table-dark"><tr><th>Strecke</th><th class="text-center">Bestellen</th></tr></thead>
                    <tbody>
                        <?php foreach ($routes as $route): ?>
                        <tr>
                            <td><?= htmlspecialchars($route['name']) ?></td>
                            <td class="text-center">
                                <input type="checkbox" name="route_perms[<?= (int)$route['id'] ?>][can_order]" value="1">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <button type="submit" class="btn btn-primary">Benutzer anlegen</button>
    <a href="index.php" class="btn btn-secondary">Abbrechen</a>
</form>

<?php include '../includes/footer.php'; ?>
