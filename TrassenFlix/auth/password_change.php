<?php
require_once '../includes/db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (!$password || !$confirm) {
        $errors[] = 'Alle Felder sind erforderlich.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwörter stimmen nicht überein.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, force_pw_change = 0 WHERE id = ?");
        $stmt->execute([$hash, $_SESSION['user_id']]);
        $_SESSION['force_pw_change'] = false;
        $success = true;
        header('Location: /');
        exit;
    }
}
?>
<?php $pageTitle = 'Passwort ändern'; include '../includes/header.php'; ?>
<h2>Neues Passwort festlegen</h2>
<?php foreach ($errors as $error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endforeach; ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label for="password" class="form-label">Neues Passwort</label>
    <input type="password" name="password" id="password" class="form-control" required />
  </div>
  <div class="mb-3">
    <label for="confirm" class="form-label">Passwort bestätigen</label>
    <input type="password" name="confirm" id="confirm" class="form-control" required />
  </div>
  <button class="btn btn-primary">Speichern</button>
</form>
<?php include '../includes/footer.php'; ?>

