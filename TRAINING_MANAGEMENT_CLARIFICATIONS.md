# Training Management - Klarstellungen und Anpassungen

**Datum:** 2026-01-14
**Basis:** TRAINING_MANAGEMENT_IMPLEMENTATION_PLAN.md

## Getroffene Entscheidungen

### 1. Employee Functions & Trainer-Berechtigung
- ✅ Feld `is_driver_function` existiert bereits in `employee_functions`
- ✅ Bei Zuordnung einer TF-Funktion → automatisch Trainer-Permissions via `EmployeeFunctionAssignmentObserver`

### 2. User Model Felder
- ✅ `employee_id` (FK) existiert bereits in `users`
- ✅ `must_change_password` (boolean) existiert bereits in `users`
- ✅ Automatische User-Erstellung für Trainees via `TrainingAssignmentObserver`

### 3. Employee Email-Adressen
- ✅ `employees.email` existiert und ist nullable
- ✅ Annahme: Alle Mitarbeiter haben Email-Adressen
- ❌ Keine temporären Emails wie `@temp.railsky.local`

### 4. Mobile App
- ✅ Flutter App wird nach Backend/Frontend entwickelt
- ✅ Reihenfolge: Backend → Frontend → Mobile

### 5. Unterschriften
- ✅ Interne Trainer: Button-Bestätigung (keine Unterschrift)
- ✅ Externe Trainer: Unterschrift erforderlich (wie in Monitoring Events)
- ✅ Signature Pad Pattern aus Monitoring Events wiederverwenden

### 6. Training Routes & Locations
- ✅ **KEIN Bezug zu RailML Infrastructure**
- ✅ Separate Tabellen `training_routes` und `training_locations`
- ✅ Vereinfachte Ausbildungs-Strecken/Orte (nicht 1:1 RailML)

### 7. Multiple Training Assignments
- ✅ Ein Azubi kann **mehrere aktive Assignments gleichzeitig** haben
- ✅ Dashboard muss Auswahl/Übersicht aller aktiven Assignments anzeigen
- ✅ Nicht nur `->firstOrFail()`, sondern alle aktiven Assignments anzeigen

### 8. Notification-System
- ✅ Existiert bereits (siehe `UpcomingPriceChangeNotification`, `EventPlannedNotification`)
- ✅ Pattern: `implements ShouldQueue`, Dual-Channel `['mail', 'database']`
- ✅ Queue-System: `QUEUE_CONNECTION=database`
- ✅ Mail: `MAIL_MAILER=log` (Development), später SMTP

### 9. Training Manager Zugriffskontrolle **[WICHTIG: NEUE ANFORDERUNG]**
- ✅ Training Manager sehen nur Azubis für **zugeordnete Funktionen**
- ✅ Beispiel: TM A sieht nur Tf-Azubis, TM B sieht nur Kundenbetreuer-Azubis
- ✅ Ein TM kann mehrere Funktionen zugeordnet haben

**Zusätzliche Implementierung erforderlich:**
- ✅ Neues Feld in `training_assignments`: `target_function_id` (FK zu `employee_functions`)
- ✅ Neue Pivot-Tabelle: `training_manager_function_assignments`
  - Spalten: `id`, `user_id` (oder `employee_id`), `employee_function_id`, `timestamps`
- ✅ Tenant-Admin Seite: Zuordnung Training Manager ↔ Funktionen
- ✅ Dashboard-Filter: Training Manager sieht nur Assignments mit `target_function_id` in seinen zugeordneten Funktionen

### 10. Feedback Forms - File Upload
- ✅ File-Upload Feldtyp wird benötigt
- ✅ Feldtypen: Text, Textarea, Number, Date, Time, Likert, Checkbox, Select, Radio, **File**
- ✅ Speicherung hochgeladener Dateien im Storage
- ✅ Anzeige/Download in Preview

## Datenmodell-Anpassungen

### Neue Migration: `add_target_function_to_training_assignments.php`
```php
Schema::table('training_assignments', function (Blueprint $table) {
    $table->unsignedBigInteger('target_function_id')->nullable();
    $table->foreign('target_function_id')->references('id')->on('employee_functions')->nullOnDelete();
});
```

### Neue Migration: `create_training_manager_function_assignments_table.php`
```php
Schema::create('training_manager_function_assignments', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('user_id'); // Training Manager User
    $table->unsignedBigInteger('employee_function_id'); // Funktion (z.B. "Triebfahrzeugführer")
    $table->timestamps();

    $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
    $table->foreign('employee_function_id')->references('id')->on('employee_functions')->cascadeOnDelete();

    $table->unique(['user_id', 'employee_function_id'], 'tm_function_unique');
});
```

### Feedback Form Schema Erweiterung
```php
// In feedback_forms.schema JSON:
{
    "key": "proof_document",
    "type": "file",
    "label": "Nachweis hochladen",
    "required": false,
    "allowed_extensions": ["pdf", "jpg", "png"],
    "max_size_mb": 5
}
```

## Filament Resources/Pages

### Training Manager Function Assignment Resource
- **Zweck**: Tenant-Admin ordnet Training Managern Funktionen zu
- **Navigation**: Admin → Training Management → Training Manager Zuordnungen
- **Form**: Select Training Manager (User mit TrainingManager Role) + Multi-Select Funktionen

### Training Manager Dashboard Filter
```php
// In TrainingManagerDashboard.php
$assignedFunctions = auth()->user()->trainingManagerFunctionAssignments
    ->pluck('employee_function_id')
    ->toArray();

$assignments = TrainingAssignment::whereIn('target_function_id', $assignedFunctions)
    ->where('status', 'active')
    ->get();
```

## Zeitschätzung

**Ursprüngliche Schätzung:** 45-65 Stunden

**Zusätzliche Anforderungen:**
- Training Manager Zugriffskontrolle: +3-4 Stunden
- File-Upload in Feedback Forms: +2-3 Stunden
- Multiple Assignments Dashboard: +1-2 Stunden

**Neue Schätzung:** 51-74 Stunden
