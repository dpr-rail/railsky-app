<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id']) || (empty($_SESSION['is_company_admin']) && empty($_SESSION['is_admin']))) {
    header('Location: /auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

verify_csrf();

$company_id = $_SESSION['company_id'];
$user_id    = (int)($_POST['user_id'] ?? 0);

if (!$user_id) {
    header('Location: index.php?error=invalid_id');
    exit;
}

if ($user_id === (int)$_SESSION['user_id']) {
    header('Location: index.php?error=cannot_delete_self');
    exit;
}

$stmt = $pdo->prepare("SELECT id, is_admin, company_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$target = $stmt->fetch();

if (!$target || (int)$target['company_id'] !== (int)$company_id) {
    header('Location: index.php?error=foreign_company');
    exit;
}

if ($target['is_admin']) {
    header('Location: index.php?error=cannot_delete_admin');
    exit;
}

$pdo->prepare("DELETE FROM user_route_permissions WHERE user_id = ?")->execute([$user_id]);
$pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);

header('Location: index.php?success=user_deleted');
exit;
