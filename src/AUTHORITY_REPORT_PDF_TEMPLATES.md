# Authority Report PDF Templates Documentation

## Übersicht

Das System verwendet Blade-Templates zur Generierung von offiziellen Behördenmeldungen gemäß Triebfahrzeugführerscheinverordnung (TfV). Alle Templates entsprechen den offiziellen Formularen des Eisenbahn-Bundesamts.

## Verfügbare Templates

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
$tenant            // Tenant Model (aktueller Mandant)
$contactPerson     // User Model (einreichende Person)
$reportType        // 'employment_start' oder 'employment_end'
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
$tenant         // Tenant Model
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

### 3. Nachweis der Zusatzbescheinigung (Template 4)
**Datei**: `resources/views/pdf/certificate-proof.blade.php`
**Verwendung**: Offizieller Nachweis einer erteilten Zusatzbescheinigung
**Rechtsgrundlage**: EU-Richtlinie 2007/59/EG
**Seitenanzahl**: 2

#### Benötigte Daten:
```php
$employee       // Employee Model
$certificate    // AdditionalCertificate Model
$drivingLicense // DrivingLicense Model
$tenant         // Tenant Model
$isEVU          // Boolean (true = Verkehrsunternehmen, false = Infrastrukturunternehmen)
$vehicles       // Array of vehicles (Beschreibung, Hinweise)
$infrastructure // Array of infrastructure (Beschreibung, Hinweise)
```

#### Certificate Model Requirements:
```php
// AdditionalCertificate muss folgende Felder haben:
$certificate->class_a              // Boolean
$certificate->class_b              // String: 'B', 'B1', 'B2' oder null
$certificate->additional_info      // Text: Zusätzliche Angaben
$certificate->restrictions         // Text: Einschränkungen
$certificate->language_skills      // JSON: [{"language": "DE", "level": "C1"}, ...]
$certificate->issue_date           // Date: Ausstellungsdatum
```

#### Formular-Inhalt Seite 1:
- Header mit EU-Flagge
- Arbeitgeber/Auftraggeber:
  - Checkbox: EVU oder EIU
  - Unternehmensname, Adresse, Land
- Inhaber:
  - Passfoto (35mm x 45mm)
  - Triebfahrzeugführerschein-Nummer (einzelne Boxen)
  - Vorname, Name, Geburtsort, Geburtsdatum
  - Staatsangehörigkeit
  - Unterschrift
- Klasse: A (mit Subklassen), B (B/B1/B2)
- Zusätzliche Angaben (Freitext)
- Einschränkungen (Freitext)
- Sprachkenntnisse (formatierte Liste)

#### Formular-Inhalt Seite 2:
- Fahrzeuge-Tabelle (8 Zeilen):
  - Beschreibung | Hinweise
- Infrastruktur-Tabelle (12 Zeilen):
  - Beschreibung | Hinweise
- Datum ab dem keine Fahrzeuge mehr geführt werden
- Ausstellende Organisationseinheit
- Kontaktdaten (Adresse, Telefon, Fax, E-Mail)
- Ausstellungsdatum
- Unterschrift (Aussteller)

---

## Integration im AuthorityReportPdfService

### Service-Methode: `generatePdf()`

```php
public function generatePdf(AuthorityReport $report, User $user): string
{
    $html = match ($report->report_type) {
        AuthorityReport::TYPE_EMPLOYMENT_START,
        AuthorityReport::TYPE_EMPLOYMENT_END
            => $this->generateEmploymentDeclarationHtml($report, $user),

        AuthorityReport::TYPE_COMPETENCE_CHECK
            => $this->generateCompetenceCheckDeclarationHtml($report, $user),

        default => throw new \Exception('PDF generation not supported'),
    };

    // TCPDF-Konfiguration
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(20, 20, 20);
    $pdf->SetAutoPageBreak(false); // Templates handhaben Seitenumbrüche selbst

    $pdf->writeHTML($html, true, false, true, false, '');

    // Speichern unter: storage/app/authority-reports/{tenant_id}/{filename}.pdf
    return "authority-reports/{$tenantId}/{$filename}";
}
```

### Private Helper-Methoden:

```php
private function generateEmploymentDeclarationHtml(AuthorityReport $report, User $user): string
{
    // Bereitet Daten vor und rendert employment-declaration.blade.php
}

private function generateCompetenceCheckDeclarationHtml(AuthorityReport $report, User $user): string
{
    // Bereitet Daten vor und rendert competence-check-declaration.blade.php
}

private function generateCertificateProofHtml(AuthorityReport $report, User $user): string
{
    // Bereitet Daten vor und rendert certificate-proof.blade.php
    // HINWEIS: Noch nicht in generatePdf() integriert
}
```

---

## CSS-Richtlinien für PDF-Templates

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

---

## Zukunft: Template 4 Integration

Der `generateCertificateProofHtml()` ist bereits implementiert, aber noch nicht in `generatePdf()` integriert.

### TODO für vollständige Integration:

1. ✅ Template 4 erstellt (`certificate-proof.blade.php`)
2. ✅ Service-Methode implementiert (`generateCertificateProofHtml()`)
3. ❌ **Match-Statement erweitern** in `generatePdf()`:
   ```php
   AuthorityReport::TYPE_CERTIFICATE_PROOF
       => $this->generateCertificateProofHtml($report, $user),
   ```
4. ❌ **Vehicles/Infrastructure-Daten** aus AdditionalCertificate laden:
   - Fahrzeug-Kompetenzen auslesen
   - Infrastruktur-Kompetenzen auslesen
   - Als Array formatieren für Template

5. ❌ **EVU/EIU-Bestimmung** aus Tenant-Einstellungen:
   ```php
   $isEVU = $tenant->type === 'railway_undertaking'; // oder ähnlich
   ```

---

## Versionierung

- **Template 2 (Employment Declaration)**: Version 2024-11-06
- **Template 3 (Competence Check)**: Version 2024-08-08
- **Template 4 (Certificate Proof)**: Keine Versionsnummer (EU-Standard)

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

---

**Stand**: 2025-01-04
**Autor**: RailSky Development Team
