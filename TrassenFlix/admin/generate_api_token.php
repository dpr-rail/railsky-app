<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    http_response_code(403);
    echo "Zugriff verweigert.";
    exit;
}

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if (!$user_id) {
    echo "Ungültige Benutzer-ID.";
    exit;
}

$months     = min(12, max(1, (int)($_GET['expires_months'] ?? 12)));
$expires_at = date('Y-m-d H:i:s', strtotime("+{$months} months"));
$newToken   = bin2hex(random_bytes(16));

$existing = $pdo->prepare("SELECT id FROM api_tokens WHERE user_id = ?");
$existing->execute([$user_id]);

if ($existing->fetch()) {
    $pdo->prepare("UPDATE api_tokens SET token=?, expires_at=?, reminder_sent=0 WHERE user_id=?")
        ->execute([$newToken, $expires_at, $user_id]);
} else {
    $pdo->prepare("INSERT INTO api_tokens (user_id, token, expires_at, reminder_sent) VALUES (?,?,?,0)")
        ->execute([$user_id, $newToken, $expires_at]);
}

$feedUrl = APP_URL . "/api/create_order.php?token=$newToken";
$getUrl  = APP_URL . "/api/get_order.php?token=$newToken";

$pageTitle = 'API-Token erstellt';
include '../includes/header.php';
?>

<h1>API-Token für Benutzer #<?= htmlspecialchars($user_id) ?></h1>
<div class="alert alert-success">Token wurde erzeugt. Gültig bis: <strong><?= date('d.m.Y', strtotime($expires_at)) ?></strong></div>

<dl class="row">
    <dt class="col-sm-3">Token</dt>
    <dd class="col-sm-9"><code><?= htmlspecialchars($newToken) ?></code></dd>
    <dt class="col-sm-3">Bestellung erstellen</dt>
    <dd class="col-sm-9"><a href="<?= htmlspecialchars($feedUrl) ?>" target="_blank"><?= htmlspecialchars($feedUrl) ?></a></dd>
    <dt class="col-sm-3">Bestellung prüfen</dt>
    <dd class="col-sm-9"><a href="<?= htmlspecialchars($getUrl) ?>" target="_blank"><?= htmlspecialchars($getUrl) ?></a></dd>
</dl>

<a href="index.php" class="btn btn-secondary">Zurück</a>

<?php include '../includes/footer.php'; ?>
