<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';
session_start();

if (empty($_SESSION['pending_user_id']) || empty($_SESSION['awaiting_totp'])) {
    header('Location: /auth/login.php');
    exit;
}

$userId = (int)$_SESSION['pending_user_id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user || !$user['totp_secret']) {
    session_destroy();
    header('Location: /auth/login.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $code = trim($_POST['code'] ?? '');

    if (verify_totp($user['totp_secret'], $code)) {
        // TOTP bestätigt – Session vollständig befüllen
        unset($_SESSION['pending_user_id'], $_SESSION['awaiting_totp']);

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
    } else {
        $errors[] = 'Falscher Code. Bitte versuchen Sie es erneut.';
    }
}
?>
<?php $pageTitle = 'Zwei-Faktor-Authentifizierung'; include '../includes/header.php'; ?>

<div class="login-outer">
  <div class="login-card-wrap">

    <div class="text-center mb-4">
      <i class="fa fa-shield-alt mb-2" style="font-size: 2.8rem; color: #006633;"></i>
      <h1 class="h3 fw-bold mb-1">Zwei-Faktor-Authentifizierung</h1>
      <p class="text-muted mb-0 small">Bitte geben Sie den Code aus Ihrer Authenticator-App ein</p>
    </div>

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-danger py-2 small">
        <i class="fa fa-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?>
      </div>
    <?php endforeach; ?>

    <div class="card shadow border-0">
      <div class="card-body p-4">
        <form method="post" autocomplete="off">
          <?= csrf_field() ?>
          <div class="mb-4">
            <label for="code" class="form-label fw-semibold">6-stelliger Code</label>
            <input type="text" name="code" id="code" class="form-control form-control-lg text-center"
                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                   autocomplete="one-time-code" autofocus required placeholder="000000" />
          </div>
          <div class="d-grid">
            <button type="submit" class="btn btn-primary btn-lg fw-semibold">
              <i class="fa fa-check me-2"></i>Bestätigen
            </button>
          </div>
        </form>
      </div>
    </div>

    <div class="text-center mt-3">
      <a href="/auth/logout.php" class="text-muted small">Abbrechen und abmelden</a>
    </div>

  </div>
</div>

<?php include '../includes/footer.php'; ?>
