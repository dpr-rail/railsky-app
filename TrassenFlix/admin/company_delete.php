<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    http_response_code(403);
    header('Location: companies.php');
    exit;
}

if (isRailskyActive($pdo)) {
    header('Location: /admin/companies.php?error=railsky_locked');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: companies.php');
    exit;
}

verify_csrf();

$company_id = (int)($_POST['company_id'] ?? 0);
if (!$company_id) {
    header('Location: companies.php?error=invalid_id');
    exit;
}

// Prüfen ob noch User dieser Firma vorhanden
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE company_id = ?");
$stmt->execute([$company_id]);
if ($stmt->fetchColumn() > 0) {
    header('Location: companies.php?error=company_has_users');
    exit;
}

// Prüfen ob noch Bestellungen für diese Firma vorhanden
$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON o.user_id = u.id WHERE u.company_id = ?");
$stmt->execute([$company_id]);
if ($stmt->fetchColumn() > 0) {
    header('Location: companies.php?error=company_has_orders');
    exit;
}

$stmt = $pdo->prepare("DELETE FROM companies WHERE id = ?");
$stmt->execute([$company_id]);

header('Location: companies.php?success=company_deleted');
exit;
