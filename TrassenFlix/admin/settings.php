<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

$settings = getSettings($pdo);
$saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");

    // Checkboxen
    foreach (['fee_new_order', 'fee_change', 'fee_cancel', 'require_totp'] as $key) {
        $stmt->execute([$key, isset($_POST[$key]) ? '1' : '0']);
    }
    // Textfelder
    foreach (['app_name', 'app_color', 'header_text', 'footer_text', 'impressum', 'disclaimer', 'railsky_admin_token'] as $key) {
        $stmt->execute([$key, trim($_POST[$key] ?? '')]);
    }

    // Static cache leeren
    $settings = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
    $saved = true;
}

$pageTitle = 'Einstellungen';
include '../includes/header.php';
?>

<div class="container my-4">
    <h1 class="mb-4">Einstellungen</h1>

    <?php if ($saved): ?>
        <div class="alert alert-success">Einstellungen gespeichert.</div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
        <div class="card mb-4">
            <div class="card-header fw-bold">Gebühren</div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    Wenn eine Aktion als kostenpflichtig markiert ist, erhalten alle entsprechenden Aktionsbuttons
                    einen Hinweis <span class="badge bg-danger">kostenpflichtig</span>.
                </p>
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="fee_new_order" name="fee_new_order"
                           <?= !empty($settings['fee_new_order']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="fee_new_order">
                        <strong>Neue Bestellung</strong> ist kostenpflichtig
                    </label>
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="fee_change" name="fee_change"
                           <?= !empty($settings['fee_change']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="fee_change">
                        <strong>Änderung nach Planer-Bearbeitung</strong> ist kostenpflichtig
                        <small class="text-muted d-block">Gilt für Änderungen bei Bestellungen im Status „Angenommen"</small>
                    </label>
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="fee_cancel" name="fee_cancel"
                           <?= !empty($settings['fee_cancel']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="fee_cancel">
                        <strong>Stornierung nach Planer-Bearbeitung</strong> ist kostenpflichtig
                        <small class="text-muted d-block">Gilt für Stornierungen bei Bestellungen im Status „Angenommen"</small>
                    </label>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header fw-bold">System</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="app_name">System-Titel <small class="text-muted fw-normal">(Anzeige in Navbar, Browser-Tab und Footer)</small></label>
                    <input type="text" class="form-control" id="app_name" name="app_name"
                           value="<?= htmlspecialchars($settings['app_name'] ?? APP_NAME) ?>"
                           placeholder="<?= htmlspecialchars(APP_NAME) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="app_color">Navbar- / Footer-Farbe</label>
                    <div class="d-flex align-items-center gap-3">
                        <input type="color" class="form-control form-control-color" id="app_color" name="app_color"
                               value="<?= htmlspecialchars($settings['app_color'] ?? APP_COLOR) ?>">
                        <small class="text-muted">Standard: <?= htmlspecialchars(APP_COLOR) ?></small>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="header_text">Header-Ankündigung <small class="text-muted fw-normal">(wird als Banner unter der Navbar angezeigt; leer = kein Banner)</small></label>
                    <textarea class="form-control" id="header_text" name="header_text" rows="2"
                              placeholder="z.B. Wartungsarbeiten am 10.05. von 22–24 Uhr"><?= htmlspecialchars($settings['header_text'] ?? '') ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="footer_text">Footer-Text <small class="text-muted fw-normal">(erscheint über der Copyright-Zeile; HTML erlaubt)</small></label>
                    <textarea class="form-control" id="footer_text" name="footer_text" rows="3"
                              placeholder="Adresse, Kontakt, weitere Links..."><?= htmlspecialchars($settings['footer_text'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header fw-bold">Rechtliches</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="impressum">Impressum <small class="text-muted fw-normal">(HTML erlaubt; öffentlich erreichbar unter <code>/impressum.php</code>)</small></label>
                    <textarea class="form-control font-monospace" id="impressum" name="impressum" rows="10"
                              placeholder="Angaben gemäß § 5 TMG..."><?= htmlspecialchars($settings['impressum'] ?? '') ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="disclaimer">Disclaimer <small class="text-muted fw-normal">(HTML erlaubt; öffentlich erreichbar unter <code>/disclaimer.php</code>)</small></label>
                    <textarea class="form-control font-monospace" id="disclaimer" name="disclaimer" rows="8"
                              placeholder="Haftungsausschluss..."><?= htmlspecialchars($settings['disclaimer'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header fw-bold">Sicherheit</div>
            <div class="card-body">
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="require_totp" name="require_totp"
                           <?= !empty($settings['require_totp']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="require_totp">
                        <strong>Zwei-Faktor-Authentifizierung (TOTP) für alle Benutzer vorschreiben</strong>
                        <small class="text-muted d-block">Benutzer ohne eingerichtete 2FA werden beim nächsten Login zur Einrichtung aufgefordert.</small>
                    </label>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header fw-bold">Railsky-Integration</div>
            <div class="card-body">
                <p class="text-muted mb-3">
                    Verbindung zum <strong>Railsky</strong>-System. Railsky übermittelt Stammdaten (Strecken,
                    Betriebsstellen, EVU-Kunden) und empfängt neue Bestellungen per Webhook.
                </p>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="railsky_admin_token">
                        Admin-Token
                        <small class="text-muted fw-normal">
                            (wird von Railsky beim Stammdaten-Sync mitgeschickt — muss dort identisch konfiguriert sein)
                        </small>
                    </label>
                    <div class="input-group">
                        <input type="password" class="form-control font-monospace" id="railsky_admin_token"
                               name="railsky_admin_token"
                               value="<?= htmlspecialchars($settings['railsky_admin_token'] ?? '') ?>"
                               placeholder="Leer = Stammdaten-Sync deaktiviert"
                               autocomplete="off">
                        <button class="btn btn-outline-secondary" type="button"
                                onclick="const f=document.getElementById('railsky_admin_token');f.type=f.type==='password'?'text':'password'">
                            Anzeigen
                        </button>
                        <button class="btn btn-outline-secondary" type="button"
                                onclick="const t=document.getElementById('railsky_admin_token');const v=Array.from(crypto.getRandomValues(new Uint8Array(32))).map(b=>b.toString(16).padStart(2,'0')).join('');t.value=v;t.type='text';">
                            Neuen Token generieren
                        </button>
                    </div>
                    <small class="text-muted">
                        Token dann in Railsky unter <em>Mandant-Einstellungen → TrassenFlix-Integration → Admin-Token</em> eintragen.
                    </small>
                </div>
                <?php if (!empty($settings['railsky_admin_token'])): ?>
                <div class="alert alert-success py-2 mb-0">
                    ✓ Stammdaten-Sync aktiv — Railsky kann Strecken, Betriebsstellen und EVU-Kunden übermitteln.
                </div>
                <?php else: ?>
                <div class="alert alert-warning py-2 mb-0">
                    Kein Token gesetzt — Stammdaten-Sync von Railsky ist deaktiviert.
                </div>
                <?php endif; ?>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Speichern</button>
        <a href="/admin/index.php" class="btn btn-outline-secondary ms-2">Zurück zum Dashboard</a>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
