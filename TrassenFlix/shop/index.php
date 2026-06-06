<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id    = $_SESSION['user_id'];
$company_id = $_SESSION['company_id'] ?? null;

if (isset($_GET['view']) && in_array($_GET['view'], ['grouped', 'flat'])) {
    $_SESSION['order_view'] = $_GET['view'];
}
$viewMode = $_SESSION['order_view'] ?? 'grouped';

$f_date_from    = trim($_GET['date_from']    ?? '');
$f_date_to      = trim($_GET['date_to']      ?? '');
$f_train_number = trim($_GET['train_number'] ?? '');
$f_route_id     = (int)($_GET['route_id']    ?? 0);

$routesAll = $pdo->query("SELECT id, name FROM routes ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$where  = ["o.deleted_at IS NULL"];
$params = [];

if ($company_id) {
    $where[]  = "u.company_id = ?";
    $params[] = $company_id;
} else {
    $where[]  = "o.user_id = ?";
    $params[] = $user_id;
}
if ($f_date_from !== '') {
    $where[]  = "EXISTS (SELECT 1 FROM order_trassen ot WHERE ot.order_id = o.id AND ot.is_cancelled = 0 AND ot.operation_date >= ?)";
    $params[] = $f_date_from;
}
if ($f_date_to !== '') {
    $where[]  = "EXISTS (SELECT 1 FROM order_trassen ot WHERE ot.order_id = o.id AND ot.is_cancelled = 0 AND ot.operation_date <= ?)";
    $params[] = $f_date_to;
}
if ($f_train_number !== '') {
    $where[]  = "EXISTS (SELECT 1 FROM order_trassen ot WHERE ot.order_id = o.id AND ot.train_number = ?)";
    $params[] = (int)$f_train_number;
}
if ($f_route_id > 0) {
    $where[]  = "o.route_id = ?";
    $params[] = $f_route_id;
}

$whereSQL = implode(' AND ', $where);

$sql = "
    SELECT o.id, o.created_at, o.no_offer,
           o.route_id,
           r.name AS route_name,
           u.username AS ordered_by, u.company_id,
           os.status, os.changed_at
    FROM orders o
    INNER JOIN routes r ON o.route_id = r.id
    INNER JOIN users u  ON o.user_id  = u.id
    INNER JOIN (
        SELECT order_id, status, changed_at
        FROM order_statuses
        WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id)
    ) os ON o.id = os.order_id
    WHERE $whereSQL
    ORDER BY os.changed_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Trassen für alle Bestellungen laden
$orderIds       = array_column($allOrders, 'id');
$trassenByOrder  = [];
$customerFileCnt = [];
$plannerFileCnt  = [];
$lastComment     = [];
if (!empty($orderIds)) {
    $pls = implode(',', array_fill(0, count($orderIds), '?'));
    $tStmt = $pdo->prepare("
        SELECT ot.id, ot.order_id, ot.operation_date, ot.is_cancelled, ot.is_rejected, ot.planner_note,
               ot.departure_location_id, ot.arrival_location_id,
               ot.train_number, ot.train_type, ot.departure_time, ot.arrival_time, ot.no_offer,
               rl_dep.name AS departure_location, rl_arr.name AS arrival_location
        FROM order_trassen ot
        LEFT JOIN route_locations rl_dep ON rl_dep.id = ot.departure_location_id
        LEFT JOIN route_locations rl_arr ON rl_arr.id = ot.arrival_location_id
        WHERE ot.order_id IN ($pls) ORDER BY ot.operation_date
    ");
    $tStmt->execute($orderIds);
    foreach ($tStmt->fetchAll() as $t) {
        $trassenByOrder[$t['order_id']][] = $t;
    }
    // Dateien nach Uploader-Typ trennen
    $fStmt = $pdo->prepare("SELECT order_id, uploaded_by, COUNT(*) AS cnt FROM order_files WHERE order_id IN ($pls) GROUP BY order_id, uploaded_by");
    $fStmt->execute($orderIds);
    $customerFileCnt = [];
    $plannerFileCnt  = [];
    foreach ($fStmt->fetchAll() as $f) {
        if ($f['uploaded_by'] === 'customer') {
            $customerFileCnt[$f['order_id']] = (int)$f['cnt'];
        } else {
            $plannerFileCnt[$f['order_id']] = ($plannerFileCnt[$f['order_id']] ?? 0) + (int)$f['cnt'];
        }
    }
    $lcStmt = $pdo->prepare("SELECT order_id, comment FROM order_statuses WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id) AND order_id IN ($pls)");
    $lcStmt->execute($orderIds);
    $lastComment = $lcStmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Dynamische Formularfelder
$fieldDefs = $pdo->query("SELECT id, label FROM form_fields ORDER BY field_order")->fetchAll(PDO::FETCH_KEY_PAIR);
$orderFieldValues = [];
if (!empty($orderIds)) {
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $fvStmt = $pdo->prepare("
        SELECT ofv.order_id, ff.label AS field_name, ofv.value
        FROM order_field_values ofv
        INNER JOIN form_fields ff ON ofv.form_field_id = ff.id
        WHERE ofv.order_id IN ($placeholders)
    ");
    $fvStmt->execute($orderIds);
    foreach ($fvStmt->fetchAll() as $row) {
        $orderFieldValues[$row['order_id']][$row['field_name']] = $row['value'];
    }
}

// Copy-URLs vorberechnen: erste Trasse als Vorlage verwenden
$fieldsByLabel = array_flip($fieldDefs);
$copyUrlByOrder = [];
foreach ($allOrders as $order) {
    $firstTrasse = $trassenByOrder[$order['id']][0] ?? null;
    $p = ['route_id' => $order['route_id']];
    if ($firstTrasse) {
        $p['departure_location_id'] = $firstTrasse['departure_location_id'] ?? '';
        $p['arrival_location_id']   = $firstTrasse['arrival_location_id']   ?? '';
        $p['train_number']          = $firstTrasse['train_number']           ?? '';
        $p['departure_time']        = $firstTrasse['departure_time'] ? date('H:i', strtotime($firstTrasse['departure_time'])) : '';
        $p['arrival_time']          = $firstTrasse['arrival_time']   ? date('H:i', strtotime($firstTrasse['arrival_time']))   : '';
    }
    foreach ($orderFieldValues[$order['id']] ?? [] as $label => $value) {
        $fid = $fieldsByLabel[$label] ?? null;
        if ($fid) $p["field_$fid"] = $value;
    }
    $copyUrlByOrder[$order['id']] = 'add_to_cart.php?' . http_build_query(array_filter($p, fn($v) => $v !== ''));
}

$appSettings = getSettings($pdo);
$feeNewOrder = !empty($appSettings['fee_new_order']);
$feeChange   = !empty($appSettings['fee_change']);
$feeCancel   = !empty($appSettings['fee_cancel']);
$feeBadge    = ' <span class="badge bg-danger">kostenpflichtig</span>';

$statusOrder = [
    'angeboten', 'teilweise_angeboten',
    'abgelehnt_planer',     // Planer abgelehnt → Besteller handelt
    'abgelehnt_besteller',  // Besteller Angebot abgelehnt → Planer handelt (read-only für Besteller)
    'ueberarbeitung_planer',// Besteller wünscht Revision → Planer handelt (read-only für Besteller)
    'bestellt', 'bearbeitet', 'angenommen',
    'storniert_besteller', 'storniert_planer',
    'abgelehnt', 'storniert', // legacy
];

$byStatus = array_fill_keys($statusOrder, []);
foreach ($allOrders as $order) {
    $s = $order['status'];
    if (!isset($byStatus[$s])) $byStatus[$s] = [];
    $byStatus[$s][] = $order;
}

// Flat-View: stornierte Trassen in storniert_besteller-Bucket (oder passenden legacy-Bucket)
$flatByStatus = array_fill_keys($statusOrder, []);
foreach ($allOrders as $order) {
    foreach ($trassenByOrder[$order['id']] ?? [] as $t) {
        if ($t['is_cancelled']) {
            $bucket = in_array($order['status'], ['storniert_planer', 'storniert_besteller'])
                ? $order['status'] : 'storniert_besteller';
        } else {
            $bucket = $order['status'];
        }
        if (!isset($flatByStatus[$bucket])) $flatByStatus[$bucket] = [];
        $flatByStatus[$bucket][] = ['trasse' => $t, 'order' => $order];
    }
}
foreach ($flatByStatus as &$rows) {
    usort($rows, fn($a, $b) => strcmp($b['trasse']['operation_date'], $a['trasse']['operation_date']));
}
unset($rows);

$statusLabels = [
    'angeboten'              => 'Angeboten',
    'teilweise_angeboten'    => 'Teilweise angeboten',
    'abgelehnt_planer'       => 'Abgelehnt – Bitte überarbeiten',
    'abgelehnt_besteller'    => 'Angebot abgelehnt (Planer arbeitet)',
    'ueberarbeitung_planer'  => 'Überarbeitung beantragt',
    'bestellt'               => 'Bestellung aufgegeben',
    'bearbeitet'             => 'In Bearbeitung',
    'angenommen'             => 'Trassen eingelegt',
    'storniert_besteller'    => 'Storniert',
    'storniert_planer'       => 'Storniert durch Planer',
    'abgelehnt'              => 'Abgelehnt',    // legacy
    'storniert'              => 'Storniert',    // legacy
];
$statusColors = [
    'angeboten'             => 'warning',
    'teilweise_angeboten'   => 'warning',
    'abgelehnt_planer'      => 'danger',
    'abgelehnt_besteller'   => 'info',
    'ueberarbeitung_planer' => 'info',
    'bestellt'              => 'primary',
    'bearbeitet'            => 'info',
    'angenommen'            => 'success',
    'storniert_besteller'   => 'secondary',
    'storniert_planer'      => 'secondary',
    'abgelehnt'             => 'danger',    // legacy
    'storniert'             => 'secondary', // legacy
];

function h($str) { return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); }

$isFiltered = ($f_date_from || $f_date_to || $f_train_number || $f_route_id);

include '../includes/header.php';
?>

<h1 class="mb-3">Meine Bestellungen</h1>

<?php if (($_GET['error'] ?? '') === 'date_passed'): ?>
    <div class="alert alert-danger">Diese Aktion ist nicht mehr möglich – der Verkehrstag liegt in der Vergangenheit.</div>
<?php elseif (($_GET['msg'] ?? '') === 'order_placed'): ?>
    <div class="alert alert-success">Ihre Bestellung wurde erfolgreich aufgegeben.</div>
<?php elseif (($_GET['msg'] ?? '') === 'order_changed'): ?>
    <div class="alert alert-success">Ihre Änderung wurde gespeichert und geht erneut an den Planer.</div>
<?php elseif (($_GET['success'] ?? '') === 'date_cancelled'): ?>
    <div class="alert alert-success">Trasse erfolgreich storniert.</div>
<?php elseif (($_GET['success'] ?? '') === 'date_cancelled_all'): ?>
    <div class="alert alert-success">Letzte Trasse storniert – Bestellung ist damit vollständig storniert.</div>
<?php elseif (($_GET['success'] ?? '') === 'change_requested'): ?>
    <div class="alert alert-info">Ihre Änderungsanfrage wurde übermittelt. Der Planer wird sich darum kümmern.</div>
<?php elseif (($_GET['success'] ?? '') === 'offer_declined'): ?>
    <div class="alert alert-info">Das Angebot wurde abgelehnt. Der Planer wird ein neues Angebot erstellen.</div>
<?php endif; ?>

<?php
$fqParts = [];
if ($f_date_from)    $fqParts[] = 'date_from='    . urlencode($f_date_from);
if ($f_date_to)      $fqParts[] = 'date_to='      . urlencode($f_date_to);
if ($f_train_number) $fqParts[] = 'train_number=' . urlencode($f_train_number);
if ($f_route_id)     $fqParts[] = 'route_id='     . $f_route_id;
$fq = $fqParts ? '&' . implode('&', $fqParts) : '';
?>
<div class="mb-3 d-flex align-items-center gap-2 flex-wrap">
    <a href="add_to_cart.php" class="btn btn-primary">Neue Bestellung anlegen</a>
    <a href="cart.php" class="btn btn-outline-secondary">Warenkorb</a>
    <div class="btn-group ms-auto" role="group">
        <a href="?view=grouped<?= $fq ?>"
           class="btn btn-sm <?= $viewMode === 'grouped' ? 'btn-secondary' : 'btn-outline-secondary' ?>">
            Bestellungsansicht
        </a>
        <a href="?view=flat<?= $fq ?>"
           class="btn btn-sm <?= $viewMode === 'flat' ? 'btn-secondary' : 'btn-outline-secondary' ?>">
            Trassenansicht
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><strong>Filter</strong><?= $isFiltered ? ' <span class="badge bg-warning text-dark ms-1">aktiv</span>' : '' ?></span>
        <button class="btn btn-sm btn-outline-secondary" type="button"
                data-bs-toggle="collapse" data-bs-target="#filterBox">
            <?= $isFiltered ? 'Anpassen' : 'Anzeigen' ?>
        </button>
    </div>
    <div class="collapse<?= $isFiltered ? ' show' : '' ?>" id="filterBox">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label">Verkehrstag von</label>
                    <input type="date" name="date_from" class="form-control" value="<?= h($f_date_from) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">bis</label>
                    <input type="date" name="date_to" class="form-control" value="<?= h($f_date_to) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Zugnummer</label>
                    <input type="number" name="train_number" class="form-control" min="1" value="<?= h($f_train_number) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Strecke</label>
                    <select name="route_id" class="form-select">
                        <option value="">– Alle –</option>
                        <?php foreach ($routesAll as $r): ?>
                            <option value="<?= (int)$r['id'] ?>" <?= $f_route_id === (int)$r['id'] ? 'selected' : '' ?>>
                                <?= h($r['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filtern</button>
                    <a href="index.php" class="btn btn-outline-secondary">Zurücksetzen</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (empty($allOrders)): ?>
    <div class="alert alert-info">Keine Bestellungen gefunden<?= $isFiltered ? ' für die gewählten Filter' : '' ?>.</div>
<?php else: ?>

<?php foreach ($statusOrder as $status):
    $group     = $byStatus[$status]     ?? [];
    $flatGroup = $flatByStatus[$status] ?? [];
    $hasContent = ($viewMode === 'flat') ? !empty($flatGroup) : !empty($group);
    if (!$hasContent) continue;

    // Gruppen standardmäßig offen, bei denen der Besteller handeln muss
    $isOpen = in_array($status, [
        'angeboten', 'teilweise_angeboten',
        'abgelehnt_planer',   // Besteller muss überarbeiten/stornieren
        'abgelehnt',          // legacy
    ]);
    $collapseId   = 'group-' . $status;
    $badgeColor   = $statusColors[$status] ?? 'secondary';
    $label        = $statusLabels[$status] ?? h($status);
    $orderCount   = ($viewMode === 'flat')
        ? count(array_unique(array_map(fn($r) => $r['order']['id'], $flatGroup)))
        : count($group);
    $trassenCount = ($viewMode === 'flat')
        ? count($flatGroup)
        : array_sum(array_map(fn($o) => count($trassenByOrder[$o['id']] ?? []), $group));
?>

<div class="card mb-3 border-<?= $badgeColor ?>">
    <div class="card-header d-flex justify-content-between align-items-center
                <?= $isOpen ? 'bg-warning bg-opacity-25' : '' ?>">
        <button class="btn btn-link text-start text-decoration-none fw-bold p-0 flex-grow-1"
                type="button" data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>"
                aria-expanded="<?= $isOpen ? 'true' : 'false' ?>">
            <span class="badge bg-<?= $badgeColor ?> me-2">
                <?= $orderCount ?> Bestellung<?= $orderCount !== 1 ? 'en' : '' ?>
            </span>
            <?= $label ?>
            <small class="ms-1 text-muted fw-normal">(<?= $trassenCount ?> Trasse<?= $trassenCount !== 1 ? 'n' : '' ?>)</small>
            <?php if ($status === 'angeboten'): ?>
                <small class="ms-2 text-warning fw-normal">– Bitte prüfen und annehmen/ablehnen</small>
            <?php elseif ($status === 'teilweise_angeboten'): ?>
                <small class="ms-2 text-warning fw-normal">– Teilweise angeboten, bitte prüfen</small>
            <?php elseif ($status === 'abgelehnt'): ?>
                <small class="ms-2 text-danger fw-normal">– Wartet auf Überarbeitung durch Planer</small>
            <?php endif; ?>
        </button>
    </div>
    <div class="collapse<?= $isOpen ? ' show' : '' ?>" id="<?= $collapseId ?>">
        <div class="card-body p-0">
            <div class="table-responsive d-none d-md-block">
            <table class="table table-bordered table-sm mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <?php if ($viewMode === 'flat'): ?>
                        <th>Verkehrstag</th>
                        <th>#</th>
                        <?php else: ?>
                        <th>#</th>
                        <th>Verkehrstag</th>
                        <?php endif; ?>
                        <th>Strecke</th>
                        <th>Von</th><th>Abfahrt</th>
                        <th>Nach</th><th>Ankunft</th>
                        <th>Zugnummer</th>
                        <th class="text-center">Kein Angebot</th>
                        <?php foreach ($fieldDefs as $fLabel): ?>
                            <th><?= h($fLabel) ?></th>
                        <?php endforeach; ?>
                        <th>Bestellt am</th>
                        <th>Besteller</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody>

                <?php if ($viewMode === 'flat'):
                    // ── TRASSENANSICHT ──
                    foreach ($flatGroup as $row):
                        $trasse      = $row['trasse'];
                        $order       = $row['order'];
                        $isRej       = (bool)$trasse['is_rejected'];
                        $isCancelled = (bool)$trasse['is_cancelled'];
                        $note        = $trasse['planner_note'] ?? null;
                        $isOwn       = ($order['company_id'] == $company_id);
                        $depTime     = $trasse['departure_time'] ? h(date('H:i', strtotime($trasse['departure_time']))) : '–';
                        $arrTime     = $trasse['arrival_time']   ? h(date('H:i', strtotime($trasse['arrival_time'])))   : '–';
                        $date        = $trasse['operation_date'];
                ?>
                    <tr<?= $isCancelled ? ' class="table-secondary"' : ($isRej ? ' class="table-danger"' : '') ?>>
                        <td>
                            <?php if ($isCancelled): ?>
                                <span style="text-decoration:line-through" class="text-muted"><?= h($date) ?></span>
                                <br><small class="text-secondary">Storniert</small>
                            <?php elseif ($isRej): ?>
                                <span style="text-decoration:line-through"><?= h($date) ?></span>
                                <br><small class="text-danger">Abgelehnt</small>
                                <?php if ($note): ?><br><small class="text-muted"><?= h($note) ?></small><?php endif; ?>
                            <?php else: ?>
                                <?= h($date) ?>
                                <?php if ($note): ?><br><small class="text-muted"><?= h($note) ?></small><?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="fw-bold"><?= h($order['id']) ?></td>
                        <td><?= h($order['route_name']) ?></td>
                        <td><?= h($trasse['departure_location'] ?? '–') ?></td>
                        <td><?= $depTime ?></td>
                        <td><?= h($trasse['arrival_location'] ?? '–') ?></td>
                        <td><?= $arrTime ?></td>
                        <td><?= h($trasse['train_number'] ?? '–') ?></td>
                        <td class="text-center"><?= $trasse['no_offer'] ? '<i class="fa fa-check text-success" title="Kein Angebot"></i>' : '–' ?></td>
                        <?php foreach ($fieldDefs as $fLabel): ?>
                            <td><?= h($orderFieldValues[$order['id']][$fLabel] ?? '') ?></td>
                        <?php endforeach; ?>
                        <td><?= h(date('d.m.Y', strtotime($order['created_at']))) ?></td>
                        <td><?= h($order['ordered_by']) ?></td>
                        <td>
                            <?php if ($isCancelled): ?>
                                <!-- keine Aktionen für stornierte Trassen -->
                            <?php elseif (in_array($status, ['angeboten', 'teilweise_angeboten']) && $isOwn): ?>
                                <form method="post" action="accept_offer.php" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-success btn-sm"
                                            onclick="return confirm('Angebot annehmen?')">Annehmen</button>
                                </form>
                                <button class="btn btn-danger btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#reasonModal"
                                        data-action="/shop/decline_offer.php"
                                        data-order-id="<?= (int)$order['id'] ?>"
                                        data-title="Angebot ablehnen"
                                        data-submit-label="Ablehnen">Ablehnen</button>
                                <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                                    <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                                </form>
                            <?php elseif ($status === 'angenommen' && $isOwn): ?>
                                <button class="btn btn-warning btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#reasonModal"
                                        data-action="/shop/request_change.php"
                                        data-order-id="<?= (int)$order['id'] ?>"
                                        data-title="Änderung wünschen"
                                        data-submit-label="Änderung anfragen">Änderung wünschen<?= $feeChange ? $feeBadge : '' ?></button>
                                <form method="post" action="cancel_date.php" class="d-inline" onsubmit="return confirm('Trasse vom <?= h(date('d.m.Y', strtotime($date))) ?> stornieren?')">
                                    <?= csrf_field() ?><input type="hidden" name="trasse_id" value="<?= (int)$trasse['id'] ?>">
                                    <button class="btn btn-outline-secondary btn-sm">Stornieren<?= $feeCancel ? $feeBadge : '' ?></button>
                                </form>
                            <?php elseif ($status === 'bestellt' && $isOwn): ?>
                                <a href="edit_order.php?order_id=<?= (int)$order['id'] ?>&trasse_id=<?= (int)$trasse['id'] ?>"
                                   class="btn btn-primary btn-sm">Bearbeiten</a>
                                <form method="post" action="cancel_date.php" class="d-inline" onsubmit="return confirm('Trasse stornieren?')">
                                    <?= csrf_field() ?><input type="hidden" name="trasse_id" value="<?= (int)$trasse['id'] ?>">
                                    <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                                </form>
                            <?php elseif ($status === 'abgelehnt_planer' && $isOwn): ?>
                                <!-- Planer hat abgelehnt: Besteller kann überarbeiten oder stornieren -->
                                <a href="edit_order.php?order_id=<?= (int)$order['id'] ?>&trasse_id=<?= (int)$trasse['id'] ?>"
                                   class="btn btn-warning btn-sm">Überarbeiten</a>
                                <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                                    <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                                </form>
                            <?php elseif ($status === 'abgelehnt' && $isOwn): ?>
                                <!-- legacy: gleiche Aktionen wie abgelehnt_planer -->
                                <a href="edit_order.php?order_id=<?= (int)$order['id'] ?>&trasse_id=<?= (int)$trasse['id'] ?>"
                                   class="btn btn-warning btn-sm">Überarbeiten</a>
                                <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                                    <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                                </form>
                            <?php elseif (in_array($status, ['abgelehnt_besteller', 'ueberarbeitung_planer'])): ?>
                                <!-- Planer ist am Zug — keine Aktionen für Besteller -->
                                <span class="text-muted small">Planer bearbeitet…</span>
                            <?php endif; ?>
                            <a href="<?= h($copyUrlByOrder[$order['id']]) ?>"
                               class="btn btn-outline-secondary btn-sm">Kopieren</a>
                            <?php if (!empty($customerFileCnt[$order['id']])): ?>
                            <a href="/shop/download_order_files.php?order_id=<?= (int)$order['id'] ?>&type=customer"
                               class="btn btn-outline-secondary btn-sm"
                               title="Meine Anhänge herunterladen">
                                <i class="fa fa-download me-1"></i>Meine (<?= $customerFileCnt[$order['id']] ?>)
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($plannerFileCnt[$order['id']])): ?>
                            <a href="/shop/download_order_files.php?order_id=<?= (int)$order['id'] ?>&type=planner"
                               class="btn btn-outline-info btn-sm"
                               title="Planer-Dokumente herunterladen">
                                <i class="fa fa-download me-1"></i>Planer (<?= $plannerFileCnt[$order['id']] ?>)
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; // flatGroup ?>

                <?php else:
                    // ── BESTELLUNGSANSICHT ──
                    foreach ($group as $order):
                        $isOwn   = ($order['company_id'] == $company_id);
                        $trassen    = $trassenByOrder[$order['id']] ?? [];
                        $visTrassen = array_values($trassen);
                        $span    = max(1, count($visTrassen));
                        // rowspan nur für Felder, die pro Order gleich sind
                        $rsO = $span > 1 ? ' rowspan="' . $span . '"' : '';

                        foreach ($visTrassen as $idx => $trasse):
                            $isFirst     = ($idx === 0);
                            $isRej       = (bool)$trasse['is_rejected'];
                            $isCancelled = (bool)$trasse['is_cancelled'];
                            $note        = $trasse['planner_note'] ?? null;
                            $date        = $trasse['operation_date'];
                            $depTime     = $trasse['departure_time'] ? h(date('H:i', strtotime($trasse['departure_time']))) : '–';
                            $arrTime     = $trasse['arrival_time']   ? h(date('H:i', strtotime($trasse['arrival_time'])))   : '–';
                ?>
                    <tr>
                        <?php if ($isFirst): ?>
                        <td<?= $rsO ?> class="fw-bold"><?= h($order['id']) ?></td>
                        <?php endif; ?>
                        <td<?= $isCancelled ? ' class="table-secondary"' : ($isRej ? ' class="table-danger"' : '') ?>>
                            <?php if ($isCancelled): ?>
                                <span style="text-decoration:line-through" class="text-muted"><?= h($date) ?></span>
                                <br><small class="text-secondary">Storniert</small>
                            <?php elseif ($isRej): ?>
                                <span style="text-decoration:line-through"><?= h($date) ?></span>
                                <br><small class="text-danger">Abgelehnt</small>
                                <?php if ($note): ?><br><small class="text-muted"><?= h($note) ?></small><?php endif; ?>
                            <?php else: ?>
                                <?= h($date) ?>
                                <?php if ($note): ?><br><small class="text-muted"><?= h($note) ?></small><?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <?php if ($isFirst): ?>
                        <td<?= $rsO ?>><?= h($order['route_name']) ?></td>
                        <?php endif; ?>
                        <td><?= h($trasse['departure_location'] ?? '–') ?></td>
                        <td><?= $depTime ?></td>
                        <td><?= h($trasse['arrival_location'] ?? '–') ?></td>
                        <td><?= $arrTime ?></td>
                        <td><?= h($trasse['train_number'] ?? '–') ?></td>
                        <td class="text-center"><?= $trasse['no_offer'] ? '<i class="fa fa-check text-success" title="Kein Angebot"></i>' : '–' ?></td>
                        <?php if ($isFirst): ?>
                        <?php foreach ($fieldDefs as $fLabel): ?>
                            <td<?= $rsO ?>><?= h($orderFieldValues[$order['id']][$fLabel] ?? '') ?></td>
                        <?php endforeach; ?>
                        <td<?= $rsO ?>><?= h(date('d.m.Y', strtotime($order['created_at']))) ?></td>
                        <td<?= $rsO ?>><?= h($order['ordered_by']) ?></td>
                        <td<?= $rsO ?>>
                            <?php if (in_array($status, ['angeboten', 'teilweise_angeboten']) && $isOwn): ?>
                                <form method="post" action="accept_offer.php" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-success btn-sm"
                                            onclick="return confirm('Angebot annehmen?')">Annehmen</button>
                                </form>
                                <button class="btn btn-danger btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#reasonModal"
                                        data-action="/shop/decline_offer.php"
                                        data-order-id="<?= (int)$order['id'] ?>"
                                        data-title="Angebot ablehnen"
                                        data-submit-label="Ablehnen">Ablehnen</button>
                                <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                                    <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                                </form>
                            <?php elseif ($status === 'angenommen' && $isOwn): ?>
                                <button class="btn btn-warning btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#reasonModal"
                                        data-action="/shop/request_change.php"
                                        data-order-id="<?= (int)$order['id'] ?>"
                                        data-title="Änderung wünschen"
                                        data-submit-label="Änderung anfragen">Änderung wünschen<?= $feeChange ? $feeBadge : '' ?></button>
                                <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Gesamte Bestellung stornieren?')">
                                    <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-outline-secondary btn-sm">Alle stornieren<?= $feeCancel ? $feeBadge : '' ?></button>
                                </form>
                            <?php elseif ($status === 'bestellt' && $isOwn): ?>
                                <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                                    <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                                </form>
                            <?php elseif ($status === 'abgelehnt_planer' && $isOwn): ?>
                                <!-- Planer hat abgelehnt: Begründung anzeigen, Besteller kann überarbeiten oder stornieren -->
                                <?php if (!empty($lastComment[$order['id']])): ?>
                                    <div class="text-muted small mb-1"><em><?= h($lastComment[$order['id']]) ?></em></div>
                                <?php endif; ?>
                                <a href="edit_order.php?order_id=<?= (int)$order['id'] ?>"
                                   class="btn btn-warning btn-sm">Überarbeiten</a>
                                <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                                    <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                                </form>
                            <?php elseif ($status === 'abgelehnt' && $isOwn): ?>
                                <!-- legacy: gleiche Aktionen wie abgelehnt_planer -->
                                <?php if (!empty($lastComment[$order['id']])): ?>
                                    <div class="text-muted small mb-1"><em><?= h($lastComment[$order['id']]) ?></em></div>
                                <?php endif; ?>
                                <a href="edit_order.php?order_id=<?= (int)$order['id'] ?>"
                                   class="btn btn-warning btn-sm">Überarbeiten</a>
                                <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                                    <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                                </form>
                            <?php elseif (in_array($status, ['abgelehnt_besteller', 'ueberarbeitung_planer'])): ?>
                                <!-- Planer ist am Zug — keine Aktionen für Besteller -->
                                <?php if (!empty($lastComment[$order['id']])): ?>
                                    <div class="text-muted small mb-1"><em><?= h($lastComment[$order['id']]) ?></em></div>
                                <?php endif; ?>
                                <span class="text-muted small">Planer bearbeitet…</span>
                            <?php endif; ?>
                            <?php if ($status !== 'bestellt'): ?>
                            <a href="<?= h($copyUrlByOrder[$order['id']]) ?>"
                               class="btn btn-outline-secondary btn-sm">Kopieren</a>
                            <?php endif; ?>
                            <?php if (!empty($customerFileCnt[$order['id']])): ?>
                            <a href="/shop/download_order_files.php?order_id=<?= (int)$order['id'] ?>&type=customer"
                               class="btn btn-outline-secondary btn-sm"
                               title="Meine Anhänge herunterladen">
                                <i class="fa fa-download me-1"></i>Meine (<?= $customerFileCnt[$order['id']] ?>)
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($plannerFileCnt[$order['id']])): ?>
                            <a href="/shop/download_order_files.php?order_id=<?= (int)$order['id'] ?>&type=planner"
                               class="btn btn-outline-info btn-sm"
                               title="Planer-Dokumente herunterladen">
                                <i class="fa fa-download me-1"></i>Planer (<?= $plannerFileCnt[$order['id']] ?>)
                            </a>
                            <?php endif; ?>
                        </td>
                        <?php endif; // isFirst ?>
                    </tr>
                        <?php endforeach; // visTrassen ?>
                    <?php endforeach; // group ?>
                <?php endif; // viewMode ?>

                </tbody>
            </table>
            </div>

            <!-- Mobile card view (xs/sm only) -->
            <div class="d-md-none p-2">
              <?php if ($viewMode === 'flat'):
                foreach ($flatGroup as $_mRow):
                  $_mt     = $_mRow['trasse'];
                  $_mo     = $_mRow['order'];
                  $_mIsRej = (bool)$_mt['is_rejected'];
                  $_mIsCan = (bool)$_mt['is_cancelled'];
                  $_mNote  = $_mt['planner_note'] ?? null;
                  $_mIsOwn = ($_mo['company_id'] == $company_id);
                  $_mDate  = $_mt['operation_date'];
                  $_mDepT  = $_mt['departure_time'] ? h(date('H:i', strtotime($_mt['departure_time']))) : '';
                  $_mArrT  = $_mt['arrival_time']   ? h(date('H:i', strtotime($_mt['arrival_time'])))   : '';
              ?>
              <div class="order-card-mobile card mb-2 status-<?= $status ?>">
                <div class="card-body py-2 px-3">
                  <div class="d-flex justify-content-between align-items-start mb-1">
                    <div>
                      <?php if ($_mIsCan): ?>
                        <s class="text-muted fw-semibold"><?= h(date('d.m.Y', strtotime($_mDate))) ?></s>
                        <span class="badge bg-secondary ms-1">Storniert</span>
                      <?php elseif ($_mIsRej): ?>
                        <s class="fw-semibold"><?= h(date('d.m.Y', strtotime($_mDate))) ?></s>
                        <span class="badge bg-danger ms-1">Abgelehnt</span>
                      <?php else: ?>
                        <span class="fw-semibold"><?= h(date('d.m.Y', strtotime($_mDate))) ?></span>
                      <?php endif; ?>
                    </div>
                    <small class="text-muted">#<?= h($_mo['id']) ?></small>
                  </div>
                  <div class="small">
                    <strong><?= h($_mo['route_name']) ?></strong>
                    <?php if ($_mo['train_number']): ?> &middot; Zg.&nbsp;<?= h($_mo['train_number']) ?><?php endif; ?>
                  </div>
                  <div class="small text-muted">
                    <?= h($_mt['departure_location'] ?? '–') ?><?= $_mDepT ? "&nbsp;$_mDepT" : '' ?>
                    &rarr; <?= h($_mt['arrival_location'] ?? '–') ?><?= $_mArrT ? "&nbsp;$_mArrT" : '' ?>
                    <?php if ($_mt['train_number']): ?>&middot; Zg.&nbsp;<?= h($_mt['train_number']) ?><?php endif; ?>
                  </div>
                  <?php if ($_mNote): ?>
                    <div class="small text-info mt-1"><i class="fa fa-comment-alt me-1"></i><?= h($_mNote) ?></div>
                  <?php endif; ?>
                  <?php if (!$_mIsCan): ?>
                  <div class="mt-2 d-flex flex-wrap gap-1">
                    <?php if ($status === 'angeboten' && $_mIsOwn): ?>
                      <form method="post" action="accept_offer.php" class="d-inline">
                        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$_mo['id'] ?>">
                        <button class="btn btn-success btn-sm" onclick="return confirm('Angebot annehmen?')">Annehmen</button>
                      </form>
                      <button class="btn btn-danger btn-sm"
                              data-bs-toggle="modal" data-bs-target="#reasonModal"
                              data-action="/shop/decline_offer.php"
                              data-order-id="<?= (int)$_mo['id'] ?>"
                              data-title="Angebot ablehnen"
                              data-submit-label="Ablehnen">Ablehnen</button>
                      <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$_mo['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                      </form>
                    <?php elseif ($status === 'angenommen' && $_mIsOwn): ?>
                      <button class="btn btn-warning btn-sm"
                              data-bs-toggle="modal" data-bs-target="#reasonModal"
                              data-action="/shop/request_change.php"
                              data-order-id="<?= (int)$_mo['id'] ?>"
                              data-title="Änderung wünschen"
                              data-submit-label="Änderung anfragen">Änderung wünschen<?= $feeChange ? $feeBadge : '' ?></button>
                      <form method="post" action="cancel_date.php" class="d-inline" onsubmit="return confirm('Trasse stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="trasse_id" value="<?= (int)$_mt['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Stornieren<?= $feeCancel ? $feeBadge : '' ?></button>
                      </form>
                    <?php elseif ($status === 'bestellt' && $_mIsOwn): ?>
                      <a href="edit_order.php?order_id=<?= (int)$_mo['id'] ?>&trasse_id=<?= (int)$_mt['id'] ?>"
                         class="btn btn-primary btn-sm">Bearbeiten</a>
                      <form method="post" action="cancel_date.php" class="d-inline" onsubmit="return confirm('Trasse stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="trasse_id" value="<?= (int)$_mt['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                      </form>
                    <?php elseif ($status === 'abgelehnt_planer' && $_mIsOwn): ?>
                      <a href="edit_order.php?order_id=<?= (int)$_mo['id'] ?>&trasse_id=<?= (int)$_mt['id'] ?>"
                         class="btn btn-warning btn-sm">Überarbeiten</a>
                      <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$_mo['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                      </form>
                    <?php elseif ($status === 'abgelehnt' && $_mIsOwn): ?>
                      <!-- legacy: gleiche Aktionen wie abgelehnt_planer -->
                      <a href="edit_order.php?order_id=<?= (int)$_mo['id'] ?>&trasse_id=<?= (int)$_mt['id'] ?>"
                         class="btn btn-warning btn-sm">Überarbeiten</a>
                      <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$_mo['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                      </form>
                    <?php elseif ($status === 'bearbeitet' && $_mIsOwn): ?>
                      <form method="post" action="cancel_date.php" class="d-inline" onsubmit="return confirm('Trasse stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="trasse_id" value="<?= (int)$_mt['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                      </form>
                    <?php elseif (in_array($status, ['abgelehnt_besteller', 'ueberarbeitung_planer'])): ?>
                      <span class="text-muted small">Planer bearbeitet…</span>
                    <?php endif; ?>
                    <a href="<?= h($copyUrlByOrder[$_mo['id']]) ?>" class="btn btn-outline-secondary btn-sm">Kopieren</a>
                    <?php if (!empty($customerFileCnt[$_mo['id']])): ?>
                    <a href="/shop/download_order_files.php?order_id=<?= (int)$_mo['id'] ?>&type=customer"
                       class="btn btn-outline-secondary btn-sm" title="Meine Anhänge">
                        <i class="fa fa-download me-1"></i>Meine (<?= $customerFileCnt[$_mo['id']] ?>)
                    </a>
                    <?php endif; ?>
                    <?php if (!empty($plannerFileCnt[$_mo['id']])): ?>
                    <a href="/shop/download_order_files.php?order_id=<?= (int)$_mo['id'] ?>&type=planner"
                       class="btn btn-outline-info btn-sm" title="Planer-Dokumente">
                        <i class="fa fa-download me-1"></i>Planer (<?= $plannerFileCnt[$_mo['id']] ?>)
                    </a>
                    <?php endif; ?>
                  </div>
                  <?php endif; ?>
                </div>
              </div>
              <?php endforeach; // flatGroup mobile ?>

              <?php else: // grouped view – mobile ?>
              <?php foreach ($group as $_mo):
                $_mIsOwn   = ($_mo['company_id'] == $company_id);
                $_mTrassen = $trassenByOrder[$_mo['id']] ?? [];
              ?>
              <div class="order-card-mobile card mb-2 status-<?= $status ?>">
                <div class="card-body py-2 px-3">
                  <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="fw-bold text-muted">#<?= h($_mo['id']) ?></span>
                    <small class="text-muted"><?= h(date('d.m.Y', strtotime($_mo['created_at']))) ?></small>
                  </div>
                  <div class="small"><strong><?= h($_mo['route_name']) ?></strong></div>
                  <div class="mt-1 d-flex flex-wrap gap-1">
                    <?php foreach ($_mTrassen as $_mt):
                      $_tCls  = $_mt['is_cancelled'] ? 'bg-secondary' : ($_mt['is_rejected'] ? 'bg-danger' : 'bg-light text-dark border');
                      $_mDepT = $_mt['departure_time'] ? h(date('H:i', strtotime($_mt['departure_time']))) : '';
                      $_mArrT = $_mt['arrival_time']   ? h(date('H:i', strtotime($_mt['arrival_time'])))   : '';
                    ?>
                    <span class="badge <?= $_tCls ?>" title="<?= h($_mt['departure_location'] ?? '') ?> → <?= h($_mt['arrival_location'] ?? '') ?> Zg.<?= h($_mt['train_number'] ?? '') ?>">
                      <?= $_mt['is_cancelled'] ? '<s>' : '' ?><?= h(date('d.m.', strtotime($_mt['operation_date']))) ?><?= $_mt['is_cancelled'] ? '</s>' : '' ?>
                    </span>
                    <?php endforeach; ?>
                  </div>
                  <div class="mt-2 d-flex flex-wrap gap-1">
                    <?php if ($status === 'angeboten' && $_mIsOwn): ?>
                      <form method="post" action="accept_offer.php" class="d-inline">
                        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$_mo['id'] ?>">
                        <button class="btn btn-success btn-sm" onclick="return confirm('Angebot annehmen?')">Annehmen</button>
                      </form>
                      <button class="btn btn-danger btn-sm"
                              data-bs-toggle="modal" data-bs-target="#reasonModal"
                              data-action="/shop/decline_offer.php"
                              data-order-id="<?= (int)$_mo['id'] ?>"
                              data-title="Angebot ablehnen"
                              data-submit-label="Ablehnen">Ablehnen</button>
                      <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$_mo['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                      </form>
                    <?php elseif ($status === 'angenommen' && $_mIsOwn): ?>
                      <button class="btn btn-warning btn-sm"
                              data-bs-toggle="modal" data-bs-target="#reasonModal"
                              data-action="/shop/request_change.php"
                              data-order-id="<?= (int)$_mo['id'] ?>"
                              data-title="Änderung wünschen"
                              data-submit-label="Änderung anfragen">Änderung wünschen<?= $feeChange ? $feeBadge : '' ?></button>
                      <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Gesamte Bestellung stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$_mo['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Alle stornieren<?= $feeCancel ? $feeBadge : '' ?></button>
                      </form>
                    <?php elseif ($status === 'bestellt' && $_mIsOwn): ?>
                      <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$_mo['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                      </form>
                    <?php elseif ($status === 'abgelehnt_planer' && $_mIsOwn): ?>
                      <?php if (!empty($lastComment[$_mo['id']])): ?>
                        <div class="text-muted small mb-1 w-100"><em><?= h($lastComment[$_mo['id']]) ?></em></div>
                      <?php endif; ?>
                      <a href="edit_order.php?order_id=<?= (int)$_mo['id'] ?>"
                         class="btn btn-warning btn-sm">Überarbeiten</a>
                      <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$_mo['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                      </form>
                    <?php elseif ($status === 'abgelehnt' && $_mIsOwn): ?>
                      <!-- legacy: gleiche Aktionen wie abgelehnt_planer -->
                      <?php if (!empty($lastComment[$_mo['id']])): ?>
                        <div class="text-muted small mb-1 w-100"><em><?= h($lastComment[$_mo['id']]) ?></em></div>
                      <?php endif; ?>
                      <a href="edit_order.php?order_id=<?= (int)$_mo['id'] ?>"
                         class="btn btn-warning btn-sm">Überarbeiten</a>
                      <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$_mo['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                      </form>
                    <?php elseif ($status === 'bearbeitet' && $_mIsOwn): ?>
                      <form method="post" action="cancel_order.php" class="d-inline" onsubmit="return confirm('Bestellung stornieren?')">
                        <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$_mo['id'] ?>">
                        <button class="btn btn-outline-secondary btn-sm">Stornieren</button>
                      </form>
                    <?php elseif (in_array($status, ['abgelehnt_besteller', 'ueberarbeitung_planer'])): ?>
                      <span class="text-muted small">Planer bearbeitet…</span>
                    <?php endif; ?>
                    <?php if ($status !== 'bestellt'): ?>
                    <a href="<?= h($copyUrlByOrder[$_mo['id']]) ?>" class="btn btn-outline-secondary btn-sm">Kopieren</a>
                    <?php endif; ?>
                    <?php if (!empty($customerFileCnt[$_mo['id']])): ?>
                    <a href="/shop/download_order_files.php?order_id=<?= (int)$_mo['id'] ?>&type=customer"
                       class="btn btn-outline-secondary btn-sm" title="Meine Anhänge">
                        <i class="fa fa-download me-1"></i>Meine (<?= $customerFileCnt[$_mo['id']] ?>)
                    </a>
                    <?php endif; ?>
                    <?php if (!empty($plannerFileCnt[$_mo['id']])): ?>
                    <a href="/shop/download_order_files.php?order_id=<?= (int)$_mo['id'] ?>&type=planner"
                       class="btn btn-outline-info btn-sm" title="Planer-Dokumente">
                        <i class="fa fa-download me-1"></i>Planer (<?= $plannerFileCnt[$_mo['id']] ?>)
                    </a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <?php endforeach; // group mobile ?>
              <?php endif; // viewMode mobile ?>
            </div>

        </div>
    </div>
</div>

<?php endforeach; ?>
<?php endif; ?>

<!-- Begründungs-Modal (Ablehnen / Änderung wünschen) -->
<div class="modal fade" id="reasonModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" id="reasonForm" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" id="reasonOrderId">
                <div class="modal-header">
                    <h5 class="modal-title" id="reasonTitle">Begründung</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Begründung <span class="text-danger">*</span></label>
                    <textarea name="reason" id="reasonText" class="form-control" rows="4" required
                              placeholder="Bitte geben Sie Ihre Begründung an..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Abbrechen</button>
                    <button type="submit" id="reasonSubmitBtn" class="btn btn-danger">Senden</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.getElementById('reasonModal').addEventListener('show.bs.modal', function(e) {
    const btn = e.relatedTarget;
    document.getElementById('reasonForm').action    = btn.dataset.action;
    document.getElementById('reasonOrderId').value  = btn.dataset.orderId;
    document.getElementById('reasonTitle').textContent = btn.dataset.title || 'Begründung';
    document.getElementById('reasonSubmitBtn').textContent = btn.dataset.submitLabel || 'Senden';
    document.getElementById('reasonText').value = '';
});
</script>

<?php include '../includes/footer.php'; ?>
