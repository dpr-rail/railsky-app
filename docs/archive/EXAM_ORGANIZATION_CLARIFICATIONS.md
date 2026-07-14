# Exam Organization - Klarstellungen und Anpassungen

**Datum:** 2026-01-14
**Basis:** EXAM_ORGANIZATION_IMPLEMENTATION_PLAN.md

## Getroffene Entscheidungen

### 1. Externe Prüfer - Keine separate Tabelle
- ❌ **KEINE** separate `external_examiners` Tabelle
- ✅ Alle Prüfer (intern + extern) sind **Employees**
- ✅ Unterscheidung erfolgt NICHT im System
- ✅ Zusätzliche Infos (Firma, Qualifikation, etc.) → Bemerkungsfeld der Funktion

**Entfernte Tabellen:**
- `external_examiners`
- `external_examiner_qualifications`

**Entfernte Spalten:**
- `exam_schedule_examiners.external_examiner_id`
- `exam_assessment_approvals.external_examiner_id`

### 2. Prüfer-Berechtigung via Employee Function
- ✅ Neues Feld in `employee_functions`: `is_examiner_function` (boolean)
- ✅ `EmployeeFunctionAssignmentObserver` erweitert:
  - Bei Zuordnung einer Prüfer-Funktion → automatisch Examiner-Permissions
  - Bei Entfernung der letzten Prüfer-Funktion → Examiner-Permissions entziehen

**Observer-Logik:**
```php
class EmployeeFunctionAssignmentObserver
{
    public function created(EmployeeFunctionAssignment $assignment): void
    {
        // Existing TF function logic...

        // Check if this is an Examiner function
        if ($assignment->employeeFunction->is_examiner_function) {
            $employee = $assignment->employee;

            if ($employee->user) {
                // Grant Examiner permissions
                $employee->user->givePermissionTo([
                    'view_assigned_exams',
                    'create_exam_assessment',
                    'approve_exam_assessment',
                    'reject_exam_assessment',
                ]);
            }
        }
    }

    public function deleted(EmployeeFunctionAssignment $assignment): void
    {
        // Existing TF function logic...

        // Revoke Examiner permissions if no longer has examiner function
        if ($assignment->employeeFunction->is_examiner_function) {
            $employee = $assignment->employee;

            $stillHasExaminerFunction = EmployeeFunctionAssignment::where('employee_id', $employee->id)
                ->whereHas('employeeFunction', fn($q) => $q->where('is_examiner_function', true))
                ->exists();

            if (!$stillHasExaminerFunction && $employee->user) {
                $employee->user->revokePermissionTo([
                    'view_assigned_exams',
                    'create_exam_assessment',
                    'approve_exam_assessment',
                    'reject_exam_assessment',
                ]);
            }
        }
    }
}
```

### 3. Examiner Availability - Entfernt
- ❌ **KEINE** `examiner_availability` Tabelle
- ✅ Verfügbarkeit wird extern geklärt (Email/Telefon)
- ✅ Kein Verfügbarkeits-Tracking im System

**Entfernte Tabellen:**
- `examiner_availability`

**Entfernte Features:**
- Verfügbarkeitskalender
- Wiederkehrende Zeitslots
- Automatische Verfügbarkeits-Prüfung

### 4. Kalender-Integration
- ❌ **KEIN** iCal Export
- ❌ **KEINE** Synchronisation mit externen Kalendern
- ✅ Nur Kalender-**Ansichtsseite** im System (Liste/Grid der geplanten Prüfungen)

**Features:**
- Monatliche/Wöchentliche Ansicht
- Filter nach Prüfungstyp, Prüfer, Status
- Keine Export-Funktionalität

### 5. Visual Certificate Builder
- ✅ **Visueller Drag-and-Drop Builder gewünscht**
- ✅ Ähnlich wie Form Builder, aber für PDF-Layouts
- ✅ Geschätzte Zeit: +10-15 Stunden

**Features:**
- Drag & Drop Elemente: Text, Placeholder, Image, Table, Signature
- Live Preview
- Grid-basiertes Layout
- Responsive Größen

### 6. Certificate Number Format
- ✅ Format: `{PRÜFSTELLE}-{TYPE}-{YEAR}-{NUMBER}`
- ✅ Beispiel: `HH-TF-2025-0001`
- ✅ Prüfstellenkürzel in `system_settings` speichern

**Neue Spalte in system_settings:**
```php
Schema::table('system_settings', function (Blueprint $table) {
    $table->string('exam_authority_code', 10)->default('XX');
});
```

### 7. Assessment Approval Workflow
- ✅ **Dreistufiger Workflow gewünscht**:
  1. Lead Examiner erstellt Assessment (Status: `draft`)
  2. Co-Examiner bestätigen (Status: `pending_co_examiner_approval` → `co_examiner_approved`)
  3. Exam Organization Manager finalisiert (Status: `pending_manager_approval` → `finalized`)

### 8. Certificate Zusammenstellung
- ✅ **Manuell durch Exam Organization Manager**
- ✅ Manager wählt beim Erstellen aus, welche bestandenen Assessments zusammengefasst werden
- ✅ Keine automatische Regel pro Exam Type

**Workflow:**
1. Manager öffnet Certificate Generator
2. Wählt Kandidat aus
3. System zeigt alle finalisierten, bestandenen Assessments
4. Manager wählt Assessments aus (Multi-Select)
5. Wählt Certificate Template
6. System generiert PDF

### 9. PDF-Generierung Library
- ✅ **DomPDF verwenden** (bereits installiert: v3.1.1)
- ✅ Besser für visuellen Certificate Builder (CSS-basiert)
- ✅ TCPDF bleibt für bestehende Zusatzbescheinigungen

### 10. Prüfungs-Reminder Notifications
- ✅ **Automatische Reminder konfigurierbar durch Tenant-Admin**
- ✅ Einstellbar: Welche Reminder aktiv sind und wann sie verschickt werden

**Neue Spalten in system_settings:**
```php
Schema::table('system_settings', function (Blueprint $table) {
    $table->boolean('exam_reminder_enabled')->default(true);
    $table->json('exam_reminder_days')->nullable(); // [7, 1, 0] = 7 Tage, 1 Tag, am Prüfungstag
});
```

**Scheduled Command:**
```bash
php artisan exams:send-reminders
# Täglich ausführen, prüft welche Prüfungen in X Tagen stattfinden
```

### 11. Prüfungsergebnis-Benachrichtigung
- ✅ Kandidat wird **nach Manager-Finalisierung** benachrichtigt (Status: `finalized`)
- ✅ Tenant-Admin kann diese Benachrichtigung aktivieren/deaktivieren

**Neue Spalte in system_settings:**
```php
Schema::table('system_settings', function (Blueprint $table) {
    $table->boolean('exam_result_notification_enabled')->default(true);
});
```

### 12. Mobile App - Exam Organization
- ✅ **Kandidat**: Kann sich für Prüfung anmelden
- ✅ **Prüfer**: Können Niederschriften erstellen
- ❌ **KEIN** Approval Workflow in Mobile App
- ❌ **KEINE** Planung/Scheduling in Mobile App
- ❌ **KEINE** Zertifikatserstellung in Mobile App

**Mobile App Features:**
- Kandidat sieht verfügbare Prüfungsteile (basierend auf Eligibility)
- Kandidat füllt Anmeldeformular aus (inkl. File-Upload)
- Prüfer sieht zugewiesene Prüfungen
- Prüfer kann Assessment Draft erstellen (ohne Finalisierung)
- Offline-Funktionalität für Assessment Draft
- Sync zu Server nach Verbindung

## Datenmodell-Anpassungen

### Neue Migration: `add_is_examiner_function_to_employee_functions.php`
```php
Schema::table('employee_functions', function (Blueprint $table) {
    $table->boolean('is_examiner_function')->default(false);
});
```

### Neue Migration: `add_exam_settings_to_system_settings.php`
```php
Schema::table('system_settings', function (Blueprint $table) {
    // Certificate numbering
    $table->string('exam_authority_code', 10)->default('XX');

    // Reminders
    $table->boolean('exam_reminder_enabled')->default(true);
    $table->json('exam_reminder_days')->nullable(); // [7, 1, 0]

    // Notifications
    $table->boolean('exam_result_notification_enabled')->default(true);

    // Existing from plan
    $table->boolean('exam_conflict_detection_enabled')->default(true);
    $table->integer('exam_min_days_before_schedule')->default(14);
});
```

### Angepasste Tabelle: `exam_schedule_examiners`
```php
Schema::create('exam_schedule_examiners', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('exam_schedule_id');
    $table->unsignedBigInteger('employee_id'); // Nur noch Employees, keine external_examiner_id
    $table->enum('role', ['lead_examiner', 'co_examiner', 'observer'])->default('co_examiner');
    $table->boolean('is_available')->default(true);
    $table->timestamp('confirmed_at')->nullable();
    $table->timestamps();

    $table->foreign('exam_schedule_id')->references('id')->on('exam_schedules')->cascadeOnDelete();
    $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();
});
```

### Angepasste Tabelle: `exam_assessment_approvals`
```php
Schema::create('exam_assessment_approvals', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('exam_assessment_id');
    $table->unsignedBigInteger('examiner_id')->nullable(); // Employee (für Co-Examiner)
    $table->unsignedBigInteger('user_id')->nullable(); // User (für Manager approval)
    $table->enum('role', ['co_examiner', 'exam_organization_manager']);
    $table->enum('decision', ['approved', 'rejected']);
    $table->text('reason')->nullable();
    $table->timestamp('decided_at');
    $table->timestamps();

    $table->foreign('exam_assessment_id')->references('id')->on('exam_assessments')->cascadeOnDelete();
    $table->foreign('examiner_id')->references('id')->on('employees')->nullOnDelete();
    $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
});
```

## Services-Anpassungen

### ExamConflictDetectionService - Vereinfachung
- Entfernt: `checkExternalExaminerAvailability()`
- Entfernt: `checkExternalExaminerQualification()`
- Vereinfacht: Nur noch Employee-basierte Checks

### ExamCertificateGenerationService
- Certificate Number Format: `{exam_authority_code}-{TYPE}-{YEAR}-{NUMBER}`
- Prüfstellenkürzel aus `system_settings` laden

## Filament Resources/Pages

### Certificate Template Builder (Custom Page)
- Drag & Drop Interface
- Element-Palette: Text, Placeholder, Image, Table, Signature
- Canvas mit Grid
- Properties Panel für ausgewähltes Element
- Live Preview (HTML)
- Save/Load Template

### Exam Calendar View (Custom Page)
- Monatliche/Wöchentliche Ansicht
- Filter: Prüfungstyp, Prüfer, Status, Datum-Range
- Click auf Prüfung → Details Modal
- Keine Export-Funktionalität

### Tenant Settings - Exam Organization Section
- Prüfstellenkürzel
- Reminder-Einstellungen (aktivieren + Tage auswählen)
- Ergebnis-Benachrichtigung (aktivieren/deaktivieren)
- Konflikt-Erkennung (aktivieren/deaktivieren)
- Mindest-Tage vor Prüfung

## Zeitschätzung

**Ursprüngliche Schätzung:** 55-75 Stunden

**Anpassungen:**
- Externe Prüfer entfernt: -8 Stunden
- Verfügbarkeits-System entfernt: -6 Stunden
- Kalender-Integration vereinfacht: -3 Stunden
- Visual Certificate Builder: +10-15 Stunden
- Settings-Konfiguration: +2 Stunden

**Neue Schätzung:** 50-75 Stunden (ähnlich wie vorher, Komplexität anders verteilt)

## Integration mit Training Management

### Daten-Verlinkung
- `exam_registrations.training_assignment_id` → Optional FK zu `training_assignments`
- `exam_types.requires_training_completion` → Boolean
- `exam_types.required_training_content_types` → JSON Array
- `exam_types.min_completed_learning_units` → Integer

### Business Logic
- `ExamEligibilityService::checkTrainingRequirements()` prüft Training Progress
- `ExamConflictDetectionService::wasTrainerForCandidate()` prüft:
  - `training_content_learning_records` (trainer_employee_id)
  - `training_route_location_learning_records` (trainer_employee_id)

### Gemeinsame Features
- Feedback Forms mit File-Upload
- Notification Pattern (Mail + Database, ShouldQueue)
- Role: `Trainee` bekommt zusätzlich Exam-Permissions

## Mobile App API Endpoints

**Benötigt für Phase 5:**

### Candidate Endpoints
- `GET /api/v1/exam-types` - Verfügbare Prüfungstypen
- `GET /api/v1/exam-eligibility/{examTypeId}` - Eligibility Check
- `POST /api/v1/exam-registrations` - Anmeldung erstellen
- `GET /api/v1/my-exam-registrations` - Eigene Anmeldungen
- `POST /api/v1/exam-registrations/{id}/upload` - Dokument hochladen

### Examiner Endpoints
- `GET /api/v1/my-assigned-exams` - Zugewiesene Prüfungen
- `POST /api/v1/exam-assessments` - Assessment Draft erstellen
- `GET /api/v1/exam-assessment-forms/{examTypeId}` - Formular-Schema
- `POST /api/v1/exam-assessments/{id}/sync` - Offline-Draft synchronisieren
