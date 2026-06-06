<?php
/**
 * Railsky → TrassenFlix: Bestellstatus aktualisieren.
 *
 * Wird von Railsky aufgerufen wenn ein Planer eine TrassenFlix-Bestellung
 * bearbeitet hat (bestätigt, abgelehnt, Angebot gemacht).
 *
 * POST /api/set_status.php?token=PLANNER_TOKEN
 * Body: {
 *   "order_id": 123,
 *   "status": "angeboten",
 *   "comment": "Optional: Begründung"
 * }
 * Response: { "success": true, "order_id": 123, "status": "angeboten" }
 */
require_once '../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

$token = $_GET['token'] ?? '';

if (empty($token)) {
    http_response_code(403);
    echo json_encode(['error' => 'Kein Token angegeben']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.id AS user_id, u.is_planner, u.company_id
    FROM api_tokens t
    INNER JOIN users u ON t.user_id = u.id
    WHERE t.token = ? AND (t.expires_at IS NULL OR t.expires_at > NOW())
");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user || $user['is_planner'] !== 1) {
    http_response_code(403);
    echo json_encode(['error' => 'Zugriff verweigert – Planer-Berechtigung erforderlich']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Nur POST erlaubt']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$orderId = isset($input['order_id']) ? (int)$input['order_id'] : 0;
$status  = $input['status'] ?? '';
$comment = isset($input['comment']) ? trim($input['comment']) : null;

// angenommen ist erlaubt für Direktbuchungen (no_offer = 1)
$allowed = [
    'bearbeitet', 'angeboten', 'teilweise_angeboten', 'angenommen',
    'abgelehnt',          // legacy (Railsky alt)
    'abgelehnt_planer',   // Planer lehnt ab → Besteller handelt
    'storniert',          // legacy
    'storniert_planer',   // Planer storniert
];

if (!$orderId || !in_array($status, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Ungültige Parameter – order_id und gültiger status erforderlich']);
    exit;
}

// Bestellung existiert?
$orderStmt = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND deleted_at IS NULL");
$orderStmt->execute([$orderId]);
$order = $orderStmt->fetch();

if (!$order) {
    http_response_code(404);
    echo json_encode(['error' => 'Bestellung nicht gefunden']);
    exit;
}

// Status eintragen
$pdo->prepare("
    INSERT INTO order_statuses (order_id, status, changed_by, changed_at, comment)
    VALUES (?, ?, ?, NOW(), ?)
")->execute([$orderId, $status, $user['user_id'], $comment]);

triggerWebhooks('order.modified', $orderId);

// E-Mail-Benachrichtigung an Firmenmitglieder (gleiche Logik wie planner/index.php)
$labels = [
    'bearbeitet'          => 'In Bearbeitung',
    'angeboten'           => 'Angeboten',
    'teilweise_angeboten' => 'Teilweise angeboten',
    'angenommen'          => 'Trassen eingelegt',
    'abgelehnt'           => 'Abgelehnt',
    'abgelehnt_planer'    => 'Abgelehnt',
    'storniert'           => 'Storniert',
    'storniert_planer'    => 'Storniert durch Planer',
];
$label = $labels[$status] ?? $status;

// Von/Bis aus der ersten Trasse holen (departure_location_id/arrival_location_id stehen in order_trassen, nicht in orders)
$orderInfoStmt = $pdo->prepare("
    SELECT o.train_number, o.departure_time, o.arrival_time,
           COALESCE(r.name, 'Unbekannte Strecke')          AS route_name,
           COALESCE(rl_dep.name, 'Unbekannt')              AS dep_name,
           COALESCE(rl_arr.name, 'Unbekannt')              AS arr_name,
           u_ord.company_id
    FROM orders o
    JOIN users u_ord             ON u_ord.id   = o.user_id
    LEFT JOIN routes r           ON r.id        = o.route_id
    LEFT JOIN (
        SELECT order_id, departure_location_id, arrival_location_id
        FROM order_trassen
        WHERE order_id = ?
        ORDER BY id ASC LIMIT 1
    ) ot ON ot.order_id = o.id
    LEFT JOIN route_locations rl_dep ON rl_dep.id = ot.departure_location_id
    LEFT JOIN route_locations rl_arr ON rl_arr.id = ot.arrival_location_id
    WHERE o.id = ?
");
$orderInfoStmt->execute([$orderId, $orderId]);
$orderInfo = $orderInfoStmt->fetch();

if ($orderInfo) {
    $fDefStmt  = $pdo->query("SELECT id, label FROM form_fields ORDER BY field_order");
    $fieldDefs = $fDefStmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $fvStmt = $pdo->prepare("SELECT form_field_id, value FROM order_field_values WHERE order_id = ?");
    $fvStmt->execute([$orderId]);
    $fieldValues = $fvStmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $tStmt = $pdo->prepare("SELECT operation_date, is_cancelled, is_rejected, planner_note FROM order_trassen WHERE order_id = ? ORDER BY operation_date");
    $tStmt->execute([$orderId]);
    $mailTrassen = $tStmt->fetchAll();

    $commentBlock = $comment
        ? '<p><strong>Kommentar des Planers:</strong><br>' . nl2br(htmlspecialchars($comment)) . '</p>'
        : '';
    $tableBlock = buildOrderMailTable($orderInfo, $orderInfo['dep_name'], $orderInfo['arr_name'], $fieldDefs, $fieldValues, $mailTrassen, $status);

    $recipientsStmt = $pdo->prepare("
        SELECT email, username FROM users
        WHERE company_id = ? AND mail_status_change = 1
          AND email IS NOT NULL AND email != ''
    ");
    $recipientsStmt->execute([$orderInfo['company_id']]);
    $recipients = $recipientsStmt->fetchAll();

    if (empty($recipients)) {
        error_log("[TrassenFlix set_status] Keine Empfänger mit mail_status_change=1 für company_id={$orderInfo['company_id']}, order_id={$orderId}");
    }

    // Buchfahrplan-Anhang: bei angeboten/angenommen die zuletzt von Railsky hochgeladene Datei anhängen
    $attachments = [];
    if (in_array($status, ['angeboten', 'angenommen', 'teilweise_angeboten'], true)) {
        $fileStmt = $pdo->prepare("
            SELECT filename, original_name FROM order_files
            WHERE order_id = ? AND uploaded_by = 'railsky'
            ORDER BY uploaded_at DESC LIMIT 1
        ");
        $fileStmt->execute([$orderId]);
        $latestFile = $fileStmt->fetch();
        if ($latestFile) {
            $filePath = UPLOAD_DIR . $latestFile['filename'];
            if (file_exists($filePath)) {
                $attachments[] = ['path' => $filePath, 'name' => $latestFile['original_name']];
            }
        }
    }

    $mailResults = [];
    foreach ($recipients as $recipient) {
        $sent = sendMail(
            $recipient['email'],
            APP_NAME . ' – Status Bestellung #' . $orderId . ': ' . $label,
            '<p>Hallo ' . htmlspecialchars($recipient['username']) . ',</p>'
            . '<p>Die Bestellung <strong>#' . $orderId . '</strong> auf der Strecke <strong>'
            . htmlspecialchars($orderInfo['route_name']) . '</strong> hat den Status <strong>'
            . htmlspecialchars($label) . '</strong>.</p>'
            . $commentBlock
            . '<br>' . $tableBlock
            . '<p><a href="' . APP_URL . '/shop/index.php">Zur Bestellübersicht</a></p>'
            . '<p>Mit freundlichen Grüßen<br>' . APP_NAME . '</p>',
            $attachments
        );
        $mailResults[] = ['email' => $recipient['email'], 'sent' => $sent];
        if (!$sent) {
            error_log("[TrassenFlix set_status] sendMail fehlgeschlagen für {$recipient['email']}, order_id={$orderId}, status={$status}");
        }
    }
} else {
    error_log("[TrassenFlix set_status] Kein orderInfo gefunden für order_id={$orderId} – JOIN fehlgeschlagen oder Bestellung ohne User/Route");
}

// Debug: Mail-Status in Response mitgeben (temporär für Diagnose)
$debug = [
    'orderInfo_found'  => $orderInfo !== false,
    'company_id'       => $orderInfo['company_id'] ?? null,
    'recipients_count' => count($recipients ?? []),
    'attachments'      => array_map(fn($a) => $a['name'], $attachments ?? []),
    'mail_results'     => $mailResults ?? [],
];
echo json_encode(['success' => true, 'order_id' => $orderId, 'status' => $status, 'debug' => $debug]);
