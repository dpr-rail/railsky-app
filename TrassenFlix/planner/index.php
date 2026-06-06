<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if (empty($_SESSION['is_planner']) && empty($_SESSION['is_admin'])) {
    header('Location: /shop/index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error   = '';

// POST – Statuswechsel mit Kommentar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['new_status'])) {
    verify_csrf();
    $order_id   = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];
    $comment    = trim($_POST['comment'] ?? '') ?: null;

    if (empty($_SESSION['is_admin'])) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN user_route_permissions urp ON urp.route_id = o.route_id AND urp.user_id = ? AND urp.can_plan = 1 WHERE o.id = ?");
        $chk->execute([$user_id, $order_id]);
        if (!$chk->fetchColumn()) {
            $error = 'Keine Berechtigung für diese Bestellung.';
            goto render;
        }
    }

    $stmt = $pdo->prepare("SELECT status FROM order_statuses WHERE order_id = ? ORDER BY changed_at DESC LIMIT 1");
    $stmt->execute([$order_id]);
    $currentStatus = $stmt->fetchColumn();

    // no_offer: TRUE wenn irgendeine aktive Trasse kein Angebot erfordert
    $stmt2 = $pdo->prepare("SELECT MAX(no_offer) FROM order_trassen WHERE order_id = ? AND is_cancelled = 0");
    $stmt2->execute([$order_id]);
    $no_offer = (int)$stmt2->fetchColumn();

    $valid = match(true) {
        $currentStatus === 'bestellt'              && $new_status === 'bearbeitet'                    => true,
        $currentStatus === 'bearbeitet'            && $new_status === 'angeboten'  && !$no_offer      => true,
        $currentStatus === 'bearbeitet'            && $new_status === 'angenommen' && $no_offer === 1 => true,
        // Besteller lehnte Angebot ab oder wünscht Revision → Planer macht neues Angebot
        $currentStatus === 'abgelehnt_besteller'   && $new_status === 'angeboten'                     => true,
        $currentStatus === 'abgelehnt_besteller'   && $new_status === 'angenommen'                    => true,
        $currentStatus === 'ueberarbeitung_planer' && $new_status === 'angeboten'                     => true,
        $currentStatus === 'ueberarbeitung_planer' && $new_status === 'angenommen'                    => true,
        // legacy abgelehnt-Status
        $currentStatus === 'abgelehnt'             && $new_status === 'angeboten'                     => true,
        $currentStatus === 'abgelehnt'             && $new_status === 'angenommen'                    => true,
        // Wiedereröffnen nach Stornierung (alle Stornierungsvarianten)
        in_array($currentStatus, ['storniert', 'storniert_planer', 'storniert_besteller']) && $new_status === 'bearbeitet' => true,
        // teilweise_angeboten: weitere Angebots-Iterationen möglich
        $currentStatus === 'teilweise_angeboten'   && $new_status === 'angeboten'                     => true,
        $currentStatus === 'teilweise_angeboten'   && $new_status === 'angenommen'                    => true,
        default => false,
    };

    if ($valid) {
        // Trassen-Status (ablehnen + Hinweis) aktualisieren
        $rejectedIds = array_map('intval', $_POST['rejected_trasse_ids'] ?? []);
        $trasseNotes = $_POST['trasse_note'] ?? [];

        // Alle aktiven Trassen dieser Bestellung laden
        $allTrassenStmt = $pdo->prepare("SELECT id FROM order_trassen WHERE order_id = ? AND is_cancelled = 0");
        $allTrassenStmt->execute([$order_id]);
        $allTrassenIds = $allTrassenStmt->fetchAll(PDO::FETCH_COLUMN);

        $updTrasse = $pdo->prepare("UPDATE order_trassen SET is_rejected=?, planner_note=? WHERE id=? AND order_id=?");
        foreach ($allTrassenIds as $tid) {
            $isRej = in_array($tid, $rejectedIds) ? 1 : 0;
            $note  = isset($trasseNotes[$tid]) ? trim($trasseNotes[$tid]) : null;
            if ($note === '') $note = null;
            $updTrasse->execute([$isRej, $note, $tid, $order_id]);
        }

        $insStatus = $pdo->prepare("INSERT INTO order_statuses (order_id, status, changed_at, changed_by, comment) VALUES (?, ?, NOW(), ?, ?)");
        $insStatus->execute([$order_id, $new_status, $user_id, $comment]);
        $finalStatus = $new_status;

        // Datei-Uploads verarbeiten (mehrere möglich)
        $uploadError   = '';
        $uploadedFiles = []; // ['path' => ..., 'name' => ...] für Mail-Anhang
        $allowedMimes  = [
            'pdf'  => 'application/pdf',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        $files = $_FILES['attachments'] ?? [];
        if (!empty($files['name'][0])) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
            $insFile = $pdo->prepare("INSERT INTO order_files (order_id, filename, original_name, uploaded_by, uploaded_at) VALUES (?, ?, ?, 'planner', NOW())");
            $errors  = [];

            foreach ($files['name'] as $i => $origName) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK || empty($origName)) continue;
                $ext  = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                $mime = $finfo->file($files['tmp_name'][$i]);
                if ($files['size'][$i] > UPLOAD_MAX_SIZE) {
                    $errors[] = "$origName: zu groß (max. " . (UPLOAD_MAX_SIZE / 1024 / 1024) . " MB)";
                } elseif (!in_array($ext, UPLOAD_ALLOWED, true) || !isset($allowedMimes[$ext]) || $mime !== $allowedMimes[$ext]) {
                    $errors[] = "$origName: Dateityp nicht erlaubt";
                } else {
                    $filename = 'order_' . $order_id . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    if (move_uploaded_file($files['tmp_name'][$i], UPLOAD_DIR . $filename)) {
                        $insFile->execute([$order_id, $filename, $origName]);
                        $uploadedFiles[] = ['path' => UPLOAD_DIR . $filename, 'name' => $origName];
                    } else {
                        $errors[] = "$origName: konnte nicht gespeichert werden";
                    }
                }
            }
            if ($errors) $uploadError = implode('; ', $errors);
        }

        // Besteller und alle Firmenmitglieder mit mail_status_change=1 benachrichtigen
        $orderInfoStmt = $pdo->prepare("
            SELECT r.name AS route_name, u_ord.company_id
            FROM orders o
            JOIN users u_ord ON u_ord.id = o.user_id
            JOIN routes r    ON r.id     = o.route_id
            WHERE o.id = ?
        ");
        $orderInfoStmt->execute([$order_id]);
        $orderInfo = $orderInfoStmt->fetch();

        if ($orderInfo) {
            $labels = [
                'bearbeitet' => 'In Bearbeitung',
                'angeboten'  => 'Angeboten',
                'angenommen' => 'Trassen eingelegt',
            ];
            $label = $labels[$finalStatus] ?? $finalStatus;

            $fDefStmt = $pdo->query("SELECT id, label FROM form_fields ORDER BY field_order");
            $fieldDefs = $fDefStmt->fetchAll(PDO::FETCH_KEY_PAIR);
            $fvStmt = $pdo->prepare("SELECT form_field_id, value FROM order_field_values WHERE order_id = ?");
            $fvStmt->execute([$order_id]);
            $fieldValues = $fvStmt->fetchAll(PDO::FETCH_KEY_PAIR);

            $mailTrassenStmt = $pdo->prepare("
                SELECT ot.operation_date, ot.is_cancelled, ot.is_rejected, ot.planner_note,
                       ot.train_number, ot.departure_time, ot.arrival_time,
                       rl_dep.name AS dep_name, rl_arr.name AS arr_name
                FROM order_trassen ot
                LEFT JOIN route_locations rl_dep ON rl_dep.id = ot.departure_location_id
                LEFT JOIN route_locations rl_arr ON rl_arr.id = ot.arrival_location_id
                WHERE ot.order_id = ? ORDER BY ot.operation_date
            ");
            $mailTrassenStmt->execute([$order_id]);
            $mailTrassen = $mailTrassenStmt->fetchAll();

            $commentBlock = $comment ? '<p><strong>Kommentar des Planers:</strong><br>' . nl2br(htmlspecialchars($comment)) . '</p>' : '';
            $tableBlock   = buildOrderMailTable([], '–', '–', $fieldDefs, $fieldValues, $mailTrassen, $finalStatus);

            // Alle Firmenmitglieder mit Opt-in holen
            $recipientsStmt = $pdo->prepare("
                SELECT email, username FROM users
                WHERE company_id = ? AND mail_status_change = 1
                  AND email IS NOT NULL AND email != ''
            ");
            $recipientsStmt->execute([$orderInfo['company_id']]);

            foreach ($recipientsStmt->fetchAll() as $recipient) {
                sendMail(
                    $recipient['email'],
                    APP_NAME . ' – Status Bestellung #' . $order_id . ': ' . htmlspecialchars($label),
                    '<p>Hallo ' . htmlspecialchars($recipient['username']) . ',</p>'
                    . '<p>Die Bestellung <strong>#' . $order_id . '</strong> auf der Strecke <strong>' . htmlspecialchars($orderInfo['route_name']) . '</strong> hat den Status <strong>' . htmlspecialchars($label) . '</strong>.</p>'
                    . $commentBlock
                    . '<br>' . $tableBlock
                    . '<p><a href="' . APP_URL . '/shop/index.php">Zur Bestellübersicht</a></p>'
                    . '<p>Mit freundlichen Grüßen<br>' . APP_NAME . '</p>',
                    $uploadedFiles
                );
            }
        }

        $redirect = 'index.php?msg=status_geaendert';
        if ($uploadError) $redirect .= '&upload_error=' . urlencode($uploadError);
        header('Location: ' . $redirect);
        exit;
    } else {
        $error = 'Ungültiger Statuswechsel.';
    }
}

// Filterwerte
$f_date_from    = trim($_GET['date_from']    ?? '');
$f_date_to      = trim($_GET['date_to']      ?? '');
$f_train_number = trim($_GET['train_number'] ?? '');
$f_route_id     = (int)($_GET['route_id']    ?? 0);
$f_status       = trim($_GET['status']       ?? '');

// Strecken für Filter (nur die, auf die der Planer Zugriff hat)
if (!empty($_SESSION['is_admin'])) {
    $routesAll = $pdo->query("SELECT id, name FROM routes ORDER BY name")->fetchAll();
} else {
    $rs = $pdo->prepare("SELECT r.id, r.name FROM routes r JOIN user_route_permissions urp ON urp.route_id = r.id WHERE urp.user_id = ? AND urp.can_plan = 1 ORDER BY r.name");
    $rs->execute([$user_id]);
    $routesAll = $rs->fetchAll();
}

// WHERE aufbauen
$where  = ["o.deleted_at IS NULL"];
$params = [];

if (!empty($_SESSION['is_admin'])) {
    // kein Strecken-Filter nötig
} else {
    // Planer-Streckenfilter via JOIN (wird unten in SQL eingebaut)
}

if ($f_date_from !== '') { $where[] = "EXISTS (SELECT 1 FROM order_trassen ot WHERE ot.order_id = o.id AND ot.is_cancelled=0 AND ot.operation_date >= ?)"; $params[] = $f_date_from; }
if ($f_date_to   !== '') { $where[] = "EXISTS (SELECT 1 FROM order_trassen ot WHERE ot.order_id = o.id AND ot.is_cancelled=0 AND ot.operation_date <= ?)"; $params[] = $f_date_to; }
if ($f_train_number !== '') { $where[] = "EXISTS (SELECT 1 FROM order_trassen ot WHERE ot.order_id = o.id AND ot.train_number = ?)"; $params[] = (int)$f_train_number; }
if ($f_route_id > 0)  { $where[] = "o.route_id = ?"; $params[] = $f_route_id; }
if ($f_status !== '') { $where[] = "(SELECT status FROM order_statuses WHERE order_id = o.id ORDER BY changed_at DESC LIMIT 1) = ?"; $params[] = $f_status; }

$whereSQL = implode(' AND ', $where);

$selectBase = "
    SELECT o.id, o.created_at, o.no_offer,
        r.name AS route_name,
        u.username, u.email,
        c.name AS company_name,
        (SELECT status FROM order_statuses WHERE order_id = o.id ORDER BY changed_at DESC LIMIT 1) AS current_status
    FROM orders o
    JOIN routes r           ON r.id = o.route_id
    JOIN users u            ON u.id = o.user_id
    LEFT JOIN companies c   ON c.id = u.company_id
";

if (!empty($_SESSION['is_admin'])) {
    $sql = $selectBase . " WHERE $whereSQL ORDER BY o.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
} else {
    $sql = $selectBase . "
        JOIN user_route_permissions urp ON urp.route_id = o.route_id AND urp.user_id = ? AND urp.can_plan = 1
        WHERE $whereSQL ORDER BY o.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$user_id], $params));
}
$orders = $stmt->fetchAll();

// Trassen laden
$trassenByOrder = [];
$orderFiles     = [];
$lastRejectionReason = [];
if (!empty($orders)) {
    $oids = array_column($orders, 'id');
    $pls  = implode(',', array_fill(0, count($oids), '?'));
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
    $tStmt->execute($oids);
    foreach ($tStmt->fetchAll() as $t) {
        $trassenByOrder[$t['order_id']][] = $t;
    }
    $fStmt = $pdo->prepare("SELECT id, order_id, filename, original_name FROM order_files WHERE order_id IN ($pls) ORDER BY uploaded_at");
    $fStmt->execute($oids);
    foreach ($fStmt->fetchAll() as $f) {
        $orderFiles[$f['order_id']][] = $f;
    }
    // Letzten Kommentar (Begründung des Bestellers) für abgelehnte Bestellungen laden
    $lcStmt = $pdo->prepare("SELECT order_id, comment FROM order_statuses WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id) AND order_id IN ($pls)");
    $lcStmt->execute($oids);
    $lastRejectionReason = $lcStmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Statusverläufe laden
$statusHistory = [];
if (!empty($orders)) {
    $orderIds     = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $histStmt = $pdo->prepare("
        SELECT os.order_id, os.status, os.changed_at, os.comment, u.username AS changed_by_name
        FROM order_statuses os JOIN users u ON u.id = os.changed_by
        WHERE os.order_id IN ($placeholders)
        ORDER BY os.order_id, os.changed_at ASC
    ");
    $histStmt->execute($orderIds);
    foreach ($histStmt->fetchAll() as $row) {
        $statusHistory[$row['order_id']][] = $row;
    }
}

// Dynamische Formularfelder laden
$fieldDefs = $pdo->query("SELECT id, label FROM form_fields ORDER BY field_order")->fetchAll(PDO::FETCH_KEY_PAIR);
$orderFieldValues = [];
if (!empty($orders)) {
    $oids  = array_column($orders, 'id');
    $pls   = implode(',', array_fill(0, count($oids), '?'));
    $fvStmt = $pdo->prepare("SELECT order_id, form_field_id, value FROM order_field_values WHERE order_id IN ($pls)");
    $fvStmt->execute($oids);
    foreach ($fvStmt->fetchAll() as $row) {
        $orderFieldValues[$row['order_id']][$row['form_field_id']] = $row['value'];
    }
}

// Status-Gruppen
$statusOrder = [
    'bestellt',
    'abgelehnt_besteller',  // Besteller hat Angebot abgelehnt → Planer muss neu anbieten
    'ueberarbeitung_planer',// Besteller wünscht Revision → Planer handelt
    'bearbeitet',
    'angeboten', 'teilweise_angeboten',
    'abgelehnt_planer',     // Planer hat abgelehnt → wartet auf Besteller (read-only)
    'angenommen',
    'storniert_besteller', 'storniert_planer',
    'abgelehnt', 'storniert', // legacy
];
$statusLabels = [
    'bestellt'              => 'Neu – Bearbeitung erforderlich',
    'abgelehnt_besteller'   => 'Angebot abgelehnt – Überarbeitung notwendig',
    'ueberarbeitung_planer' => 'Überarbeitung gewünscht',
    'bearbeitet'            => 'In Bearbeitung',
    'angeboten'             => 'Angeboten',
    'teilweise_angeboten'   => 'Teilweise angeboten',
    'abgelehnt_planer'      => 'Abgelehnt (wartet auf Besteller)',
    'angenommen'            => 'Trassen eingelegt',
    'storniert_besteller'   => 'Storniert durch Besteller',
    'storniert_planer'      => 'Storniert',
    'abgelehnt'             => 'Überarbeitung notwendig', // legacy
    'storniert'             => 'Storniert',               // legacy
];
$statusColors = [
    'bestellt'              => 'danger',
    'abgelehnt_besteller'   => 'danger',
    'ueberarbeitung_planer' => 'warning',
    'bearbeitet'            => 'warning',
    'angeboten'             => 'info',
    'teilweise_angeboten'   => 'info',
    'abgelehnt_planer'      => 'secondary',
    'angenommen'            => 'success',
    'storniert_besteller'   => 'secondary',
    'storniert_planer'      => 'secondary',
    'abgelehnt'             => 'danger',    // legacy
    'storniert'             => 'secondary', // legacy
];

$byStatus = array_fill_keys($statusOrder, []);
foreach ($orders as $o) {
    $s = $o['current_status'];
    if (!isset($byStatus[$s])) $byStatus[$s] = [];
    $byStatus[$s][] = $o;
}

$isFiltered = ($f_date_from || $f_date_to || $f_train_number || $f_route_id || $f_status);

render:
$pageTitle = 'Planer-Dashboard';
include '../includes/header.php';
?>

<div class="container my-4">
<h1>Bestellungen bearbeiten</h1>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (!empty($_GET['msg']) && $_GET['msg'] === 'status_geaendert'): ?>
    <div class="alert alert-success">Status erfolgreich geändert.
        <?= !empty($_GET['upload_error']) ? '<br><strong>Hinweis (Datei):</strong> ' . htmlspecialchars($_GET['upload_error']) : '' ?>
    </div>
<?php endif; ?>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><strong>Filter</strong><?= $isFiltered ? ' <span class="badge bg-warning text-dark ms-1">aktiv</span>' : '' ?></span>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#filterBox">
            <?= $isFiltered ? 'Anpassen' : 'Anzeigen' ?>
        </button>
    </div>
    <div class="collapse<?= $isFiltered ? ' show' : '' ?>" id="filterBox">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label">Verkehrstag von</label>
                    <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($f_date_from) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">bis</label>
                    <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($f_date_to) ?>">
                </div>
                <div class="col-md-1">
                    <label class="form-label">Zugnummer</label>
                    <input type="number" name="train_number" class="form-control" min="1" value="<?= htmlspecialchars($f_train_number) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Strecke</label>
                    <select name="route_id" class="form-select">
                        <option value="">– Alle –</option>
                        <?php foreach ($routesAll as $r): ?>
                            <option value="<?= (int)$r['id'] ?>" <?= $f_route_id === (int)$r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">– Alle –</option>
                        <?php foreach ($statusLabels as $val => $lbl): ?>
                            <option value="<?= $val ?>" <?= $f_status === $val ? 'selected' : '' ?>><?= htmlspecialchars($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filtern</button>
                    <a href="index.php" class="btn btn-outline-secondary">Zurücksetzen</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (empty($orders)): ?>
    <div class="alert alert-info">Keine Bestellungen gefunden<?= $isFiltered ? ' für die gewählten Filter' : '' ?>.</div>
<?php else: ?>

<?php foreach ($statusOrder as $status):
    $group = $byStatus[$status] ?? [];
    if (empty($group)) continue;
    $isOpen     = ($status === 'bestellt');
    $collapseId = 'group-' . $status;
    $badgeColor = $statusColors[$status] ?? 'secondary';
    $label      = $statusLabels[$status] ?? $status;

    $totalTrassen = 0;
    foreach ($group as $o) {
        $totalTrassen += count($trassenByOrder[$o['id']] ?? []);
    }
?>
<div class="card mb-3 border-<?= $badgeColor ?>">
    <div class="card-header d-flex justify-content-between align-items-center <?= $isOpen ? 'bg-danger bg-opacity-10' : '' ?>">
        <button class="btn btn-link text-start text-decoration-none fw-bold p-0 flex-grow-1"
                type="button" data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>"
                aria-expanded="<?= $isOpen ? 'true' : 'false' ?>">
            <span class="badge bg-<?= $badgeColor ?> me-2"><?= count($group) ?> Bestellung<?= count($group) !== 1 ? 'en' : '' ?></span>
            <?= htmlspecialchars($label) ?>
            <small class="ms-1 text-muted fw-normal">(<?= $totalTrassen ?> Trasse<?= $totalTrassen !== 1 ? 'n' : '' ?>)</small>
            <?php if ($isOpen): ?>
                <small class="ms-2 text-danger fw-normal">– Warten auf Bearbeitung</small>
            <?php endif; ?>
        </button>
    </div>
    <div class="collapse<?= $isOpen ? ' show' : '' ?>" id="<?= $collapseId ?>">
        <div class="card-body p-0">
            <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Firma</th>
                        <th>Besteller</th>
                        <th>Strecke</th>
                        <th>Verkehrstag</th>
                        <th>Von</th>
                        <th>Abfahrt</th>
                        <th>Nach</th>
                        <th>Ankunft</th>
                        <th>Zugnr.</th>
                        <th>Kein Angebot</th>
                        <?php foreach ($fieldDefs as $fId => $fLabel): ?>
                            <th><?= htmlspecialchars($fLabel) ?></th>
                        <?php endforeach; ?>
                        <th>Bestellt am</th>
                        <th>Aktion</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($group as $o):
                    $history  = $statusHistory[$o['id']] ?? [];
                    $cur      = $o['current_status'];
                    $no_offer = (int)$o['no_offer'];
                    $trassen  = $trassenByOrder[$o['id']] ?? [];
                    $span     = max(1, count($trassen));
                    $rsO      = $span > 1 ? ' rowspan="' . $span . '"' : '';

                    foreach ($trassen as $idx => $trasse):
                        $isFirst     = ($idx === 0);
                        $isRej       = (bool)$trasse['is_rejected'];
                        $isCancelled = (bool)$trasse['is_cancelled'];
                        $date        = $trasse['operation_date'];
                        $depTime     = $trasse['departure_time'] ? date('H:i', strtotime($trasse['departure_time'])) : '–';
                        $arrTime     = $trasse['arrival_time']   ? date('H:i', strtotime($trasse['arrival_time']))   : '–';
                        $noOfferT    = (int)$trasse['no_offer'];
                ?>
                    <tr>
                        <?php if ($isFirst): ?>
                        <td<?= $rsO ?> class="fw-bold">
                            <?= (int)$o['id'] ?>
                            <?php if (!empty($history)): ?>
                            <button class="btn btn-link btn-sm p-0 ms-1" type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#history-<?= (int)$o['id'] ?>"
                                    title="Statusverlauf">&#128196;</button>
                            <?php endif; ?>
                        </td>
                        <td<?= $rsO ?>><?= htmlspecialchars($o['company_name'] ?? '–') ?></td>
                        <td<?= $rsO ?>><?= htmlspecialchars($o['username']) ?></td>
                        <td<?= $rsO ?>><?= htmlspecialchars($o['route_name']) ?></td>
                        <?php endif; ?>

                        <td<?= $isCancelled ? ' class="table-secondary"' : ($isRej ? ' class="table-danger"' : '') ?>>
                        <?php if ($isCancelled): ?>
                            <span style="text-decoration:line-through" class="text-muted"><?= htmlspecialchars($date) ?></span>
                            <br><small class="text-secondary">Storniert</small>
                        <?php elseif ($isRej): ?>
                            <span style="text-decoration:line-through"><?= htmlspecialchars($date) ?></span>
                            <br><small class="text-danger">Abgelehnt</small>
                            <?php if ($trasse['planner_note']): ?><br><small class="text-muted"><?= htmlspecialchars($trasse['planner_note']) ?></small><?php endif; ?>
                        <?php else: ?>
                            <?= htmlspecialchars($date) ?>
                            <?php if ($trasse['planner_note']): ?><br><small class="text-muted"><?= htmlspecialchars($trasse['planner_note']) ?></small><?php endif; ?>
                        <?php endif; ?></td>

                        <td><?= htmlspecialchars($trasse['departure_location'] ?? '–') ?></td>
                        <td><?= $depTime ?></td>
                        <td><?= htmlspecialchars($trasse['arrival_location'] ?? '–') ?></td>
                        <td><?= $arrTime ?></td>
                        <td><?= htmlspecialchars($trasse['train_number'] ?? '–') ?></td>
                        <td><?= $noOfferT ? '<span class="badge bg-secondary">Ja</span>' : 'Nein' ?></td>
                        <?php if ($isFirst): ?>
                        <?php foreach ($fieldDefs as $fId => $fLabel): ?>
                            <td<?= $rsO ?>><?= htmlspecialchars($orderFieldValues[$o['id']][$fId] ?? '') ?></td>
                        <?php endforeach; ?>
                        <td<?= $rsO ?>><?= htmlspecialchars(date('d.m.Y', strtotime($o['created_at']))) ?></td>
                        <td<?= $rsO ?>>
                        <?php
                        $activeTrassen = array_values(array_filter($trassen, fn($t) => !$t['is_cancelled']));
                        $trassenJson   = htmlspecialchars(json_encode(array_map(fn($t) => ['id' => $t['id'], 'date' => $t['operation_date'], 'is_rejected' => (int)$t['is_rejected'], 'note' => $t['planner_note'] ?? ''], $activeTrassen)));
                        $summary       = htmlspecialchars('Bestellung #' . $o['id'] . ' · ' . $o['route_name'] . ' · ' . $o['username'] . ' (' . ($o['company_name'] ?? '–') . ')');
                        if ($cur === 'bestellt'):
                        ?>
                            <form method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id"   value="<?= (int)$o['id'] ?>">
                                <input type="hidden" name="new_status" value="bearbeitet">
                                <button class="btn btn-warning btn-sm"
                                        onclick="return confirm('Bestellung #<?= (int)$o['id'] ?> in Bearbeitung nehmen?')">
                                    In Bearbeitung nehmen
                                </button>
                            </form>
                        <?php elseif ($cur === 'bearbeitet'): ?>
                            <?php if ($no_offer === 0): ?>
                            <button type="button" class="btn btn-success btn-sm"
                                    data-bs-toggle="modal" data-bs-target="#processModal"
                                    data-order-id="<?= (int)$o['id'] ?>"
                                    data-new-status="angeboten"
                                    data-no-offer="<?= $no_offer ?>"
                                    data-trassen="<?= $trassenJson ?>"
                                    data-summary="<?= $summary ?>">
                                Angebot erstellen
                            </button>
                            <?php else: ?>
                            <button type="button" class="btn btn-primary btn-sm"
                                    data-bs-toggle="modal" data-bs-target="#processModal"
                                    data-order-id="<?= (int)$o['id'] ?>"
                                    data-new-status="angenommen"
                                    data-no-offer="<?= $no_offer ?>"
                                    data-trassen="<?= $trassenJson ?>"
                                    data-summary="<?= $summary ?>">
                                Trassen einlegen
                            </button>
                            <?php endif; ?>
                        <?php elseif (in_array($cur, ['abgelehnt_besteller', 'ueberarbeitung_planer', 'abgelehnt'])):
                            // Planer muss handeln: Besteller hat Angebot abgelehnt oder Revision gewünscht
                            $rejReason = htmlspecialchars($lastRejectionReason[$o['id']] ?? '');
                            $filesJson = htmlspecialchars(json_encode(array_map(fn($f) => ['id' => $f['id'], 'name' => $f['original_name']], $orderFiles[$o['id']] ?? [])));
                        ?>
                            <button type="button" class="btn btn-danger btn-sm"
                                    data-bs-toggle="modal" data-bs-target="#processModal"
                                    data-order-id="<?= (int)$o['id'] ?>"
                                    data-new-status="angeboten"
                                    data-no-offer="<?= $no_offer ?>"
                                    data-trassen="<?= $trassenJson ?>"
                                    data-summary="<?= $summary ?>"
                                    data-rejection-reason="<?= $rejReason ?>"
                                    data-files="<?= $filesJson ?>">
                                Neues Angebot
                            </button>
                            <?php if ($no_offer): ?>
                            <button type="button" class="btn btn-outline-primary btn-sm"
                                    data-bs-toggle="modal" data-bs-target="#processModal"
                                    data-order-id="<?= (int)$o['id'] ?>"
                                    data-new-status="angenommen"
                                    data-no-offer="<?= $no_offer ?>"
                                    data-trassen="<?= $trassenJson ?>"
                                    data-summary="<?= $summary ?>"
                                    data-rejection-reason="<?= $rejReason ?>"
                                    data-files="<?= $filesJson ?>">
                                Direkt einlegen
                            </button>
                            <?php endif; ?>
                        <?php elseif ($cur === 'abgelehnt_planer'): ?>
                            <!-- Planer hat abgelehnt → wartet auf Besteller, keine Aktion nötig -->
                            <span class="text-muted small">Wartet auf Besteller</span>
                        <?php elseif (in_array($cur, ['storniert', 'storniert_besteller', 'storniert_planer'])): ?>
                            <form method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id"   value="<?= (int)$o['id'] ?>">
                                <input type="hidden" name="new_status" value="bearbeitet">
                                <button class="btn btn-warning btn-sm"
                                        onclick="return confirm('Bestellung #<?= (int)$o['id'] ?> erneut bearbeiten?')">
                                    Erneut bearbeiten
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted">–</span>
                        <?php endif; ?>
                        </td>
                        <?php endif; // isFirst ?>
                    </tr>
                    <?php if ($isFirst && !empty($history)): ?>
                    <tr class="collapse" id="history-<?= (int)$o['id'] ?>">
                        <td colspan="<?= 13 + count($fieldDefs) ?>" class="bg-light p-2">
                            <strong class="small">Statusverlauf:</strong>
                            <table class="table table-sm table-borderless mb-0 mt-1">
                                <thead><tr>
                                    <th class="text-muted fw-normal small">Zeitpunkt</th>
                                    <th class="text-muted fw-normal small">Status</th>
                                    <th class="text-muted fw-normal small">Von</th>
                                    <th class="text-muted fw-normal small">Kommentar</th>
                                </tr></thead>
                                <tbody>
                                <?php foreach ($history as $h): ?>
                                    <tr>
                                        <td class="small"><?= htmlspecialchars(date('d.m.Y H:i', strtotime($h['changed_at']))) ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($h['status']) ?></span></td>
                                        <td class="small"><?= htmlspecialchars($h['changed_by_name']) ?></td>
                                        <td class="small"><?= nl2br(htmlspecialchars($h['comment'] ?? '')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php endforeach; // dates ?>
                <?php endforeach; // group ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>

<!-- Bearbeitungs-Modal -->
<div class="modal fade" id="processModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id"   id="modal-order-id">
                <input type="hidden" name="new_status" id="modal-new-status">

                <div class="modal-header">
                    <h5 class="modal-title" id="modal-title">Bestellung bearbeiten</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3" id="modal-summary"></p>

                    <div id="modal-offer-block">
                        <!-- Begründung des Bestellers (nur bei abgelehnt) -->
                        <div id="modal-rejection-block" class="alert alert-warning small mb-3" style="display:none">
                            <strong>Begründung des Bestellers:</strong><br>
                            <span id="modal-rejection-text"></span>
                        </div>

                        <!-- Vorhandene Dateien (nur bei abgelehnt, zum Löschen) -->
                        <div id="modal-existing-files-block" class="mb-3" style="display:none">
                            <label class="form-label fw-bold">Vorhandene Anhänge</label>
                            <div id="modal-existing-files-list" class="d-flex flex-wrap gap-2"></div>
                        </div>

                        <div id="modal-dates-section" class="mb-3">
                            <label class="form-label fw-bold">Trassen</label>
                            <div id="modal-dates-list"></div>
                            <div class="form-text">Abgelehnte Trassen werden dem Besteller mit Strikethrough angezeigt. Hinweise erscheinen im Dashboard und in der E-Mail.</div>
                        </div>

                        <label for="modal-comment" class="form-label fw-bold" id="modal-comment-label">Kommentar</label>
                        <textarea name="comment" id="modal-comment" class="form-control" rows="4"
                                  placeholder="Details zum Angebot / zur Bearbeitung..."></textarea>
                        <div class="form-text mb-3" id="modal-comment-hint"></div>

                        <label for="modal-attachment" class="form-label fw-bold">Dateianhänge <span class="fw-normal text-muted">(optional, mehrere möglich)</span></label>
                        <input type="file" name="attachments[]" id="modal-attachment" class="form-control"
                               accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" multiple>
                        <div class="form-text">Erlaubt: PDF, JPG, PNG, DOC, DOCX · max. <?= UPLOAD_MAX_SIZE / 1024 / 1024 ?> MB pro Datei</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Abbrechen</button>
                    <button type="submit" class="btn btn-primary" id="modal-submit-btn">Speichern</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const csrfToken = <?= json_encode(csrf_token()) ?>;

document.getElementById('processModal').addEventListener('show.bs.modal', function (e) {
    const btn       = e.relatedTarget;
    const orderId   = btn.dataset.orderId;
    const newStatus = btn.dataset.newStatus;
    const noOffer   = parseInt(btn.dataset.noOffer);
    const summary   = btn.dataset.summary;
    const rejReason = btn.dataset.rejectionReason || '';
    const files     = JSON.parse(btn.dataset.files || '[]');

    document.getElementById('modal-order-id').value     = orderId;
    document.getElementById('modal-new-status').value   = newStatus;
    document.getElementById('modal-summary').textContent = summary;
    document.getElementById('modal-comment').value       = '';

    // Begründung des Bestellers
    const rejBlock = document.getElementById('modal-rejection-block');
    if (rejReason) {
        document.getElementById('modal-rejection-text').textContent = rejReason;
        rejBlock.style.display = '';
    } else {
        rejBlock.style.display = 'none';
    }

    // Vorhandene Dateien
    const filesBlock = document.getElementById('modal-existing-files-block');
    const filesList  = document.getElementById('modal-existing-files-list');
    filesList.innerHTML = '';
    if (files.length > 0) {
        filesBlock.style.display = '';
        files.forEach(function(f) {
            const wrap = document.createElement('div');
            wrap.className = 'd-flex align-items-center gap-1 border rounded px-2 py-1 bg-light small';
            wrap.dataset.fileId = f.id;
            wrap.innerHTML = '<span>' + f.name.replace(/</g,'&lt;') + '</span>'
                + '<button type="button" class="btn btn-danger btn-sm py-0 px-1 ms-1" title="Löschen">&times;</button>';
            wrap.querySelector('button').addEventListener('click', function() {
                const fd = new FormData();
                fd.append('csrf_token', csrfToken);
                fd.append('file_id',   f.id);
                fd.append('order_id',  orderId);
                fetch('/planner/delete_file.php', { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(d => { if (d.ok) wrap.remove(); else alert('Fehler: ' + d.error); });
            });
            filesList.appendChild(wrap);
        });
    } else {
        filesBlock.style.display = 'none';
    }

    // Trassen-Einträge befüllen
    const trassen = JSON.parse(btn.dataset.trassen || '[]');
    const list = document.getElementById('modal-dates-list');
    list.innerHTML = '';
    if (trassen.length === 0) {
        list.innerHTML = '<span class="text-muted small">Keine aktiven Trassen</span>';
    } else {
        trassen.forEach(function (t) {
            const div = document.createElement('div');
            div.className = 'border rounded p-2 mb-2 bg-light';
            div.innerHTML =
                '<div class="form-check">'
                + '<input class="form-check-input" type="checkbox" name="rejected_trasse_ids[]"'
                + ' value="' + t.id + '" id="rd-' + t.id + '"' + (t.is_rejected ? ' checked' : '') + '>'
                + '<label class="form-check-label fw-bold" for="rd-' + t.id + '">'
                + t.date + ' <span class="text-danger fw-normal small">– ablehnen</span></label>'
                + '</div>'
                + '<input type="text" class="form-control form-control-sm mt-1"'
                + ' name="trasse_note[' + t.id + ']"'
                + ' placeholder="Hinweis/Alternative für diese Trasse (optional)"'
                + ' value="' + (t.note || '').replace(/"/g, '&quot;') + '">';
            list.appendChild(div);
        });
    }

    const titleEl   = document.getElementById('modal-title');
    const labelEl   = document.getElementById('modal-comment-label');
    const hintEl    = document.getElementById('modal-comment-hint');
    const submitBtn = document.getElementById('modal-submit-btn');
    const commentEl = document.getElementById('modal-comment');

    if (newStatus === 'angeboten') {
        titleEl.textContent   = rejReason ? 'Neues Angebot erstellen' : 'Angebot erstellen';
        labelEl.textContent   = 'Angebotsdetails *';
        hintEl.textContent    = 'Der Inhalt wird dem Besteller per E-Mail mitgeteilt.';
        submitBtn.textContent = 'Angebot senden';
        submitBtn.className   = 'btn btn-success';
        commentEl.required    = true;
        commentEl.placeholder = 'Trasse angeboten für … · Preis: … · Bedingungen: …';
    } else if (newStatus === 'angenommen') {
        titleEl.textContent   = rejReason ? 'Direkt einlegen (nach Überarbeitung)' : 'Trassen einlegen';
        labelEl.textContent   = 'Kommentar (optional)';
        hintEl.textContent    = 'Die Trassen werden direkt als eingelegt markiert.';
        submitBtn.textContent = 'Trassen einlegen';
        submitBtn.className   = 'btn btn-primary';
        commentEl.required    = false;
        commentEl.placeholder = 'Optionaler Kommentar…';
    } else {
        titleEl.textContent   = 'Status setzen';
        labelEl.textContent   = 'Kommentar (optional)';
        hintEl.textContent    = '';
        submitBtn.textContent = 'Speichern';
        submitBtn.className   = 'btn btn-primary';
        commentEl.required    = false;
        commentEl.placeholder = '';
    }
});
</script>

<?php
function getNameById($pdo, $table, $id) {
    $allowed = ['routes', 'route_locations'];
    if (!in_array($table, $allowed, true)) return 'Unbekannt';
    $stmt = $pdo->prepare("SELECT name FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchColumn() ?: 'Unbekannt';
}
include '../includes/footer.php';
?>
