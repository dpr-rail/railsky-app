<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';

session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$user_id  = $_SESSION['user_id'];
$cart_id  = (int)($_GET['id'] ?? 0);
$errors   = [];

if (!$cart_id) {
    header('Location: /shop/cart.php');
    exit;
}

// Warenkorb-Eintrag laden – nur eigener
$stmt = $pdo->prepare("SELECT * FROM cart WHERE id = ? AND user_id = ?");
$stmt->execute([$cart_id, $user_id]);
$item = $stmt->fetch();
if (!$item) {
    header('Location: /shop/cart.php');
    exit;
}

// Bestehende Feldwerte laden
$fvStmt = $pdo->prepare("SELECT form_field_id, value FROM cart_field_values WHERE cart_id = ?");
$fvStmt->execute([$cart_id]);
$savedFieldValues = $fvStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Bestehende Halte für Vorausfüllung laden
$prefillStops = [];
$csStmt = $pdo->prepare("SELECT route_location_id, arrival_time, departure_time, stop_type_id, bemerkung FROM cart_stops WHERE cart_id = ? ORDER BY sort_order");
$csStmt->execute([$cart_id]);
foreach ($csStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $prefillStops[$row['route_location_id']] = $row;
}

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

// Zeiten aus DateTime extrahieren (HH:MM)
$dep_time_val = $item['departure_time'] ? date('H:i', strtotime($item['departure_time'])) : '';
$arr_time_val = $item['arrival_time']   ? date('H:i', strtotime($item['arrival_time']))   : '';

$storedDates = json_decode($item['operation_date'], true);
if (!is_array($storedDates)) $storedDates = [$item['operation_date']];
$pickerValue = implode(', ', $storedDates);

// POST – speichern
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
    $datesArray          = array_values(array_filter(array_map('trim', explode(',', $operation_dates_raw))));
    sort($datesArray);

    $allowed_train_types = ['passenger', 'freight', 'mixed', 'work', 'empty'];
    if (!in_array($train_type, $allowed_train_types)) $train_type = 'passenger';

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

    if (empty($route_id))     $errors[] = "Bitte wählen Sie eine Strecke.";
    if (empty($departure_id)) $errors[] = "Bitte wählen Sie einen Abfahrtsort.";
    if (empty($arrival_id))   $errors[] = "Bitte wählen Sie einen Ankunftsort.";
    if (empty($datesArray))   $errors[] = "Bitte wählen Sie mindestens einen Verkehrstag.";
    if (empty($departure_time) && empty($arrival_time))
        $errors[] = "Bitte geben Sie mindestens eine Uhrzeit an.";

    if (empty($errors) && empty($_SESSION['is_admin']) && empty($userPerms['order_all_routes'])) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM user_route_permissions WHERE user_id = ? AND route_id = ? AND can_order = 1");
        $chk->execute([$user_id, $route_id]);
        if (!$chk->fetchColumn()) $errors[] = "Keine Berechtigung für diese Strecke.";
    }

    if (empty($errors)) {
        $operation_dates_json = json_encode($datesArray);
        $firstDate    = $datesArray[0];
        $departure_dt = $departure_time ? $firstDate . ' ' . $departure_time . ':00' : null;
        $arrival_dt   = $arrival_time   ? $firstDate . ' ' . $arrival_time   . ':00' : null;

        $pdo->beginTransaction();
        try {
            $pdo->prepare("
                UPDATE cart SET route_id=?, departure_location_id=?, arrival_location_id=?,
                    operation_date=?, train_number=?, train_type=?, departure_time=?, arrival_time=?, no_offer=?
                WHERE id=? AND user_id=?
            ")->execute([
                $route_id, $departure_id, $arrival_id,
                $operation_dates_json, $train_number, $train_type, $departure_dt, $arrival_dt, $no_offer,
                $cart_id, $user_id,
            ]);

            // Halte ersetzen
            $pdo->prepare("DELETE FROM cart_stops WHERE cart_id = ?")->execute([$cart_id]);
            if (!empty($stops)) {
                $insStop = $pdo->prepare("INSERT INTO cart_stops
                    (cart_id, route_location_id, sort_order, arrival_time, departure_time, stop_type_id, bemerkung)
                    VALUES (?,?,?,?,?,?,?)");
                foreach ($stops as $stop) {
                    $insStop->execute([
                        $cart_id,
                        (int)($stop['route_location_id'] ?? 0),
                        (int)($stop['sort_order'] ?? 0),
                        $stop['arrival_time'] ?: null,
                        $stop['departure_time'] ?: null,
                        ($stop['stop_type_id'] ?? '') !== '' ? (int)$stop['stop_type_id'] : null,
                        $stop['bemerkung'] ?: null,
                    ]);
                }
            }

            $pdo->prepare("DELETE FROM cart_field_values WHERE cart_id = ?")->execute([$cart_id]);
            $insField = $pdo->prepare("INSERT INTO cart_field_values (cart_id, form_field_id, value) VALUES (?, ?, ?)");
            foreach ($_POST as $key => $value) {
                if (strpos($key, 'field_') === 0) {
                    $field_id = (int)str_replace('field_', '', $key);
                    if (is_array($value)) $value = implode(',', $value);
                    $insField->execute([$cart_id, $field_id, $value]);
                }
            }

            $pdo->commit();
            header('Location: /shop/cart.php?msg=updated');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Fehler beim Speichern: ' . $e->getMessage();
        }
    }

    // Bei Fehler: POST-Werte für Formular wiederverwenden
    $item['route_id']              = $route_id;
    $item['departure_location_id'] = $departure_id;
    $item['arrival_location_id']   = $arrival_id;
    $item['train_number']          = $train_number;
    $item['train_type']            = $train_type;
    $item['no_offer']              = $no_offer;
    $dep_time_val = $departure_time;
    $arr_time_val = $arrival_time;
    $pickerValue  = $operation_dates_raw;
    $storedDates  = $datesArray;
    $prefillStops = [];
    foreach ($stops as $stop) {
        if (!empty($stop['route_location_id'])) {
            $prefillStops[$stop['route_location_id']] = $stop;
        }
    }
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'field_') === 0) {
            $fid = (int)str_replace('field_', '', $key);
            $savedFieldValues[$fid] = $value;
        }
    }
}

$pageTitle = 'Warenkorb-Eintrag bearbeiten';
include '../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="mb-0"><i class="fa fa-edit me-2 text-primary"></i>Warenkorb-Eintrag bearbeiten</h1>
  <a href="/shop/cart.php" class="btn btn-outline-secondary btn-sm"><i class="fa fa-arrow-left me-1"></i>Zurück zum Warenkorb</a>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger"><i class="fa fa-exclamation-circle me-2"></i><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>

<form method="post">
  <?= csrf_field() ?>

  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-light fw-semibold"><i class="fa fa-route me-2 text-primary"></i>Strecke & Verkehrstage</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label for="route_id" class="form-label fw-semibold">Strecke <span class="text-danger">*</span></label>
          <select name="route_id" id="route_id" class="form-select" required>
            <option value="">– Bitte wählen –</option>
            <?php foreach ($routes as $route): ?>
              <option value="<?= (int)$route['id'] ?>" <?= $item['route_id'] == $route['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($route['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label for="operation_date" class="form-label fw-semibold">Verkehrstage <span class="text-danger">*</span></label>
          <input type="text" id="operation_date" name="operation_date" class="form-control"
                 placeholder="Datum auswählen …" required
                 value="<?= htmlspecialchars($pickerValue) ?>">
          <div class="form-text">Mehrere Tage möglich.</div>
        </div>
        <div class="col-md-4">
          <label for="train_number" class="form-label fw-semibold">Zugnummer <span class="text-muted fw-normal">(optional)</span></label>
          <input type="number" name="train_number" id="train_number" class="form-control"
                 step="1" min="1" inputmode="numeric" placeholder="z. B. 1234"
                 value="<?= htmlspecialchars($item['train_number'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label for="train_type" class="form-label fw-semibold">Zugtyp <span class="text-danger">*</span></label>
          <select name="train_type" id="train_type" class="form-select" required>
            <?php
            $trainTypes   = ['passenger' => 'Personenzug', 'freight' => 'Güterzug', 'mixed' => 'Gemischter Zug', 'work' => 'Arbeitszug', 'empty' => 'Leerfahrt'];
            $selectedType = $item['train_type'] ?? 'passenger';
            foreach ($trainTypes as $val => $lbl): ?>
              <option value="<?= $val ?>" <?= $selectedType === $val ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4 d-flex align-items-end">
          <div class="form-check mb-2">
            <input type="checkbox" name="no_offer" id="no_offer" class="form-check-input"
                   <?= $item['no_offer'] ? 'checked' : '' ?>>
            <label for="no_offer" class="form-check-label">Kein Angebot erforderlich <span class="text-muted">(Direkte Lieferung)</span></label>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-light fw-semibold"><i class="fa fa-exchange-alt me-2 text-primary"></i>Abfahrt & Ankunft</div>
    <div class="card-body">
      <div class="row g-2 align-items-end">
        <div class="col">
          <label for="departure_location_id" class="form-label fw-semibold">Abfahrtsort <span class="text-danger">*</span></label>
          <select name="departure_location_id" id="departure_location_id" class="form-select" required>
            <option value="">– Bitte zuerst Strecke wählen –</option>
          </select>
        </div>
        <div class="col-auto pb-1">
          <button type="button" id="swap-btn" class="btn btn-outline-secondary" title="Start und Ziel tauschen">&#8644;</button>
        </div>
        <div class="col">
          <label for="arrival_location_id" class="form-label fw-semibold">Ankunftsort <span class="text-danger">*</span></label>
          <select name="arrival_location_id" id="arrival_location_id" class="form-select" required>
            <option value="">–</option>
          </select>
        </div>
      </div>
      <input type="hidden" name="departure_time" id="departure_time" value="<?= htmlspecialchars($dep_time_val) ?>">
      <input type="hidden" name="arrival_time"   id="arrival_time"   value="<?= htmlspecialchars($arr_time_val) ?>">
      <div class="form-text mt-2"><i class="fa fa-info-circle me-1"></i>Nach Auswahl von Abfahrts- und Ankunftsort werden die Halte mit Zeiteingabe angezeigt.</div>
    </div>
  </div>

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
  <input type="hidden" name="stops_json" id="stops-json-input">

  <?php if (!empty($fields)): ?>
  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-light fw-semibold"><i class="fa fa-list-alt me-2 text-primary"></i>Zusätzliche Angaben</div>
    <div class="card-body">
      <div class="row g-3">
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
        $colClass = in_array($fieldType, ['text_multi']) ? 'col-12' : 'col-md-6';
      ?>
        <div class="<?= $colClass ?>">
          <label class="form-label fw-semibold" for="field_<?= $id ?>">
            <?= $label ?><?= $field['required'] ? ' <span class="text-danger">*</span>' : '' ?>
          </label>

          <?php if ($fieldType === 'text_single'): ?>
            <input type="text" name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control"
                   value="<?= htmlspecialchars($fieldValue) ?>" <?= $requiredAttr ?>>

          <?php elseif ($fieldType === 'text_multi'): ?>
            <textarea name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control"
                      rows="3" <?= $requiredAttr ?>><?= htmlspecialchars($fieldValue) ?></textarea>

          <?php elseif (in_array($fieldType, ['int', 'float'])): ?>
            <input type="number" name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control"
                   value="<?= htmlspecialchars($fieldValue) ?>" <?= $requiredAttr ?>
                   step="<?= $fieldType === 'int' ? '1' : 'any' ?>">

          <?php elseif ($fieldType === 'date'): ?>
            <input type="date" name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control"
                   value="<?= htmlspecialchars($fieldValue) ?>" <?= $requiredAttr ?>>

          <?php elseif ($fieldType === 'time'): ?>
            <input type="text" name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control fp-time"
                   placeholder="HH:MM" autocomplete="off"
                   value="<?= htmlspecialchars($fieldValue) ?>" <?= $requiredAttr ?>>

          <?php elseif ($fieldType === 'checkbox'): ?>
            <div class="form-check mt-1">
              <input type="checkbox" name="field_<?= $id ?>" id="field_<?= $id ?>"
                     class="form-check-input" value="1"
                     <?= $fieldValue ? 'checked' : '' ?> <?= $requiredAttr ?>>
              <label class="form-check-label" for="field_<?= $id ?>"><?= $label ?></label>
            </div>

          <?php elseif ($fieldType === 'radio' && !empty($fieldOptions)): ?>
            <div class="mt-1">
            <?php foreach ($fieldOptions as $opt): ?>
              <div class="form-check">
                <input type="radio" name="field_<?= $id ?>"
                       id="field_<?= $id ?>_<?= md5($opt) ?>"
                       class="form-check-input" value="<?= htmlspecialchars($opt) ?>"
                       <?= ($fieldValue === $opt) ? 'checked' : '' ?> <?= $requiredAttr ?>>
                <label class="form-check-label" for="field_<?= $id ?>_<?= md5($opt) ?>"><?= htmlspecialchars($opt) ?></label>
              </div>
            <?php endforeach; ?>
            </div>

          <?php elseif ($fieldType === 'select_single'): ?>
            <select name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-select" <?= $requiredAttr ?>>
              <option value="">– Bitte wählen –</option>
              <?php foreach ($fieldOptions as $opt): ?>
                <option value="<?= htmlspecialchars($opt) ?>" <?= ($fieldValue === $opt) ? 'selected' : '' ?>><?= htmlspecialchars($opt) ?></option>
              <?php endforeach; ?>
            </select>

          <?php elseif ($fieldType === 'combobox'): ?>
            <div class="combobox-wrapper">
              <input type="text" class="form-control combobox-search" autocomplete="off"
                     placeholder="Tippen zum Suchen …"
                     value="<?= htmlspecialchars($fieldValue) ?>">
              <input type="hidden" name="field_<?= $id ?>" id="field_<?= $id ?>"
                     value="<?= htmlspecialchars($fieldValue) ?>" <?= $requiredAttr ?>>
              <div class="combobox-dropdown">
                <?php foreach ($fieldOptions as $opt): ?>
                  <div class="combobox-item" data-value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></div>
                <?php endforeach; ?>
              </div>
            </div>

          <?php elseif ($fieldType === 'select_multiple'): ?>
            <?php $values = is_array($fieldValue) ? $fieldValue : explode(',', $fieldValue); ?>
            <select name="field_<?= $id ?>[]" id="field_<?= $id ?>" class="form-select" multiple <?= $requiredAttr ?>>
              <?php foreach ($fieldOptions as $opt): ?>
                <option value="<?= htmlspecialchars($opt) ?>" <?= in_array($opt, $values) ? 'selected' : '' ?>><?= htmlspecialchars($opt) ?></option>
              <?php endforeach; ?>
            </select>

          <?php else: ?>
            <input type="text" name="field_<?= $id ?>" id="field_<?= $id ?>" class="form-control"
                   value="<?= htmlspecialchars($fieldValue) ?>" <?= $requiredAttr ?>>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="d-flex gap-2 align-items-center">
    <button type="submit" class="btn btn-primary btn-lg px-4">
      <i class="fa fa-save me-2"></i>Änderungen speichern
    </button>
    <a href="/shop/cart.php" class="btn btn-outline-secondary btn-lg">
      <i class="fa fa-times me-1"></i>Abbrechen
    </a>
  </div>
</form>

<script>
const selectedRoute     = <?= json_encode((string)$item['route_id']) ?>;
const selectedDeparture = <?= json_encode((string)$item['departure_location_id']) ?>;
const selectedArrival   = <?= json_encode((string)$item['arrival_location_id']) ?>;
window.prefillStops     = <?= json_encode($prefillStops, JSON_UNESCAPED_UNICODE) ?>;

let allLocations = [];

function rebuildSelect(select, excludeId, keepValue) {
    const current = keepValue !== undefined ? keepValue : select.value;
    select.innerHTML = '<option value="">– Bitte wählen –</option>';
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

function initComboboxes() {
    document.querySelectorAll('.combobox-wrapper').forEach(function(wrapper) {
        var search   = wrapper.querySelector('.combobox-search');
        var hidden   = wrapper.querySelector('input[type=hidden]');
        var dropdown = wrapper.querySelector('.combobox-dropdown');
        var items    = Array.from(wrapper.querySelectorAll('.combobox-item'));

        function applyFilter() {
            var term = search.value.toLowerCase();
            var any  = false;
            items.forEach(function(item) {
                var match = item.textContent.toLowerCase().indexOf(term) !== -1;
                item.style.display = match ? '' : 'none';
                if (match) any = true;
            });
            dropdown.style.display = any ? 'block' : 'none';
        }

        search.addEventListener('focus', applyFilter);
        search.addEventListener('input', function() { hidden.value = search.value; applyFilter(); });
        search.addEventListener('blur',  function() { setTimeout(function() { dropdown.style.display = 'none'; }, 150); });
        items.forEach(function(item) {
            item.addEventListener('mousedown', function(e) {
                e.preventDefault();
                search.value = hidden.value = this.dataset.value;
                dropdown.style.display = 'none';
            });
        });
    });
}

window.addEventListener('DOMContentLoaded', function() {
    setLocations(selectedRoute, selectedDeparture, selectedArrival);
    document.getElementById('route_id').value = selectedRoute;
    initComboboxes();
    document.querySelectorAll('.fp-time').forEach(function(el) {
        flatpickr(el, { enableTime: true, noCalendar: true, dateFormat: "H:i", time_24hr: true, minuteIncrement: 1 });
    });
});

flatpickr("#operation_date", {
    mode: "multiple",
    dateFormat: "Y-m-d",
    locale: "de",
    defaultDate: <?= json_encode($storedDates) ?>
});

document.querySelector('form').addEventListener('submit', function(e) {
    const dep = document.getElementById('departure_time').value;
    const arr = document.getElementById('arrival_time').value;
    if (!dep && !arr) {
        e.preventDefault();
        alert("Bitte geben Sie mindestens eine Abfahrtszeit oder Ankunftszeit ein.");
    }
});
</script>

<?php include '../includes/footer.php'; ?>
