<?php
require_once '../includes/db.php';
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

// Nur Firmenadmins (oder Systemadmins)
if (empty($_SESSION['is_company_admin']) && empty($_SESSION['is_admin'])) {
    header('Location: /shop/index.php');
    exit;
}

$user_id    = (int)$_SESSION['user_id'];
$company_id = (int)($_SESSION['company_id'] ?? 0);

// Systemadmin kann für eine bestimmte Firma verwalten
if (!empty($_SESSION['is_admin']) && !empty($_GET['company_id'])) {
    $company_id = (int)$_GET['company_id'];
}

if (!$company_id) {
    header('Location: /shop/index.php');
    exit;
}

// Firmenname laden
$compRow = $pdo->prepare("SELECT name FROM companies WHERE id = ?");
$compRow->execute([$company_id]);
$companyName = $compRow->fetchColumn() ?: 'Unbekannte Firma';

$pageTitle = 'Feldoptionen – Firmeneinstellungen';
$message   = '';
$msgType   = 'success';

// Nur Auswahlfelder laden
$stmt = $pdo->prepare(
    "SELECT id, label, field_type, options FROM form_fields
     WHERE field_type IN ('radio','select_single','select_multiple','combobox')
     ORDER BY field_order"
);
$stmt->execute();
$fields = $stmt->fetchAll();

// Vorhandene Firmen-Filter laden (key = form_field_id)
$filterStmt = $pdo->prepare(
    "SELECT form_field_id, allowed_options FROM field_option_filters
     WHERE company_id = ? AND user_id IS NULL"
);
$filterStmt->execute([$company_id]);
$existingFilters = $filterStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// POST: Einstellungen speichern
// Checkboxen übertragen Indizes (0,1,2…), nicht die Optionswerte selbst,
// damit Kommas und Sonderzeichen in Werten keinen Einfluss haben.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $renderedFields = array_map('intval', $_POST['field_present'] ?? []);

    $pdo->beginTransaction();
    try {
        foreach ($fields as $field) {
            $fid        = (int)$field['id'];
            $allOptions = json_decode($field['options'] ?? '[]', true) ?: [];
            if (empty($allOptions)) continue;
            if (!in_array($fid, $renderedFields, true)) continue;

            // Übertragene Indizes → Optionswerte auflösen
            $selectedIndices = array_map('intval', (array)($_POST['filter_' . $fid] ?? []));
            $selected = [];
            foreach ($selectedIndices as $idx) {
                if (isset($allOptions[$idx])) {
                    $selected[] = $allOptions[$idx];
                }
            }

            if (count($selected) === 0 || count($selected) === count($allOptions)) {
                // Keine Einschränkung → Filter löschen
                $pdo->prepare(
                    "DELETE FROM field_option_filters WHERE form_field_id = ? AND company_id = ? AND user_id IS NULL"
                )->execute([$fid, $company_id]);
            } else {
                $json = json_encode(array_values($selected), JSON_UNESCAPED_UNICODE);
                $pdo->prepare(
                    "INSERT INTO field_option_filters (form_field_id, company_id, user_id, allowed_options)
                     VALUES (?, ?, NULL, ?)
                     ON DUPLICATE KEY UPDATE allowed_options = VALUES(allowed_options), updated_at = NOW()"
                )->execute([$fid, $company_id, $json]);
            }
        }
        $pdo->commit();
        $message = 'Firmen-Einstellungen gespeichert.';
    } catch (\Throwable $e) {
        $pdo->rollBack();
        $message = 'Fehler beim Speichern: ' . $e->getMessage();
        $msgType = 'danger';
    }

    // Filter neu laden
    $filterStmt->execute([$company_id]);
    $existingFilters = $filterStmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

require_once '../includes/header.php';
?>

<div class="d-flex align-items-center mb-4 gap-2">
    <a href="/shop/index.php" class="btn btn-outline-secondary btn-sm"><i class="fa fa-arrow-left me-1"></i>Zurück</a>
    <h2 class="mb-0 h4">Feldoptionen – Firmeneinstellungen</h2>
</div>

<div class="alert alert-secondary py-2 px-3 mb-4 d-flex align-items-center gap-2">
    <i class="fa fa-building"></i>
    <span>Firma: <strong><?= htmlspecialchars($companyName) ?></strong></span>
</div>

<p class="text-muted">
    Legen Sie je Auswahlfeld fest, welche Optionen für alle Benutzer Ihrer Firma beim Bestellen
    angezeigt werden sollen. Benutzer können diese Einstellungen in ihren persönlichen
    Einstellungen überschreiben.
    Wenn alle oder keine Optionen aktiv sind, werden alle angezeigt.
</p>

<?php if ($message): ?>
<div class="alert alert-<?= $msgType ?> alert-dismissible">
    <?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (empty($fields)): ?>
<div class="alert alert-info">Es sind keine Auswahlfelder konfiguriert.</div>
<?php else: ?>

<form method="post" id="pref-form">
    <?= csrf_field() ?>

    <?php foreach ($fields as $field):
        $fid        = (int)$field['id'];
        $allOptions = json_decode($field['options'] ?? '[]', true) ?: [];
        if (empty($allOptions)) continue;

        $savedRaw    = $existingFilters[$fid] ?? null;
        $savedFilter = $savedRaw ? (json_decode($savedRaw, true) ?: []) : null; // null = kein Filter

        $cardId = 'card_' . $fid;
    ?>
    <div class="card mb-3 shadow-sm">
        <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-semibold"><?= htmlspecialchars($field['label']) ?></span>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-secondary"><?= htmlspecialchars($field['field_type']) ?></span>
                <button type="button" class="btn btn-outline-secondary btn-sm py-0"
                        onclick="toggleAll('<?= $cardId ?>', true)">Alle</button>
                <button type="button" class="btn btn-outline-secondary btn-sm py-0"
                        onclick="toggleAll('<?= $cardId ?>', false)">Keine</button>
            </div>
        </div>
        <div class="card-body" id="<?= $cardId ?>">
            <div class="row g-2">
            <?php foreach ($allOptions as $idx => $opt):
                // Kein Filter gesetzt → alle angehakt; sonst: ist Wert im gespeicherten Filter?
                $checked = ($savedFilter === null) || in_array($opt, $savedFilter, true);
            ?>
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <div class="form-check">
                        <input type="checkbox"
                               name="filter_<?= $fid ?>[]"
                               id="f<?= $fid ?>_<?= $idx ?>"
                               class="form-check-input"
                               value="<?= $idx ?>"
                               <?= $checked ? 'checked' : '' ?>>
                        <label class="form-check-label" for="f<?= $fid ?>_<?= $idx ?>">
                            <?= htmlspecialchars($opt) ?>
                        </label>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
            <input type="hidden" name="field_present[]" value="<?= $fid ?>">
        </div>
    </div>
    <?php endforeach; ?>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save me-1"></i>Firmen-Einstellungen speichern
        </button>
        <a href="/shop/index.php" class="btn btn-outline-secondary">Abbrechen</a>
    </div>
</form>

<script>
function toggleAll(cardId, state) {
    document.querySelectorAll('#' + cardId + ' input[type="checkbox"]').forEach(function(cb) {
        cb.checked = state;
    });
}
</script>

<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
