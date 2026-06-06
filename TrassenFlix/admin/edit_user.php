<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/totp.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

$userId = $_GET['id'] ?? null;
if (!$userId) {
    header('Location: index.php');
    exit;
}

$errors  = [];
$success = false;

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();
if (!$user) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $is_verified       = isset($_POST['is_verified'])       ? 1 : 0;
    $is_admin          = isset($_POST['is_admin'])          ? 1 : 0;
    $is_planner        = isset($_POST['is_planner'])        ? 1 : 0;
    $is_company_admin  = isset($_POST['is_company_admin'])  ? 1 : 0;
    $can_order         = isset($_POST['can_order'])         ? 1 : 0;
    $order_all_routes = ($can_order && isset($_POST['order_all_routes']) && $_POST['order_all_routes'] === '1') ? 1 : 0;
    $force_pw_change  = isset($_POST['force_pw_change']) ? 1 : 0;
    $company_id       = $_POST['company_id'] ?: null;

    $totp_secret = $user['totp_secret'];
    if (isset($_POST['reset_totp']) && $_POST['reset_totp'] === '1') {
        $totp_secret = null;
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE users SET is_verified=?, is_admin=?, is_planner=?, is_company_admin=?, can_order=?, order_all_routes=?, force_pw_change=?, company_id=?, totp_secret=? WHERE id=?");
        $stmt->execute([$is_verified, $is_admin, $is_planner, $is_company_admin, $can_order, $order_all_routes, $force_pw_change, $company_id, $totp_secret, $userId]);

        // Strecken-Berechtigungen speichern
        $pdo->prepare("DELETE FROM user_route_permissions WHERE user_id = ?")->execute([$userId]);

        $routePerms = $_POST['route_perms'] ?? [];
        $insStmt = $pdo->prepare("INSERT INTO user_route_permissions (user_id, route_id, can_plan, can_order) VALUES (?, ?, ?, ?)");
        foreach ($routePerms as $routeId => $perms) {
            $cp = isset($perms['can_plan'])  ? 1 : 0;
            $co = isset($perms['can_order']) ? 1 : 0;
            if ($cp || $co) {
                $insStmt->execute([$userId, (int)$routeId, $cp, $co]);
            }
        }

        $pdo->commit();
        $success = true;

        // User-Daten neu laden
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

    } catch (Exception $e) {
        $pdo->rollBack();
        $errors[] = 'Fehler beim Speichern: ' . ($e->getMessage());
    }
}

// Alle Firmen und Strecken laden
$companies = $pdo->query("SELECT * FROM companies ORDER BY name")->fetchAll();
$routes    = $pdo->query("SELECT * FROM routes ORDER BY name")->fetchAll();

// Aktuelle Strecken-Berechtigungen laden
$permStmt = $pdo->prepare("SELECT route_id, can_plan, can_order FROM user_route_permissions WHERE user_id = ?");
$permStmt->execute([$userId]);
$existingPerms = [];
foreach ($permStmt->fetchAll() as $row) {
    $existingPerms[$row['route_id']] = $row;
}

$pageTitle = "Benutzer bearbeiten: " . $user['username'];
include '../includes/header.php';
?>

<h1>Benutzer bearbeiten: <?= htmlspecialchars($user['username']) ?></h1>

<?php if ($success): ?>
<div class="alert alert-success">Änderungen gespeichert.</div>
<?php endif; ?>
<?php foreach ($errors as $e): ?>
<div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<form method="post">
  <?= csrf_field() ?>

  <div class="row">
    <div class="col-md-5">
      <h5>Basisdaten</h5>

      <div class="mb-3 form-check">
        <input type="checkbox" name="is_verified" id="is_verified" class="form-check-input" <?= $user['is_verified'] ? 'checked' : '' ?>>
        <label for="is_verified" class="form-check-label">Freigeschaltet</label>
      </div>
      <div class="mb-3 form-check">
        <input type="checkbox" name="force_pw_change" id="force_pw_change" class="form-check-input" <?= $user['force_pw_change'] ? 'checked' : '' ?>>
        <label for="force_pw_change" class="form-check-label">Passwortänderung beim nächsten Login erzwingen</label>
      </div>
      <div class="mb-3">
        <label for="company_id" class="form-label">Firma</label>
        <select name="company_id" id="company_id" class="form-select">
          <option value="">-- Keine --</option>
          <?php foreach ($companies as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $c['id'] == $user['company_id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="fw-semibold small">Zwei-Faktor-Authentifizierung:</span>
          <?php if (!empty($user['totp_secret'])): ?>
            <span class="badge bg-success">Aktiv</span>
          <?php else: ?>
            <span class="badge bg-secondary">Nicht eingerichtet</span>
          <?php endif; ?>
        </div>
        <?php if (!empty($user['totp_secret'])): ?>
        <div class="form-check">
          <input type="checkbox" name="reset_totp" id="reset_totp" class="form-check-input" value="1">
          <label for="reset_totp" class="form-check-label">
            2FA zurücksetzen
            <small class="text-muted d-block">Der User muss sich beim nächsten Login neu einrichten.</small>
          </label>
        </div>
        <?php endif; ?>
      </div>

      <hr>
      <h5>Rollen</h5>

      <div class="mb-3 form-check">
        <input type="checkbox" name="is_admin" id="is_admin" class="form-check-input" <?= $user['is_admin'] ? 'checked' : '' ?>>
        <label for="is_admin" class="form-check-label">Admin <small class="text-muted">(voller Zugriff)</small></label>
      </div>
      <div class="mb-3 form-check">
        <input type="checkbox" name="is_planner" id="is_planner" class="form-check-input" <?= !empty($user['is_planner']) ? 'checked' : '' ?>>
        <label for="is_planner" class="form-check-label">Planer <small class="text-muted">(Planer-Dashboard, nur zugewiesene Strecken)</small></label>
      </div>
      <div class="mb-3 form-check">
        <input type="checkbox" name="is_company_admin" id="is_company_admin" class="form-check-input" <?= !empty($user['is_company_admin']) ? 'checked' : '' ?>>
        <label for="is_company_admin" class="form-check-label">Firmen-Admin <small class="text-muted">(Benutzerverwaltung für eigene Firma)</small></label>
      </div>

      <hr>
      <h5>Bestell-Berechtigung</h5>

      <div class="mb-2 form-check">
        <input type="checkbox" name="can_order" id="can_order" class="form-check-input"
               <?= !empty($user['can_order']) ? 'checked' : '' ?>
               onchange="document.getElementById('orderRouteBox').style.display = this.checked ? 'block' : 'none'">
        <label for="can_order" class="form-check-label">Darf Bestellungen aufgeben</label>
      </div>

      <div id="orderRouteBox" style="<?= empty($user['can_order']) ? 'display:none' : '' ?>">
        <div class="ms-4 mb-3">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="order_all_routes" id="order_all" value="1"
                   <?= !empty($user['order_all_routes']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="order_all">Alle Strecken</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="order_all_routes" id="order_restricted" value="0"
                   <?= empty($user['order_all_routes']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="order_restricted">Nur zugewiesene Strecken <small class="text-muted">(Spalte „Bestellen" in Tabelle rechts)</small></label>
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-7">
      <h5>Strecken-Berechtigungen</h5>
      <p class="text-muted small">
        <strong>Planen:</strong> Planer sieht Bestellungen dieser Strecke im Planer-Dashboard.<br>
        <strong>Bestellen:</strong> User darf auf dieser Strecke bestellen (nur relevant wenn „Nur zugewiesene Strecken" gewählt).
      </p>

      <?php if (empty($routes)): ?>
        <p class="text-muted">Keine Strecken vorhanden.</p>
      <?php else: ?>
        <table class="table table-sm table-bordered align-middle">
          <thead class="table-dark">
            <tr>
              <th>Strecke</th>
              <th class="text-center">Planen</th>
              <th class="text-center">Bestellen</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($routes as $route): ?>
            <?php $perm = $existingPerms[$route['id']] ?? []; ?>
            <tr>
              <td><?= htmlspecialchars($route['name']) ?></td>
              <td class="text-center">
                <input type="checkbox"
                       name="route_perms[<?= (int)$route['id'] ?>][can_plan]"
                       value="1"
                       <?= !empty($perm['can_plan']) ? 'checked' : '' ?>>
              </td>
              <td class="text-center">
                <input type="checkbox"
                       name="route_perms[<?= (int)$route['id'] ?>][can_order]"
                       value="1"
                       <?= !empty($perm['can_order']) ? 'checked' : '' ?>>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <button class="btn btn-primary">Speichern</button>
  <a href="/admin/users.php" class="btn btn-secondary">Zurück</a>
</form>

<?php include '../includes/footer.php'; ?>
