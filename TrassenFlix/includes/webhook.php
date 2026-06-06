<?php
/**
 * Webhook-System
 * Einbindung: automatisch über db.php → wird hier am Ende eingebunden.
 *
 * Verwendung an Auslösepunkten:
 *   triggerWebhooks('order.placed',    $order_id);
 *   triggerWebhooks('order.modified',  $order_id);
 *   triggerWebhooks('order.cancelled', $order_id);
 *   triggerWebhooks('offer.accepted',  $order_id);
 *   triggerWebhooks('offer.rejected',  $order_id);
 */

/**
 * Lädt Bestelldaten für Payload und Platzhalter-Ersetzung.
 */
function _webhookLoadOrder(PDO $pdo, int $order_id): ?array
{
    $stmt = $pdo->prepare("
        SELECT o.id,
               ot_first.train_number, ot_first.departure_time, ot_first.arrival_time,
               r.name AS route,
               COALESCE(rl1.name, 'Unbekannt') AS departure,
               COALESCE(rl2.name, 'Unbekannt') AS arrival,
               u.username AS ordered_by,
               c.name     AS company,
               os.status  AS current_status
        FROM orders o
        JOIN routes r    ON o.route_id   = r.id
        JOIN users u     ON o.user_id    = u.id
        JOIN companies c ON u.company_id = c.id
        LEFT JOIN order_trassen ot_first ON ot_first.id = (
            SELECT MIN(id) FROM order_trassen WHERE order_id = o.id
        )
        LEFT JOIN route_locations rl1 ON rl1.id = ot_first.departure_location_id
        LEFT JOIN route_locations rl2 ON rl2.id = ot_first.arrival_location_id
        JOIN (
            SELECT order_id, status
            FROM order_statuses
            WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id)
        ) os ON o.id = os.order_id
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) return null;

    $tStmt = $pdo->prepare("SELECT operation_date FROM order_trassen WHERE order_id = ? AND is_cancelled = 0 ORDER BY operation_date");
    $tStmt->execute([$order_id]);
    $order['_trassen_dates'] = $tStmt->fetchAll(PDO::FETCH_COLUMN);
    return $order;
}

/**
 * Sendet einen einzelnen Webhook und schreibt ins Log.
 */
function _webhookDeliver(PDO $pdo, array $wh, string $event, array $order): void
{
    $dates = $order['_trassen_dates'] ?? [];

    $depTime = $order['departure_time'] ? substr($order['departure_time'], 0, 5) : '';
    $arrTime = $order['arrival_time']   ? substr($order['arrival_time'],   0, 5) : '';

    $payload = [
        'event'           => $event,
        'order_id'        => (int)$order['id'],
        'status'          => $order['current_status'],
        'train_number'    => $order['train_number'] !== null ? (int)$order['train_number'] : null,
        'route'           => $order['route'],
        'departure'       => $order['departure'],
        'arrival'         => $order['arrival'],
        'departure_time'  => $depTime ?: null,
        'arrival_time'    => $arrTime ?: null,
        'operation_dates' => $dates,
        'ordered_by'      => $order['ordered_by'],
        'company'         => $order['company'],
        'timestamp'       => gmdate('c'),
    ];

    // URL-Platzhalter ersetzen
    $urlVars = [
        '{event}'           => rawurlencode($event),
        '{order_id}'        => $order['id'],
        '{status}'          => rawurlencode($order['current_status']),
        '{train_number}'    => rawurlencode((string)($order['train_number'] ?? '')),
        '{route}'           => rawurlencode($order['route']),
        '{departure}'       => rawurlencode($order['departure']),
        '{arrival}'         => rawurlencode($order['arrival']),
        '{departure_time}'  => rawurlencode($depTime),
        '{arrival_time}'    => rawurlencode($arrTime),
        '{operation_dates}' => rawurlencode(implode(',', $dates)),
        '{ordered_by}'      => rawurlencode($order['ordered_by']),
        '{company}'         => rawurlencode($order['company']),
    ];
    $url = str_replace(array_keys($urlVars), array_values($urlVars), $wh['url_template']);

    // HTTP-Request bauen
    $ctxOpts = ['http' => ['timeout' => 5, 'ignore_errors' => true]];

    $headers = [];
    if (!empty($wh['bearer_token'])) {
        $headers[] = 'Authorization: Bearer ' . $wh['bearer_token'];
    }

    if ($wh['method'] === 'POST') {
        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $headers[] = 'Content-Type: application/json';
        $headers[] = 'Content-Length: ' . strlen($jsonBody);
        $ctxOpts['http']['method']  = 'POST';
        $ctxOpts['http']['content'] = $jsonBody;
    } else {
        $ctxOpts['http']['method'] = 'GET';
    }
    $ctxOpts['http']['header'] = implode("\r\n", $headers);

    $context  = stream_context_create($ctxOpts);
    $response = @file_get_contents($url, false, $context);

    $httpCode = null;
    if (!empty($http_response_header[0])) {
        preg_match('/HTTP\/\S+\s+(\d+)/', $http_response_header[0], $m);
        $httpCode = (int)($m[1] ?? 0);
    }

    // Ins Log schreiben
    $pdo->prepare("
        INSERT INTO webhook_logs (webhook_id, event, order_id, payload, http_code, response_body, sent_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ")->execute([
        $wh['id'], $event, $order['id'],
        json_encode($payload, JSON_UNESCAPED_UNICODE),
        $httpCode,
        $response !== false ? substr($response, 0, 2000) : null,
    ]);
}

/**
 * Hauptfunktion – löst alle aktiven Webhooks für ein Event aus.
 *
 * @param string $event    Einer von: order.placed, order.modified, order.cancelled,
 *                         offer.accepted, offer.rejected
 * @param int    $order_id Bestellungs-ID
 */
function triggerWebhooks(string $event, int $order_id): void
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT * FROM webhooks WHERE is_active = 1 AND FIND_IN_SET(?, events)");
        $stmt->execute([$event]);
        $webhooks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($webhooks)) return;

        $order = _webhookLoadOrder($pdo, $order_id);
        if (!$order) return;

        foreach ($webhooks as $wh) {
            _webhookDeliver($pdo, $wh, $event, $order);
        }
    } catch (\Throwable $e) {
        error_log('triggerWebhooks failed: event=' . $event . ' order=' . $order_id . ' error=' . $e->getMessage());
    }
}
