<?php
require_once '../includes/db.php';
session_start();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($password !== $confirm) {
        $errors[] = 'Passwörter stimmen nicht überein.';
    }
    if (!$username || !$email || !$password) {
        $errors[] = 'Alle Felder sind erforderlich.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Benutzername oder E-Mail existieren bereits.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, is_verified) VALUES (?, ?, ?, 0)");
            $stmt->execute([$username, $email, $hash]);
            // Admin-Benachrichtigung über neue Registrierung
            sendMail(
                ADMIN_EMAIL,
                'Neue Registrierung: ' . $username,
                '<p>Ein neuer Benutzer hat sich registriert und wartet auf Freischaltung:</p>'
                . '<ul><li><strong>Benutzername:</strong> ' . htmlspecialchars($username) . '</li>'
                . '<li><strong>E-Mail:</strong> ' . htmlspecialchars($email) . '</li></ul>'
                . '<p><a href="' . APP_URL . '/admin/index.php">Zum Admin-Panel</a></p>'
            );
            $success = true;
        }
    }
}
?>
<?php $pageTitle = 'Registrierung'; include '../includes/header.php'; ?>
<h2>Registrieren</h2>
<?php if ($success): ?>
<div class="alert alert-success">Registrierung erfolgreich. Bitte warten Sie auf Freischaltung durch den Admin.</div>
<?php endif; ?>
<?php foreach ($errors as $error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endforeach; ?>
<form method="post">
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
    <input type="password" name="password" id="password" class="form-control" required />
  </div>
  <div class="mb-3">
    <label for="confirm" class="form-label">Passwort bestätigen</label>
    <input type="password" name="confirm" id="confirm" class="form-control" required />
  </div>
  <button class="btn btn-primary">Registrieren</button>
</form>
<?php include '../includes/footer.php'; ?>
