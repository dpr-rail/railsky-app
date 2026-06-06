<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

if (isRailskyActive($pdo)) {
    header('Location: /admin/routes.php?error=railsky_locked');
    exit;
}

$routeId = $_GET['route_id'] ?? null;
if (!$routeId) {
    die("Fehlende route_id.");
}

// Route prüfen
$stmt = $pdo->prepare("SELECT * FROM routes WHERE id = ?");
$stmt->execute([$routeId]);
$route = $stmt->fetch();
if (!$route) {
    die("Ungültige Strecke.");
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');

    if ($name === '') {
        $errors[] = "Der Ortsname darf nicht leer sein.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO route_locations (route_id, name) VALUES (?, ?)");
        $stmt->execute([$routeId, $name]);
        $success = true;
    }
}

$pageTitle = 'Ort hinzufügen';
include '../includes/header.php';
?>

<h1>Neuen Ort zu Strecke „<?= htmlspecialchars($route['name']) ?>“ hinzufügen</h1>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endforeach; ?>

<?php if ($success): ?>
  <div class="alert alert-success">Ort erfolgreich hinzugefügt.</div>
<?php endif; ?>

<form method="post">
    <div class="mb-3">
        <label for="name" class="form-label">Ortsname</label>
        <input type="text" class="form-control" name="name" id="name" required>
    </div>
    <button type="submit" class="btn btn-primary">Speichern</button>
    <a href="edit_route.php?id=<?= $routeId ?>" class="btn btn-secondary">Zurück zur Strecke</a>
</form>

<?php include '../includes/footer.php'; ?>

