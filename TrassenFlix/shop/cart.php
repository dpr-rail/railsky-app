<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';

session_start();

if (empty($_SESSION['user_id'])) {
  header('Location: ../auth/login.php');
  exit;
}

$user_id    = $_SESSION['user_id'];
$company_id = $_SESSION['company_id'];

// Bestell-Berechtigung prüfen
$userRow = $pdo->prepare("SELECT can_order, order_all_routes, mail_order_confirm FROM users WHERE id = ?");
$userRow->execute([$user_id]);
$userPerms = $userRow->fetch();

if (empty($_SESSION['is_admin']) && empty($userPerms['can_order'])) {
    header('Location: /shop/index.php?error=no_order_permission');
    exit;
}

// Warenkorb aus DB laden
$cartStmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ?");
$cartStmt->execute([$user_id]);
$cart = $cartStmt->fetchAll();

// Bereits hochgeladene Warenkorb-Dateien laden
$cfStmt = $pdo->prepare("SELECT id, original_name FROM cart_files WHERE user_id = ? ORDER BY uploaded_at");
$cfStmt->execute([$user_id]);
$cartFiles = $cfStmt->fetchAll(PDO::FETCH_ASSOC);

// Dynamische Formularfelder laden (Label-Map: id => label)
$fields = $pdo->query("SELECT id, label FROM form_fields ORDER BY field_order")->fetchAll(PDO::FETCH_KEY_PAIR);

// Feldwerte aus cart_field_values laden, gruppiert nach cart_id
$cartFieldValues = [];
$itemNames       = [];
if (!empty($cart)) {
    $cartIds      = array_column($cart, 'id');
    $placeholders = implode(',', array_fill(0, count($cartIds), '?'));

    $fvStmt = $pdo->prepare("SELECT cart_id, form_field_id, value FROM cart_field_values WHERE cart_id IN ($placeholders)");
    $fvStmt->execute($cartIds);
    foreach ($fvStmt->fetchAll() as $row) {
        $cartFieldValues[$row['cart_id']][$row['form_field_id']] = $row['value'];
    }

    // Route- und Ortsnamen vorladen (werden nach dem Commit für die Mail gebraucht)
    $namesStmt = $pdo->prepare("
        SELECT c.id AS cart_id,
               r.name   AS route_name,
               rl_dep.name AS dep_name,
               rl_arr.name AS arr_name
        FROM cart c
        JOIN routes r           ON r.id   = c.route_id
        JOIN route_locations rl_dep ON rl_dep.id = c.departure_location_id
        JOIN route_locations rl_arr ON rl_arr.id = c.arrival_location_id
        WHERE c.id IN ($placeholders)
    ");
    $namesStmt->execute($cartIds);
    foreach ($namesStmt->fetchAll() as $row) {
        $itemNames[$row['cart_id']] = $row;
    }
}

$appSettings = getSettings($pdo);
$feeNewOrder = !empty($appSettings['fee_new_order']);

$error = '';

// POST-Handler: Löschung aus Warenkorb
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();

  if (isset($_POST['delete_cart_id']) && !isset($_POST['checkout'])) {
    $deleteId = (int)$_POST['delete_cart_id'];
    $stmtDel = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmtDel->execute([$deleteId, $user_id]);
    header('Location: /shop/cart.php');
    exit;
  }

  // POST-Handler: Bestellung abschicken
  if (isset($_POST['checkout'])) {
    if (empty($cart)) {
        header('Location: /shop/cart.php');
        exit;
    }

    // Route-Berechtigungen bei eingeschränkten Usern vorab prüfen
    if (empty($_SESSION['is_admin']) && empty($userPerms['order_all_routes'])) {
        $chk = $pdo->prepare("SELECT route_id FROM user_route_permissions WHERE user_id = ? AND can_order = 1");
        $chk->execute([$user_id]);
        $allowedRoutes = $chk->fetchAll(PDO::FETCH_COLUMN);
        foreach ($cart as $item) {
            if (!in_array($item['route_id'], $allowedRoutes)) {
                $error = 'Keine Berechtigung für eine oder mehrere Strecken im Warenkorb.';
                goto render;
            }
        }
    }

    // Warenkorb-Items nach Strecke gruppieren → eine Order pro Strecke
    // (alle Trassen derselben Strecke landen in einer Bestellung)
    $groups = [];
    foreach ($cart as $item) {
        $groupKey = (string)$item['route_id'];
        if (!isset($groups[$groupKey])) {
            $groups[$groupKey] = [
                'route_id'     => (int)$item['route_id'],
                'no_offer'     => (int)$item['no_offer'],
                'items'        => [],
                'field_values' => [],
                'cart_ids'     => [],
            ];
        }
        $groups[$groupKey]['items'][]    = $item;
        // Feldwerte: erste Nennung gewinnt bei Duplikaten
        foreach ($cartFieldValues[$item['id']] ?? [] as $fid => $fval) {
            if (!isset($groups[$groupKey]['field_values'][$fid])) {
                $groups[$groupKey]['field_values'][$fid] = $fval;
            }
        }
        $groups[$groupKey]['cart_ids'][] = $item['id'];
    }

    $newOrderIds = [];
    $newOrderGroups = []; // für Mail-Aufbau

    $pdo->beginTransaction();
    try {
        $stmtIns    = $pdo->prepare("
            INSERT INTO orders (user_id, route_id, departure_location_id, arrival_location_id,
                                no_offer, train_number, train_type, departure_time, arrival_time)
            VALUES (?, ?, NULL, NULL, ?, NULL, 'passenger', NULL, NULL)
        ");
        $stmtTrasse = $pdo->prepare("
            INSERT INTO order_trassen
                (order_id, operation_date, departure_location_id, arrival_location_id,
                 train_number, train_type, departure_time, arrival_time, no_offer)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmtField  = $pdo->prepare("INSERT INTO order_field_values (order_id, form_field_id, value) VALUES (?, ?, ?)");
        $stmtStatus = $pdo->prepare("INSERT INTO order_statuses (order_id, status, changed_at, changed_by) VALUES (?, 'bestellt', NOW(), ?)");
        $insStop    = $pdo->prepare("INSERT INTO order_stops
            (trasse_id, route_location_id, sort_order, arrival_time, departure_time, stop_type_id, bemerkung)
            VALUES (?,?,?,?,?,?,?)");

        foreach ($groups as $group) {
            $stmtIns->execute([
                $user_id,
                $group['route_id'],
                $group['no_offer'],
            ]);
            $order_id = (int)$pdo->lastInsertId();
            $newOrderIds[] = $order_id;
            $newOrderGroups[$order_id] = $group;

            // Eine Trasse-Zeile pro Datum pro Warenkorb-Item.
            // Stops werden pro Trasse gespeichert, damit Hin- und Rückfahrt
            // unterschiedliche Halte/Zeiten/Richtungen haben können.
            foreach ($group['items'] as $item) {
                $dates = json_decode($item['operation_date'], true);
                if (!is_array($dates)) $dates = [$item['operation_date']];

                // Stops dieses Cart-Items laden (einmalig pro Item)
                $csStmt = $pdo->prepare("
                    SELECT route_location_id, sort_order, arrival_time, departure_time, stop_type_id, bemerkung
                    FROM cart_stops WHERE cart_id = ? ORDER BY sort_order
                ");
                $csStmt->execute([$item['id']]);
                $itemStops = $csStmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($dates as $date) {
                    $stmtTrasse->execute([
                        $order_id,
                        $date,
                        $item['departure_location_id'],
                        $item['arrival_location_id'],
                        $item['train_number'] ?: null,
                        $item['train_type'] ?? 'passenger',
                        $item['departure_time'],
                        $item['arrival_time'],
                        $item['no_offer'] ? 1 : 0,
                    ]);
                    $trasse_id = (int)$pdo->lastInsertId();

                    foreach ($itemStops as $cs) {
                        $insStop->execute([
                            $trasse_id,
                            $cs['route_location_id'],
                            $cs['sort_order'],
                            $cs['arrival_time'],
                            $cs['departure_time'],
                            $cs['stop_type_id'],
                            $cs['bemerkung'],
                        ]);
                    }
                }
            }

            foreach ($group['field_values'] as $form_field_id => $value) {
                $stmtField->execute([$order_id, $form_field_id, $value]);
            }

            $stmtStatus->execute([$order_id, $user_id]);
        }

        // Warenkorb-Anhänge in alle neuen Bestellungen kopieren
        $cfRows = $pdo->prepare("SELECT filename, original_name FROM cart_files WHERE user_id = ?");
        $cfRows->execute([$user_id]);
        $cartFileRows = $cfRows->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($cartFileRows)) {
            $insFile = $pdo->prepare("INSERT INTO order_files (order_id, filename, original_name, uploaded_by, uploaded_at) VALUES (?, ?, ?, 'customer', NOW())");
            foreach ($newOrderIds as $oid) {
                foreach ($cartFileRows as $cf) {
                    $insFile->execute([$oid, $cf['filename'], $cf['original_name']]);
                }
            }
            // Warenkorb-Dateien löschen (physische Dateien bleiben als order_files)
            $pdo->prepare("DELETE FROM cart_files WHERE user_id = ?")->execute([$user_id]);
        }

        $pdo->prepare("DELETE FROM cart_field_values WHERE cart_id IN (SELECT id FROM cart WHERE user_id = ?)")->execute([$user_id]);
        $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$user_id]);
        $pdo->commit();

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = 'Fehler beim Speichern der Bestellung: ' . $e->getMessage();
        goto render;
    }

    // Webhooks und Mails außerhalb der Transaktion — Fehler hier brechen die gespeicherte Bestellung nicht ab
    foreach ($newOrderIds as $oid) {
        triggerWebhooks('order.placed', $oid);
    }

    // Bestelldetails für Mails vorbereiten
    $totalTrassen = 0;
    $tablesHtml = '';
    foreach ($newOrderGroups as $oid => $group) {
        $mailTrassen = [];
        $routeName   = '–';
        foreach ($group['items'] as $item) {
            $iNames = $itemNames[$item['id']] ?? [];
            $routeName = $iNames['route_name'] ?? $routeName;
            $dates = json_decode($item['operation_date'], true);
            if (!is_array($dates)) $dates = [$item['operation_date']];
            foreach ($dates as $date) {
                $mailTrassen[] = [
                    'operation_date' => $date,
                    'is_rejected'    => 0,
                    'is_cancelled'   => 0,
                    'planner_note'   => null,
                    'dep_name'       => $iNames['dep_name'] ?? '–',
                    'arr_name'       => $iNames['arr_name'] ?? '–',
                    'train_number'   => $item['train_number'] ?? null,
                    'departure_time' => $item['departure_time'],
                    'arrival_time'   => $item['arrival_time'],
                ];
            }
        }
        $totalTrassen += count($mailTrassen);
        $tablesHtml .= '<h3 style="font-family:sans-serif;font-size:14px;margin-top:20px">'
            . htmlspecialchars($routeName) . '</h3>'
            . buildOrderMailTable([], '–', '–', $fields, $group['field_values'], $mailTrassen, 'bestellt');
    }

    // Bestellbestätigung an Besteller
    if (!empty($userPerms['mail_order_confirm'])) {
        $uStmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ?");
        $uStmt->execute([$user_id]);
        $uData = $uStmt->fetch();
        if ($uData && $uData['email']) {
            $subject = APP_NAME . ' – Bestellung aufgegeben (' . $totalTrassen . ' Trasse' . ($totalTrassen !== 1 ? 'n' : '') . ')';
            $body = '<p>Hallo ' . htmlspecialchars($uData['username']) . ',</p>'
                  . '<p>Ihre Bestellung über <strong>' . $totalTrassen . ' Trasse' . ($totalTrassen !== 1 ? 'n' : '') . '</strong> wurde erfolgreich aufgegeben.</p>'
                  . $tablesHtml
                  . '<p style="margin-top:16px"><a href="' . APP_URL . '/shop/index.php">Zur Bestellübersicht</a></p>'
                  . '<p>Mit freundlichen Grüßen<br>' . APP_NAME . '</p>';
            sendMail($uData['email'], $subject, $body);
        }
    }

    // Planer/Admin benachrichtigen
    $cartRouteIds = array_unique(array_column(array_values($newOrderGroups), 'route_id'));
    if (!empty($cartRouteIds)) {
        $rPls = implode(',', array_fill(0, count($cartRouteIds), '?'));
        $plannerStmt = $pdo->prepare("
            SELECT DISTINCT u.email, u.username
            FROM users u
            WHERE u.mail_new_order = 1
              AND u.email IS NOT NULL AND u.email != ''
              AND (
                  u.is_admin = 1
                  OR (u.is_planner = 1 AND EXISTS (
                      SELECT 1 FROM user_route_permissions urp
                      WHERE urp.user_id = u.id AND urp.can_plan = 1
                        AND urp.route_id IN ($rPls)
                  ))
              )
        ");
        $plannerStmt->execute(array_values($cartRouteIds));
        foreach ($plannerStmt->fetchAll() as $planner) {
            $subject = APP_NAME . ' – Neue Bestellung eingegangen (' . $totalTrassen . ' Trasse' . ($totalTrassen !== 1 ? 'n' : '') . ')';
            $body = '<p>Hallo ' . htmlspecialchars($planner['username']) . ',</p>'
                  . '<p>Es ist eine neue Bestellung mit <strong>' . $totalTrassen . ' Trasse' . ($totalTrassen !== 1 ? 'n' : '') . '</strong> eingegangen.</p>'
                  . $tablesHtml
                  . '<p style="margin-top:16px"><a href="' . APP_URL . '/planner/index.php">Zum Planer-Dashboard</a></p>'
                  . '<p>Mit freundlichen Grüßen<br>' . APP_NAME . '</p>';
            sendMail($planner['email'], $subject, $body);
        }
    }

    header('Location: /shop/index.php?msg=order_placed');
    exit;
  }
}

render:

// Hilfsfunktion: Name aus Tabelle holen (whitelist gegen SQL-Injection)
function getNameById($pdo, $table, $id) {
    $allowed = ['routes', 'route_locations'];
    if (!in_array($table, $allowed, true)) return 'Unbekannt';
    $stmt = $pdo->prepare("SELECT name FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchColumn() ?: 'Unbekannt';
}

include '../includes/header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="mb-0"><i class="fa fa-shopping-cart me-2 text-success"></i>Warenkorb</h1>
  <a href="/shop/index.php" class="btn btn-outline-secondary btn-sm">
    <i class="fa fa-arrow-left me-1"></i>Zurück
  </a>
</div>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger"><i class="fa fa-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (($_GET['msg'] ?? '') === 'updated'): ?>
  <div class="alert alert-success"><i class="fa fa-check-circle me-1"></i>Eintrag erfolgreich aktualisiert.</div>
<?php endif; ?>

<?php if (empty($cart)): ?>
  <div class="text-center py-5">
    <i class="fa fa-shopping-cart text-muted" style="font-size:3rem;opacity:.35"></i>
    <p class="mt-3 text-muted">Ihr Warenkorb ist leer.</p>
    <a href="/shop/add_to_cart.php" class="btn btn-primary mt-1">
      <i class="fa fa-plus me-1"></i>Neue Bestellung anlegen
    </a>
  </div>

<?php else: ?>
  <form method="post">
    <?= csrf_field() ?>

    <!-- Desktop-Tabelle (md+) -->
    <div class="table-responsive d-none d-md-block mb-3">
      <table class="table table-bordered table-sm align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Strecke</th>
            <th>Verkehrstag(e)</th>
            <th>Zug</th>
            <th>Von</th>
            <th>Abfahrt</th>
            <th>Nach</th>
            <th>Ankunft</th>
            <th class="text-center">Kein Angebot</th>
            <?php foreach ($fields as $fId => $fLabel): ?>
              <th><?= htmlspecialchars($fLabel) ?></th>
            <?php endforeach; ?>
            <th>Aktion</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($cart as $item):
          $nm     = $itemNames[$item['id']] ?? [];
          $dates  = json_decode($item['operation_date'], true);
          if (!is_array($dates)) $dates = [$item['operation_date']];
          sort($dates);
          $datesStr = implode(', ', array_map(fn($d) => date('d.m.Y', strtotime($d)), $dates));
          $iFv    = $cartFieldValues[$item['id']] ?? [];
        ?>
          <tr>
            <td><?= htmlspecialchars($nm['route_name'] ?? '–') ?></td>
            <td class="text-nowrap small"><?= htmlspecialchars($datesStr) ?></td>
            <td><?= htmlspecialchars($item['train_number'] ?? '') ?></td>
            <td><?= htmlspecialchars($nm['dep_name'] ?? '–') ?></td>
            <td class="text-nowrap"><?= $item['departure_time'] ? date('H:i', strtotime($item['departure_time'])) : '–' ?></td>
            <td><?= htmlspecialchars($nm['arr_name'] ?? '–') ?></td>
            <td class="text-nowrap"><?= $item['arrival_time'] ? date('H:i', strtotime($item['arrival_time'])) : '–' ?></td>
            <td class="text-center"><?= $item['no_offer'] ? '<i class="fa fa-check text-success"></i>' : '–' ?></td>
            <?php foreach ($fields as $fId => $fLabel): ?>
              <td><?= htmlspecialchars($iFv[$fId] ?? '') ?></td>
            <?php endforeach; ?>
            <td class="text-nowrap">
              <a href="/shop/edit_cart_item.php?id=<?= (int)$item['id'] ?>" class="btn btn-secondary btn-sm">Bearbeiten</a>
              <button type="submit" name="delete_cart_id" value="<?= (int)$item['id'] ?>"
                      class="btn btn-danger btn-sm"
                      onclick="return confirm('Wirklich löschen?')">Löschen</button>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Mobile-Karten (xs/sm) -->
    <div class="d-md-none mb-3">
      <?php foreach ($cart as $item):
        $nm     = $itemNames[$item['id']] ?? [];
        $dates  = json_decode($item['operation_date'], true);
        if (!is_array($dates)) $dates = [$item['operation_date']];
        sort($dates);
        $depTime = $item['departure_time'] ? date('H:i', strtotime($item['departure_time'])) : '';
        $arrTime = $item['arrival_time']   ? date('H:i', strtotime($item['arrival_time']))   : '';
        $iFv     = $cartFieldValues[$item['id']] ?? [];
      ?>
      <div class="card mb-2 shadow-sm">
        <div class="card-body py-3 px-3">
          <div class="fw-semibold mb-1"><?= htmlspecialchars($nm['route_name'] ?? '–') ?></div>
          <div class="mb-2 d-flex flex-wrap gap-1">
            <?php foreach ($dates as $d): ?>
              <span class="badge bg-light text-dark border"><?= date('d.m.Y', strtotime($d)) ?></span>
            <?php endforeach; ?>
          </div>
          <div class="small text-muted mb-1">
            <i class="fa fa-map-marker-alt me-1"></i><?= htmlspecialchars($nm['dep_name'] ?? '–') ?>
            <?= $depTime ? ' <strong>' . $depTime . '</strong>' : '' ?>
            &rarr;
            <?= htmlspecialchars($nm['arr_name'] ?? '–') ?>
            <?= $arrTime ? ' <strong>' . $arrTime . '</strong>' : '' ?>
          </div>
          <?php if ($item['train_number']): ?>
            <div class="small text-muted"><i class="fa fa-train me-1"></i>Zug <?= htmlspecialchars($item['train_number']) ?></div>
          <?php endif; ?>
          <?php if ($item['no_offer']): ?>
            <div class="small text-muted"><i class="fa fa-bolt me-1"></i>Kein Angebot</div>
          <?php endif; ?>
          <?php foreach ($fields as $fId => $fLabel):
            $fv = $iFv[$fId] ?? '';
            if ($fv === '') continue;
          ?>
            <div class="small text-muted"><?= htmlspecialchars($fLabel) ?>: <span class="text-dark"><?= htmlspecialchars($fv) ?></span></div>
          <?php endforeach; ?>
          <div class="mt-3 d-flex gap-2">
            <a href="/shop/edit_cart_item.php?id=<?= (int)$item['id'] ?>" class="btn btn-secondary btn-sm">
              <i class="fa fa-edit me-1"></i>Bearbeiten
            </a>
            <button type="submit" name="delete_cart_id" value="<?= (int)$item['id'] ?>"
                    class="btn btn-outline-danger btn-sm"
                    onclick="return confirm('Wirklich löschen?')">
              <i class="fa fa-trash me-1"></i>Löschen
            </button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Dateianhänge für die Bestellung -->
    <div class="card mb-4 shadow-sm">
      <div class="card-header bg-light fw-semibold">
        <i class="fa fa-paperclip me-2 text-secondary"></i>Anhänge zur Bestellung <span class="fw-normal text-muted small">(optional, werden an alle Bestellungen angehängt)</span>
      </div>
      <div class="card-body">
        <ul class="list-unstyled mb-2" id="cart-files-list">
          <?php foreach ($cartFiles as $cf): ?>
          <li class="d-flex align-items-center gap-2 mb-1" id="cartfile-<?= (int)$cf['id'] ?>">
            <i class="fa fa-file-o text-secondary"></i>
            <span><?= htmlspecialchars($cf['original_name']) ?></span>
            <button type="button" class="btn btn-link btn-sm text-danger p-0"
                    onclick="deleteCartFile(<?= (int)$cf['id'] ?>)" title="Löschen">
              <i class="fa fa-trash"></i>
            </button>
          </li>
          <?php endforeach; ?>
          <?php if (empty($cartFiles)): ?>
          <li class="text-muted small" id="no-cart-files">Noch keine Anhänge.</li>
          <?php endif; ?>
        </ul>
        <div class="input-group input-group-sm mt-2" style="max-width:500px">
          <input type="file" id="cart-file-input" class="form-control"
                 accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" multiple>
          <button class="btn btn-outline-secondary" type="button" onclick="uploadCartFiles()">
            <i class="fa fa-upload me-1"></i>Hochladen
          </button>
        </div>
        <div class="form-text">Erlaubt: PDF, JPG, PNG, DOC, DOCX · max. <?= UPLOAD_MAX_SIZE / 1024 / 1024 ?> MB pro Datei</div>
        <div id="cart-file-status" class="mt-1 small"></div>
      </div>
    </div>

    <div class="d-flex align-items-center gap-3 flex-wrap">
      <button type="submit" name="checkout" class="btn btn-success btn-lg px-4">
        <i class="fa fa-paper-plane me-2"></i>Jetzt bestellen
        <?php if ($feeNewOrder): ?><span class="badge bg-danger ms-1">kostenpflichtig</span><?php endif; ?>
      </button>
      <a href="/shop/add_to_cart.php" class="btn btn-outline-primary">
        <i class="fa fa-plus me-1"></i>Weitere Trasse
      </a>
    </div>

  </form>
<?php endif; ?>

<script>
function uploadCartFiles() {
    const input  = document.getElementById('cart-file-input');
    const status = document.getElementById('cart-file-status');
    if (!input.files.length) return;
    status.textContent = 'Wird hochgeladen…';
    const promises = Array.from(input.files).map(file => {
        const fd = new FormData();
        fd.append('file', file);
        return fetch('/api/cart_upload.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => ({ file, data }));
    });
    Promise.all(promises).then(results => {
        const msgs = [];
        results.forEach(({ file, data }) => {
            if (data.success) {
                document.getElementById('no-cart-files')?.remove();
                const li = document.createElement('li');
                li.className = 'd-flex align-items-center gap-2 mb-1';
                li.id = 'cartfile-' + data.file_id;
                li.innerHTML = '<i class="fa fa-file-o text-secondary"></i>'
                    + '<span>' + data.original_name + '</span>'
                    + '<button type="button" class="btn btn-link btn-sm text-danger p-0" '
                    + 'onclick="deleteCartFile(' + data.file_id + ')" title="Löschen">'
                    + '<i class="fa fa-trash"></i></button>';
                document.getElementById('cart-files-list').appendChild(li);
                msgs.push('<span class="text-success">' + file.name + ' ✓</span>');
            } else {
                msgs.push('<span class="text-danger">' + file.name + ': ' + (data.error || 'Fehler') + '</span>');
            }
        });
        status.innerHTML = msgs.join(' · ');
        input.value = '';
    });
}

function deleteCartFile(fileId) {
    if (!confirm('Anhang entfernen?')) return;
    fetch('/api/delete_cart_file.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ file_id: fileId })
    }).then(r => r.json()).then(d => {
        if (d.success) document.getElementById('cartfile-' + fileId)?.remove();
    });
}
</script>

<?php include '../includes/footer.php'; ?>
