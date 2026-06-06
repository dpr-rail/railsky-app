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

$locationId = $_GET['id'] ?? null;
if (!$locationId) {
    die("Fehlende ID.");
}

// Ort & Route laden
$stmt = $pdo->prepare("SELECT rl.*, r.name as route_name FROM route_locations rl JOIN routes r ON rl.route_id = r.id WHERE rl.id = ?");
$stmt->execute([$locationId]);
$location = $stmt->fetch();

if (!$location) {
    die("Ort nicht gefunden.");
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');

    if ($name === '') {
        $errors[] = "Der Ortsname darf nicht leer sein.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE route_locations SET name = ? WHERE id = ?");
        $stmt->execute([$name, $locationId]);
        $success = true;

        // Reload location
        $stmt = $pdo->prepare("SELECT rl.*, r.name as route_name FROM route_locations rl JOIN routes r ON rl.route_id = r.id WHERE rl.id = ?");
        $stmt->execute([$locationId]);
        $location = $stmt->fetch();
    }
}

$pageTitle = 'Ort bearbeiten';
include '../includes/header.php';
?>

<h1>Ort „<?= htmlspecialchars($location['name']) ?>“ bearbeiten (Strecke: <?= htmlspecialchars($location['route_name']) ?>)</h1>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endforeach; ?>

<?php if ($success): ?>
  <div class="alert alert-success">Änderungen gespeichert.</div>
<?php endif; ?>

<form method="post">
    <div class="mb-3">
        <label for="name" class="form-label">Ortsname</label>
        <input type="text" class="form-control" name="name" id="name" value="<?= htmlspecialchars($location['name']) ?>" required>
    </div>
    <button type="submit" class="btn btn-primary">Speichern</button>
    <a href="edit_route.php?id=<?= $location['route_id'] ?>" class="btn btn-secondary">Zurück zur Strecke</a>
</form>

<?php include '../includes/footer.php'; ?>

