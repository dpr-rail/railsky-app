<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

$railskyActive = isRailskyActive($pdo);
$errors = [];
$success = '';

// POST-Handler: nur wenn kein Railsky
if (!$railskyActive && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['delete_id'])) {
        $delId = (int)$_POST['delete_id'];
        try {
            $pdo->prepare("DELETE FROM stop_types WHERE id = ? AND railsky_id IS NULL")->execute([$delId]);
            $success = 'Halttyp gelöscht.';
        } catch (\Exception $e) {
            $errors[] = 'Löschen fehlgeschlagen: ' . $e->getMessage();
        }
    } elseif (isset($_POST['save'])) {
        $edit_id    = (int)($_POST['edit_id'] ?? 0);
        $code       = trim($_POST['code'] ?? '');
        $name_de    = trim($_POST['name_de'] ?? '');
        $name_en    = trim($_POST['name_en'] ?? '') ?: null;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $is_active  = isset($_POST['is_active']) ? 1 : 0;

        if ($code === '') $errors[] = 'Code ist erforderlich.';
        if ($name_de === '') $errors[] = 'Name (DE) ist erforderlich.';

        if (empty($errors)) {
            try {
                if ($edit_id) {
                    $pdo->prepare("UPDATE stop_types SET code=?, name_de=?, name_en=?, sort_order=?, is_active=? WHERE id=?")
                        ->execute([$code, $name_de, $name_en, $sort_order, $is_active, $edit_id]);
                    $success = 'Halttyp aktualisiert.';
                } else {
                    $pdo->prepare("INSERT INTO stop_types (code, name_de, name_en, sort_order, is_active) VALUES (?,?,?,?,?)")
                        ->execute([$code, $name_de, $name_en, $sort_order, $is_active]);
                    $success = 'Halttyp angelegt.';
                }
            } catch (\Exception $e) {
                $errors[] = 'Speichern fehlgeschlagen: ' . $e->getMessage();
            }
        }
    }
}

// Bearbeiten-Modus
$edit = null;
if (!$railskyActive && isset($_GET['edit'])) {
    $editStmt = $pdo->prepare("SELECT * FROM stop_types WHERE id = ?");
    $editStmt->execute([(int)$_GET['edit']]);
    $edit = $editStmt->fetch();
}

$stopTypes = $pdo->query("SELECT * FROM stop_types ORDER BY sort_order ASC, id ASC")->fetchAll();

$pageTitle = 'Halttypen';
include '../includes/header.php';
?>

<div class="container my-4">
<div class="d-flex align-items-center justify-content-between mb-4">
    <h1 class="mb-0">Halttypen</h1>
</div>

<?php if ($railskyActive): echo railskyLockedBanner(); ?>
<p class="text-muted">Die Halttypen werden automatisch von Railsky synchronisiert und können hier nicht bearbeitet werden.</p>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php elseif ($success): ?>
  <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<?php if (!$railskyActive): ?>
<div class="card mb-4">
    <div class="card-header"><?= $edit ? 'Halttyp bearbeiten' : 'Neuen Halttyp anlegen' ?></div>
    <div class="card-body">
        <form method="post">
            <?= csrf_field() ?>
            <?php if ($edit): ?>
                <input type="hidden" name="edit_id" value="<?= (int)$edit['id'] ?>">
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-md-2">
                    <label class="form-label fw-semibold">Code *</label>
                    <input type="text" name="code" class="form-control" maxlength="20" required
                           value="<?= htmlspecialchars($edit['code'] ?? '') ?>">
                    <div class="form-text">z.B. Hp, beD, D</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Name (DE) *</label>
                    <input type="text" name="name_de" class="form-control" maxlength="255" required
                           value="<?= htmlspecialchars($edit['name_de'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Name (EN)</label>
                    <input type="text" name="name_en" class="form-control" maxlength="255"
                           value="<?= htmlspecialchars($edit['name_en'] ?? '') ?>">
                </div>
                <div class="col-md-1">
                    <label class="form-label fw-semibold">Sortierung</label>
                    <input type="number" name="sort_order" class="form-control" min="0" step="10"
                           value="<?= (int)($edit['sort_order'] ?? 0) ?>">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input type="checkbox" name="is_active" id="is_active" class="form-check-input"
                               <?= ($edit === null || !empty($edit['is_active'])) ? 'checked' : '' ?>>
                        <label for="is_active" class="form-check-label">Aktiv</label>
                    </div>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" name="save" class="btn btn-primary"><?= $edit ? 'Aktualisieren' : 'Anlegen' ?></button>
                <?php if ($edit): ?>
                    <a href="/admin/stop_types.php" class="btn btn-secondary">Abbrechen</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if (empty($stopTypes)): ?>
    <div class="alert alert-info">Noch keine Halttypen vorhanden.</div>
<?php else: ?>
<table class="table table-bordered table-hover align-middle">
    <thead class="table-light">
        <tr>
            <th>Code</th>
            <th>Name (DE)</th>
            <th>Name (EN)</th>
            <th>Sortierung</th>
            <th>Railsky-ID</th>
            <th>Status</th>
            <?php if (!$railskyActive): ?><th class="text-end">Aktionen</th><?php endif; ?>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($stopTypes as $st): ?>
        <tr>
            <td><code><?= htmlspecialchars($st['code']) ?></code></td>
            <td><?= htmlspecialchars($st['name_de']) ?></td>
            <td><?= htmlspecialchars($st['name_en'] ?? '–') ?></td>
            <td><?= (int)$st['sort_order'] ?></td>
            <td><?= $st['railsky_id'] ? (int)$st['railsky_id'] : '<span class="text-muted">–</span>' ?></td>
            <td>
                <?php if ($st['is_active']): ?>
                    <span class="badge bg-success">Aktiv</span>
                <?php else: ?>
                    <span class="badge bg-secondary">Inaktiv</span>
                <?php endif; ?>
            </td>
            <?php if (!$railskyActive): ?>
            <td class="text-end text-nowrap">
                <a href="/admin/stop_types.php?edit=<?= (int)$st['id'] ?>" class="btn btn-sm btn-secondary">Bearbeiten</a>
                <?php if (!$st['railsky_id']): ?>
                <form method="post" style="display:inline"
                      onsubmit="return confirm('Halttyp „<?= htmlspecialchars($st['code'], ENT_QUOTES) ?>" wirklich löschen?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="delete_id" value="<?= (int)$st['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Löschen</button>
                </form>
                <?php else: ?>
                    <button class="btn btn-sm btn-danger" disabled title="Von Railsky synchronisiert">Löschen</button>
                <?php endif; ?>
            </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
