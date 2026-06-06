<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

$webhook_id = (int)($_GET['webhook_id'] ?? 0);
$filter_event  = $_GET['event']  ?? '';
$filter_status = $_GET['status'] ?? ''; // 'ok' | 'error'

$webhook = null;
if ($webhook_id) {
    $s = $pdo->prepare("SELECT * FROM webhooks WHERE id = ?");
    $s->execute([$webhook_id]);
    $webhook = $s->fetch();
}

$where  = '1';
$params = [];
if ($webhook_id) {
    $where   .= ' AND wl.webhook_id = ?';
    $params[] = $webhook_id;
}
if ($filter_event) {
    $where   .= ' AND wl.event = ?';
    $params[] = $filter_event;
}
if ($filter_status === 'ok') {
    $where .= ' AND wl.http_code >= 200 AND wl.http_code < 300';
} elseif ($filter_status === 'error') {
    $where .= ' AND (wl.http_code IS NULL OR wl.http_code < 200 OR wl.http_code >= 300)';
}

$logs = $pdo->prepare("
    SELECT wl.*, w.name AS webhook_name
    FROM webhook_logs wl
    JOIN webhooks w ON wl.webhook_id = w.id
    WHERE $where
    ORDER BY wl.sent_at DESC
    LIMIT 200
");
$logs->execute($params);
$logs = $logs->fetchAll();

$allEvents = ['order.placed','order.modified','order.cancelled','offer.accepted','offer.rejected'];

$pageTitle = 'Webhook-Log';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Webhook-Log <?php if ($webhook): ?><small class="text-muted fs-5">– <?= htmlspecialchars($webhook['name']) ?></small><?php endif; ?></h1>
    <a href="webhooks.php" class="btn btn-outline-secondary btn-sm">← Zurück</a>
</div>

<form class="row g-2 mb-3" method="get">
    <?php if ($webhook_id): ?>
        <input type="hidden" name="webhook_id" value="<?= $webhook_id ?>">
    <?php endif; ?>
    <div class="col-auto">
        <select name="event" class="form-select form-select-sm">
            <option value="">Alle Events</option>
            <?php foreach ($allEvents as $ev): ?>
                <option value="<?= $ev ?>" <?= $filter_event === $ev ? 'selected' : '' ?>><?= $ev ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <select name="status" class="form-select form-select-sm">
            <option value="">Alle Status</option>
            <option value="ok"    <?= $filter_status === 'ok'    ? 'selected' : '' ?>>Erfolgreich (2xx)</option>
            <option value="error" <?= $filter_status === 'error' ? 'selected' : '' ?>>Fehler</option>
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-sm btn-primary">Filtern</button>
    </div>
</form>

<?php if (empty($logs)): ?>
    <div class="alert alert-info">Keine Log-Einträge gefunden.</div>
<?php else: ?>
<table class="table table-bordered table-sm align-middle">
    <thead class="table-dark">
        <tr>
            <th>Datum</th>
            <th>Webhook</th>
            <th>Event</th>
            <th>Bestellung</th>
            <th>HTTP</th>
            <th>Payload / Antwort</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($logs as $log): ?>
    <?php $ok = $log['http_code'] >= 200 && $log['http_code'] < 300; ?>
    <tr>
        <td class="small text-nowrap"><?= htmlspecialchars($log['sent_at']) ?></td>
        <td class="small"><?= htmlspecialchars($log['webhook_name']) ?></td>
        <td><code><?= htmlspecialchars($log['event']) ?></code></td>
        <td><a href="/shop/index.php">#<?= (int)$log['order_id'] ?></a></td>
        <td>
            <span class="badge <?= $ok ? 'bg-success' : 'bg-danger' ?>">
                <?= $log['http_code'] ? (int)$log['http_code'] : 'n/a' ?>
            </span>
        </td>
        <td>
            <button class="btn btn-outline-secondary btn-sm py-0"
                    type="button" data-bs-toggle="collapse"
                    data-bs-target="#log-<?= (int)$log['id'] ?>">
                Detail
            </button>
            <div class="collapse mt-2" id="log-<?= (int)$log['id'] ?>">
                <strong class="small">Payload:</strong>
                <pre class="bg-light border rounded p-2 small"><?= htmlspecialchars($log['payload'] ?? '') ?></pre>
                <?php if ($log['response_body']): ?>
                <strong class="small">Antwort:</strong>
                <pre class="bg-light border rounded p-2 small"><?= htmlspecialchars($log['response_body']) ?></pre>
                <?php endif; ?>
            </div>
        </td>
        <td>
            <!-- Erneut senden -->
            <form method="post" action="webhook_retry.php">
                <?= csrf_field() ?>
                <input type="hidden" name="log_id" value="<?= (int)$log['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-primary py-0"
                    onclick="return confirm('Webhook erneut senden?')">
                    Erneut
                </button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
