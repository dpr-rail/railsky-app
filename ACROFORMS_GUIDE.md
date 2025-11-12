# AcroForms Template-System für Behördenmeldungen

## Übersicht

Das System verwendet **PDF-Vorlagen mit AcroForms** (ausfüllbare PDF-Formularfelder), um Behördenmeldungen zu generieren. Der Tenant-Admin lädt die Vorlagen hoch und definiert, welche Formularfelder mit welchen Mitarbeiterdaten gefüllt werden sollen.

## Vorteile gegenüber HTML-Generierung

✅ **Layout bleibt 1:1 erhalten** - Keine Abweichungen vom Original-Design
✅ **Einfachere Wartung** - Behörde ändert Formular? Nur neue PDF hochladen
✅ **Weniger Code** - Kein komplexes TCPDF-Layout nachbauen
✅ **Schneller** - PDF-Manipulation ist schneller als komplette Neuerstellung
✅ **Mandantenfähig** - Jeder Tenant kann seine eigenen Vorlagen hochladen

## Wie erstelle ich ein AcroForms-PDF?

### Option 1: Adobe Acrobat Pro (Empfohlen)

1. **PDF öffnen** in Adobe Acrobat Pro
2. **Werkzeuge → Formular vorbereiten** wählen
3. **Formularfelder hinzufügen**:
   - Textfeld erstellen
   - Feldname vergeben (z.B. `employee_name`)
   - Position und Größe anpassen
4. **Für alle Felder wiederholen**
5. **Speichern** als PDF mit Formularfeldern

### Option 2: LibreOffice Writer (Kostenlos)

1. **Dokument erstellen** in LibreOffice Writer
2. **Ansicht → Symbolleisten → Formular-Steuerelemente** aktivieren
3. **Textfelder einfügen**:
   - Textfeld-Steuerelement einfügen
   - Rechtsklick → Steuerelementfeld
   - Name vergeben (z.B. `employee_name`)
4. **Als PDF exportieren**:
   - Datei → Exportieren als PDF
   - ✅ "PDF-Formular erstellen" aktivieren

### Option 3: PDFtk (Command Line)

```bash
# Leeres PDF mit Formularfeldern erstellen
pdftk input.pdf dump_data_fields > fields.txt
# Bearbeiten von fields.txt
pdftk input.pdf fill_form fields.txt output output.pdf
```

## Feld-Mapping konfigurieren

Nach dem Upload der Vorlage im System (`http://evu-zehnhausen.localhost:8000/admin/authority-report-settings`) müssen Sie das **Feld-Mapping** als JSON definieren:

### Beispiel: Beschäftigungserklärung

```json
{
  "employee_name": "{{employee.full_name}}",
  "employee_first_name": "{{employee.first_name}}",
  "employee_last_name": "{{employee.last_name}}",
  "employee_number": "{{employee.employee_number}}",
  "birth_date": "{{employee.birth_date}}",
  "birth_place": "{{employee.birth_place}}",
  "nationality": "{{employee.nationality_code}}",
  "tenant_name": "{{tenant.name}}",
  "license_number": "{{driving_license.license_number}}",
  "license_issue_date": "{{driving_license.issue_date}}",
  "license_expiry_date": "{{driving_license.expiry_date}}",
  "function_start_date": "{{function_assignment.start_date}}",
  "contact_name": "{{contact_person.name}}",
  "contact_email": "{{contact_person.email}}",
  "report_date": "{{report.created_at}}"
}
```

### Beispiel: Fachkenntnisüberprüfung

```json
{
  "employee_name": "{{employee.full_name}}",
  "license_number": "{{driving_license.license_number}}",
  "check_planned_date": "{{execution.planned_date}}",
  "check_actual_date": "{{execution.actual_date}}",
  "tenant_name": "{{tenant.name}}",
  "submitter_name": "{{submitter.name}}"
}
```

## Verfügbare Platzhalter

### Mitarbeiter (`employee.*`)
- `{{employee.full_name}}` - Vollständiger Name
- `{{employee.first_name}}` - Vorname
- `{{employee.last_name}}` - Nachname
- `{{employee.employee_number}}` - Personalnummer
- `{{employee.birth_date}}` - Geburtsdatum (Format: dd.mm.yyyy)
- `{{employee.birth_place}}` - Geburtsort
- `{{employee.nationality_code}}` - Nationalität (2-stelliger Code)

### Tenant (`tenant.*`)
- `{{tenant.name}}` - Firmenname

### Führerschein (`driving_license.*`)
- `{{driving_license.license_number}}` - Führerscheinnummer
- `{{driving_license.issue_date}}` - Ausstellungsdatum
- `{{driving_license.expiry_date}}` - Ablaufdatum
- `{{driving_license.issuing_authority}}` - Ausstellende Behörde

### Funktionszuordnung (`function_assignment.*`)
- `{{function_assignment.start_date}}` - Startdatum
- `{{function_assignment.end_date}}` - Enddatum

### Überwachung (`execution.*`)
- `{{execution.planned_date}}` - Geplantes Datum
- `{{execution.actual_date}}` - Tatsächliches Datum

### Meldung (`report.*`)
- `{{report.created_at}}` - Erstellungsdatum
- `{{report.subject}}` - Betreff
- `{{report.message}}` - Nachricht

### Absender (`submitter.*`)
- `{{submitter.name}}` - Name des Absenders
- `{{submitter.email}}` - E-Mail des Absenders

### Kontaktperson (`contact_person.*`)
- `{{contact_person.name}}` - Name der Kontaktperson
- `{{contact_person.email}}` - E-Mail der Kontaktperson

## Workflow

### 1. Tenant-Admin lädt Vorlage hoch
- Navigiert zu **Administration → Behördenmeldungen - Einstellungen**
- Scrollt zu **PDF-Vorlagen mit AcroForms**
- Lädt PDF mit Formularfeldern hoch
- Definiert Feld-Mapping als JSON

### 2. System generiert PDF
- Bei Erstellung einer Behördenmeldung wird automatisch:
  1. **Vorlage geladen** (falls vorhanden)
  2. **Platzhalter aufgelöst** aus Mitarbeiterdaten
  3. **Formularfelder gefüllt** mit den Werten
  4. **PDF generiert** und gespeichert

### 3. Fallback zu HTML
- Wenn **keine Vorlage** hochgeladen wurde
- Wenn **Vorlage nicht gefunden** wird
- Wenn **Fehler** beim Füllen der Felder auftritt

Das System fällt automatisch auf die **HTML-Generierung** zurück (wie bisher).

## Technische Details

### FPDI-Integration

Das System verwendet **FPDI (Free PDF Document Importer)** in Kombination mit TCPDF:

```php
$pdf = new \setasign\Fpdi\Tcpdf\Fpdi();
$pdf->setSourceFile(storage_path('app/' . $templatePath));
$templateId = $pdf->importPage(1);
$pdf->AddPage();
$pdf->useTemplate($templateId);
// Felder werden gefüllt...
```

### Placeholder-Auflösung

Platzhalter werden mit **Dot-Notation** aufgelöst:

```php
"{{employee.full_name}}" → $context['employee']['full_name']
```

### File Storage

Vorlagen werden in `storage/app/authority-templates/` gespeichert.

Generierte PDFs werden in `storage/app/authority-reports/{tenant_id}/` gespeichert.

## Bekannte Einschränkungen

⚠️ **FPDI unterstützt nicht direkt das Füllen von AcroForm-Feldern**

Die aktuelle Implementierung:
- Importiert die Vorlage als Template
- Loggt die zu füllenden Felder (Debug-Modus)
- Benötigt ggf. zusätzliche Library wie `iio/libmergepdf` oder `pdftk` für echtes Formular-Füllen

### Empfohlene Erweiterung

Für echtes AcroForm-Füllen sollte eine dieser Optionen integriert werden:

1. **PDFtk Server** (Command Line Tool)
```php
exec("pdftk template.pdf fill_form data.fdf output output.pdf flatten");
```

2. **mikehaertl/php-pdftk** (PHP Wrapper)
```bash
composer require mikehaertl/php-pdftk
```

3. **Alternative**: Felder als Textüberlagerung positionieren
```php
$pdf->SetXY($x, $y); // Position des Feldes
$pdf->Write(0, $value);
```

## Beispiel-Workflow für Tenant-Admin

1. **Formular von Behörde erhalten** (z.B. per E-Mail als PDF)
2. **AcroForms hinzufügen** mit Adobe Acrobat Pro oder LibreOffice
3. **Feldnamen notieren** (z.B. `employee_name`, `birth_date`)
4. **Im System hochladen**:
   - PDF-Datei hochladen
   - JSON-Mapping erstellen
5. **Testen** durch Erstellen einer Testmeldung
6. **Bei Bedarf anpassen** (Feldnamen oder Positionen korrigieren)

## Support

Bei Problemen:
- **Logs prüfen**: `storage/logs/laravel.log`
- **Debug-Modus**: Zeigt welche Felder gefüllt würden
- **Fallback**: System verwendet HTML-Generierung als Fallback

---

**Version**: 1.0
**Erstellt**: 04.11.2025
**System**: RailSky Personnel Management
