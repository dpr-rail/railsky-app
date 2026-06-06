<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

$errors  = [];
$values  = ['name'=>'','url_template'=>'','method'=>'POST','events'=>[],'bearer_token'=>'','is_active'=>1];

$allEvents = [
    'order.placed'    => 'Neue Bestellung eingegangen',
    'order.modified'  => 'Bestellung geändert',
    'order.cancelled' => 'Bestellung storniert',
    'offer.accepted'  => 'Angebot angenommen',
    'offer.rejected'  => 'Angebot abgelehnt',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $values['name']         = trim($_POST['name']         ?? '');
    $values['url_template'] = trim($_POST['url_template'] ?? '');
    $values['method']       = in_array($_POST['method'] ?? '', ['POST','GET']) ? $_POST['method'] : 'POST';
    $values['events']       = array_intersect($_POST['events'] ?? [], array_keys($allEvents));
    $values['bearer_token'] = trim($_POST['bearer_token'] ?? '');
    $values['is_active']    = isset($_POST['is_active']) ? 1 : 0;

    if ($values['name'] === '')         $errors[] = 'Name ist erforderlich.';
    if ($values['url_template'] === '') $errors[] = 'URL ist erforderlich.';
    if (empty($values['events']))       $errors[] = 'Mindestens ein Event muss ausgewählt sein.';

    if (empty($errors)) {
        $pdo->prepare("
            INSERT INTO webhooks (name, url_template, method, events, bearer_token, is_active, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ")->execute([
            $values['name'], $values['url_template'], $values['method'],
            implode(',', $values['events']),
            $values['bearer_token'] ?: null,
            $values['is_active'],
        ]);
        header('Location: webhooks.php?success=saved');
        exit;
    }
}

$pageTitle = 'Neuen Webhook anlegen';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Neuen Webhook anlegen</h1>
    <a href="webhooks.php" class="btn btn-outline-secondary btn-sm">← Zurück</a>
</div>

<?php foreach ($errors as $e): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<?php include '_webhook_form.php'; ?>

<?php include '../includes/footer.php'; ?>
