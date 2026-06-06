<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

// Letzte Log-Einträge pro Webhook vorausladen
$lastLogs = $pdo->query("
    SELECT wl.webhook_id, wl.http_code, wl.sent_at
    FROM webhook_logs wl
    INNER JOIN (
        SELECT webhook_id, MAX(sent_at) AS max_sent FROM webhook_logs GROUP BY webhook_id
    ) latest ON wl.webhook_id = latest.webhook_id AND wl.sent_at = latest.max_sent
")->fetchAll(PDO::FETCH_ASSOC);
$lastLogByWebhook = array_column($lastLogs, null, 'webhook_id');

$webhooks = $pdo->query("SELECT * FROM webhooks ORDER BY name")->fetchAll();

$flashSuccess = $_GET['success'] ?? '';

$pageTitle = 'Webhooks';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Webhooks</h1>
    <a href="webhook_add.php" class="btn btn-success"><i class="fa fa-plus me-1"></i>Neuen Webhook anlegen</a>
</div>

<?php if ($flashSuccess === 'saved'): ?>
    <div class="alert alert-success">Webhook gespeichert.</div>
<?php elseif ($flashSuccess === 'deleted'): ?>
    <div class="alert alert-success">Webhook gelöscht.</div>
<?php endif; ?>

<?php if (empty($webhooks)): ?>
    <div class="alert alert-info">Noch keine Webhooks konfiguriert.</div>
<?php else: ?>
<table class="table table-bordered table-striped align-middle">
    <thead class="table-dark">
        <tr>
            <th>Name</th>
            <th>URL</th>
            <th>Methode</th>
            <th>Events</th>
            <th>Aktiv</th>
            <th>Letzter Aufruf</th>
            <th>Aktionen</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($webhooks as $wh): ?>
    <?php
        $log = $lastLogByWebhook[$wh['id']] ?? null;
        $ok  = $log && $log['http_code'] >= 200 && $log['http_code'] < 300;
    ?>
    <tr>
        <td><strong><?= htmlspecialchars($wh['name']) ?></strong></td>
        <td class="small text-break" style="max-width:300px"><?= htmlspecialchars($wh['url_template']) ?></td>
        <td><span class="badge bg-secondary"><?= htmlspecialchars($wh['method']) ?></span></td>
        <td class="small"><?= htmlspecialchars(str_replace(',', ', ', $wh['events'])) ?></td>
        <td>
            <?php if ($wh['is_active']): ?>
                <span class="badge bg-success">Aktiv</span>
            <?php else: ?>
                <span class="badge bg-secondary">Inaktiv</span>
            <?php endif; ?>
        </td>
        <td class="small">
            <?php if ($log): ?>
                <span class="badge <?= $ok ? 'bg-success' : 'bg-danger' ?>">HTTP <?= (int)$log['http_code'] ?></span>
                <br><span class="text-muted"><?= htmlspecialchars($log['sent_at']) ?></span>
            <?php else: ?>
                <span class="text-muted">–</span>
            <?php endif; ?>
        </td>
        <td>
            <a href="webhook_edit.php?id=<?= (int)$wh['id'] ?>" class="btn btn-sm btn-primary">Bearbeiten</a>
            <a href="webhook_logs.php?webhook_id=<?= (int)$wh['id'] ?>" class="btn btn-sm btn-outline-secondary">Log</a>
            <form method="post" action="webhook_delete.php" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="webhook_id" value="<?= (int)$wh['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger"
                    onclick="return confirm('Webhook «<?= htmlspecialchars(addslashes($wh['name'])) ?>» löschen?')">
                    Löschen
                </button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
