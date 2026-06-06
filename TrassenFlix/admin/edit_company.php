<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

if (isRailskyActive($pdo)) {
    header('Location: /admin/companies.php?error=railsky_locked');
    exit;
}

$companyId = $_GET['id'] ?? null;
if (!$companyId) {
    header('Location: index.php');
    exit;
}

$errors = [];
$success = false;

// Firma laden
$stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ?");
$stmt->execute([$companyId]);
$company = $stmt->fetch();
if (!$company) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
        $errors[] = 'Firmenname darf nicht leer sein.';
    } else {
        // Prüfen ob Name bereits existiert
        $stmt = $pdo->prepare("SELECT id FROM companies WHERE name = ? AND id != ?");
        $stmt->execute([$name, $companyId]);
        if ($stmt->fetch()) {
            $errors[] = 'Firmenname existiert bereits.';
        }
    }
    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE companies SET name = ? WHERE id = ?");
        $stmt->execute([$name, $companyId]);
        $success = true;
        // Neu laden zum Anzeigen der geänderten Werte
        $stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ?");
        $stmt->execute([$companyId]);
        $company = $stmt->fetch();
    }
}

$pageTitle = 'Firma bearbeiten';
include '../includes/header.php';
?>

<h1>Firma bearbeiten</h1>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endforeach; ?>

<?php if ($success): ?>
  <div class="alert alert-success">Änderungen gespeichert.</div>
<?php endif; ?>

<form method="post">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label for="name" class="form-label">Firmenname</label>
    <input type="text" name="name" id="name" class="form-control" required value="<?= htmlspecialchars($company['name']) ?>" />
  </div>
  <button class="btn btn-primary">Speichern</button>
  <a href="/admin/companies.php" class="btn btn-secondary">Zurück</a>
</form>

<?php include '../includes/footer.php'; ?>

