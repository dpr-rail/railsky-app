<?php
require_once '../includes/db.php';
session_start();

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');

    if (!$email) {
        $errors[] = 'Bitte E-Mail-Adresse eingeben.';
    } else {
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ? AND is_verified = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Alten Token löschen und neuen generieren
            $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user['id']]);
            $token     = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 Stunde

            $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$user['id'], $token, $expiresAt]);

            $resetLink = APP_URL . '/auth/reset_password.php?token=' . $token;
            sendMail(
                $email,
                'Passwort zurücksetzen – ' . APP_NAME,
                '<p>Hallo ' . htmlspecialchars($user['username']) . ',</p>'
                . '<p>Sie haben eine Passwort-Zurücksetzung angefordert. Klicken Sie auf den folgenden Link:</p>'
                . '<p><a href="' . $resetLink . '">' . $resetLink . '</a></p>'
                . '<p>Der Link ist 1 Stunde gültig. Falls Sie diese Anfrage nicht gestellt haben, ignorieren Sie diese E-Mail.</p>'
            );
        }
        // Immer Erfolgsmeldung zeigen (verhindert User-Enumeration)
        $success = true;
    }
}

$pageTitle = 'Passwort vergessen';
include '../includes/header.php';
?>

<h2>Passwort zurücksetzen</h2>

<?php if ($success): ?>
<div class="alert alert-success">
  Falls ein Konto mit dieser E-Mail-Adresse existiert, wurde eine E-Mail mit einem Reset-Link gesendet.
</div>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endforeach; ?>

<?php if (!$success): ?>
<form method="post" style="max-width: 400px;">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label for="email" class="form-label">E-Mail-Adresse</label>
    <input type="email" name="email" id="email" class="form-control" required />
  </div>
  <button type="submit" class="btn btn-primary">Reset-Link anfordern</button>
  <a href="login.php" class="btn btn-link">Zurück zur Anmeldung</a>
</form>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
