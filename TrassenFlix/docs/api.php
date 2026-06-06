<?php
session_start();
require_once '../includes/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$pageTitle = 'API & ICS Dokumentation';
include '../includes/header.php';
?>

<h1>API &amp; ICS Dokumentation</h1>
<p class="text-muted">Technische Referenz für den maschinellen Zugriff auf das <?= htmlspecialchars(APP_NAME) ?>-System.</p>

<div class="alert alert-info">
    Tokens werden auf der <a href="/auth/profile.php">Profilseite</a> generiert.
    Alle Tokens sind firmenbegrenzt – ein Token gewährt ausschließlich Zugriff auf Daten der eigenen Firma.
</div>

<nav class="mb-4">
    <strong>Inhalt:</strong>
    <a href="#auth" class="ms-3">Authentifizierung</a>
    <a href="#scoping" class="ms-3">Datenbegrenzung</a>
    <a href="#routes" class="ms-3">GET /api/routes</a>
    <a href="#my_orders" class="ms-3">GET /api/my_orders</a>
    <a href="#order_get" class="ms-3">GET /api/order</a>
    <a href="#order_post" class="ms-3">POST /api/order</a>
    <a href="#get_order" class="ms-3">GET /api/get_order</a>
    <a href="#create_order" class="ms-3">POST /api/create_order</a>
    <a href="#update_order" class="ms-3">PUT /api/update_order</a>
    <a href="#ics" class="ms-3">ICS Kalender-Feed</a>
</nav>

<hr>

<h2 id="auth">Authentifizierung</h2>
<p>Alle Endpunkte erwarten einen gültigen Token als URL-Parameter:</p>
<pre class="bg-light border rounded p-3"><code>?token=&lt;IHR_TOKEN&gt;</code></pre>
<table class="table table-bordered table-sm mb-3">
    <thead class="table-light"><tr><th>Token-Typ</th><th>Für wen</th><th>Endpunkte</th></tr></thead>
    <tbody>
        <tr>
            <td>API-Token</td>
            <td>Besteller, Planer, Admin</td>
            <td><code>/api/*</code></td>
        </tr>
        <tr>
            <td>ICS-Token</td>
            <td>Alle Rollen</td>
            <td><code>/calendar/ics.php</code></td>
        </tr>
    </tbody>
</table>
<p>Tokens können auf der <a href="/auth/profile.php">Profilseite</a> mit 1–12 Monaten Laufzeit generiert werden. 30 Tage vor Ablauf wird automatisch eine Erinnerungsmail versendet.</p>

<hr>

<h2 id="scoping">Datenbegrenzung (Firmenbegrenzung)</h2>
<p>Jeder Token ist an einen Benutzer einer Firma gebunden. Alle Endpunkte liefern und verarbeiten ausschließlich Daten der eigenen Firma. Besteller sehen nur ihre eigenen Bestellungen; Planer und Admins sehen alle Bestellungen der Firma.</p>

<hr>

<h2 id="routes">GET /api/routes.php – Strecken &amp; Orte</h2>
<p>Gibt alle Strecken zurück, für die der Token-Inhaber eine Berechtigung hat, inklusive der Orts-IDs. Dieser Endpunkt ist Ausgangspunkt für das Aufgeben einer Bestellung.</p>

<pre class="bg-light border rounded p-3"><code>GET <?= APP_URL ?>/api/routes.php?token=TOKEN</code></pre>

<h5>Beispielantwort</h5>
<pre class="bg-light border rounded p-3"><code>[
  {
    "id": 2,
    "name": "Ilztalbahn",
    "locations": [
      { "id": 10, "name": "Passau Hbf" },
      { "id": 11, "name": "Freyung" }
    ]
  }
]</code></pre>

<hr>

<h2 id="my_orders">GET /api/my_orders.php – Bestellungsliste</h2>
<p>Gibt eine Liste von Bestellungen zurück. Besteller sehen nur eigene Bestellungen, Planer/Admin alle Bestellungen der Firma.</p>

<pre class="bg-light border rounded p-3"><code>GET <?= APP_URL ?>/api/my_orders.php?token=TOKEN[&amp;status=angeboten][&amp;date_from=2025-06-01][&amp;date_to=2025-06-30][&amp;limit=50]</code></pre>

<table class="table table-bordered table-sm mb-3">
    <thead class="table-light"><tr><th>Parameter</th><th>Typ</th><th>Beschreibung</th></tr></thead>
    <tbody>
        <tr><td><code>status</code></td><td>string</td><td>Filter nach Status: <code>bestellt</code>, <code>bearbeitet</code>, <code>angeboten</code>, <code>angenommen</code>, <code>abgelehnt</code>, <code>storniert</code></td></tr>
        <tr><td><code>date_from</code></td><td>YYYY-MM-DD</td><td>Nur Bestellungen mit mindestens einem Verkehrstag ≥ diesem Datum</td></tr>
        <tr><td><code>date_to</code></td><td>YYYY-MM-DD</td><td>Nur Bestellungen mit erstem Verkehrstag ≤ diesem Datum</td></tr>
        <tr><td><code>limit</code></td><td>integer</td><td>Maximale Anzahl Ergebnisse (Standard: 50, max: 200)</td></tr>
    </tbody>
</table>

<h5>Beispielantwort</h5>
<pre class="bg-light border rounded p-3"><code>[
  {
    "id": 42,
    "route": "Ilztalbahn",
    "departure": "Passau Hbf",
    "arrival": "Freyung",
    "departure_time": "08:30",
    "arrival_time": "09:45",
    "train_number": 1234,
    "operation_dates": ["2025-06-01", "2025-06-08"],
    "rejected_dates": ["2025-06-08"],
    "current_status": "angeboten",
    "status_changed_at": "2025-05-20 14:00:00",
    "ordered_by": "max.mustermann",
    "created_at": "2025-05-01 10:00:00",
    "field_values": { "Bemerkung": "Sonderfahrt" }
  }
]</code></pre>

<hr>

<h2 id="order_get">GET /api/order.php – Einzelne Bestellung</h2>
<p>Gibt Details und den vollständigen Status-Verlauf einer Bestellung zurück.</p>

<pre class="bg-light border rounded p-3"><code>GET <?= APP_URL ?>/api/order.php?token=TOKEN&amp;id=42</code></pre>

<h5>Beispielantwort</h5>
<pre class="bg-light border rounded p-3"><code>{
  "id": 42,
  "route": "Ilztalbahn",
  "departure": "Passau Hbf",
  "arrival": "Freyung",
  "departure_time": "08:30",
  "arrival_time": "09:45",
  "train_number": 1234,
  "operation_dates": ["2025-06-01", "2025-06-08"],
  "rejected_dates": [],
  "ordered_by": "max.mustermann",
  "created_at": "2025-05-01 10:00:00",
  "field_values": { "Bemerkung": "Sonderfahrt" },
  "status_history": [
    { "status": "bestellt",  "changed_by": "max.mustermann", "changed_at": "2025-05-01 10:00:00", "comment": "" },
    { "status": "angeboten", "changed_by": "planer1",        "changed_at": "2025-05-10 09:00:00", "comment": "Zug 1234 bestätigt" }
  ]
}</code></pre>

<table class="table table-bordered table-sm">
    <thead class="table-light"><tr><th>HTTP-Code</th><th>Bedeutung</th></tr></thead>
    <tbody>
        <tr><td>403</td><td>Token ungültig/abgelaufen oder Besteller versucht fremde Bestellung abzurufen</td></tr>
        <tr><td>404</td><td>Bestellung nicht gefunden oder nicht zur eigenen Firma</td></tr>
    </tbody>
</table>

<hr>

<h2 id="order_post">POST /api/order.php – Bestellung aufgeben</h2>
<p>Legt eine neue Bestellung auf. Erfordert Bestell-Berechtigung (<code>can_order = 1</code>).</p>
<p>Strecken-IDs und Orts-IDs vorher über <a href="#routes"><code>GET /api/routes.php</code></a> ermitteln. Dynamische Formularfelder über <a href="#form_fields"><code>GET /api/form_fields.php</code></a>.</p>

<pre class="bg-light border rounded p-3"><code>POST <?= APP_URL ?>/api/order.php?token=TOKEN
Content-Type: application/json

{
  "route_id": 2,
  "departure_location_id": 10,
  "arrival_location_id": 11,
  "departure_time": "08:30",
  "arrival_time": "09:45",
  "operation_date": ["2025-06-01", "2025-06-08"],
  "train_number": 1234,
  "no_offer": false,
  "field_values": {
    "5": "Sonderfahrt"
  }
}</code></pre>

<table class="table table-bordered table-sm mb-3">
    <thead class="table-light"><tr><th>Feld</th><th>Typ</th><th>Pflicht</th><th>Beschreibung</th></tr></thead>
    <tbody>
        <tr><td><code>route_id</code></td><td>integer</td><td>Ja</td><td>Strecken-ID (aus <code>/api/routes.php</code>)</td></tr>
        <tr><td><code>departure_location_id</code></td><td>integer</td><td>Ja</td><td>Abfahrtsort-ID (aus <code>/api/routes.php</code>)</td></tr>
        <tr><td><code>arrival_location_id</code></td><td>integer</td><td>Ja</td><td>Ankunftsort-ID (aus <code>/api/routes.php</code>)</td></tr>
        <tr><td><code>departure_time</code></td><td>HH:MM</td><td>Ja</td><td>Abfahrtszeit</td></tr>
        <tr><td><code>arrival_time</code></td><td>HH:MM</td><td>Ja</td><td>Ankunftszeit</td></tr>
        <tr><td><code>operation_date</code></td><td>array oder JSON-String</td><td>Ja</td><td>Verkehrstage als Array von <code>YYYY-MM-DD</code>-Strings</td></tr>
        <tr><td><code>train_number</code></td><td>integer</td><td>Nein</td><td>Zugnummer</td></tr>
        <tr><td><code>no_offer</code></td><td>boolean</td><td>Nein</td><td><code>true</code> = Bestellung ohne Angebotswunsch</td></tr>
        <tr><td><code>field_values</code></td><td>object</td><td>Nein</td><td>Dynamische Felder: <code>{form_field_id: wert}</code></td></tr>
    </tbody>
</table>

<h5>Erfolgsantwort</h5>
<pre class="bg-light border rounded p-3"><code>HTTP 201
{
  "success": true,
  "order_id": 43,
  "status": "bestellt",
  "dates": ["2025-06-01", "2025-06-08"]
}</code></pre>

<table class="table table-bordered table-sm">
    <thead class="table-light"><tr><th>HTTP-Code</th><th>Bedeutung</th></tr></thead>
    <tbody>
        <tr><td>403</td><td>Keine Bestell-Berechtigung oder Strecke nicht freigegeben</td></tr>
        <tr><td>400</td><td>Pflichtfelder fehlen oder Ort gehört nicht zur Strecke</td></tr>
    </tbody>
</table>

<hr>

<h2>Formularfelder ermitteln</h2>
<p id="form_fields">Um die IDs für <code>field_values</code> zu erhalten, können Sie die Formularfelder direkt aus dem System ablesen oder auf Anfrage beim Firmen-Admin erfragen. Die IDs sind stabil und ändern sich nicht automatisch.</p>
<p>Die aktuellen Formularfelder dieser Installation:</p>
<?php
$fields = $pdo->query("SELECT id, label FROM form_fields ORDER BY field_order")->fetchAll();
if ($fields): ?>
<table class="table table-bordered table-sm">
    <thead class="table-light"><tr><th>ID</th><th>Bezeichnung</th></tr></thead>
    <tbody>
        <?php foreach ($fields as $f): ?>
        <tr><td><code><?= (int)$f['id'] ?></code></td><td><?= htmlspecialchars($f['label']) ?></td></tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php else: ?>
<p class="text-muted">Keine dynamischen Formularfelder konfiguriert.</p>
<?php endif; ?>

<hr>

<h2 id="get_order">GET /api/get_order.php – Verfügbarkeit prüfen <span class="badge bg-secondary">Planer/Admin</span></h2>
<p>Prüft, ob für eine Zugnummer + Verkehrstag bereits eine Bestellung der eigenen Firma existiert. Gibt <code>1</code> oder <code>0</code> zurück.</p>

<pre class="bg-light border rounded p-3"><code>GET <?= APP_URL ?>/api/get_order.php?token=TOKEN&amp;train_number=1234&amp;operation_date=2025-06-01</code></pre>

<hr>

<h2 id="create_order">POST /api/create_order.php – Bestellung anlegen <span class="badge bg-secondary">Planer/Admin</span></h2>
<p>Legt eine Bestellung mit beliebigem Status an (z.B. direkt als <code>angeboten</code> aus einem externen Dienstplan-System). Die <code>user_id</code> muss zur eigenen Firma gehören.</p>

<pre class="bg-light border rounded p-3"><code>POST <?= APP_URL ?>/api/create_order.php?token=TOKEN
Content-Type: application/json

{
  "user_id": 5,
  "route_id": 2,
  "departure_location_id": 10,
  "arrival_location_id": 11,
  "departure_time": "08:30",
  "arrival_time": "09:45",
  "operation_date": "[\"2025-06-01\"]",
  "train_number": 1234,
  "status": "bearbeitet"
}</code></pre>

<hr>

<h2 id="update_order">PUT /api/update_order.php – Bestellung aktualisieren <span class="badge bg-secondary">Planer/Admin</span></h2>
<p>Aktualisiert eine bestehende Bestellung anhand von Zugnummer + Verkehrstag (firmenbegrenzt).</p>

<pre class="bg-light border rounded p-3"><code>PUT <?= APP_URL ?>/api/update_order.php?token=TOKEN
Content-Type: application/json

{
  "operation_date": "2025-06-01",
  "train_number": 1234,
  "departure_time": "08:45"
}</code></pre>

<hr>

<h2 id="ics">ICS Kalender-Feed</h2>
<p>Liefert einen iCalendar-Feed aller Bestellungen der eigenen Firma mit Status <strong>bearbeitet</strong>. Kann direkt in Outlook, Google Calendar oder Apple Kalender abonniert werden.</p>

<pre class="bg-light border rounded p-3"><code>GET <?= APP_URL ?>/calendar/ics.php?token=ICS_TOKEN</code></pre>

<p>Der ICS-Token wird separat vom API-Token auf der <a href="/auth/profile.php">Profilseite</a> generiert. Nach einer Neu-Generierung müssen bestehende Kalender-Abonnements mit dem neuen Link aktualisiert werden.</p>

<?php include '../includes/footer.php'; ?>
