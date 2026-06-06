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

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name          = trim($_POST['name']     ?? '');
    $docs_url      = trim($_POST['docs_url'] ?? '');
    $locationNames = $_POST['location_name'] ?? [];

    if ($name === '') {
        $errors[] = 'Der Streckenname darf nicht leer sein.';
    }

    foreach ($locationNames as $locName) {
        if (trim($locName) === '') {
            $errors[] = 'Alle Ortsnamen müssen ausgefüllt sein.';
            break;
        }
    }

    if (empty($errors)) {
        // Strecke anlegen
        $stmt = $pdo->prepare("INSERT INTO routes (name, docs_url) VALUES (?, ?)");
        $stmt->execute([$name, $docs_url ?: null]);
        $routeId = $pdo->lastInsertId();

        // Orte anlegen
        $stmtInsert = $pdo->prepare("INSERT INTO route_locations (route_id, name) VALUES (?, ?)");
        foreach ($locationNames as $locName) {
            $locName = trim($locName);
            if ($locName !== '') {
                $stmtInsert->execute([$routeId, $locName]);
            }
        }

        $success = true;

        // Formularfelder zurücksetzen
        $name = '';
        $locationNames = [];
    }
}

$pageTitle = 'Neue Strecke anlegen';
include '../includes/header.php';
?>

<h1>Neue Strecke anlegen</h1>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endforeach; ?>

<?php if ($success): ?>
    <div class="alert alert-success">Strecke wurde erfolgreich angelegt.</div>
<?php endif; ?>

<form method="post">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="name" class="form-label">Streckenname</label>
        <input type="text" id="name" name="name" class="form-control" value="<?= htmlspecialchars($name ?? '') ?>" required>
    </div>

    <div class="mb-3">
        <label for="docs_url" class="form-label">Link zu betrieblichen Unterlagen <span class="text-muted fw-normal">(optional)</span></label>
        <input type="url" id="docs_url" name="docs_url" class="form-control"
               value="<?= htmlspecialchars($docs_url ?? '') ?>"
               placeholder="https://…">
        <div class="form-text">Wird den Bestellern als Direktlink angeboten.</div>
    </div>

    <h2>Orte der Strecke</h2>
    <div id="locations-container">
        <?php
        // Wenn es schon Ortsnamen aus POST gibt, anzeigen, sonst 1 leeres Feld
        $existing = $locationNames ?? [''];
        foreach ($existing as $locName): ?>
            <div class="mb-2 d-flex align-items-center location-entry">
                <input type="hidden" name="location_id[]" value="">
                <input type="text" name="location_name[]" class="form-control me-2" value="<?= htmlspecialchars($locName) ?>" required placeholder="Ort eingeben">
                <button type="button" class="btn btn-danger btn-sm remove-location">-</button>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Leeres Template für neue Orte -->
    <div class="mb-2 d-flex align-items-center location-entry" style="display:none;">
        <input type="hidden" name="location_id[]" value="">
        <input type="text" name="location_name[]" class="form-control me-2" value="" required placeholder="Neuer Ort">
        <button type="button" class="btn btn-danger btn-sm remove-location">-</button>
    </div>

    <button type="button" id="add-location" class="btn btn-secondary mb-3">Ort hinzufügen</button>

    <br>
    <button type="submit" class="btn btn-primary">Strecke anlegen</button>
    <a href="/admin/routes.php" class="btn btn-secondary">Zur Streckenliste</a>
</form>

<script>
document.getElementById('add-location').addEventListener('click', function() {
    const container = document.getElementById('locations-container');
    const template = container.querySelector('.location-entry[style*="display:none"]');
    const clone = template.cloneNode(true);
    clone.style.display = 'flex';
    clone.querySelector('input[type=text]').value = '';
    container.appendChild(clone);
});

document.getElementById('locations-container').addEventListener('click', function(e) {
    if(e.target.classList.contains('remove-location')) {
        const entry = e.target.closest('.location-entry');
        if(entry) {
            entry.remove();
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>

