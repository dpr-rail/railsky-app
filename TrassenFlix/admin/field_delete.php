<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    http_response_code(403);
    header('Location: fields.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: fields.php');
    exit;
}

verify_csrf();

$field_id = (int)($_POST['field_id'] ?? 0);
if (!$field_id) {
    header('Location: fields.php?error=invalid_id');
    exit;
}

// Prüfen ob Feldwerte in Bestellungen vorhanden
$stmt = $pdo->prepare("SELECT COUNT(*) FROM order_field_values WHERE form_field_id = ?");
$stmt->execute([$field_id]);
if ($stmt->fetchColumn() > 0) {
    header('Location: fields.php?error=field_has_values');
    exit;
}

// Prüfen ob Feldwerte im Warenkorb vorhanden
$stmt = $pdo->prepare("SELECT COUNT(*) FROM cart_field_values WHERE form_field_id = ?");
$stmt->execute([$field_id]);
if ($stmt->fetchColumn() > 0) {
    header('Location: fields.php?error=field_has_cart_values');
    exit;
}

$stmt = $pdo->prepare("DELETE FROM form_fields WHERE id = ?");
$stmt->execute([$field_id]);

header('Location: fields.php?success=field_deleted');
exit;
