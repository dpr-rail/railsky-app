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

$routeId = $_GET['id'] ?? null;
if (!$routeId) {
    header('Location: index.php');
    exit;
}

// Route laden
$stmt = $pdo->prepare("SELECT * FROM routes WHERE id = ?");
$stmt->execute([$routeId]);
$route = $stmt->fetch();
if (!$route) {
    header('Location: index.php');
    exit;
}

$errors = [];
$success = false;

// Aktuelle route_locations laden
$stmt = $pdo->prepare("SELECT * FROM route_locations WHERE route_id = ? ORDER BY id ASC");
$stmt->execute([$routeId]);
$routeLocations = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name     = trim($_POST['name']     ?? '');
    $docs_url = trim($_POST['docs_url'] ?? '');
    // Alle Orte kommen als Arrays
    $locationIds = $_POST['location_id'] ?? []; // z.B. ['12', '', '15'] (leerer String = neuer Eintrag)
    $locationNames = $_POST['location_name'] ?? []; // z.B. ['Ort A', 'Neu Ort', 'Ort B']

    if ($name === '') {
        $errors[] = 'Der Streckenname darf nicht leer sein.';
    }

    // Validieren Orte
    foreach ($locationNames as $idx => $locName) {
        if (trim($locName) === '') {
            $errors[] = 'Alle Ortsnamen müssen ausgefüllt sein.';
            break;
        }
    }

    if (empty($errors)) {
        // Route updaten
        $stmt = $pdo->prepare("UPDATE routes SET name = ?, docs_url = ? WHERE id = ?");
        $stmt->execute([$name, $docs_url ?: null, $routeId]);

        // Orte verarbeiten
        // 1) Ermitteln, welche IDs aktuell in DB sind
        $existingLocationIds = array_column($routeLocations, 'id');

        // 2) Neue/aktuelle Orte speichern, alte löschen, neue hinzufügen
        $idsToKeep = [];
        foreach ($locationIds as $idx => $locId) {
            $locName = trim($locationNames[$idx]);
            if ($locId !== '' && in_array($locId, $existingLocationIds)) {
                // Update existierender Ort
                $stmt = $pdo->prepare("UPDATE route_locations SET name = ? WHERE id = ?");
                $stmt->execute([$locName, $locId]);
                $idsToKeep[] = $locId;
            } elseif ($locId === '') {
                // Neuer Ort anlegen
                $stmt = $pdo->prepare("INSERT INTO route_locations (route_id, name) VALUES (?, ?)");
                $stmt->execute([$routeId, $locName]);
                $idsToKeep[] = $pdo->lastInsertId();
            }
        }

        // 3) Löschen, was nicht mehr vorhanden ist
        $idsToDelete = array_diff($existingLocationIds, $idsToKeep);
        if (count($idsToDelete) > 0) {
            $in = implode(',', array_fill(0, count($idsToDelete), '?'));
            $stmt = $pdo->prepare("DELETE FROM route_locations WHERE id IN ($in)");
            $stmt->execute($idsToDelete);
        }

        $success = true;

        // Daten neu laden
        $stmt = $pdo->prepare("SELECT * FROM routes WHERE id = ?");
        $stmt->execute([$routeId]);
        $route = $stmt->fetch();

        $stmt = $pdo->prepare("SELECT * FROM route_locations WHERE route_id = ? ORDER BY id ASC");
        $stmt->execute([$routeId]);
        $routeLocations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$pageTitle = 'Strecke bearbeiten';
include '../includes/header.php';
?>

<h1>Strecke bearbeiten</h1>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endforeach; ?>

<?php if ($success): ?>
    <div class="alert alert-success">Änderungen gespeichert.</div>
<?php endif; ?>

<form method="post">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="name" class="form-label">Streckenname</label>
        <input type="text" id="name" name="name" class="form-control" value="<?= htmlspecialchars($route['name']) ?>" required>
    </div>

    <div class="mb-3">
        <label for="docs_url" class="form-label">Link zu betrieblichen Unterlagen <span class="text-muted fw-normal">(optional)</span></label>
        <input type="url" id="docs_url" name="docs_url" class="form-control"
               value="<?= htmlspecialchars($route['docs_url'] ?? '') ?>"
               placeholder="https://…">
        <div class="form-text">Wird den Bestellern als Direktlink angeboten.</div>
    </div>

    <h2>Orte der Strecke</h2>
    <div id="locations-container">
        <?php foreach ($routeLocations as $i => $loc): ?>
        <div class="mb-2 d-flex align-items-center location-entry">
            <input type="hidden" name="location_id[]" value="<?= (int)$loc['id'] ?>">
            <input type="text" name="location_name[]" class="form-control me-2" value="<?= htmlspecialchars($loc['name']) ?>" required>
            <button type="button" class="btn btn-danger btn-sm remove-location">-</button>
        </div>
        <?php endforeach; ?>

        <!-- Leeres Template für neue Orte -->
        <div class="mb-2 d-flex align-items-center location-entry" style="display:none;">
            <input type="hidden" name="location_id[]" value="">
            <input type="text" name="location_name[]" class="form-control me-2" value="" required placeholder="Neuer Ort">
            <button type="button" class="btn btn-danger btn-sm remove-location">-</button>
        </div>
    </div>

    <button type="button" id="add-location" class="btn btn-secondary mb-3">Ort hinzufügen</button>

    <br>
    <button type="submit" class="btn btn-primary">Speichern</button>
    <a href="/admin/routes.php" class="btn btn-secondary">Zurück zur Streckenliste</a>
</form>

<script>
document.getElementById('add-location').addEventListener('click', function() {
    const container = document.getElementById('locations-container');
    const template = container.querySelector('.location-entry[style*="display:none"]');
    const clone = template.cloneNode(true);
    clone.style.display = 'flex';
    // Felder leeren
    clone.querySelector('input[type=hidden]').value = '';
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

