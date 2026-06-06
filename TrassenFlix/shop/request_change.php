<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /shop/index.php');
    exit;
}

verify_csrf();

$user_id    = (int)$_SESSION['user_id'];
$company_id = (int)($_SESSION['company_id'] ?? 0);
$order_id   = (int)($_POST['order_id'] ?? 0);

if (!$order_id) {
    header('Location: /shop/index.php?error=invalid_order');
    exit;
}

$stmt = $pdo->prepare("
    SELECT o.id, os.status
    FROM orders o
    JOIN users u ON o.user_id = u.id
    JOIN (
        SELECT order_id, status
        FROM order_statuses
        WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id)
    ) os ON o.id = os.order_id
    WHERE o.id = ? AND u.company_id = ? AND o.deleted_at IS NULL
");
$stmt->execute([$order_id, $company_id]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: /shop/index.php?error=not_found');
    exit;
}

if ($order['status'] !== 'angenommen') {
    header('Location: /shop/index.php?error=wrong_status');
    exit;
}

$reason = trim($_POST['reason'] ?? '') ?: null;
// ueberarbeitung_planer: Besteller wünscht Revision nach Annahme → Planer handelt
$pdo->prepare("INSERT INTO order_statuses (order_id, status, changed_at, changed_by, comment) VALUES (?, 'ueberarbeitung_planer', NOW(), ?, ?)")
    ->execute([$order_id, $user_id, $reason]);

triggerWebhooks('change.requested', $order_id);

header('Location: /shop/index.php?success=change_requested');
exit;
