<?php
/**
 * Einfache E-Mail-Hilfsfunktion.
 * Wird über db.php automatisch in alle Seiten geladen.
 */

/**
 * Baut eine HTML-Tabelle für eine Bestellung (Zeile pro Verkehrstag).
 *
 * @param array  $order       Bestelldaten (train_number, departure_time, arrival_time)
 * @param string $depName     Abfahrtsort-Name
 * @param string $arrName     Ankunftsort-Name
 * @param array  $fieldDefs   [id => label] der dynamischen Felder
 * @param array  $fieldValues [field_id => value]
 * @param array  $trassen     Rows aus order_trassen (operation_date, is_rejected, is_cancelled, planner_note)
 * @return string HTML-Tabelle
 */
/**
 * @param string $orderStatus  Aktueller Bestellstatus (z.B. 'angeboten') für aktive Trassen-Zeilen
 */
/**
 * Jede Trasse kann optional per-Trasse-Felder enthalten:
 *   dep_name, arr_name, train_number, departure_time, arrival_time
 * Falls vorhanden überschreiben diese die order-level Defaults.
 */
function buildOrderMailTable(array $order, string $depName, string $arrName, array $fieldDefs, array $fieldValues, array $trassen = [], string $orderStatus = ''): string {
    $defaultDepTime = !empty($order['departure_time']) ? date('H:i', strtotime($order['departure_time'])) : '–';
    $defaultArrTime = !empty($order['arrival_time'])   ? date('H:i', strtotime($order['arrival_time']))   : '–';
    $defaultTrainNr = htmlspecialchars($order['train_number'] ?? '–');

    $statusLabels = [
        'bestellt'   => 'Bestellt',
        'bearbeitet' => 'Bearbeitet',
        'angeboten'  => 'Angeboten',
        'angenommen' => 'Angenommen',
        'abgelehnt'  => 'Abgelehnt',
        'storniert'  => 'Storniert',
    ];
    $activeStatusLabel = $statusLabels[$orderStatus] ?? ($orderStatus ?: 'Aktiv');

    $html  = '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-family:sans-serif;font-size:13px;width:100%">';
    $html .= '<thead style="background:#f0f0f0"><tr>';
    $html .= '<th>Verkehrstag</th>';
    $html .= '<th>Zugnummer</th>';
    $html .= '<th>Von</th><th>Abfahrt</th>';
    $html .= '<th>Nach</th><th>Ankunft</th>';
    foreach ($fieldDefs as $fid => $flabel) {
        $html .= '<th>' . htmlspecialchars($flabel) . '</th>';
    }
    $html .= '<th>Status</th>';
    $html .= '</tr></thead><tbody>';

    usort($trassen, fn($a, $b) => strcmp($a['operation_date'], $b['operation_date']));

    foreach ($trassen as $t) {
        $date      = $t['operation_date'];
        $cancelled = !empty($t['is_cancelled']);
        $rejected  = !empty($t['is_rejected']);
        $note      = $t['planner_note'] ?? null;

        // Per-trasse overrides (set by new multi-trip orders)
        $rowDep     = $t['dep_name']       ?? $depName;
        $rowArr     = $t['arr_name']       ?? $arrName;
        $rowTrainNr = htmlspecialchars(isset($t['train_number']) && $t['train_number'] !== null ? $t['train_number'] : ($order['train_number'] ?? '–'));
        $rowDepTime = !empty($t['departure_time']) ? date('H:i', strtotime($t['departure_time'])) : $defaultDepTime;
        $rowArrTime = !empty($t['arrival_time'])   ? date('H:i', strtotime($t['arrival_time']))   : $defaultArrTime;

        if ($cancelled) {
            $rowStyle    = 'background:#f8f8f8;color:#aaa;text-decoration:line-through';
            $statusLabel = '<span style="color:#888">Storniert</span>';
        } elseif ($rejected) {
            $rowStyle    = 'background:#fff0f0;color:#999;text-decoration:line-through';
            $statusLabel = '<span style="color:#c00">Abgelehnt</span>'
                         . ($note ? '<br><small style="text-decoration:none;color:#c00">' . htmlspecialchars($note) . '</small>' : '');
        } else {
            $rowStyle    = '';
            $statusLabel = '<span style="color:#060">' . htmlspecialchars($activeStatusLabel) . '</span>'
                         . ($note ? '<br><small style="color:#555">' . htmlspecialchars($note) . '</small>' : '');
        }

        $html .= '<tr style="' . $rowStyle . '">';
        $html .= '<td>' . htmlspecialchars($date) . '</td>';
        $html .= '<td>' . $rowTrainNr . '</td>';
        $html .= '<td>' . htmlspecialchars($rowDep) . '</td><td>' . $rowDepTime . '</td>';
        $html .= '<td>' . htmlspecialchars($rowArr) . '</td><td>' . $rowArrTime . '</td>';
        foreach ($fieldDefs as $fid => $flabel) {
            $html .= '<td>' . htmlspecialchars($fieldValues[$fid] ?? '') . '</td>';
        }
        $html .= '<td>' . $statusLabel . '</td>';
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';
    return $html;
}

/**
 * @param array $attachments  [['path' => '/abs/path', 'name' => 'original.pdf'], ...]
 */
function sendMail(string $to, string $subject, string $body, array $attachments = []): bool {
    $attachments = array_filter($attachments, fn($a) => !empty($a['path']) && file_exists($a['path']));

    if (empty($attachments)) {
        $headers  = "From: " . APP_NAME . " <" . ADMIN_EMAIL . ">\r\n";
        $headers .= "Reply-To: " . ADMIN_EMAIL . "\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        return mail($to, $subject, $body, $headers);
    }

    $boundary = '----=_Part_' . bin2hex(random_bytes(8));
    $headers  = "From: " . APP_NAME . " <" . ADMIN_EMAIL . ">\r\n";
    $headers .= "Reply-To: " . ADMIN_EMAIL . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";

    $message  = "--$boundary\r\n";
    $message .= "Content-Type: text/html; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $message .= $body . "\r\n";

    foreach ($attachments as $att) {
        $data = chunk_split(base64_encode(file_get_contents($att['path'])));
        $mime = mime_content_type($att['path']) ?: 'application/octet-stream';
        $name = $att['name'];
        $message .= "--$boundary\r\n";
        $message .= "Content-Type: $mime; name=\"" . addslashes($name) . "\"\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n";
        $message .= "Content-Disposition: attachment; filename=\"" . addslashes($name) . "\"\r\n\r\n";
        $message .= $data . "\r\n";
    }
    $message .= "--$boundary--\r\n";

    return mail($to, $subject, $message, $headers);
}
