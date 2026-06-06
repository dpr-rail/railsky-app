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
    SELECT o.user_id, u.company_id, os.status
    FROM orders o
    INNER JOIN users u ON o.user_id = u.id
    INNER JOIN (
        SELECT order_id, status FROM order_statuses
        WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id)
    ) os ON o.id = os.order_id
    WHERE o.id = ? AND o.deleted_at IS NULL
");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order || (int)$order['company_id'] !== $company_id) {
    header('Location: /shop/index.php?error=not_found');
    exit;
}

if (!in_array($order['status'], ['bestellt', 'angeboten', 'angenommen', 'abgelehnt'])) {
    header('Location: /shop/index.php?error=wrong_status');
    exit;
}

$minDate = $pdo->prepare("SELECT MIN(operation_date) FROM order_trassen WHERE order_id = ? AND is_cancelled = 0");
$minDate->execute([$order_id]);
$earliest = $minDate->fetchColumn();
if ($earliest && strtotime($earliest) < strtotime('-1 day')) {
    header('Location: /shop/index.php?error=date_passed');
    exit;
}

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE order_trassen SET is_cancelled=1, cancelled_at=NOW(), cancelled_by=? WHERE order_id=? AND is_cancelled=0")
        ->execute([$user_id, $order_id]);
    $pdo->prepare("INSERT INTO order_statuses (order_id, status, changed_at, changed_by) VALUES (?, 'storniert_besteller', NOW(), ?)")
        ->execute([$order_id, $user_id]);
    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: /shop/index.php?error=cancel_failed');
    exit;
}

triggerWebhooks('order.cancelled', $order_id);
header('Location: /shop/index.php?success=order_cancelled');
exit;
