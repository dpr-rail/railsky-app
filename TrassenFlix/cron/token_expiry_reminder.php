<?php
/**
 * Cron-Job: Token-Ablauf-Erinnerung
 *
 * Täglich ausführen, z.B. per crontab:
 *   0 7 * * * php /var/www/html/cron/token_expiry_reminder.php
 *
 * Sendet eine E-Mail an User, deren API- oder ICS-Token in weniger als 30 Tagen abläuft,
 * sofern noch keine Erinnerung gesendet wurde (reminder_sent = 0).
 */

require_once __DIR__ . '/../includes/db.php';

$sent = 0;

// API-Tokens die in <30 Tagen ablaufen und noch keine Erinnerung hatten
$stmt = $pdo->query("
    SELECT t.id, t.user_id, t.token, t.expires_at, 'api' AS token_type,
           u.username, u.email
    FROM api_tokens t
    INNER JOIN users u ON t.user_id = u.id
    WHERE t.expires_at IS NOT NULL
      AND t.expires_at > NOW()
      AND t.expires_at <= DATE_ADD(NOW(), INTERVAL 30 DAY)
      AND t.reminder_sent = 0
      AND u.email IS NOT NULL AND u.email != ''
");
$apiTokens = $stmt->fetchAll();

// ICS-Tokens die in <30 Tagen ablaufen und noch keine Erinnerung hatten
$stmt = $pdo->query("
    SELECT t.id, t.user_id, t.token, t.expires_at, 'ics' AS token_type,
           u.username, u.email
    FROM calendar_tokens t
    INNER JOIN users u ON t.user_id = u.id
    WHERE t.expires_at IS NOT NULL
      AND t.expires_at > NOW()
      AND t.expires_at <= DATE_ADD(NOW(), INTERVAL 30 DAY)
      AND t.reminder_sent = 0
      AND u.email IS NOT NULL AND u.email != ''
");
$icsTokens = $stmt->fetchAll();

$allTokens = array_merge($apiTokens, $icsTokens);

foreach ($allTokens as $row) {
    $expiry    = date('d.m.Y', strtotime($row['expires_at']));
    $tokenType = $row['token_type'] === 'api' ? 'API-Token' : 'Kalender-Feed (ICS)';
    $renewUrl  = APP_URL . '/auth/profile.php';

    $subject = APP_NAME . ': ' . $tokenType . ' läuft bald ab';
    $body = '
        <p>Hallo ' . htmlspecialchars($row['username']) . ',</p>
        <p>Ihr <strong>' . $tokenType . '</strong> läuft am <strong>' . $expiry . '</strong> ab.</p>
        <p>Bitte erneuern Sie Ihren Token rechtzeitig, damit verbundene Dienste weiterhin funktionieren.</p>
        <p><a href="' . htmlspecialchars($renewUrl) . '">Token jetzt erneuern</a></p>
        <p style="color:#888;font-size:12px">Diese Nachricht wurde automatisch vom ' . APP_NAME . '-System versendet.</p>
    ';

    if (sendMail($row['email'], $subject, $body)) {
        // Reminder-Flag setzen
        $table = $row['token_type'] === 'api' ? 'api_tokens' : 'calendar_tokens';
        $pdo->prepare("UPDATE {$table} SET reminder_sent = 1 WHERE id = ?")
            ->execute([$row['id']]);
        $sent++;
    }
}

echo date('Y-m-d H:i:s') . " – Token-Erinnerungen versendet: $sent\n";
