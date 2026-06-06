<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

$msg   = '';
$error = '';
$sentCount = 0;

// Alle Strecken für Empfängerauswahl
$routes = $pdo->query("SELECT id, name FROM routes ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $subject    = trim($_POST['subject'] ?? '');
    $body_text  = trim($_POST['body']    ?? '');
    $sel_roles  = $_POST['roles']        ?? [];
    $sel_routes = $_POST['route_ids']    ?? [];

    if ($subject === '') $error = 'Betreff darf nicht leer sein.';
    if ($body_text === '') $error = 'Nachrichtentext darf nicht leer sein.';
    if (empty($sel_roles) && empty($sel_routes)) $error = 'Bitte mindestens eine Rolle oder Strecke auswählen.';

    if (!$error) {
        // Empfänger ermitteln
        $conditions = [];
        $params     = [];

        // Rollen-Filter
        $roleConditions = [];
        if (in_array('admin', $sel_roles))    $roleConditions[] = "u.is_admin = 1";
        if (in_array('planner', $sel_roles))  $roleConditions[] = "(u.is_planner = 1 AND u.is_admin = 0)";
        if (in_array('besteller', $sel_roles)) $roleConditions[] = "(u.is_admin = 0 AND u.is_planner = 0)";

        // Strecken-Filter
        $routeCondition = '';
        if (!empty($sel_routes)) {
            $pls = implode(',', array_fill(0, count($sel_routes), '?'));
            $routeCondition = "u.id IN (
                SELECT DISTINCT urp.user_id FROM user_route_permissions urp
                WHERE urp.route_id IN ($pls) AND urp.can_order = 1
            )";
            $params = array_merge($params, $sel_routes);
        }

        // Kombinieren: Rollen ODER Strecken
        $allConditions = [];
        if (!empty($roleConditions))  $allConditions[] = '(' . implode(' OR ', $roleConditions) . ')';
        if ($routeCondition !== '')   $allConditions[] = $routeCondition;

        $whereSQL = 'u.is_verified = 1 AND u.email IS NOT NULL AND u.email != \'\'';
        if (!empty($allConditions)) {
            $whereSQL .= ' AND (' . implode(' OR ', $allConditions) . ')';
        }

        $recipients = $pdo->prepare("SELECT DISTINCT u.id, u.username, u.email FROM users u WHERE $whereSQL");
        $recipients->execute($params);
        $recipients = $recipients->fetchAll();

        // Mails versenden
        $htmlBody = '<p>' . nl2br(htmlspecialchars($body_text)) . '</p>'
                  . '<p style="margin-top:16px;color:#888;font-size:12px">Diese Nachricht wurde über das ' . APP_NAME . '-System versendet.</p>';

        foreach ($recipients as $r) {
            $personalBody = '<p>Hallo ' . htmlspecialchars($r['username']) . ',</p>' . $htmlBody;
            sendMail($r['email'], $subject, $personalBody);
            $sentCount++;
        }

        $msg = "Nachricht erfolgreich an $sentCount Empfänger versendet.";

        // Felder zurücksetzen
        $subject   = '';
        $body_text = '';
        $sel_roles  = [];
        $sel_routes = [];
    }
}

$pageTitle = 'Nachricht versenden';
include '../includes/header.php';
?>

<h1>Nachricht an Benutzer versenden</h1>
<p class="text-muted">Verfassen Sie eine Nachricht und wählen Sie die Empfänger nach Rolle und/oder Strecke aus.</p>

<?php if ($msg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" class="row g-4">
    <?= csrf_field() ?>

    <div class="col-12">
        <label for="subject" class="form-label fw-bold">Betreff *</label>
        <input type="text" name="subject" id="subject" class="form-control"
               value="<?= htmlspecialchars($subject ?? '') ?>" required>
    </div>

    <div class="col-12">
        <label for="body" class="form-label fw-bold">Nachricht *</label>
        <textarea name="body" id="body" class="form-control" rows="8" required><?= htmlspecialchars($body_text ?? '') ?></textarea>
    </div>

    <div class="col-md-5">
        <fieldset class="border rounded p-3">
            <legend class="float-none w-auto px-2 fw-bold fs-6">Empfänger nach Rolle</legend>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="roles[]" value="besteller"
                       id="role_besteller" <?= in_array('besteller', $sel_roles ?? []) ? 'checked' : '' ?>>
                <label class="form-check-label" for="role_besteller">Alle Besteller</label>
            </div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="roles[]" value="planner"
                       id="role_planner" <?= in_array('planner', $sel_roles ?? []) ? 'checked' : '' ?>>
                <label class="form-check-label" for="role_planner">Alle Planer</label>
            </div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="roles[]" value="admin"
                       id="role_admin" <?= in_array('admin', $sel_roles ?? []) ? 'checked' : '' ?>>
                <label class="form-check-label" for="role_admin">Alle Admins</label>
            </div>
        </fieldset>
    </div>

    <div class="col-md-7">
        <fieldset class="border rounded p-3 h-100">
            <legend class="float-none w-auto px-2 fw-bold fs-6">Empfänger nach Strecke</legend>
            <div class="form-text mb-2">Besteller, die für mindestens eine der gewählten Strecken berechtigt sind.</div>
            <?php foreach ($routes as $r): ?>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" name="route_ids[]"
                       value="<?= (int)$r['id'] ?>"
                       id="route_<?= (int)$r['id'] ?>"
                       <?= in_array($r['id'], $sel_routes ?? []) ? 'checked' : '' ?>>
                <label class="form-check-label" for="route_<?= (int)$r['id'] ?>">
                    <?= htmlspecialchars($r['name']) ?>
                </label>
            </div>
            <?php endforeach; ?>
            <?php if (empty($routes)): ?>
                <span class="text-muted small">Keine Strecken angelegt.</span>
            <?php endif; ?>
        </fieldset>
    </div>

    <div class="col-12">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-paper-plane me-1"></i> Nachricht versenden
        </button>
        <a href="index.php" class="btn btn-outline-secondary ms-2">Abbrechen</a>
    </div>
</form>

<?php include '../includes/footer.php'; ?>
