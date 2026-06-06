<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    http_response_code(403);
    header('Location: users.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}

verify_csrf();

$user_id = (int)($_POST['user_id'] ?? 0);
if (!$user_id) {
    header('Location: users.php?error=invalid_id');
    exit;
}

// Eigenes Konto darf nicht gelöscht werden
if ($user_id === (int)$_SESSION['user_id']) {
    header('Location: users.php?error=cannot_delete_self');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: users.php?error=not_found');
    exit;
}

if ($user['is_admin']) {
    header('Location: users.php?error=cannot_delete_admin');
    exit;
}

// Benutzer löschen
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$user_id]);

header('Location: users.php?success=user_deleted');
exit;
