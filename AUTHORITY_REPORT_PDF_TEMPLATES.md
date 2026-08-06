# Authority Report PDF Templates Documentation

## Übersicht

Für Behördenmeldungen an das Eisenbahn-Bundesamt gemäß Triebfahrzeugführerscheinverordnung (TfV)
werden PDFs primär durch Befüllen hochgeladener AcroForm-PDF-Vorlagen erzeugt (`pdftk`). Ist keine
Vorlage hinterlegt oder `pdftk` nicht installiert, wird stattdessen ein Blade-Template über TCPDF
gerendert.

## Ablauf der PDF-Generierung (`AuthorityReportPdfService::generatePdf()`)

1. `getTemplateInfo()` liest je nach `$report->report_type` das passende, über die Filament-Seite
   `AuthorityReportSettingResource` hochgeladene PDF-Formular (`AuthorityReportSetting::employment_declaration_template`
   / `competence_check_template` / `certificate_proof_template`) sowie die zugehörige Feld-Zuordnung
   (`*_field_mapping`, konfigurierbar über die `PdfFieldMapper`-Livewire-Komponente).
2. Ist ein Template hinterlegt und `pdftk` installiert, befüllt `fillWithPdftk()` das PDF-Formular
   direkt. Die Platzhalter-Daten liefert `prepareDataContext()`.
3. Ist kein Template hinterlegt oder fehlt `pdftk`, rendert `fallbackToHtmlGeneration()` eines der
   unten dokumentierten Blade-Templates über TCPDF.

## Verfügbare Blade-Templates (TCPDF-Fallback)

### 1. Erklärung zu Beschäftigungen (Template 2)
**Datei**: `resources/views/pdf/employment-declaration.blade.php`
**Verwendung**: Meldung von Beginn oder Ende der Beschäftigung als Triebfahrzeugführer
**Rechtsgrundlage**: § 13 Abs. 1 TfV
**Seitenanzahl**: 2

#### Report Types:
- `employment_start` - Beginn des Beschäftigungsverhältnisses (Erteilung einer Zusatzbescheinigung)
- `employment_end` - Ende des Beschäftigungsverhältnisses (Zusatzbescheinigung wurde eingezogen)

#### Benötigte Daten:
```php
$employee           // Employee Model
$drivingLicense     // DrivingLicense Model (erste Lizenz des Mitarbeiters)
$functionAssignment // EmployeeFunctionAssignment Model
$tenant             // Settings Model (aktuelle Installation)
$contactPerson      // User Model (einreichende Person)
$reportType         // 'employment_start' oder 'employment_end'
```

#### Formular-Inhalt Seite 1:
- Header mit Bundesadler-Logo
- Kontaktdaten Eisenbahn-Bundesamt
- Hinweise zur Beschäftigungsmeldung
- Triebfahrzeugführer-Daten:
  - Nachname, Vorname
  - Triebfahrzeugführerschein-Nummer (DE + Nummer)
  - Aktuelle Wohnanschrift (optional bei Änderung)

#### Formular-Inhalt Seite 2:
- Checkbox: Beginn oder Ende der Beschäftigung
- Unternehmensdaten (EVU):
  - Name, Adresse, PLZ/Ort
  - Postfach (optional)
- Ansprechperson im Unternehmen:
  - Name, Telefon, Handy, Fax, E-Mail
- Angaben zum Einreichenden
- Unterschrift und Datum

---

### 2. Überprüfung der Fachkenntnisse (Template 3)
**Datei**: `resources/views/pdf/competence-check-declaration.blade.php`
**Verwendung**: Bestätigung der regelmäßigen Überprüfung der Fachkenntnisse
**Rechtsgrundlage**: § 11 Abs. 1 i.V.m. § 5 Abs. 1 S. 1 Nr. 5 TfV
**Seitenanzahl**: 2

#### Benötigte Daten:
```php
$employee       // Employee Model
$drivingLicense // DrivingLicense Model
$execution      // EmployeeMonitoringEventExecution Model
$tenant         // Settings Model
$submitter      // User Model (einreichende Person)
```

#### Formular-Inhalt Seite 1:
- Header mit Bundesadler-Logo
- Kontaktdaten Eisenbahn-Bundesamt
- Hinweis zur Verwendung als Anlage zum Antrag
- Triebfahrzeugführer-Daten (wie Template 2)

#### Formular-Inhalt Seite 2:
- Bestätigung der regelmäßigen Überprüfung
- Datum der letzten Überprüfung
- Angaben zum Einreichenden:
  - Ansprechperson im EVU
  - Unternehmen, Name, Vorname
- Unterschrift mit Unternehmensstempel

---

## Template 4 (`certificate-proof.blade.php`) — nicht in Verwendung

Das Template existiert im Code, wird aber nirgends aufgerufen:

- `AuthorityReport` kennt keinen `TYPE_CERTIFICATE_PROOF`-Typ (nur `TYPE_EMPLOYMENT_START`,
  `TYPE_EMPLOYMENT_END`, `TYPE_COMPETENCE_CHECK`, `TYPE_INFORMAL`), und das Auswahlformular in
  `AuthorityReportResource` bietet `certificate_proof` nicht an. Der Pfad ist über die UI unerreichbar.
- Die Feldreferenzen im Template stimmen nicht mit dem aktuellen Schema überein
  (`$certificate->class_a`/`$certificate->class_b`/`$employee->photo_path`/`$employee->signature_path`
  statt der tatsächlichen Felder `has_class_a`, `class_b_type` auf `AdditionalCertificate` bzw.
  `passport_photo` auf `Employee`).
- Der `'certificate_proof'`-Case in `getTemplateInfo()` sowie die
  `certificate_proof_template`/`certificate_proof_field_mapping`-Felder in `AuthorityReportSetting`
  existieren nur als Vorbereitung für den Fall, dass `AuthorityReport` künftig um
  `TYPE_CERTIFICATE_PROOF` erweitert wird.

**Die tatsächliche Zusatzbescheinigungs-Erzeugung läuft komplett getrennt** über
`App\Services\AdditionalCertificateServiceNew` (Spatie Browsershot, HTML-Template
`resources/pdf-templates/zb-vorderseite.html`, absolute Positionierung passend zum offiziellen
EBA-Formular) und `App\Http\Controllers\AdditionalCertificateController`
(`generate`/`generatePreview`/`print`-Routen), verknüpft mit den "Vorschau"/"Ausstellen"-Buttons in
`AdditionalCertificateResource`. Diese Implementierung nutzt die korrekten Feldnamen — dort
ansetzen, nicht bei `certificate-proof.blade.php` / `generateCertificateProofHtml()`.

---

## Platzhalter-Kontext (`prepareDataContext()`)

Die Methode baut ein verschachteltes Array, das sowohl von `fillWithPdftk()` (AcroForm-Feldnamen)
als auch von den Blade-Fallback-Templates konsumiert wird. Kategorien:

- `employee` (Legacy, für Abwärtskompatibilität) sowie granular: `employee_basic`,
  `employee_address`, `employee_employment`
- `tenant` — Name, `company_type` (EVU/EIU, siehe unten), Adresse
- `operating_unit` — aus der aktiven Funktionszuordnung des Mitarbeiters
- `driving_license`, `additional_certificate`
- `qualifications_vehicles` / `qualifications_infrastructure` — Qualifikationen des Mitarbeiters,
  getrennt nach `competenceType->additional_certificate_section` ("Fahrzeuge"/"Infrastruktur"),
  jeweils als einfache Liste, mit letzter Prüfung, mit nächster Prüfung und als Volltabelle
- `report`, `function_assignment`, `execution`
- `submitter`, `contact_person`
- `conditional` — z. B. `employment_status` ("Beginn"/"Ende") abgeleitet aus `employee->exit_date`

### EVU/EIU-Bestimmung (`determineCompanyType()`)

Der `tenant.company_type`-Platzhalter wird aus den aktiven Modulen der Installation ermittelt:

```php
$hasPersonnel && $hasInfrastructure => 'EVU/EIU',
$hasInfrastructure => 'EIU',
default => 'EVU',
```

`personal_management` steht für den EVU-Anteil, `infrastructure_module` für den EIU-Anteil; sind
beide aktiv, ergibt sich `'EVU/EIU'`.

---

## CSS-Richtlinien für den TCPDF-Fallback-Pfad

Gelten nur für die per `writeHTML()` gerenderten Blade-Templates, nicht für das AcroForm-Befüllen.

### TCPDF-kompatibles CSS:

✅ **Unterstützt:**
- `font-family`, `font-size`, `font-weight`, `font-style`
- `color`, `background-color`
- `border`, `border-top/right/bottom/left`, `border-collapse`
- `margin`, `padding`
- `width`, `height`, `min-height`, `max-width`
- `text-align`, `vertical-align`, `line-height`
- `display: inline-block`, `float: left/right`
- `page-break-after: always` (für Seitenumbrüche)
- `@page { margin: ... }` (für Seitenränder)

❌ **Nicht unterstützt:**
- Flexbox (`display: flex`)
- CSS Grid (`display: grid`)
- `position: absolute/fixed` (eingeschränkt)
- Transform, Transition, Animation
- Media Queries (außer `@page`)
- Moderne CSS-Funktionen (calc, var, etc.)

### Best Practices:

1. **Tabellen für Layout verwenden** statt Flexbox/Grid
2. **Inline-Block + Float** für nebeneinander liegende Elemente
3. **Border-Collapse** für saubere Tabellen-Rahmen
4. **Page-Break-After** für manuelle Seitenumbrüche
5. **Absolute Maßeinheiten** (mm, pt) statt relative (em, rem)

---

## Verwendung im Filament Resource

### AuthorityReportResource.php

```php
Actions\Action::make('preview_pdf')
    ->label('PDF Vorschau')
    ->icon('heroicon-o-eye')
    ->color('info')
    ->url(function (AuthorityReport $record) {
        $pdfService = app(\App\Services\AuthorityReportPdfService::class);
        $pdfPath = $pdfService->generatePdf($record, Auth::user());
        $record->update(['pdf_path' => $pdfPath]);
        return route('authority-report.download-pdf', $record);
    })
    ->openUrlInNewTab()
    ->visible(fn (AuthorityReport $record) => !$record->is_sent && $record->is_formal),
```

---

## Debugging & Testing

### Syntax-Check der Templates:

```bash
# Service-Datei prüfen
php -l app/Services/AuthorityReportPdfService.php

# Blade-Templates auf Syntax-Fehler prüfen (wird beim Rendering geprüft)
# Fehler erscheinen im Browser oder in storage/logs/laravel.log
```

### PDF-Generierung testen:

```bash
php artisan tinker

$report = App\Models\AuthorityReport::first();
$user = App\Models\User::first();
$service = app(App\Services\AuthorityReportPdfService::class);

# PDF generieren
$path = $service->generatePdf($report, $user);
echo "PDF gespeichert unter: " . storage_path('app/' . $path);
```

### Häufige Fehler:

1. **"Call to undefined method"**: Blade-Variablen nicht definiert → Prüfe compact() in Service
2. **"Trying to access property on null"**: Null-Safety fehlt → `?->` oder `??` verwenden
3. **Leeres PDF**: `SetAutoPageBreak(false)` vergessen → Templates handhaben Umbrüche selbst
4. **Falsches Layout**: TCPDF unterstützt kein Flexbox → Tabellen verwenden
5. **AcroForm bleibt leer**: `pdftk` nicht installiert oder Feld-Mapping unvollständig →
   `PdftkFormFillerService::isPdftkInstalled()` prüfen, Mapping über `PdfFieldMapper` kontrollieren

---

## Versionierung

- **Template 2 (Employment Declaration)**: Version 2024-11-06
- **Template 3 (Competence Check)**: Version 2024-08-08
- **Template 4 (Certificate Proof)**: Keine Versionsnummer (EU-Standard), aktuell ungenutzt

Versionsnummern müssen bei Änderungen der offiziellen Formulare aktualisiert werden.

---

## Anhang: Rechtliche Grundlagen

- **TfV (Triebfahrzeugführerscheinverordnung)**:
  - § 5 Abs. 1-3: Meldepflichten bei Beschäftigung/Überprüfung
  - § 11 Abs. 1: Regelmäßige Überprüfung der Fachkenntnisse
  - § 13 Abs. 1: Meldungen an Eisenbahn-Bundesamt

- **EU-Richtlinie 2007/59/EG**:
  - Zertifizierung von Triebfahrzeugführern
  - Zusatzbescheinigungen (Complementary Certificates)

- **Eisenbahn-Bundesamt**:
  - Referat 34 / Triebfahrzeugführerscheinstelle
  - Heinemannstr. 6, 53175 Bonn
