<?php
require_once '../includes/db.php';

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$user_id    = $_SESSION['user_id'];
$company_id = $_SESSION['company_id'] ?? null;
$order_id   = (int)($_GET['order_id'] ?? 0);

if (!$order_id) {
    http_response_code(400);
    exit('Ungültige Anfrage.');
}

// Zugriffsprüfung: Admin darf alles, sonst nur eigene Firma
if (!empty($_SESSION['is_admin'])) {
    $check = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE id = ?");
    $check->execute([$order_id]);
} elseif ($company_id) {
    $check = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ? AND u.company_id = ?");
    $check->execute([$order_id, $company_id]);
} else {
    $check = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE id = ? AND user_id = ?");
    $check->execute([$order_id, $user_id]);
}

if (!$check->fetchColumn()) {
    http_response_code(403);
    exit('Kein Zugriff.');
}

// Einzelne Datei per ID
$file_id = (int)($_GET['file_id'] ?? 0);
// Optionaler Filter: type=customer → nur Kundenanhänge; type=planner → nur Planerdokumente
$type    = $_GET['type'] ?? '';

if ($file_id) {
    $stmt = $pdo->prepare("SELECT filename, original_name FROM order_files WHERE id = ? AND order_id = ?");
    $stmt->execute([$file_id, $order_id]);
    $files = $stmt->fetchAll();
} elseif ($type === 'customer') {
    $stmt = $pdo->prepare("SELECT filename, original_name FROM order_files WHERE order_id = ? AND uploaded_by = 'customer' ORDER BY uploaded_at");
    $stmt->execute([$order_id]);
    $files = $stmt->fetchAll();
} elseif ($type === 'planner') {
    $stmt = $pdo->prepare("SELECT filename, original_name FROM order_files WHERE order_id = ? AND uploaded_by IN ('planner','railsky') ORDER BY uploaded_at");
    $stmt->execute([$order_id]);
    $files = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT filename, original_name FROM order_files WHERE order_id = ? ORDER BY uploaded_at");
    $stmt->execute([$order_id]);
    $files = $stmt->fetchAll();
}

if (empty($files)) {
    http_response_code(404);
    exit('Keine Anhänge für diese Bestellung vorhanden.');
}

$mimeMap = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];

if (count($files) === 1) {
    // Einzelne Datei direkt ausliefern
    $f    = $files[0];
    $path = UPLOAD_DIR . $f['filename'];

    if (!file_exists($path)) {
        http_response_code(404);
        exit('Datei nicht gefunden.');
    }

    $ext  = strtolower(pathinfo($f['filename'], PATHINFO_EXTENSION));
    $mime = $mimeMap[$ext] ?? 'application/octet-stream';

    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . rawurlencode($f['original_name']) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

// Mehrere Dateien → ZIP
if (!class_exists('ZipArchive')) {
    http_response_code(500);
    exit('ZIP-Unterstützung auf dem Server nicht verfügbar.');
}

$zip     = new ZipArchive();
$tmpFile = tempnam(sys_get_temp_dir(), 'trassenflix_');

if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
    http_response_code(500);
    exit('ZIP konnte nicht erstellt werden.');
}

// Eindeutige Dateinamen im Archiv sicherstellen
$seen = [];
foreach ($files as $f) {
    $path = UPLOAD_DIR . $f['filename'];
    if (!file_exists($path)) continue;

    $archiveName = $f['original_name'];
    if (isset($seen[$archiveName])) {
        $seen[$archiveName]++;
        $base        = pathinfo($archiveName, PATHINFO_FILENAME);
        $ext         = pathinfo($archiveName, PATHINFO_EXTENSION);
        $archiveName = $base . '_' . $seen[$archiveName] . ($ext ? '.' . $ext : '');
    } else {
        $seen[$archiveName] = 1;
    }

    $zip->addFile($path, $archiveName);
}
$zip->close();

$zipName = 'Bestellung_' . $order_id . '_Unterlagen.zip';
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zipName . '"');
header('Content-Length: ' . filesize($tmpFile));
readfile($tmpFile);
unlink($tmpFile);
exit;
