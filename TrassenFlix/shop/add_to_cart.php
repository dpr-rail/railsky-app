<?php

require_once '../includes/db.php';
require_once '../includes/totp.php';

session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';

// Formularverarbeitung
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $route_id = $_POST['route_id'] ?? null;
    $departure_id = $_POST['departure_location_id'] ?? null;
    $arrival_id = $_POST['arrival_location_id'] ?? null;
    $operation_dates = $_POST['operation_dates'] ?? '';
    $no_offer = isset($_POST['no_offer']) ? 1 : 0;
    $train_number = $_POST['train_number'] ?? null;
    $train_type   = $_POST['train_type'] ?? 'passenger';
    $departure_time = $_POST['departure_time'] ?? null;
    $arrival_time   = $_POST['arrival_time'] ?? null;
    $stops_json     = $_POST['stops_json'] ?? '[]';
    $stops          = json_decode($stops_json, true) ?: [];

    $allowed_train_types = ['passenger', 'freight', 'mixed', 'work', 'empty'];
    if (!in_array($train_type, $allowed_train_types)) {
        $train_type = 'passenger';
    }

    $errors = [];

    $datesArray = array_filter(array_map('trim', explode(',', $operation_dates)));
    
    if (empty($route_id)) {
        $errors[] = "Bitte wählen Sie eine Strecke.";
    } elseif (empty($_SESSION['is_admin'])) {
        // Route-Zugriff serverseitig prüfen
        if (empty($userPerms['order_all_routes'])) {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM user_route_permissions WHERE user_id = ? AND route_id = ? AND can_order = 1");
            $chk->execute([$user_id, $route_id]);
            if (!$chk->fetchColumn()) {
                $errors[] = "Keine Berechtigung für diese Strecke.";
            }
        }
    }

    if (empty($departure_id)) {
        $errors[] = "Bitte wählen Sie einen Abfahrtsort.";
    }

    if (empty($arrival_id)) {
        $errors[] = "Bitte wählen Sie einen Ankunftsort.";
    }

    if (!empty($departure_id) && !empty($arrival_id) && $departure_id === $arrival_id) {
        $errors[] = "Abfahrtsort und Ankunftsort dürfen nicht identisch sein.";
    }

    if (empty($datesArray)) {
        $errors[] = "Bitte wählen Sie mindestens einen Verkehrstag aus.";
    }

    // Zeiten aus Stops ableiten (falls Stops vorhanden)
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

    if (empty($departure_time) && empty($arrival_time)) {
        $errors[] = "Bitte geben Sie mindestens eine Abfahrtszeit am Start oder Ankunftszeit am Ziel an.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Alle Verkehrstage als JSON in EINE Warenkorb-Zeile
            sort($datesArray);
            $operation_dates_json = json_encode(array_values($datesArray));
            $firstDate    = reset($datesArray);
            $departure_dt = (!empty($departure_time)) ? $firstDate . ' ' . $departure_time . ':00' : null;
            $arrival_dt   = (!empty($arrival_time))   ? $firstDate . ' ' . $arrival_time   . ':00' : null;

            $stmt = $pdo->prepare("
                INSERT INTO cart (
                    user_id, route_id, departure_location_id, arrival_location_id,
                    operation_date, train_number, train_type, departure_time, arrival_time, no_offer, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $user_id, $route_id, $departure_id, $arrival_id,
                $operation_dates_json, $train_number, $train_type, $departure_dt, $arrival_dt, $no_offer
            ]);
            $cart_id = $pdo->lastInsertId();

            // Halte speichern
            if (!empty($stops)) {
                $stopsStmt = $pdo->prepare("INSERT INTO cart_stops
                    (cart_id, route_location_id, sort_order, arrival_time, departure_time, stop_type_id, bemerkung)
                    VALUES (?,?,?,?,?,?,?)");
                foreach ($stops as $stop) {
                    $stopsStmt->execute([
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

            // Dynamische Zusatzfelder speichern
            $field_stmt = $pdo->prepare("INSERT INTO cart_field_values (cart_id, form_field_id, value) VALUES (?, ?, ?)");
            foreach ($_POST as $key => $value) {
                if (strpos($key, 'field_') === 0) {
                    $field_id = (int)str_replace('field_', '', $key);
                    $field_stmt->execute([$cart_id, $field_id, $value]);
                }
            }

            $pdo->commit();
            $message = "Trasse(n) wurde(n) zum Warenkorb hinzugefügt.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Fehler beim Speichern: " . $e->getMessage();
        }
    } else {
        // Fehler zusammenfassen
        $message = implode("<br>", $errors);
    }
}

// Bestell-Berechtigung prüfen
$userRow = $pdo->prepare("SELECT can_order, order_all_routes FROM users WHERE id = ?");
$userRow->execute([$user_id]);
$userPerms = $userRow->fetch();

if (empty($_SESSION['is_admin']) && empty($userPerms['can_order'])) {
    // Kein Bestellrecht
    header('Location: /shop/index.php?error=no_order_permission');
    exit;
}

// Strecken laden – Admins und "alle Strecken"-User sehen alle, sonst nur erlaubte
if (!empty($_SESSION['is_admin']) || !empty($userPerms['order_all_routes'])) {
    $routes = $pdo->query("SELECT id, name FROM routes ORDER BY name")->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT r.id, r.name FROM routes r JOIN user_route_permissions urp ON urp.route_id = r.id WHERE urp.user_id = ? AND urp.can_order = 1 ORDER BY r.name");
    $stmt->execute([$user_id]);
    $routes = $stmt->fetchAll();
}

// Lade dynamische Felder
$fields = $pdo->query("SELECT id, label, required, field_type, options FROM form_fields ORDER BY field_order")->fetchAll();

$appSettings = getSettings($pdo);
$feeNewOrder = !empty($appSettings['fee_new_order']);

// Vorausfüllung: POST-Daten bevorzugt, dann GET-Parameter (z.B. beim Kopieren einer Bestellung)
$prefill = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;

include '../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="mb-0"><i class="fa fa-plus-circle me-2 text-success"></i>Neue Trasse bestellen</h1>
  <a href="/shop/index.php" class="btn btn-outline-secondary btn-sm"><i class="fa fa-arrow-left me-1"></i>Zurück</a>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger"><i class="fa fa-exclamation-circle me-2"></i><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php elseif (!empty($message)): ?>
  <div class="alert alert-success"><i class="fa fa-check-circle me-2"></i><?= htmlspecialchars($message) ?></div>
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
              <option value="<?= $route['id'] ?>" <?= (isset($prefill['route_id']) && $prefill['route_id'] == $route['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($route['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label for="operation_dates" class="form-label fw-semibold">Verkehrstage <span class="text-danger">*</span></label>
          <input type="text" id="operation_dates" name="operation_dates" class="form-control"
                 placeholder="Datum auswählen …" required
                 value="<?= htmlspecialchars($_POST['operation_dates'] ?? '') ?>">
          <div class="form-text">Mehrere Tage möglich.</div>
        </div>
        <div class="col-md-4">
          <label for="train_number" class="form-label fw-semibold">Zugnummer <span class="text-muted fw-normal">(optional)</span></label>
          <input type="number" name="train_number" id="train_number" class="form-control"
                 step="1" min="1" inputmode="numeric"
                 placeholder="z. B. 1234"
                 value="<?= htmlspecialchars($prefill['train_number'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label for="train_type" class="form-label fw-semibold">Zugtyp <span class="text-danger">*</span></label>
          <select name="train_type" id="train_type" class="form-select" required>
            <?php
            $trainTypes = [
                'passenger' => 'Personenzug',
                'freight'   => 'Güterzug',
                'mixed'     => 'Gemischter Zug',
                'work'      => 'Arbeitszug',
                'empty'     => 'Leerfahrt',
            ];
            $selectedType = $prefill['train_type'] ?? 'passenger';
            foreach ($trainTypes as $val => $label): ?>
              <option value="<?= $val ?>" <?= $selectedType === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4 d-flex align-items-end">
          <div class="form-check mb-2">
            <input type="checkbox" name="no_offer" id="no_offer" class="form-check-input"
                   <?= !empty($prefill['no_offer']) ? 'checked' : '' ?>>
            <label for="no_offer" class="form-check-label">Kein Angebot erforderlich <span class="text-muted">(Direkte Lieferung)</span></label>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-light fw-semibold"><i class="fa fa-exchange-alt me-2 text-primary"></i>Abfahrt & Ankunft</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-12 col-md-5">
          <label for="departure_location_id" class="form-label fw-semibold">Abfahrtsort <span class="text-danger">*</span></label>
          <select name="departure_location_id" id="departure_location_id" class="form-select" required>
            <option value="">– Bitte zuerst Strecke wählen –</option>
          </select>
        </div>
        <div class="col-md-2 d-flex align-items-end justify-content-center pb-2">
          <button type="button" id="swap-btn" class="btn btn-outline-secondary" title="Start und Ziel tauschen">&#8644;</button>
        </div>
        <div class="col-12 col-md-5">
          <label for="arrival_location_id" class="form-label fw-semibold">Ankunftsort <span class="text-danger">*</span></label>
          <select name="arrival_location_id" id="arrival_location_id" class="form-select" required>
            <option value="">–</option>
          </select>
        </div>
      </div>
      <div class="form-text mt-2"><i class="fa fa-info-circle me-1"></i>Nach Auswahl von Abfahrts- und Ankunftsort werden die Halte mit Zeiteingabe angezeigt.</div>
      <!-- Zeitangaben werden aus der Haltetabelle abgeleitet -->
      <input type="hidden" name="departure_time" id="departure_time" value="<?= htmlspecialchars($prefill['departure_time'] ?? '') ?>">
      <input type="hidden" name="arrival_time"   id="arrival_time"   value="<?= htmlspecialchars($prefill['arrival_time'] ?? '') ?>">
    </div>
  </div>

  <!-- Halte und Zeiten -->
  <div id="stops-section" class="card mb-4 shadow-sm" style="display:none;">
    <div class="card-header bg-light fw-semibold"><i class="fa fa-map-signs me-2 text-primary"></i>Halte und Zeiten</div>
    <div class="card-body p-0">
      <p class="text-muted small px-3 pt-3 mb-2">
        <i class="fa fa-info-circle me-1"></i>
        Mindestens Abfahrtszeit am Start oder Ankunftszeit am Ziel ist erforderlich. Alle anderen Felder sind optional.
      </p>
      <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0" id="stops-table">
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
      <input type="hidden" name="stops_json" id="stops-json-input">
    </div>
  </div>
  <div id="stops-placeholder" class="alert alert-light mb-4" style="display:none;">
    <i class="fa fa-info-circle me-1 text-muted"></i>
    <span class="text-muted">Diese Strecke hat keine Betriebsstellen-Einträge. Bitte die Zeiten direkt beim Planer erfassen.</span>
  </div>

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
        $id          = (int)$field['id'];
        $label       = htmlspecialchars($field['label']);
        $requiredAttr = $field['required'] ? 'required' : '';
        $fieldType   = $field['field_type'] ?? 'text_single';
        $fieldValue  = $prefill['field_' . $id] ?? '';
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
    <button type="submit" class="btn btn-success btn-lg px-4">
      <i class="fa fa-shopping-cart me-2"></i>In den Warenkorb
    </button>
    <a href="/shop/cart.php" class="btn btn-outline-secondary btn-lg">
      <i class="fa fa-shopping-cart me-1"></i>Zum Warenkorb
    </a>
  </div>
</form>

<script>
const selectedRoute     = "<?= isset($prefill['route_id'])              ? (int)$prefill['route_id']              : '' ?>";
const selectedDeparture = "<?= isset($prefill['departure_location_id']) ? (int)$prefill['departure_location_id'] : '' ?>";
const selectedArrival   = "<?= isset($prefill['arrival_location_id'])   ? (int)$prefill['arrival_location_id']   : '' ?>";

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
    .then(r => r.json())
    .then(data => {
      allLocations = data;
      const dep = document.getElementById('departure_location_id');
      const arr = document.getElementById('arrival_location_id');
      rebuildSelect(dep, arrivalId  || '', departureId || '');
      rebuildSelect(arr, departureId || '', arrivalId  || '');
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

    const arrCell = isFirst
      ? '<td></td>'
      : `<td><input type="time" class="form-control form-control-sm stop-input"
           data-id="${stop.id}" data-order="${stop.travel_order}" data-field="arrival_time"></td>`;
    const depCell = isLast
      ? '<td></td>'
      : `<td><input type="time" class="form-control form-control-sm stop-input"
           data-id="${stop.id}" data-order="${stop.travel_order}" data-field="departure_time"></td>`;

    const row = document.createElement('tr');
    row.innerHTML = `
      <td class="fw-semibold">${escHtml(stop.name)}</td>
      ${arrCell}
      ${depCell}
      <td><select class="form-select form-select-sm stop-input"
           data-id="${stop.id}" data-order="${stop.travel_order}" data-field="stop_type_id">
           <option value="">–</option>${stOpts}</select></td>
      <td><input type="text" class="form-control form-control-sm stop-input" maxlength="255"
           data-id="${stop.id}" data-order="${stop.travel_order}" data-field="bemerkung"></td>`;
    tbody.appendChild(row);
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

  // Zeiten für PHP-Validierung in Hidden-Inputs übertragen
  if (arr.length) {
    document.getElementById('departure_time').value = arr[0].departure_time || '';
    document.getElementById('arrival_time').value   = arr[arr.length - 1].arrival_time || '';
  }
}

function escHtml(str) {
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

flatpickr("#operation_dates", {
  mode: "multiple",
  dateFormat: "Y-m-d",
  minDate: "today",
  locale: "de"
});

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
  if (selectedRoute) {
    setLocations(selectedRoute, selectedDeparture, selectedArrival);
    document.getElementById('route_id').value = selectedRoute;
  }
  initComboboxes();
  document.querySelectorAll('.fp-time').forEach(function(el) {
    flatpickr(el, { enableTime: true, noCalendar: true, dateFormat: "H:i", time_24hr: true, minuteIncrement: 1 });
  });
});

document.querySelector('form').addEventListener('submit', function(e) {
  const dep = document.getElementById('departure_time').value;
  const arr = document.getElementById('arrival_time').value;
  if (!dep && !arr) {
    e.preventDefault();
    alert('Bitte geben Sie mindestens eine Abfahrtszeit am Start oder Ankunftszeit am Ziel an.');
  }
});
</script>

<?php include '../includes/footer.php'; ?>

