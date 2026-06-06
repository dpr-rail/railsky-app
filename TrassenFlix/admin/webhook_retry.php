<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: webhooks.php');
    exit;
}

verify_csrf();

$log_id = (int)($_POST['log_id'] ?? 0);

$logStmt = $pdo->prepare("SELECT * FROM webhook_logs WHERE id = ?");
$logStmt->execute([$log_id]);
$log = $logStmt->fetch();

if ($log) {
    $whStmt = $pdo->prepare("SELECT * FROM webhooks WHERE id = ?");
    $whStmt->execute([$log['webhook_id']]);
    $wh = $whStmt->fetch();

    if ($wh) {
        $order = _webhookLoadOrder($pdo, $log['order_id']);
        if ($order) {
            _webhookDeliver($pdo, $wh, $log['event'], $order);
        }
    }
    header('Location: webhook_logs.php?webhook_id=' . (int)$log['webhook_id']);
} else {
    header('Location: webhooks.php');
}
exit;
