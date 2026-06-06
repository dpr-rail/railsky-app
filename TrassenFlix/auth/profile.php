<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$msg     = '';
$error   = '';

$stmt = $pdo->prepare("SELECT id, username, email, mail_order_confirm, mail_status_change, mail_new_order, is_planner, is_admin, is_company_admin, can_order, totp_secret FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: /auth/logout.php');
    exit;
}

$profileSettings = getSettings($pdo);
$totpRequired = !empty($profileSettings['require_totp']);

// Token-Daten laden
$apiTokenRow = $pdo->prepare("SELECT token, expires_at, reminder_sent FROM api_tokens WHERE user_id = ?");
$apiTokenRow->execute([$user_id]);
$apiToken = $apiTokenRow->fetch();

$icsTokenRow = $pdo->prepare("SELECT token, expires_at, reminder_sent FROM calendar_tokens WHERE user_id = ?");
$icsTokenRow->execute([$user_id]);
$icsToken = $icsTokenRow->fetch();

// POST-Handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'mail_prefs';

    if ($action === 'mail_prefs') {
        $mail_order_confirm = isset($_POST['mail_order_confirm']) ? 1 : 0;
        $mail_status_change = isset($_POST['mail_status_change']) ? 1 : 0;
        $mail_new_order     = isset($_POST['mail_new_order'])     ? 1 : 0;

        $pdo->prepare("
            UPDATE users SET
                mail_order_confirm = ?,
                mail_status_change = ?,
                mail_new_order     = ?
            WHERE id = ?
        ")->execute([$mail_order_confirm, $mail_status_change, $mail_new_order, $user_id]);

        $user['mail_order_confirm'] = $mail_order_confirm;
        $user['mail_status_change'] = $mail_status_change;
        $user['mail_new_order']     = $mail_new_order;
        $msg = 'E-Mail-Einstellungen gespeichert.';

    } elseif ($action === 'generate_api_token') {
        $months = min(12, max(1, (int)($_POST['expires_months'] ?? 12)));
        $expires_at = date('Y-m-d H:i:s', strtotime("+{$months} months"));
        $newToken   = bin2hex(random_bytes(16));

        if ($apiToken) {
            $pdo->prepare("UPDATE api_tokens SET token=?, expires_at=?, reminder_sent=0 WHERE user_id=?")
                ->execute([$newToken, $expires_at, $user_id]);
        } else {
            $pdo->prepare("INSERT INTO api_tokens (user_id, token, expires_at, reminder_sent) VALUES (?,?,?,0)")
                ->execute([$user_id, $newToken, $expires_at]);
        }
        $apiToken = ['token' => $newToken, 'expires_at' => $expires_at, 'reminder_sent' => 0];
        $msg = 'API-Token generiert. Bitte notieren Sie das Token jetzt – es wird nur einmal vollständig angezeigt.';

    } elseif ($action === 'disable_totp') {
        if (!$totpRequired) {
            $pdo->prepare("UPDATE users SET totp_secret = NULL WHERE id = ?")->execute([$user_id]);
            $user['totp_secret'] = null;
            $msg = '2FA wurde deaktiviert.';
        } else {
            $error = '2FA kann nicht deaktiviert werden, da der Administrator sie vorschreibt.';
        }

    } elseif ($action === 'reset_totp') {
        unset($_SESSION['pending_totp_secret']);
        $_SESSION['reset_totp'] = true;
        header('Location: /auth/totp_setup.php');
        exit;

    } elseif ($action === 'generate_ics_token') {
        $months = min(12, max(1, (int)($_POST['expires_months'] ?? 12)));
        $expires_at = date('Y-m-d H:i:s', strtotime("+{$months} months"));
        $newToken   = bin2hex(random_bytes(16));

        if ($icsToken) {
            $pdo->prepare("UPDATE calendar_tokens SET token=?, expires_at=?, reminder_sent=0 WHERE user_id=?")
                ->execute([$newToken, $expires_at, $user_id]);
        } else {
            $pdo->prepare("INSERT INTO calendar_tokens (user_id, token, expires_at, reminder_sent) VALUES (?,?,?,0)")
                ->execute([$user_id, $newToken, $expires_at]);
        }
        $icsToken = ['token' => $newToken, 'expires_at' => $expires_at, 'reminder_sent' => 0];
        $msg = 'ICS-Token generiert.';
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'totp_enabled') {
    $msg = 'Zwei-Faktor-Authentifizierung erfolgreich eingerichtet.';
}

$pageTitle = 'Mein Profil';
include '../includes/header.php';
?>

<h1>Mein Profil</h1>

<?php if ($msg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Benutzerdaten -->
    <div class="col-md-5">
        <div class="card mb-4">
            <div class="card-header"><strong>Benutzerdaten</strong></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Benutzername</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($user['username']) ?></dd>
                    <dt class="col-sm-4">E-Mail</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($user['email'] ?? '–') ?></dd>
                    <dt class="col-sm-4">Rolle</dt>
                    <dd class="col-sm-8">
                        <?php if ($user['is_admin']): ?>
                            <span class="badge bg-warning text-dark">Admin</span>
                        <?php elseif ($user['is_planner']): ?>
                            <span class="badge bg-info text-dark">Planer</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Besteller</span>
                        <?php endif; ?>
                        <?php if ($user['is_company_admin']): ?>
                            <span class="badge bg-primary">Firmen-Admin</span>
                        <?php endif; ?>
                    </dd>
                </dl>
            </div>
            <div class="card-footer">
                <a href="/auth/password_change.php" class="btn btn-outline-secondary btn-sm">Passwort ändern</a>
            </div>
        </div>
    </div>

    <!-- 2FA -->
    <div class="col-md-7">
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center gap-2">
                <strong>Zwei-Faktor-Authentifizierung</strong>
                <?php if ($totpRequired): ?>
                    <span class="badge bg-danger ms-auto">Pflicht</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (!empty($user['totp_secret'])): ?>
                    <p class="mb-0">
                        <span class="badge bg-success me-1"><i class="fa fa-check me-1"></i>Aktiv</span>
                        Ihr Konto ist mit einer Authenticator-App geschützt.
                    </p>
                <?php else: ?>
                    <p class="mb-0">
                        <span class="badge bg-secondary me-1">Inaktiv</span>
                        2FA ist für Ihr Konto noch nicht eingerichtet.
                        <?php if ($totpRequired): ?>
                            <br><small class="text-danger">Hinweis: Der Administrator schreibt 2FA vor. Sie werden beim nächsten Login zur Einrichtung aufgefordert.</small>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
            <div class="card-footer d-flex gap-2">
                <?php if (empty($user['totp_secret'])): ?>
                    <a href="/auth/totp_setup.php" class="btn btn-success btn-sm">
                        <i class="fa fa-shield-alt me-1"></i>2FA einrichten
                    </a>
                <?php else: ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="reset_totp">
                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            <i class="fa fa-sync me-1"></i>Neues Gerät einrichten
                        </button>
                    </form>
                    <?php if (!$totpRequired): ?>
                        <form method="post" onsubmit="return confirm('2FA wirklich deaktivieren?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="disable_totp">
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="fa fa-times me-1"></i>2FA deaktivieren
                            </button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- E-Mail-Einstellungen -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header"><strong>E-Mail-Benachrichtigungen</strong></div>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mail_prefs">
                <div class="card-body">
                    <p class="text-muted small mb-3">Wählen Sie, welche automatischen E-Mails Sie erhalten möchten.</p>
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="mail_order_confirm"
                               id="mail_order_confirm" <?= $user['mail_order_confirm'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="mail_order_confirm">
                            <strong>Bestellbestätigung</strong>
                            <br><small class="text-muted">Bestätigung nach erfolgreichem Aufgeben einer Bestellung</small>
                        </label>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="mail_status_change"
                               id="mail_status_change" <?= $user['mail_status_change'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="mail_status_change">
                            <strong>Statusänderungen</strong>
                            <br><small class="text-muted">Benachrichtigung wenn der Planer eine Bestellung bearbeitet</small>
                        </label>
                    </div>
                    <?php if (!empty($user['is_planner']) || !empty($user['is_admin'])): ?>
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="mail_new_order"
                               id="mail_new_order" <?= $user['mail_new_order'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="mail_new_order">
                            <strong>Neue Bestellung eingegangen</strong>
                            <br><small class="text-muted">Benachrichtigung wenn ein Besteller eine neue Bestellung aufgibt</small>
                        </label>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">Speichern</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($user['can_order']) || !empty($user['is_planner']) || !empty($user['is_admin'])): ?>
    <!-- API-Token -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><strong>API-Token</strong></div>
            <div class="card-body">
                <p class="text-muted small">Für den maschinellen Zugriff auf die Bestellungs-API.</p>
                <?php if ($apiToken): ?>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Aktuelles Token</label>
                        <code class="d-block bg-light border rounded px-2 py-1 small"><?= htmlspecialchars($apiToken['token']) ?></code>
                    </div>
                    <div class="mb-3 text-muted small">
                        Gültig bis:
                        <?php if ($apiToken['expires_at']): ?>
                            <?= htmlspecialchars(date('d.m.Y', strtotime($apiToken['expires_at']))) ?>
                            <?php if (strtotime($apiToken['expires_at']) < time()): ?>
                                <span class="badge bg-danger">Abgelaufen</span>
                            <?php elseif (strtotime($apiToken['expires_at']) < strtotime('+1 month')): ?>
                                <span class="badge bg-warning text-dark">Läuft bald ab</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <em>unbegrenzt</em>
                        <?php endif; ?>
                    </div>
                    <div class="mb-2 small">
                        <strong>API-Links:</strong><br>
                        <a href="<?= APP_URL ?>/api/get_order.php?token=<?= urlencode($apiToken['token']) ?>&train_number=&operation_date=" class="text-break small">
                            <?= APP_URL ?>/api/get_order.php?token=…
                        </a>
                    </div>
                <?php else: ?>
                    <p class="text-muted small">Noch kein API-Token generiert.</p>
                <?php endif; ?>
            </div>
            <div class="card-footer">
                <form method="post" class="d-flex flex-wrap align-items-center gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="generate_api_token">
                    <label for="api_expires" class="form-label mb-0 small">Gültigkeit:</label>
                    <select name="expires_months" id="api_expires" class="form-select form-select-sm" style="width:auto">
                        <option value="1">1 Monat</option>
                        <option value="3">3 Monate</option>
                        <option value="6">6 Monate</option>
                        <option value="12" selected>12 Monate</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary"
                        onclick="return confirm('API-Token neu generieren? Das alte Token wird ungültig.')">
                        <?= $apiToken ? 'Neu generieren' : 'Generieren' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ICS-Token (für alle) -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><strong>Kalender-Feed (ICS)</strong></div>
            <div class="card-body">
                <p class="text-muted small">Abonnieren Sie Ihre Bestellungen in einem Kalender-Programm.</p>
                <?php if ($icsToken): ?>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">ICS-Link</label>
                        <code class="d-block bg-light border rounded px-2 py-1 small text-break">
                            <?= APP_URL ?>/calendar/ics.php?token=<?= htmlspecialchars($icsToken['token']) ?>
                        </code>
                    </div>
                    <div class="mb-2 text-muted small">
                        Gültig bis:
                        <?php if ($icsToken['expires_at']): ?>
                            <?= htmlspecialchars(date('d.m.Y', strtotime($icsToken['expires_at']))) ?>
                            <?php if (strtotime($icsToken['expires_at']) < time()): ?>
                                <span class="badge bg-danger">Abgelaufen</span>
                            <?php elseif (strtotime($icsToken['expires_at']) < strtotime('+1 month')): ?>
                                <span class="badge bg-warning text-dark">Läuft bald ab</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <em>unbegrenzt</em>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small">Noch kein Kalender-Token generiert.</p>
                <?php endif; ?>
            </div>
            <div class="card-footer">
                <form method="post" class="d-flex flex-wrap align-items-center gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="generate_ics_token">
                    <label for="ics_expires" class="form-label mb-0 small">Gültigkeit:</label>
                    <select name="expires_months" id="ics_expires" class="form-select form-select-sm" style="width:auto">
                        <option value="1">1 Monat</option>
                        <option value="3">3 Monate</option>
                        <option value="6">6 Monate</option>
                        <option value="12" selected>12 Monate</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary"
                        onclick="return confirm('ICS-Token neu generieren? Bestehende Kalender-Abonnements werden ungültig.')">
                        <?= $icsToken ? 'Neu generieren' : 'Generieren' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
