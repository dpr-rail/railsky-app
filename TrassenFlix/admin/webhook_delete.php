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

$webhook_id = (int)($_POST['webhook_id'] ?? 0);
if ($webhook_id) {
    $pdo->prepare("DELETE FROM webhooks WHERE id = ?")->execute([$webhook_id]);
}

header('Location: webhooks.php?success=deleted');
exit;
