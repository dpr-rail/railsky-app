<?php
require_once '../includes/db.php';
session_start();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Brute-Force-Schutz: max. 5 Versuche, dann 15 Minuten Sperre
    $now = time();
    if (!empty($_SESSION['login_block_until']) && $now < $_SESSION['login_block_until']) {
        $wait = ceil(($_SESSION['login_block_until'] - $now) / 60);
        $errors[] = "Zu viele fehlgeschlagene Versuche. Bitte warten Sie noch $wait Minute(n).";
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username && $password) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                unset($_SESSION['login_attempts'], $_SESSION['login_block_until']);

                if (!$user['is_verified']) {
                    $errors[] = 'Ihr Konto ist noch nicht durch den Admin freigeschaltet.';
                } else {
                    session_regenerate_id(true);

                    if (!empty($user['totp_secret'])) {
                        $_SESSION['pending_user_id'] = $user['id'];
                        $_SESSION['awaiting_totp']   = true;
                        header('Location: /auth/totp.php');
                        exit;
                    }

                    $loginSettings = getSettings($pdo);
                    if (!empty($loginSettings['require_totp'])) {
                        $_SESSION['pending_user_id'] = $user['id'];
                        $_SESSION['setup_totp']      = true;
                        header('Location: /auth/totp_setup.php');
                        exit;
                    }

                    // Kein TOTP – Session sofort vollständig befüllen
                    $stmt = $pdo->prepare("SELECT name FROM companies WHERE id = ?");
                    $stmt->execute([$user['company_id']]);
                    $company = $stmt->fetch();

                    $_SESSION['user_id']          = $user['id'];
                    $_SESSION['is_admin']         = $user['is_admin'];
                    $_SESSION['is_planner']       = $user['is_planner'] ?? 0;
                    $_SESSION['is_company_admin'] = $user['is_company_admin'] ?? 0;
                    $_SESSION['force_pw_change']  = $user['force_pw_change'];
                    $_SESSION['company_id']       = $user['company_id'];
                    $_SESSION['username']         = $user['username'];
                    $_SESSION['company_name']     = $company['name'] ?? '';

                    if ($user['force_pw_change']) {
                        header('Location: /auth/password_change.php');
                        exit;
                    }

                    header('Location: /');
                    exit;
                }
            } else {
                $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
                if ($_SESSION['login_attempts'] >= 5) {
                    $_SESSION['login_block_until'] = $now + 900;
                    $_SESSION['login_attempts'] = 0;
                    $errors[] = 'Zu viele fehlgeschlagene Versuche. Konto für 15 Minuten gesperrt.';
                } else {
                    $remaining = 5 - $_SESSION['login_attempts'];
                    $errors[] = "Ungültiger Benutzername oder Passwort. Noch $remaining Versuch(e) vor Sperre.";
                }
            }
        } else {
            $errors[] = 'Bitte füllen Sie alle Felder aus.';
        }
    }
}
?>
<?php $pageTitle = 'Anmelden'; include '../includes/header.php'; ?>

<div class="login-outer">
  <div class="login-card-wrap">

    <div class="text-center mb-4">
      <i class="fa fa-train mb-2" style="font-size: 2.8rem; color: #006633;"></i>
      <h1 class="h3 fw-bold mb-1"><?= htmlspecialchars(APP_NAME) ?></h1>
      <p class="text-muted mb-0 small">Bitte melden Sie sich an</p>
    </div>

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-danger py-2 small">
        <i class="fa fa-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
      </div>
    <?php endforeach; ?>

    <div class="card shadow border-0">
      <div class="card-body p-4">
        <form method="post" autocomplete="on">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label for="username" class="form-label fw-semibold">Benutzername</label>
            <input type="text" name="username" id="username" class="form-control form-control-lg"
                   autocomplete="username" inputmode="text" autofocus required />
          </div>
          <div class="mb-4">
            <label for="password" class="form-label fw-semibold">Passwort</label>
            <input type="password" name="password" id="password" class="form-control form-control-lg"
                   autocomplete="current-password" required />
          </div>
          <div class="d-grid mb-3">
            <button type="submit" class="btn btn-primary btn-lg fw-semibold">
              <i class="fa fa-sign-in-alt me-2"></i>Einloggen
            </button>
          </div>
          <div class="text-center">
            <a href="forgot_password.php" class="text-muted small">Passwort vergessen?</a>
          </div>
        </form>
      </div>
    </div>

  </div>
</div>

<?php include '../includes/footer.php'; ?>
