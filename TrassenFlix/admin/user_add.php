<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: ../auth/login.php');
    exit;
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username   = trim($_POST['username'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $company_id = $_POST['company_id'] ?: null;
    $is_admin   = isset($_POST['is_admin']) ? 1 : 0;
    $is_planner = isset($_POST['is_planner']) ? 1 : 0;
    $is_verified = isset($_POST['is_verified']) ? 1 : 0;

    if (!$username) $errors[] = 'Benutzername ist erforderlich.';
    if (!$email)    $errors[] = 'E-Mail ist erforderlich.';
    if (!$password) $errors[] = 'Passwort ist erforderlich.';
    if (strlen($password) < 8) $errors[] = 'Passwort muss mindestens 8 Zeichen haben.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Benutzername oder E-Mail existiert bereits.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, company_id, is_admin, is_planner, is_verified, force_pw_change) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$username, $email, $hash, $company_id, $is_admin, $is_planner, $is_verified]);
        $success = true;
    }
}

$companies = $pdo->query("SELECT * FROM companies ORDER BY name")->fetchAll();

$pageTitle = 'Benutzer anlegen';
include '../includes/header.php';
?>

<h1>Neuen Benutzer anlegen</h1>

<?php if ($success): ?>
<div class="alert alert-success">Benutzer wurde erfolgreich angelegt. Beim ersten Login muss das Passwort geändert werden.</div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endforeach; ?>

<form method="post" style="max-width: 500px;">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label for="username" class="form-label">Benutzername</label>
    <input type="text" name="username" id="username" class="form-control" required />
  </div>
  <div class="mb-3">
    <label for="email" class="form-label">E-Mail</label>
    <input type="email" name="email" id="email" class="form-control" required />
  </div>
  <div class="mb-3">
    <label for="password" class="form-label">Passwort</label>
    <input type="password" name="password" id="password" class="form-control" required minlength="8" />
    <div class="form-text">Mindestens 8 Zeichen. Der Benutzer muss das Passwort beim ersten Login ändern.</div>
  </div>
  <div class="mb-3">
    <label for="company_id" class="form-label">Firma</label>
    <select name="company_id" id="company_id" class="form-select">
      <option value="">-- Keine --</option>
      <?php foreach ($companies as $c): ?>
        <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="mb-3 form-check">
    <input type="checkbox" name="is_verified" id="is_verified" class="form-check-input" checked>
    <label for="is_verified" class="form-check-label">Freigeschaltet</label>
  </div>
  <div class="mb-3 form-check">
    <input type="checkbox" name="is_planner" id="is_planner" class="form-check-input">
    <label for="is_planner" class="form-check-label">Planer</label>
  </div>
  <div class="mb-3 form-check">
    <input type="checkbox" name="is_admin" id="is_admin" class="form-check-input">
    <label for="is_admin" class="form-check-label">Admin</label>
  </div>
  <button type="submit" class="btn btn-primary">Benutzer anlegen</button>
  <a href="/admin/users.php" class="btn btn-secondary">Zurück</a>
</form>

<?php include '../includes/footer.php'; ?>
