<?php
require_once '../includes/db.php';

$token = $_GET['token'] ?? '';
if (empty($token)) {
    http_response_code(403);
    echo "Zugriff verweigert (kein Token).";
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.id AS user_id, u.username, u.company_id
    FROM calendar_tokens ct
    INNER JOIN users u ON ct.user_id = u.id
    WHERE ct.token = ? AND (ct.expires_at IS NULL OR ct.expires_at > NOW())
");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(403);
    echo "Ungültiger Token.";
    exit;
}

$company_id = $user['company_id'];

// Bestellungen der Firma mit Status "bearbeitet"
$sql = "
    SELECT o.id, r.name AS route_name,
           COALESCE(rl1.name, 'Unbekannt') AS departure,
           COALESCE(rl2.name, 'Unbekannt') AS arrival,
           ot_first.train_number, ot_first.departure_time, ot_first.arrival_time
    FROM orders o
    INNER JOIN routes r ON o.route_id = r.id
    LEFT JOIN order_trassen ot_first ON ot_first.id = (
        SELECT MIN(id) FROM order_trassen WHERE order_id = o.id
    )
    LEFT JOIN route_locations rl1 ON rl1.id = ot_first.departure_location_id
    LEFT JOIN route_locations rl2 ON rl2.id = ot_first.arrival_location_id
    INNER JOIN (
        SELECT order_id, status
        FROM order_statuses
        WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id)
    ) os ON o.id = os.order_id
    INNER JOIN users u ON o.user_id = u.id
    WHERE u.company_id = ? AND os.status = 'bearbeitet' AND o.deleted_at IS NULL
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$company_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Trassen für diese Bestellungen laden (nicht storniert, nicht abgelehnt)
$orderIds = array_column($orders, 'id');
$trassenByOrder = [];
if (!empty($orderIds)) {
    $pls = implode(',', array_fill(0, count($orderIds), '?'));
    $tStmt = $pdo->prepare("SELECT order_id, operation_date FROM order_trassen WHERE order_id IN ($pls) AND is_cancelled=0 AND is_rejected=0 ORDER BY operation_date");
    $tStmt->execute($orderIds);
    foreach ($tStmt->fetchAll() as $t) {
        $trassenByOrder[$t['order_id']][] = $t['operation_date'];
    }
}

function escape_ics($text) {
    return preg_replace('/([\,;])/', '\\\\$1', str_replace("\n", "\\n", $text));
}

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: inline; filename="trassen.ics"');

echo "BEGIN:VCALENDAR\r\n";
echo "VERSION:2.0\r\n";
echo "PRODID:-//Ilztalbahn Trassen//DE\r\n";
echo "CALSCALE:GREGORIAN\r\n";
echo "METHOD:PUBLISH\r\n";

foreach ($orders as $order) {
    $dates = $trassenByOrder[$order['id']] ?? [];
    foreach ($dates as $date) {
        $uid = "order-" . $order['id'] . "-" . $date . "@ilztalbahn-gmbh.de";

        $depTime = $order['departure_time'] ? date('H:i:s', strtotime($order['departure_time'])) : '08:00:00';
        $arrTime = $order['arrival_time']   ? date('H:i:s', strtotime($order['arrival_time']))   : '09:00:00';

        $dtStartObj = new DateTime($date . ' ' . $depTime, new DateTimeZone('Europe/Berlin'));
        $dtEndObj   = new DateTime($date . ' ' . $arrTime, new DateTimeZone('Europe/Berlin'));

        if ($dtEndObj <= $dtStartObj) {
            $dtEndObj->modify('+1 hour');
        }

        $dtStartObj->setTimezone(new DateTimeZone('UTC'));
        $dtEndObj->setTimezone(new DateTimeZone('UTC'));

        $dtstart  = $dtStartObj->format('Ymd\THis\Z');
        $dtend    = $dtEndObj->format('Ymd\THis\Z');
        $dtstamp  = gmdate('Ymd\THis\Z');
        $summary  = ($order['train_number'] ? $order['train_number'] . ' – ' : '') . $order['departure'] . ' → ' . $order['arrival'];
        $location = $order['departure'] . ' → ' . $order['arrival'];

        echo "BEGIN:VEVENT\r\n";
        echo "UID:$uid\r\n";
        echo "DTSTART:$dtstart\r\n";
        echo "DTEND:$dtend\r\n";
        echo "DTSTAMP:$dtstamp\r\n";
        echo "SUMMARY:" . escape_ics($summary) . "\r\n";
        echo "LOCATION:" . escape_ics($location) . "\r\n";
        echo "STATUS:CONFIRMED\r\n";
        echo "END:VEVENT\r\n";
    }
}

echo "END:VCALENDAR\r\n";
