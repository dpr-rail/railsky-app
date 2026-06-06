<?php
require_once 'includes/db.php';
session_start();

$s = getSettings($pdo);
$content = $s['disclaimer'] ?? '';

if ($content === '') {
    http_response_code(404);
    $pageTitle = 'Disclaimer';
    include 'includes/header.php';
    echo '<div class="alert alert-info">Kein Disclaimer hinterlegt.</div>';
    include 'includes/footer.php';
    exit;
}

$pageTitle = 'Disclaimer';
include 'includes/header.php';
?>

<h1 class="mb-4">Disclaimer</h1>
<div class="card">
    <div class="card-body" style="white-space: pre-wrap;"><?= htmlspecialchars($content) ?></div>
</div>

<?php include 'includes/footer.php'; ?>
