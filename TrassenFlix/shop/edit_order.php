<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';

session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$user_id    = $_SESSION['user_id'];
$company_id = $_SESSION['company_id'] ?? null;
$order_id   = (int)($_GET['order_id'] ?? 0);
$trasse_id  = (int)($_GET['trasse_id'] ?? 0);
$errors     = [];
$stops      = [];

if (!$order_id) {
    header('Location: /shop/index.php');
    exit;
}

// Bestellung laden – muss zur Firma des Users gehören
$stmt = $pdo->prepare("
    SELECT o.*, u.company_id AS owner_company_id
    FROM orders o
    JOIN users u ON u.id = o.user_id
    WHERE o.id = ? AND o.deleted_at IS NULL
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order || $order['owner_company_id'] != $company_id) {
    header('Location: /shop/index.php');
    exit;
}

// Bearbeitung erlaubt wenn Bestellung noch offen oder vom Planer abgelehnt
$statusStmt = $pdo->prepare("SELECT status FROM order_statuses WHERE order_id = ? ORDER BY changed_at DESC LIMIT 1");
$statusStmt->execute([$order_id]);
$currentStatus = $statusStmt->fetchColumn();

$editableStatuses = ['bestellt', 'abgelehnt_planer', 'abgelehnt'];
if (!in_array($currentStatus, $editableStatuses, true)) {
    header('Location: /shop/index.php');
    exit;
}

// Aktive Trassen laden (inkl. Trip-Felder)
$tStmt = $pdo->prepare("
    SELECT id, operation_date,
           departure_location_id, arrival_location_id,
           train_number, train_type,
           departure_time, arrival_time, no_offer
    FROM order_trassen WHERE order_id = ? AND is_cancelled = 0 ORDER BY operation_date
");
$tStmt->execute([$order_id]);
$orderTrassen = $tStmt->fetchAll();
$orderDates   = array_column($orderTrassen, 'operation_date');

// Frühestes Datum darf nicht vergangen sein
if (!empty($orderDates) && strtotime($orderDates[0]) < strtotime('-1 day')) {
    header('Location: /shop/index.php?error=date_passed');
    exit;
}

// Einzeltrassen-Modus validieren
$singleTrasse = null;
if ($trasse_id) {
    foreach ($orderTrassen as $t) {
        if ((int)$t['id'] === $trasse_id) { $singleTrasse = $t; break; }
    }
    if (!$singleTrasse) { header('Location: /shop/index.php'); exit; }
}

// Formularwerte aus Trasse ableiten (Einzel-Trassen-Modus bevorzugt, sonst erste Trasse, Fallback orders-Tabelle)
$formSrc      = $singleTrasse ?? ($orderTrassen[0] ?? []);
$formDepId    = $formSrc['departure_location_id'] ?? $order['departure_location_id'] ?? null;
$formArrId    = $formSrc['arrival_location_id']   ?? $order['arrival_location_id']   ?? null;
$formTrainNum = $formSrc['train_number']           ?? $order['train_number']          ?? '';
$formTrainType = $formSrc['train_type']            ?? $order['train_type']            ?? 'passenger';
$formNoOffer  = $formSrc['no_offer']               ?? $order['no_offer']              ?? 0;
$formDepTime  = $formSrc['departure_time']         ?? $order['departure_time']        ?? null;
$formArrTime  = $formSrc['arrival_time']           ?? $order['arrival_time']          ?? null;

// Bestehende Feldwerte laden
$fvStmt = $pdo->prepare("SELECT form_field_id, value FROM order_field_values WHERE order_id = ?");
$fvStmt->execute([$order_id]);
$savedFieldValues = $fvStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Strecken laden (nur erlaubte)
$userRow = $pdo->prepare("SELECT can_order, order_all_routes FROM users WHERE id = ?");
$userRow->execute([$user_id]);
$userPerms = $userRow->fetch();

if (!empty($_SESSION['is_admin']) || !empty($userPerms['order_all_routes'])) {
    $routes = $pdo->query("SELECT id, name FROM routes ORDER BY name")->fetchAll();
} else {
    $rs = $pdo->prepare("SELECT r.id, r.name FROM routes r JOIN user_route_permissions urp ON urp.route_id = r.id WHERE urp.user_id = ? AND urp.can_order = 1 ORDER BY r.name");
    $rs->execute([$user_id]);
    $routes = $rs->fetchAll();
}

// Dynamische Felder laden
$fields = $pdo->query("SELECT id, label, required, field_type, options FROM form_fields ORDER BY field_order")->fetchAll();

// Zeiten extrahieren (HH:MM) – aus Trasse, nicht aus orders
$dep_time_val = $formDepTime ? date('H:i', strtotime($formDepTime)) : '';
$arr_time_val = $formArrTime ? date('H:i', strtotime($formArrTime)) : '';

// POST – Änderung speichern
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $route_id            = $_POST['route_id'] ?? null;
    $departure_id        = $_POST['departure_location_id'] ?? null;
    $arrival_id          = $_POST['arrival_location_id'] ?? null;
    $operation_dates_raw = trim($_POST['operation_date'] ?? '');
    $no_offer            = isset($_POST['no_offer']) ? 1 : 0;
    $train_number        = $_POST['train_number'] ?: null;
    $train_type          = $_POST['train_type'] ?? 'passenger';
    $departure_time      = $_POST['departure_time'] ?? '';
    $arrival_time        = $_POST['arrival_time']   ?? '';
    $stops_json          = $_POST['stops_json'] ?? '[]';
    $stops               = json_decode($stops_json, true) ?: [];

    // Zeiten aus Stops ableiten
    if (!empty($stops)) {
        $firstStop = reset($stops);
        $lastStop  = end($stops);
        if (empty($departure_time) && !empty($firstStop['departure_time'])) {
            $departure_time = substr($firstStop['departure_time'], 0, 5);
        }
        if (empty($arrival_time) && !empty($lastStop['arrival_time'])) {
            $arrival_time = substr($lastStop['arrival_time'], 0, 5);
        }
    }

    $allowed_train_types = ['passenger', 'freight', 'mixed', 'work', 'empty'];
    if (!in_array($train_type, $allowed_train_types)) {
        $train_type = 'passenger';
    }
    $post_trasse_id      = (int)($_POST['trasse_id'] ?? 0);

    $submittedDates = array_values(array_filter(array_map('trim', explode(',', $operation_dates_raw))));
    $isSingle = ($post_trasse_id > 0 && $singleTrasse && (int)$singleTrasse['id'] === $post_trasse_id);

    if (empty($route_id))     $errors[] = "Bitte wählen Sie eine Strecke.";
    if (empty($departure_id)) $errors[] = "Bitte wählen Sie einen Abfahrtsort.";
    if (empty($arrival_id))   $errors[] = "Bitte wählen Sie einen Ankunftsort.";
    if (!empty($departure_id) && !empty($arrival_id) && $departure_id === $arrival_id) {
        $errors[] = "Abfahrtsort und Ankunftsort dürfen nicht identisch sein.";
    }
    if (empty($submittedDates)) $errors[] = "Bitte wählen Sie mindestens einen Verkehrstag.";
    if (empty($departure_time) && empty($arrival_time))
        $errors[] = "Bitte geben Sie mindestens eine Uhrzeit an.";

    if (empty($errors) && empty($_SESSION['is_admin']) && empty($userPerms['order_all_routes'])) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM user_route_permissions WHERE user_id = ? AND route_id = ? AND can_order = 1");
        $chk->execute([$user_id, $route_id]);
        if (!$chk->fetchColumn()) $errors[] = "Keine Berechtigung für diese Strecke.";
    }

    if (empty($errors)) {
        $firstDate    = $submittedDates[0];
        $departure_dt = $departure_time ? $firstDate . ' ' . $departure_time . ':00' : null;
        $arrival_dt   = $arrival_time   ? $firstDate . ' ' . $arrival_time   . ':00' : null;

        $pdo->beginTransaction();
        try {
            // Bestellung aktualisieren (Route, Zeiten usw. immer für die ganze Bestellung)
            $pdo->prepare("
                UPDATE orders SET
                    route_id = ?, departure_location_id = ?, arrival_location_id = ?,
                    train_number = ?, train_type = ?, departure_time = ?, arrival_time = ?, no_offer = ?
                WHERE id = ?
            ")->execute([$route_id, $departure_id, $arrival_id, $train_number, $train_type, $departure_dt, $arrival_dt, $no_offer, $order_id]);

            $insSql = "INSERT INTO order_trassen
                (order_id, operation_date, departure_location_id, arrival_location_id,
                 train_number, train_type, departure_time, arrival_time, no_offer)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $newTrasseIds = [];
            $ins = $pdo->prepare($insSql);

            if ($isSingle) {
                // Einzeltrassen-Modus: nur diese eine Trasse ersetzen
                $pdo->prepare("DELETE FROM order_trassen WHERE id = ?")->execute([$post_trasse_id]);
                foreach ($submittedDates as $d) {
                    $dep_dt = $departure_time ? $d . ' ' . $departure_time . ':00' : null;
                    $arr_dt = $arrival_time   ? $d . ' ' . $arrival_time   . ':00' : null;
                    $ins->execute([$order_id, $d, $departure_id ?: null, $arrival_id ?: null,
                        $train_number ?: null, $train_type, $dep_dt, $arr_dt, $no_offer]);
                    $newTrasseIds[] = (int)$pdo->lastInsertId();
                }
            } else {
                // Vollmodus: alle aktiven Trassen ersetzen
                $pdo->prepare("DELETE FROM order_trassen WHERE order_id = ? AND is_cancelled = 0")->execute([$order_id]);
                foreach ($submittedDates as $d) {
                    $dep_dt = $departure_time ? $d . ' ' . $departure_time . ':00' : null;
                    $arr_dt = $arrival_time   ? $d . ' ' . $arrival_time   . ':00' : null;
                    $ins->execute([$order_id, $d, $departure_id ?: null, $arrival_id ?: null,
                        $train_number ?: null, $train_type, $dep_dt, $arr_dt, $no_offer]);
                    $newTrasseIds[] = (int)$pdo->lastInsertId();
                }
            }

            // Feldwerte ersetzen
            $pdo->prepare("DELETE FROM order_field_values WHERE order_id = ?")->execute([$order_id]);
            $insField = $pdo->prepare("INSERT INTO order_field_values (order_id, form_field_id, value) VALUES (?, ?, ?)");
            foreach ($_POST as $key => $value) {
                if (strpos($key, 'field_') === 0) {
                    $field_id = (int)str_replace('field_', '', $key);
                    if (is_array($value)) $value = implode(',', $value);
                    $insField->execute([$order_id, $field_id, $value]);
                }
            }

            // Halte ersetzen: pro neu eingefügter Trasse die Stops speichern.
            // Im Einzeltrassen-Modus nur die neue(n) Trasse(n) dieses Slots;
            // im Vollmodus alle neu eingefügten Trassen der Bestellung.
            if (!empty($stops)) {
                $insStop = $pdo->prepare("INSERT INTO order_stops
                    (trasse_id, route_location_id, sort_order, arrival_time, departure_time, stop_type_id, bemerkung)
                    VALUES (?,?,?,?,?,?,?)");
                foreach ($newTrasseIds as $tid) {
                    foreach ($stops as $stop) {
                        $insStop->execute([
                            $tid,
                            (int)($stop['route_location_id'] ?? 0),
                            (int)($stop['sort_order'] ?? 0),
                            $stop['arrival_time'] ?: null,
                            $stop['departure_time'] ?: null,
                            ($stop['stop_type_id'] ?? '') !== '' ? (int)$stop['stop_type_id'] : null,
                            $stop['bemerkung'] ?: null,
                        ]);
                    }
                }
            }

            // Status zurück auf bestellt → geht erneut zum Planer
            $pdo->prepare("INSERT INTO order_statuses (order_id, status, changed_at, changed_by) VALUES (?, 'bestellt', NOW(), ?)")
                ->execute([$order_id, $user_id]);

            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Fehler beim Speichern: ' . $e->getMessage();
        }

        if (empty($errors)) {
            triggerWebhooks('order.modified', $order_id);
            sendMail(ADMIN_EMAIL,
                APP_NAME . ' – Geänderte Bestellung #' . $order_id . ' zur Bearbeitung',
                '<p>Bestellung <strong>#' . $order_id . '</strong> wurde vom Besteller geändert und wartet erneut auf Bearbeitung.</p>'
                . '<p><a href="' . APP_URL . '/planner/index.php">' . APP_URL . '/planner/index.php</a></p>'
            );
            header('Location: /shop/index.php?msg=order_changed');
            exit;
        }
    }

    // Bei Fehler: POST-Werte für Formular wiederherstellen
    $order['route_id'] = $route_id;
    $formDepId         = $departure_id;
    $formArrId         = $arrival_id;
    $formTrainNum      = $train_number;
    $formTrainType     = $train_type;
    $formNoOffer       = $no_offer;
    $dep_time_val      = $departure_time;
    $arr_time_val      = $arrival_time;
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'field_') === 0) {
            $fid = (int)str_replace('field_', '', $key);
            $savedFieldValues[$fid] = $value;
        }
    }
}

// Datepicker-Vorbelegung
$pickerDates = $singleTrasse ? [$singleTrasse['operation_date']] : $orderDates;
$pickerValue = implode(', ', $pickerDates);

$pageTitle = 'Bestellung #' . $order_id . ' ändern';

// Anhänge laden (nach Uploader getrennt)
$filesStmt = $pdo->prepare("SELECT id, filename, original_name, uploaded_by, uploaded_at FROM order_files WHERE order_id = ? ORDER BY uploaded_at");
$filesStmt->execute([$order_id]);
$allFiles      = $filesStmt->fetchAll(PDO::FETCH_ASSOC);
$plannerFiles  = array_values(array_filter($allFiles, fn($f) => in_array($f['uploaded_by'], ['planner', 'railsky'])));
$customerFiles = array_values(array_filter($allFiles, fn($f) => $f['uploaded_by'] === 'customer'));

// Bestehende Halte für Vorausfüllung laden (aus der ersten aktiven Trasse)
$prefillStops = [];
if (!empty($orderTrassen)) {
    $prefillTrasseId = $singleTrasse ? (int)$singleTrasse['id'] : (int)$orderTrassen[0]['id'];
    $osStmt = $pdo->prepare("
        SELECT route_location_id, arrival_time, departure_time, stop_type_id, bemerkung
        FROM order_stops WHERE trasse_id = ? ORDER BY sort_order
    ");
    $osStmt->execute([$prefillTrasseId]);
    foreach ($osStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $prefillStops[$row['route_location_id']] = $row;
    }
}
// Bei POST-Fehler: Eingaben des Nutzers bevorzugen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errors) && !empty($stops)) {
    $prefillStops = [];
    foreach ($stops as $stop) {
        if (!empty($stop['route_location_id'])) {
            $prefillStops[$stop['route_location_id']] = $stop;
        }
    }
}

include '../includes/header.php';
?>

<div class="container my-4">
<h1>Bestellung #<?= $order_id ?> <?= in_array($currentStatus, ['abgelehnt_planer', 'abgelehnt']) ? 'überarbeiten' : 'ändern' ?></h1>

<?php if (in_array($currentStatus, ['abgelehnt_planer', 'abgelehnt'])): ?>
<?php
    // Ablehnungsgrund aus letztem Statuseintrag laden
    $rejStmt = $pdo->prepare("SELECT comment FROM order_statuses WHERE order_id = ? AND status IN ('abgelehnt_planer','abgelehnt') ORDER BY id DESC LIMIT 1");
    $rejStmt->execute([$order_id]);
    $rejComment = $rejStmt->fetchColumn();
?>
<div class="alert alert-warning">
    <strong><i class="fa fa-exclamation-triangle me-1"></i>Diese Bestellung wurde vom Planer abgelehnt.</strong>
    <?php if ($rejComment): ?>
        <div class="mt-1"><strong>Begründung:</strong> <?= htmlspecialchars($rejComment) ?></div>
    <?php endif; ?>
    <div class="mt-1 text-muted small">Bitte überarbeiten Sie Ihre Bestellung und speichern Sie sie erneut. Sie geht dann wieder zur Bearbeitung an den Planer.</div>
</div>
<?php elseif ($singleTrasse): ?>
<div class="alert alert-info">
    <i class="fa fa-info-circle me-1"></i>
    Sie bearbeiten die Trasse vom <strong><?= htmlspecialchars(date('d.m.Y', strtotime($singleTrasse['operation_date']))) ?></strong>.
    Änderungen an Strecke, Zeiten und Feldern gelten für die gesamte Bestellung.
</div>
<?php else: ?>
<p class="text-muted">Nach dem Speichern geht die Bestellung erneut zur Bearbeitung an den Planer.</p>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>

<form method="post">
  <?= csrf_field() ?>
  <?php if ($singleTrasse): ?>
  <input type="hidden" name="trasse_id" value="<?= (int)$singleTrasse['id'] ?>">
  <?php endif; ?>

  <div class="mb-3">
    <label for="operation_date" class="form-label">Verkehrstag(e) (*)</label>
    <input type="text" id="operation_date" name="operation_date" class="form-control"
           required value="<?= htmlspecialchars($pickerValue) ?>"
           placeholder="Einen oder mehrere Tage wählen">
  </div>

  <div class="mb-3">
    <label for="route_id" class="form-label">Strecke (*)</label>
    <select name="route_id" id="route_id" class="form-select" required>
      <option value="">Bitte wählen</option>
      <?php foreach ($routes as $route): ?>
        <option value="<?= (int)$route['id'] ?>" <?= $order['route_id'] == $route['id'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($route['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="mb-3">
    <label for="train_number" class="form-label">Zugnummer (optional)</label>
    <input type="number" name="train_number" id="train_number" class="form-control"
           step="1" min="1" inputmode="numeric"
           value="<?= htmlspecialchars($formTrainNum ?? '') ?>">
  </div>

  <div class="mb-3">
    <label for="train_type" class="form-label">Zugtyp (*)</label>
    <select name="train_type" id="train_type" class="form-select" required>
      <?php
      $trainTypes = [
          'passenger' => 'Personenzug',
          'freight'   => 'Güterzug',
          'mixed'     => 'Gemischter Zug',
          'work'      => 'Arbeitszug',
          'empty'     => 'Leerfahrt',
      ];
      $selectedType = $formTrainType ?? 'passenger';
      foreach ($trainTypes as $val => $label): ?>
        <option value="<?= $val ?>" <?= $selectedType === $val ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="row g-2 mb-3 align-items-end">
    <div class="col">
      <label for="departure_location_id" class="form-label">Abfahrtsort (*)</label>
      <select name="departure_location_id" id="departure_location_id" class="form-select" required></select>
    </div>
    <div class="col-auto pb-1">
      <button type="button" id="swap-btn" class="btn btn-outline-secondary" title="Start und Ziel tauschen">&#8644;</button>
    </div>
    <div class="col">
      <label for="arrival_location_id" class="form-label">Ankunftsort (*)</label>
      <select name="arrival_location_id" id="arrival_location_id" class="form-select" required></select>
    </div>
  </div>

  <!-- Zeitangaben werden aus der Haltetabelle abgeleitet -->
  <input type="hidden" name="departure_time" id="departure_time" value="<?= htmlspecialchars($dep_time_val) ?>">
  <input type="hidden" name="arrival_time"   id="arrival_time"   value="<?= htmlspecialchars($arr_time_val) ?>">
  <p class="form-text mb-3"><i class="fa fa-info-circle me-1"></i>Abfahrts- und Ankunftszeiten werden aus der Haltetabelle abgeleitet.</p>
  <input type="hidden" name="stops_json" id="stops-json-input">

  <!-- Halte und Zeiten -->
  <div id="stops-section" class="card mb-4 shadow-sm" style="display:none;">
    <div class="card-header bg-light fw-semibold"><i class="fa fa-map-signs me-2 text-primary"></i>Halte und Zeiten</div>
    <div class="card-body p-0">
      <p class="text-muted small px-3 pt-3 mb-2">
        <i class="fa fa-info-circle me-1"></i>
        Mindestens Abfahrtszeit am Start oder Ankunftszeit am Ziel ist erforderlich.
      </p>
      <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0">
          <thead class="table-light">
            <tr>
              <th>Betriebsstelle</th>
              <th style="min-width:7rem">Ankunft</th>
              <th style="min-width:7rem">Abfahrt</th>
              <th style="min-width:10rem">Halttyp</th>
              <th>Bemerkung</th>
            </tr>
          </thead>
          <tbody id="stops-tbody"></tbody>
        </table>
      </div>
    </div>
  </div>
  <div id="stops-placeholder" class="alert alert-light mb-4" style="display:none;">
    <i class="fa fa-info-circle me-1 text-muted"></i>
    <span class="text-muted">Diese Strecke hat keine Betriebsstellen-Einträge.</span>
  </div>

  <div class="mb-3 form-check">
    <input type="checkbox" name="no_offer" id="no_offer" class="form-check-input"
           <?= $formNoOffer ? 'checked' : '' ?>>
    <label for="no_offer" class="form-check-label">Kein Angebot erforderlich (Direkte Lieferung)</label>
  </div>

  <h5>Zusätzliche Angaben</h5>
  <?php
    $filterUserId    = (int)($_SESSION['user_id']    ?? 0);
    $filterCompanyId = (int)($_SESSION['company_id'] ?? 0);
  ?>
  <?php foreach ($fields as $field):
    $id           = (int)$field['id'];
    $label        = htmlspecialchars($field['label']);
    $requiredAttr = $field['required'] ? 'required' : '';
    $fieldType    = $field['field_type'] ?? 'text_single';
    $fieldValue   = $savedFieldValues[$id] ?? '';
    $fieldOptions = [];
    if (!empty($field['options'])) {
        $decoded = json_decode($field['options'], true);
        if (is_array($decoded)) $fieldOptions = $decoded;
    }
    // Apply user/company option filter for select-type fields
    if (in_array($fieldType, ['radio','select_single','select_multiple','combobox'])) {
        $fieldOptions = applyFieldOptionFilter(
            $fieldOptions,
            getFieldOptionFilter($pdo, $id, $filterUserId, $filterCompanyId)
        );
    }
  ?>
  <div class="mb-3">
    <label class="form-label" for="field_<?= $id ?>"><?= $label ?><?= $field['required'] ? ' *' : '' ?></label>

    <?php if ($fieldType === 'text_single'): ?>
      <input type="text" name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control" value="<?= htmlspecialchars($fieldValue) ?>" <?= $requiredAttr ?>>
    <?php elseif ($fieldType === 'text_multi'): ?>
      <textarea name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control" <?= $requiredAttr ?>><?= htmlspecialchars($fieldValue) ?></textarea>
    <?php elseif (in_array($fieldType, ['int', 'float'])): ?>
      <input type="number" name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control" value="<?= htmlspecialchars($fieldValue) ?>" <?= $requiredAttr ?> step="<?= $fieldType === 'int' ? '1' : 'any' ?>">
    <?php elseif ($fieldType === 'date'): ?>
      <input type="date" name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control" value="<?= htmlspecialchars($fieldValue) ?>" <?= $requiredAttr ?>>
    <?php elseif ($fieldType === 'time'): ?>
      <input type="time" name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control" value="<?= htmlspecialchars($fieldValue) ?>" <?= $requiredAttr ?>>
    <?php elseif ($fieldType === 'checkbox'): ?>
      <div class="form-check">
        <input type="checkbox" name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-check-input" value="1" <?= $fieldValue ? 'checked' : '' ?> <?= $requiredAttr ?>>
        <label class="form-check-label" for="field_<?= $id ?>"><?= $label ?></label>
      </div>
    <?php elseif ($fieldType === 'radio' && !empty($fieldOptions)): ?>
      <?php foreach ($fieldOptions as $option): ?>
        <div class="form-check">
          <input type="radio" name="field_<?= $id ?>" id="field_<?= $id ?>_<?= htmlspecialchars($option) ?>" class="form-check-input" value="<?= htmlspecialchars($option) ?>" <?= ($fieldValue === $option) ? 'checked' : '' ?> <?= $requiredAttr ?>>
          <label class="form-check-label" for="field_<?= $id ?>_<?= htmlspecialchars($option) ?>"><?= htmlspecialchars($option) ?></label>
        </div>
      <?php endforeach; ?>
    <?php elseif ($fieldType === 'select_single'): ?>
      <select name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-select" <?= $requiredAttr ?>>
        <option value="">Bitte wählen</option>
        <?php foreach ($fieldOptions as $option): ?>
          <option value="<?= htmlspecialchars($option) ?>" <?= ($fieldValue === $option) ? 'selected' : '' ?>><?= htmlspecialchars($option) ?></option>
        <?php endforeach; ?>
      </select>
    <?php elseif ($fieldType === 'select_multiple'): ?>
      <?php $values = is_array($fieldValue) ? $fieldValue : explode(',', $fieldValue); ?>
      <select name="field_<?= $id ?>[]" id="field_<?= $id ?>" class="form-select" multiple <?= $requiredAttr ?>>
        <?php foreach ($fieldOptions as $option): ?>
          <option value="<?= htmlspecialchars($option) ?>" <?= in_array($option, $values) ? 'selected' : '' ?>><?= htmlspecialchars($option) ?></option>
        <?php endforeach; ?>
      </select>
    <?php else: ?>
      <input type="text" name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control" value="<?= htmlspecialchars($fieldValue) ?>" <?= $requiredAttr ?>>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>

  <button type="submit" class="btn btn-primary">Änderung speichern & an Planer senden</button>
  <a href="/shop/index.php" class="btn btn-secondary">Abbrechen</a>
</form>
</div>

<!-- Anhänge -->
<div class="card mb-4 shadow-sm">
  <div class="card-header bg-light fw-semibold">
    <i class="fa fa-paperclip me-2 text-secondary"></i>Anhänge
  </div>
  <div class="card-body">

    <?php if (!empty($plannerFiles)): ?>
    <h6 class="fw-semibold mb-2 text-muted small text-uppercase">Vom Planer</h6>
    <ul class="list-unstyled mb-3">
      <?php foreach ($plannerFiles as $f): ?>
      <li class="mb-1">
        <a href="/shop/download_order_files.php?order_id=<?= $order_id ?>&file_id=<?= (int)$f['id'] ?>" class="text-decoration-none">
          <i class="fa fa-file-pdf-o me-1 text-danger"></i><?= htmlspecialchars($f['original_name']) ?>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <h6 class="fw-semibold mb-2 text-muted small text-uppercase">Ihre Anhänge</h6>
    <ul class="list-unstyled mb-2" id="customer-files-list">
      <?php foreach ($customerFiles as $f): ?>
      <li class="d-flex align-items-center gap-2 mb-1" id="cfile-<?= (int)$f['id'] ?>">
        <i class="fa fa-file-o text-secondary"></i>
        <span><?= htmlspecialchars($f['original_name']) ?></span>
        <button type="button" class="btn btn-link btn-sm text-danger p-0 ms-1"
                onclick="deleteCustomerFile(<?= (int)$f['id'] ?>, <?= $order_id ?>)"
                title="Löschen"><i class="fa fa-trash"></i></button>
      </li>
      <?php endforeach; ?>
      <?php if (empty($customerFiles)): ?>
      <li class="text-muted small" id="no-customer-files">Noch keine eigenen Anhänge.</li>
      <?php endif; ?>
    </ul>

    <div class="mt-2">
      <div class="input-group input-group-sm">
        <input type="file" id="cfile-input" class="form-control"
               accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" multiple>
        <button class="btn btn-outline-secondary" type="button" onclick="uploadCustomerFiles()">
          <i class="fa fa-upload me-1"></i>Hochladen
        </button>
      </div>
      <div class="form-text">Erlaubt: PDF, JPG, PNG, DOC, DOCX · max. <?= UPLOAD_MAX_SIZE / 1024 / 1024 ?> MB</div>
      <div id="cfile-status" class="mt-1 small"></div>
    </div>

  </div>
</div>

<script>
flatpickr("#operation_date", {
    mode: "multiple",
    dateFormat: "Y-m-d",
    locale: "de",
    defaultDate: <?= json_encode($pickerDates) ?>
});

const selectedRoute     = <?= json_encode((string)$order['route_id']) ?>;
const selectedDeparture = <?= json_encode((string)($formDepId ?? '')) ?>;
const selectedArrival   = <?= json_encode((string)($formArrId ?? '')) ?>;
window.prefillStops     = <?= json_encode($prefillStops, JSON_UNESCAPED_UNICODE) ?>;

let allLocations = [];

function rebuildSelect(select, excludeId, keepValue) {
    const current = keepValue !== undefined ? keepValue : select.value;
    select.innerHTML = '<option value="">Bitte wählen</option>';
    allLocations.forEach(loc => {
        if (String(loc.id) !== String(excludeId)) {
            select.appendChild(new Option(loc.name, loc.id));
        }
    });
    if (current && String(current) !== String(excludeId)) {
        select.value = current;
    }
}

function setLocations(routeId, departureId, arrivalId) {
    if (!routeId) return;
    fetch('/shop/locations_for_route.php?route_id=' + routeId)
        .then(res => res.json())
        .then(data => {
            allLocations = data;
            const dep = document.getElementById('departure_location_id');
            const arr = document.getElementById('arrival_location_id');
            rebuildSelect(dep, arrivalId   || '', departureId || '');
            rebuildSelect(arr, departureId || '', arrivalId   || '');
            if (departureId) dep.value = departureId;
            if (arrivalId)   arr.value = arrivalId;
            loadStops();
        });
}

document.getElementById('departure_location_id').addEventListener('change', function () {
    rebuildSelect(document.getElementById('arrival_location_id'), this.value);
    loadStops();
});

document.getElementById('arrival_location_id').addEventListener('change', function () {
    rebuildSelect(document.getElementById('departure_location_id'), this.value);
    loadStops();
});

document.getElementById('route_id').addEventListener('change', function () {
    document.getElementById('stops-section').style.display = 'none';
    document.getElementById('stops-placeholder').style.display = 'none';
    setLocations(this.value, null, null);
});

document.getElementById('swap-btn').addEventListener('click', function () {
    const dep = document.getElementById('departure_location_id');
    const arr = document.getElementById('arrival_location_id');
    const oldDep = dep.value;
    const oldArr = arr.value;
    rebuildSelect(dep, oldDep, oldArr);
    rebuildSelect(arr, oldArr, oldDep);
    loadStops();
});

window.addEventListener('DOMContentLoaded', () => {
    setLocations(selectedRoute, selectedDeparture, selectedArrival);
    document.getElementById('route_id').value = selectedRoute;
});

// ---- Halte-Tabelle ----
function loadStops() {
    const route = document.getElementById('route_id').value;
    const dep   = document.getElementById('departure_location_id').value;
    const arr   = document.getElementById('arrival_location_id').value;
    if (!route || !dep || !arr || dep === arr) {
        document.getElementById('stops-section').style.display = 'none';
        document.getElementById('stops-placeholder').style.display = 'none';
        return;
    }
    fetch('/shop/stops_for_route.php?route_id=' + route + '&departure_id=' + dep + '&arrival_id=' + arr)
        .then(r => r.json())
        .then(data => renderStops(data.stops || [], data.stop_types || []));
}

function renderStops(stops, stopTypes) {
    const section     = document.getElementById('stops-section');
    const placeholder = document.getElementById('stops-placeholder');
    const tbody       = document.getElementById('stops-tbody');
    tbody.innerHTML   = '';

    if (!stops.length) {
        section.style.display     = 'none';
        placeholder.style.display = 'block';
        document.getElementById('stops-json-input').value = '[]';
        return;
    }

    placeholder.style.display = 'none';
    const stOpts = stopTypes.map(st =>
        `<option value="${st.id}">${st.code} – ${escHtml(st.name_de)}</option>`
    ).join('');

    stops.forEach((stop, i) => {
        const isFirst = i === 0;
        const isLast  = i === stops.length - 1;
        const pre     = (window.prefillStops || {})[stop.id] || {};

        const arrCell = isFirst
            ? '<td></td>'
            : `<td><input type="time" class="form-control form-control-sm stop-input"
               data-id="${stop.id}" data-order="${stop.travel_order}" data-field="arrival_time"
               value="${escHtml(pre.arrival_time || '')}"></td>`;
        const depCell = isLast
            ? '<td></td>'
            : `<td><input type="time" class="form-control form-control-sm stop-input"
               data-id="${stop.id}" data-order="${stop.travel_order}" data-field="departure_time"
               value="${escHtml(pre.departure_time || '')}"></td>`;

        const row = document.createElement('tr');
        row.innerHTML = `
          <td class="fw-semibold">${escHtml(stop.name)}</td>
          ${arrCell}
          ${depCell}
          <td><select class="form-select form-select-sm stop-input"
               data-id="${stop.id}" data-order="${stop.travel_order}" data-field="stop_type_id">
               <option value="">–</option>${stOpts}</select></td>
          <td><input type="text" class="form-control form-control-sm stop-input" maxlength="255"
               data-id="${stop.id}" data-order="${stop.travel_order}" data-field="bemerkung"
               value="${escHtml(pre.bemerkung || '')}"></td>`;
        tbody.appendChild(row);
        if (pre.stop_type_id) {
            row.querySelector('select').value = pre.stop_type_id;
        }
    });

    section.style.display = 'block';
    syncStopsJson();
    document.querySelectorAll('.stop-input').forEach(el =>
        el.addEventListener('change', syncStopsJson));
}

function syncStopsJson() {
    const data = {};
    document.querySelectorAll('.stop-input').forEach(el => {
        const id = el.dataset.id;
        if (!data[id]) data[id] = { route_location_id: parseInt(id), sort_order: parseInt(el.dataset.order) };
        data[id][el.dataset.field] = el.value || null;
    });
    const arr = Object.values(data).sort((a, b) => a.sort_order - b.sort_order);
    document.getElementById('stops-json-input').value = JSON.stringify(arr);
    if (arr.length) {
        document.getElementById('departure_time').value = arr[0].departure_time || '';
        document.getElementById('arrival_time').value   = arr[arr.length - 1].arrival_time || '';
    }
}

function escHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function uploadCustomerFiles() {
    const input  = document.getElementById('cfile-input');
    const status = document.getElementById('cfile-status');
    if (!input.files.length) return;
    status.textContent = 'Wird hochgeladen…';
    const promises = Array.from(input.files).map(file => {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('order_id', <?= $order_id ?>);
        return fetch('/api/order_upload.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => ({ file, data }));
    });
    Promise.all(promises).then(results => {
        const msgs = [];
        results.forEach(({ file, data }) => {
            if (data.message) {
                document.getElementById('no-customer-files')?.remove();
                const li = document.createElement('li');
                li.className = 'd-flex align-items-center gap-2 mb-1';
                li.innerHTML = '<i class="fa fa-file-o text-secondary"></i><span>' + escHtml(file.name) + '</span>';
                document.getElementById('customer-files-list').appendChild(li);
                msgs.push('<span class="text-success">' + escHtml(file.name) + ' ✓</span>');
            } else {
                msgs.push('<span class="text-danger">' + escHtml(file.name) + ': ' + escHtml(data.error || 'Fehler') + '</span>');
            }
        });
        status.innerHTML = msgs.join(' · ');
        input.value = '';
    });
}

function deleteCustomerFile(fileId, orderId) {
    if (!confirm('Datei löschen?')) return;
    fetch('/api/delete_order_file.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ file_id: fileId, order_id: orderId })
    }).then(r => r.json()).then(d => {
        if (d.success) document.getElementById('cfile-' + fileId)?.remove();
    });
}

document.querySelector('form').addEventListener('submit', function (e) {
    const dep = document.getElementById('departure_time').value;
    const arr = document.getElementById('arrival_time').value;
    if (!dep && !arr) {
        e.preventDefault();
        alert("Bitte geben Sie mindestens eine Abfahrtszeit oder Ankunftszeit ein.");
    }
});
</script>

<?php include '../includes/footer.php'; ?>
