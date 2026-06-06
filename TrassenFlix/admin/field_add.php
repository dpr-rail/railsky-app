<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';

session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

$nextOrder = 0;
$row = $pdo->query("SELECT MAX(field_order) AS max_order FROM form_fields")->fetch();
if ($row && $row['max_order'] !== null) {
    $nextOrder = (int)$row['max_order'] + 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = $_POST['name'] ?? '';
    $label = $_POST['label'] ?? '';
    $field_type = $_POST['field_type'] ?? 'text_single';
    $field_order = (int)($_POST['field_order'] ?? 0);
    $optionsRaw = $_POST['options'] ?? '';
    if (in_array($field_type, ['select_single', 'select_multiple', 'radio', 'combobox'])) {
        $optDec = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $optionsRaw))));
        $options = json_encode($optDec, JSON_UNESCAPED_UNICODE);
    } else {
        $options = null;
    }

    $required = isset($_POST['required']) ? 1 : 0;
    $stmt = $pdo->prepare("INSERT INTO form_fields (name, label, field_type, field_order, required, options) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $label, $field_type, $field_order, $required, $options]);
    header('Location: /admin/fields.php');
    exit;
}
?>
<?php include '../includes/header.php'; ?>
<h2>Formularfeld hinzufügen</h2>
<form method="post">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label for="name" class="form-label">Name</label>
    <input type="text" class="form-control" name="name" required />
  </div>
  <div class="mb-3">
    <label for="label" class="form-label">Label</label>
    <input type="text" class="form-control" name="label" required />
  </div>
  <div class="mb-3">
    <label for="field_type" class="form-label">Typ</label>
    <select name="field_type" class="form-select" onchange="document.getElementById('optionsField').style.display = (['select_single','select_multiple','radio','combobox'].includes(this.value)) ? 'block' : 'none';">
      <option value="text_single">Einzeiliger Text</option>
      <option value="text_multi">Mehrzeiliger Text</option>
      <option value="checkbox">Checkbox</option>
      <option value="radio">Radio</option>
      <option value="select_single">Dropdown (einfach)</option>
      <option value="select_multiple">Dropdown (mehrfach)</option>
      <option value="combobox">Combobox (Dropdown mit Suchfeld)</option>
      <option value="date">Datum</option>
      <option value="time">Zeit</option>
      <option value="int">Ganzzahl</option>
      <option value="float">Kommazahl</option>
    </select>
  </div>
  <div class="mb-3" id="optionsField" style="display:none">
    <label for="options" class="form-label">Optionen (eine pro Zeile)</label>
    <textarea class="form-control" name="options" rows="4"></textarea>
  </div>
  <div class="mb-3">
    <label for="field_order" class="form-label">Reihenfolge</label>
    <input type="number" class="form-control" name="field_order" value="<?= $nextOrder ?>" required />
  </div>
  <div class="mb-3 form-check">
    <input type="checkbox" class="form-check-input" name="required" id="required">
    <label class="form-check-label" for="required">Pflichtfeld</label>
  </div>
  <button type="submit" class="btn btn-primary">Speichern</button>
</form>
<hr />
<h4>Aktuelle Felder</h4>
<table class="table table-bordered">
  <thead>
    <tr><th>Label</th><th>Typ</th><th>Aktionen</th></tr>
  </thead>
  <tbody>
<?php
$fields = $pdo->query("SELECT * FROM form_fields ORDER BY field_order ASC")->fetchAll();
foreach ($fields as $field): ?>
  <tr>
    <td><?= htmlspecialchars($field['label']) ?></td>
    <td><?= htmlspecialchars($field['field_type']) ?></td>
    <td><a href="edit_form_field.php?id=<?= $field['id'] ?>" class="btn btn-sm btn-secondary">Bearbeiten</a></td>
  </tr>
<?php endforeach; ?>
  </tbody>
</table>
<?php include '../includes/footer.php'; ?>
