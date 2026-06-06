<?php
/**
 * Gemeinsames Formular-Partial für webhook_add.php und webhook_edit.php.
 * Erwartet: $values (array), $allEvents (array), optional $webhook_id (int).
 */
$isEdit = isset($webhook_id) && $webhook_id;
$action = $isEdit ? 'webhook_edit.php?id=' . $webhook_id : 'webhook_add.php';

$placeholders = [
    '{event}'           => 'Ereignisname (z.B. order.placed)',
    '{order_id}'        => 'Bestellungs-ID',
    '{status}'          => 'Aktueller Status',
    '{train_number}'    => 'Zugnummer',
    '{route}'           => 'Streckenname',
    '{departure}'       => 'Abfahrtsort',
    '{arrival}'         => 'Ankunftsort',
    '{departure_time}'  => 'Abfahrtszeit HH:MM',
    '{arrival_time}'    => 'Ankunftszeit HH:MM',
    '{operation_dates}' => 'Verkehrstage, kommasepariert',
    '{ordered_by}'      => 'Benutzername des Bestellers',
    '{company}'         => 'Firmenname',
];
?>

<form method="post" action="<?= htmlspecialchars($action) ?>">
    <?= csrf_field() ?>

    <div class="row g-4">
        <div class="col-lg-7">

            <div class="mb-3">
                <label class="form-label fw-bold">Name *</label>
                <input type="text" name="name" class="form-control"
                       value="<?= htmlspecialchars($values['name']) ?>"
                       placeholder="z.B. Slack #bestellungen" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Methode</label>
                <div class="d-flex gap-3">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="method" id="method_post" value="POST"
                               <?= $values['method'] === 'POST' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="method_post">POST (JSON-Body)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="method" id="method_get" value="GET"
                               <?= $values['method'] === 'GET' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="method_get">GET (nur URL)</label>
                    </div>
                </div>
            </div>

            <div class="mb-1">
                <label class="form-label fw-bold">Webhook-URL *</label>
                <input type="url" name="url_template" id="url_template" class="form-control font-monospace"
                       value="<?= htmlspecialchars($values['url_template']) ?>"
                       placeholder="https://hooks.beispiel.de/webhook?order={order_id}" required>
                <div class="form-text">Platzhalter werden beim Auslösen durch echte Werte ersetzt. Klicken Sie einen Platzhalter an, um ihn einzufügen.</div>
            </div>

            <!-- Platzhalter-Buttons -->
            <div class="mb-3 mt-2 d-flex flex-wrap gap-1">
                <?php foreach ($placeholders as $ph => $desc): ?>
                <button type="button" class="btn btn-outline-secondary btn-sm py-0 ph-insert"
                        data-ph="<?= htmlspecialchars($ph) ?>"
                        title="<?= htmlspecialchars($desc) ?>">
                    <code><?= htmlspecialchars($ph) ?></code>
                </button>
                <?php endforeach; ?>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Bearer Token <span class="text-muted fw-normal">(optional)</span></label>
                <input type="text" name="bearer_token" class="form-control font-monospace"
                       value="<?= htmlspecialchars($values['bearer_token'] ?? '') ?>"
                       placeholder="Ihr API-Schlüssel / Secret">
                <div class="form-text">Wird als <code>Authorization: Bearer …</code> Header gesendet.</div>
            </div>

            <div class="mb-3 form-check">
                <input type="checkbox" name="is_active" id="is_active" class="form-check-input"
                       <?= $values['is_active'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="is_active">Webhook aktiv</label>
            </div>

        </div>

        <div class="col-lg-5">
            <fieldset class="border rounded p-3">
                <legend class="float-none w-auto px-2 fw-bold fs-6">Events *</legend>
                <p class="text-muted small mb-2">Bei welchen Ereignissen soll dieser Webhook ausgelöst werden?</p>
                <?php foreach ($allEvents as $ev => $label): ?>
                <div class="form-check mb-2">
                    <input type="checkbox" class="form-check-input"
                           name="events[]" value="<?= htmlspecialchars($ev) ?>"
                           id="ev_<?= str_replace('.','_',$ev) ?>"
                           <?= in_array($ev, $values['events']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="ev_<?= str_replace('.','_',$ev) ?>">
                        <code class="small"><?= htmlspecialchars($ev) ?></code>
                        <br><span class="text-muted small"><?= htmlspecialchars($label) ?></span>
                    </label>
                </div>
                <?php endforeach; ?>
            </fieldset>

            <div class="mt-3 border rounded p-3 bg-light small">
                <strong>POST-Body (Beispiel):</strong>
                <pre class="mb-0 small">{
  "event":           "order.placed",
  "order_id":        42,
  "status":          "bestellt",
  "train_number":    1234,
  "route":           "Ilztalbahn",
  "departure":       "Passau Hbf",
  "arrival":         "Freyung",
  "departure_time":  "08:30",
  "arrival_time":    "09:45",
  "operation_dates": ["2025-06-01"],
  "ordered_by":      "max.mustermann",
  "company":         "Musterfirma GmbH",
  "timestamp":       "2025-05-03T10:00:00Z"
}</pre>
            </div>
        </div>
    </div>

    <div class="mt-3">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save me-1"></i><?= $isEdit ? 'Speichern' : 'Webhook anlegen' ?>
        </button>
        <a href="webhooks.php" class="btn btn-outline-secondary ms-2">Abbrechen</a>
    </div>
</form>

<script>
document.querySelectorAll('.ph-insert').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var field = document.getElementById('url_template');
        var ph    = this.dataset.ph;
        var pos   = field.selectionStart ?? field.value.length;
        field.value = field.value.slice(0, pos) + ph + field.value.slice(field.selectionEnd ?? pos);
        field.focus();
        field.setSelectionRange(pos + ph.length, pos + ph.length);
    });
});
</script>
