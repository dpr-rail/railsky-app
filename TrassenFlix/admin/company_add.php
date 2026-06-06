<?php
require_once '../includes/db.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

if (isRailskyActive($pdo)) {
    header('Location: /admin/companies.php?error=railsky_locked');
    exit;
}

$error = '';
$name = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');

    if ($name === '') {
        $error = 'Firmenname darf nicht leer sein.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO companies (name) VALUES (:name)");
        $stmt->execute(['name' => $name]);
        header('Location: companies.php');
        exit;
    }
}

$pageTitle = 'Firma hinzufügen';
include '../includes/header.php';
?>

<h1>Neue Firma hinzufügen</h1>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="name" class="form-label">Firmenname</label>
        <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($name) ?>" required>
    </div>
    <button type="submit" class="btn btn-primary">Speichern</button>
    <a href="/admin/companies.php" class="btn btn-secondary">Abbrechen</a>
</form>

<?php include '../includes/footer.php'; ?>

