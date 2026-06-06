<?php
require_once '../includes/db.php';
require_once '../includes/totp.php';

session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: ../auth/login.php');
    exit;
}

$id = $_GET['id'] ?? null;
$field = $pdo->prepare("SELECT * FROM form_fields WHERE id = ?");
$field->execute([$id]);
$field = $field->fetch();
if (!$field) { echo "Nicht gefunden"; exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
  $label = $_POST['label'] ?? '';
  $field_type = $_POST['field_type'] ?? 'text_single';
  $field_order = (int)($_POST['field_order'] ?? 0);
  if (in_array($field_type, ['select_single', 'select_multiple', 'radio', 'combobox'])) {
      $optRaw = trim($_POST['options'] ?? '');
      // Textarea-Inhalt: eine Option pro Zeile – NUR nach Zeilenumbrüchen splitten
      $optDec = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $optRaw))));
      $options = json_encode($optDec, JSON_UNESCAPED_UNICODE);
  } else {
      $options = null;
  }
  $required = isset($_POST['required']) ? 1 : 0;

  $stmt = $pdo->prepare("UPDATE form_fields SET label = ?, field_type = ?, field_order = ?, required = ?, options = ? WHERE id = ?");
  $stmt->execute([$label, $field_type, $field_order, $required, $options, $id]);
  header('Location: /admin/fields.php');
  exit;
}
?>
<?php include '../includes/header.php'; ?>
<div class="row">
  <div class="col-md-6">
    <h2>Formularfeld bearbeiten</h2>
    <form method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label for="label" class="form-label">Label</label>
        <input type="text" class="form-control" name="label" value="<?= htmlspecialchars($field['label']) ?>" required />
      </div>
      <div class="mb-3">
        <label for="field_type" class="form-label">Typ</label>
        <select name="field_type" class="form-select" onchange="document.getElementById('optionsField').style.display = (['select_single','select_multiple','radio','combobox'].includes(this.value)) ? 'block' : 'none';">
          <?php
            $types = ['text_single'=>'Einzeiliger Text','text_multi'=>'Mehrzeiliger Text','checkbox'=>'Checkbox','radio'=>'Radio','select_single'=>'Dropdown (einfach)','select_multiple'=>'Dropdown (mehrfach)','combobox'=>'Combobox (Dropdown mit Suchfeld)','date'=>'Datum','time'=>'Zeit','int'=>'Ganzzahl','float'=>'Kommazahl'];
            foreach ($types as $key => $label): ?>
            <option value="<?= $key ?>" <?= $key == $field['field_type'] ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3" id="optionsField" style="<?= in_array($field['field_type'], ['select_single','select_multiple','radio','combobox']) ? '' : 'display:none' ?>">
        <label for="options" class="form-label">Optionen (eine pro Zeile)</label>
        <?php
          $optRaw = trim($field['options'] ?? '');
          $optDec = null;

          if ($optRaw !== '') {
              // 1) Normales JSON-Array
              $tmp = json_decode($optRaw, true);
              if (is_array($tmp)) {
                  $optDec = $tmp;
              }
              // 2) Doppelt-kodiert: JSON-String der ein JSON-Array enthält
              elseif (is_string($tmp)) {
                  $tmp2 = json_decode($tmp, true);
                  if (is_array($tmp2)) $optDec = $tmp2;
              }
              // 3) Malformed JSON (Zeilen wie ["A"\n"B"\n"C"):
              //    Jede Zeile einzeln parsen – quoted oder unquoted
              if ($optDec === null) {
                  $lines = preg_split('/\r\n|\r|\n/', $optRaw);
                  $parsed = [];
                  foreach ($lines as $line) {
                      $line = trim($line, " \t,[]");   // [ ] und Kommas am Rand entfernen
                      if ($line === '') continue;
                      // Quoted string → Anführungszeichen + JSON-Escapes auflösen
                      if ($line[0] === '"' && substr($line, -1) === '"') {
                          $val = json_decode($line, true);
                          $parsed[] = is_string($val) ? $val : trim($line, '"');
                      } else {
                          $parsed[] = $line;
                      }
                  }
                  if (!empty($parsed)) $optDec = $parsed;
              }
          }

          $optText = ($optDec !== null)
              ? implode("\n", array_filter(array_map('trim', $optDec)))
              : $optRaw;
        ?>
        <textarea class="form-control" name="options" rows="4"><?= htmlspecialchars($optText) ?></textarea>
      </div>
      <div class="mb-3">
        <label for="field_order" class="form-label">Reihenfolge</label>
        <input type="number" class="form-control" name="field_order" value="<?= (int)$field['field_order'] ?>" required />
      </div>
      <div class="mb-3 form-check">
        <input type="checkbox" class="form-check-input" name="required" id="required"
               <?= !empty($field['required']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="required">Pflichtfeld</label>
      </div>
      <button type="submit" class="btn btn-primary">Aktualisieren</button>
    </form>
  </div>
  <div class="col-md-6">
    <h4>Aktuelle Felder</h4>
    <table class="table table-bordered">
      <thead>
        <tr><th>Label</th><th>Typ</th><th>Aktionen</th></tr>
      </thead>
      <tbody>
      <?php
      $fields = $pdo->query("SELECT * FROM form_fields ORDER BY field_order ASC")->fetchAll();
      foreach ($fields as $f): ?>
        <tr>
          <td><?= htmlspecialchars($f['label']) ?></td>
          <td><?= htmlspecialchars($f['field_type']) ?></td>
          <td><a href="edit_form_field.php?id=<?= $f['id'] ?>" class="btn btn-sm btn-secondary">Bearbeiten</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
