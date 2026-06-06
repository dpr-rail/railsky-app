<?php
require_once '../includes/db.php';
session_start();

$token = trim($_GET['token'] ?? '');
$errors = [];
$success = false;

if (!$token) {
    header('Location: /auth/login.php');
    exit;
}

// Token validieren
$stmt = $pdo->prepare("SELECT pr.*, u.username FROM password_resets pr JOIN users u ON pr.user_id = u.id WHERE pr.token = ? AND pr.expires_at > NOW()");
$stmt->execute([$token]);
$reset = $stmt->fetch();

if (!$reset) {
    $pageTitle = 'Ungültiger Link';
    include '../includes/header.php';
    echo '<div class="alert alert-danger">Dieser Link ist ungültig oder abgelaufen. <a href="forgot_password.php">Neuen Link anfordern</a></div>';
    include '../includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!$password || !$confirm) {
        $errors[] = 'Alle Felder sind erforderlich.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwörter stimmen nicht überein.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Passwort muss mindestens 8 Zeichen haben.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash = ?, force_pw_change = 0 WHERE id = ?")->execute([$hash, $reset['user_id']]);
        $pdo->prepare("DELETE FROM password_resets WHERE token = ?")->execute([$token]);
        $success = true;
    }
}

$pageTitle = 'Neues Passwort festlegen';
include '../includes/header.php';
?>

<h2>Neues Passwort festlegen</h2>

<?php if ($success): ?>
<div class="alert alert-success">
  Passwort erfolgreich geändert. <a href="login.php">Jetzt einloggen</a>
</div>
<?php else: ?>

<p>Neues Passwort für <strong><?= htmlspecialchars($reset['username']) ?></strong>:</p>

<?php foreach ($errors as $error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endforeach; ?>

<form method="post" style="max-width: 400px;">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label for="password" class="form-label">Neues Passwort</label>
    <input type="password" name="password" id="password" class="form-control" required minlength="8" />
  </div>
  <div class="mb-3">
    <label for="confirm" class="form-label">Passwort bestätigen</label>
    <input type="password" name="confirm" id="confirm" class="form-control" required minlength="8" />
  </div>
  <button type="submit" class="btn btn-primary">Passwort speichern</button>
</form>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
