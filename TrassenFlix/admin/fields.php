<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/totp.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin'])) {
    header('Location: /auth/login.php');
    exit;
}

$fields = $pdo->query("SELECT * FROM form_fields ORDER BY field_order ASC")->fetchAll();

$typeLabels = [
    'text_single'     => 'Einzeiliger Text',
    'text_multi'      => 'Mehrzeiliger Text',
    'checkbox'        => 'Checkbox',
    'radio'           => 'Radio',
    'select_single'   => 'Dropdown (einfach)',
    'select_multiple' => 'Dropdown (mehrfach)',
    'combobox'        => 'Combobox (mit Suchfeld)',
    'date'            => 'Datum',
    'time'            => 'Zeit',
    'int'             => 'Ganzzahl',
    'float'           => 'Kommazahl',
];

$msg   = $_GET['success'] ?? '';
$error = $_GET['error']   ?? '';

$pageTitle = 'Formularfelder';
include '../includes/header.php';
?>

<div class="container my-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="mb-0">Formularfelder</h1>
        <a href="/admin/field_add.php" class="btn btn-primary">Neues Feld hinzufügen</a>
    </div>

    <?php if ($msg === 'field_deleted'): ?>
        <div class="alert alert-success">Feld gelöscht.</div>
    <?php elseif ($error === 'field_has_values'): ?>
        <div class="alert alert-danger">Das Feld kann nicht gelöscht werden, da es bereits in Bestellungen verwendet wird.</div>
    <?php elseif ($error === 'field_has_cart_values'): ?>
        <div class="alert alert-danger">Das Feld kann nicht gelöscht werden, da es noch im Warenkorb verwendet wird.</div>
    <?php endif; ?>

    <?php if (empty($fields)): ?>
        <div class="alert alert-info">Noch keine Formularfelder vorhanden.</div>
    <?php else: ?>
    <table class="table table-bordered table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th style="width:60px">Reihenf.</th>
                <th>Label</th>
                <th>Typ</th>
                <th>Pflichtfeld</th>
                <th class="text-end">Aktionen</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($fields as $f): ?>
            <tr>
                <td class="text-center"><?= (int)$f['field_order'] ?></td>
                <td><?= htmlspecialchars($f['label']) ?></td>
                <td><?= htmlspecialchars($typeLabels[$f['field_type']] ?? $f['field_type']) ?></td>
                <td><?= !empty($f['required']) ? '<span class="badge bg-warning text-dark">Ja</span>' : '<span class="text-muted">Nein</span>' ?></td>
                <td class="text-end text-nowrap">
                    <a href="/admin/edit_form_field.php?id=<?= (int)$f['id'] ?>" class="btn btn-sm btn-secondary">Bearbeiten</a>
                    <form method="post" action="/admin/field_delete.php" style="display:inline"
                          onsubmit="return confirm('Feld „<?= htmlspecialchars($f['label'], ENT_QUOTES) ?>" wirklich löschen?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="field_id" value="<?= (int)$f['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Löschen</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
