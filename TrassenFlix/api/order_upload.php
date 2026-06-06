<?php
session_start();
require_once '../includes/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Validate order_id (passed as form field)
$orderId = $_POST['order_id'] ?? null;
if (!$orderId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing order_id']);
    exit;
}

// Validate order belongs to user
$stmt = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, $userId]);
if (!$stmt->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'No permission for this order']);
    exit;
}

// Check file upload
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['file'];

// Validate file size
if ($file['size'] > UPLOAD_MAX_SIZE) {
    http_response_code(400);
    echo json_encode(['error' => 'Datei zu groß. Maximum: ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . ' MB']);
    exit;
}

// Validate file extension against whitelist
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, UPLOAD_ALLOWED, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Dateityp nicht erlaubt. Erlaubt: ' . implode(', ', UPLOAD_ALLOWED)]);
    exit;
}

// Validate MIME type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
$allowedMimes = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];
if (!isset($allowedMimes[$ext]) || $mime !== $allowedMimes[$ext]) {
    http_response_code(400);
    echo json_encode(['error' => 'Dateityp stimmt nicht mit Inhalt überein.']);
    exit;
}

$uploadDir = UPLOAD_DIR;
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

// Generate safe unique filename (no original name in filesystem)
$filename = 'order_' . $orderId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
$target = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $target)) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not save uploaded file']);
    exit;
}

// Optional: save file info to DB linked to order
$stmt = $pdo->prepare("INSERT INTO order_files (order_id, filename, original_name, uploaded_by, uploaded_at) VALUES (?, ?, ?, 'customer', NOW())");
$stmt->execute([$orderId, $filename, $file['name']]);

echo json_encode(['message' => 'File uploaded successfully', 'filename' => $filename]);

