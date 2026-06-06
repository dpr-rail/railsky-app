<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';
session_start();

// Already in the TOTP verification step (has secret) → wrong page
if (!empty($_SESSION['awaiting_totp'])) {
    header('Location: /auth/totp.php');
    exit;
}

$isMandatory = !empty($_SESSION['setup_totp']);
$isReset     = !empty($_SESSION['reset_totp']);

// Determine user_id source: pending (mandatory login flow) or session (logged in)
if ($isMandatory) {
    if (empty($_SESSION['pending_user_id'])) {
        header('Location: /auth/login.php');
        exit;
    }
    $user_id = (int)$_SESSION['pending_user_id'];
} else {
    if (empty($_SESSION['user_id'])) {
        header('Location: /auth/login.php');
        exit;
    }
    $user_id = (int)$_SESSION['user_id'];
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: /auth/login.php');
    exit;
}

// If already configured and not in forced or reset flow, redirect
if (!empty($user['totp_secret']) && !$isMandatory && !$isReset) {
    header('Location: /auth/profile.php');
    exit;
}

// Generate secret once and keep it in session until confirmed
if (empty($_SESSION['pending_totp_secret'])) {
    $_SESSION['pending_totp_secret'] = generate_totp_secret();
}
$secret = $_SESSION['pending_totp_secret'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $code = trim($_POST['code'] ?? '');

    if (!preg_match('/^\d{6}$/', $code)) {
        $errors[] = 'Bitte geben Sie einen 6-stelligen Code ein.';
    } elseif (verify_totp($secret, $code)) {
        $pdo->prepare("UPDATE users SET totp_secret = ? WHERE id = ?")->execute([$secret, $user_id]);
        unset($_SESSION['pending_totp_secret'], $_SESSION['setup_totp'], $_SESSION['reset_totp']);

        if ($isMandatory) {
            // Setup abgeschlossen – Session jetzt vollständig befüllen
            unset($_SESSION['pending_user_id']);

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
        header('Location: /auth/profile.php?msg=totp_enabled');
        exit;
    } else {
        $errors[] = 'Falscher Code. Bitte prüfen Sie die Uhrzeit Ihres Geräts und versuchen Sie es erneut.';
    }
}

$appName    = APP_NAME;
$username   = $user['username'] ?? $_SESSION['username'] ?? 'User';
$otpauthUri = 'otpauth://totp/' . rawurlencode($appName) . ':' . rawurlencode($username)
            . '?secret=' . $secret
            . '&issuer=' . rawurlencode($appName)
            . '&algorithm=SHA1&digits=6&period=30';

$pageTitle = '2FA einrichten';
include '../includes/header.php';
?>

<div style="max-width:520px;margin:0 auto;">

  <h1 class="mb-1">Zwei-Faktor-Authentifizierung <?= $isReset ? 'neu einrichten' : 'einrichten' ?></h1>
  <?php if ($isMandatory): ?>
    <p class="text-muted mb-4">Der Administrator hat 2FA für alle Benutzer vorgeschrieben. Bitte richten Sie jetzt eine Authenticator-App ein, bevor Sie fortfahren.</p>
  <?php elseif ($isReset): ?>
    <div class="alert alert-warning small mb-4"><i class="fa fa-exclamation-triangle me-1"></i>Das alte Gerät wird nach Abschluss getrennt. Scannen Sie den neuen QR-Code mit Ihrer Authenticator-App.</div>
  <?php else: ?>
    <p class="text-muted mb-4">Schützen Sie Ihr Konto mit einem zweiten Faktor.</p>
  <?php endif; ?>

  <?php foreach ($errors as $e): ?>
    <div class="alert alert-danger py-2 small"><i class="fa fa-exclamation-circle me-1"></i><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <div class="card mb-4">
    <div class="card-header fw-bold">Schritt 1 &ndash; App installieren</div>
    <div class="card-body small text-muted">
      Installieren Sie eine Authenticator-App auf Ihrem Smartphone, z.&nbsp;B.
      <strong>Google Authenticator</strong>, <strong>Aegis</strong> oder <strong>Authy</strong>.
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header fw-bold">Schritt 2 &ndash; Konto hinzufügen</div>
    <div class="card-body">
      <p class="small text-muted mb-3">Scannen Sie den QR-Code mit Ihrer Authenticator-App oder geben Sie den Schlüssel manuell ein.</p>
      <div class="text-center mb-3">
        <div id="qr-canvas" style="display:inline-block;"></div>
      </div>
      <div class="mb-0">
        <label class="form-label small fw-semibold">Manueller Schlüssel</label>
        <div class="d-flex align-items-center gap-2">
          <code class="bg-light border rounded px-2 py-1 flex-grow-1 text-break" id="totp-secret"><?= htmlspecialchars($secret) ?></code>
          <button type="button" class="btn btn-outline-secondary btn-sm" onclick="copySecret()" title="Kopieren">
            <i class="fa fa-copy"></i>
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header fw-bold">Schritt 3 &ndash; Code bestätigen</div>
    <div class="card-body">
      <p class="small text-muted mb-3">Geben Sie den aktuellen 6-stelligen Code aus der App ein, um die Einrichtung abzuschließen.</p>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label for="code" class="form-label fw-semibold">6-stelliger Code</label>
          <input type="text" name="code" id="code" class="form-control form-control-lg text-center"
                 inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                 autocomplete="one-time-code" required placeholder="000000" />
        </div>
        <button type="submit" class="btn btn-success btn-lg w-100 fw-semibold">
          <i class="fa fa-check me-2"></i>Einrichtung abschließen
        </button>
      </form>
    </div>
  </div>

  <?php if (!$isMandatory): ?>
  <div class="text-center">
    <a href="/auth/profile.php" class="text-muted small">Abbrechen</a>
  </div>
  <?php endif; ?>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
new QRCode(document.getElementById('qr-canvas'), {
    text: <?= json_encode($otpauthUri) ?>,
    width: 220,
    height: 220,
    correctLevel: QRCode.CorrectLevel.M
});

function copySecret() {
    navigator.clipboard.writeText(document.getElementById('totp-secret').textContent.trim())
        .then(() => alert('Schlüssel kopiert.'))
        .catch(() => {});
}
</script>

<?php include '../includes/footer.php'; ?>
