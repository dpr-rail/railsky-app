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
$trasse_id  = (int)($_POST['trasse_id'] ?? 0);

if (!$trasse_id) {
    header('Location: /shop/index.php?error=invalid');
    exit;
}

$stmt = $pdo->prepare("
    SELECT ot.id, ot.order_id, ot.operation_date, ot.is_cancelled,
           u.company_id AS owner_company_id,
           os.status
    FROM order_trassen ot
    JOIN orders o ON o.id = ot.order_id
    JOIN users u  ON u.id = o.user_id
    JOIN (
        SELECT order_id, status FROM order_statuses
        WHERE id IN (SELECT MAX(id) FROM order_statuses GROUP BY order_id)
    ) os ON os.order_id = o.id
    WHERE ot.id = ? AND o.deleted_at IS NULL
");
$stmt->execute([$trasse_id]);
$trasse = $stmt->fetch();

if (!$trasse || (int)$trasse['owner_company_id'] !== $company_id) {
    header('Location: /shop/index.php?error=not_found');
    exit;
}
if ($trasse['is_cancelled']) {
    header('Location: /shop/index.php?error=already_cancelled');
    exit;
}
if (!in_array($trasse['status'], ['bestellt', 'angeboten', 'angenommen', 'abgelehnt'])) {
    header('Location: /shop/index.php?error=wrong_status');
    exit;
}
if (strtotime($trasse['operation_date']) < strtotime('-1 day')) {
    header('Location: /shop/index.php?error=date_passed');
    exit;
}

$order_id = (int)$trasse['order_id'];
$date     = $trasse['operation_date'];

$pdo->prepare("UPDATE order_trassen SET is_cancelled=1, cancelled_at=NOW(), cancelled_by=? WHERE id=?")
    ->execute([$user_id, $trasse_id]);

$remaining = $pdo->prepare("SELECT COUNT(*) FROM order_trassen WHERE order_id = ? AND is_cancelled = 0");
$remaining->execute([$order_id]);
$activeCount = (int)$remaining->fetchColumn();

if ($activeCount === 0) {
    $pdo->prepare("INSERT INTO order_statuses (order_id, status, changed_at, changed_by, comment) VALUES (?, 'storniert', NOW(), ?, ?)")
        ->execute([$order_id, $user_id, "Letzte Trasse ($date) storniert"]);
    triggerWebhooks('order.cancelled', $order_id);
    header('Location: /shop/index.php?success=date_cancelled_all');
} else {
    $pdo->prepare("INSERT INTO order_statuses (order_id, status, changed_at, changed_by, comment) VALUES (?, ?, NOW(), ?, ?)")
        ->execute([$order_id, $trasse['status'], $user_id, "Trasse $date storniert"]);
    triggerWebhooks('order.modified', $order_id);
    header('Location: /shop/index.php?success=date_cancelled');
}
exit;
