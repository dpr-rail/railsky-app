# AcroForms PDF Field Mapping - Implementation Status

## ✅ Implementiert

### 1. PDF AcroForm Field Extractor Service
- **Datei**: `app/Services/PdfFormFieldExtractorService.php`
- **Funktionen**:
  - Extrahiert Formularfeldnamen aus PDF-Templates
  - Regex-basierte Extraktion von `/T (FieldName)` Patterns
  - Hex-kodierte Feldnamen werden decoded
  - Automatische Placeholder-Vorschläge basierend auf Feldnamen
  - Kategorisierte verfügbare Placeholders (employee, tenant, driving_license, etc.)

### 2. Drag & Drop Field Mapping UI
- **Livewire Component**: `app/Livewire/Admin/AuthorityReportFieldMapping.php`
- **View**: `resources/views/livewire/admin/authority-report-field-mapping.blade.php`
- **Features**:
  - Visuelle Drag & Drop Oberfläche
  - Links: Verfügbare Datenfelder (kategorisiert)
  - Rechts: PDF-Formularfelder (Drop Zones)
  - Auto-Mapping Funktion
  - Speichern/Löschen von Zuordnungen
  - Progress-Anzeige (X von Y Feldern zugeordnet)

### 3. Authority Report Settings Integration
- **Resource**: `app/Filament/Admin/Resources/AuthorityReportSettingResource.php`
- **Page**: `app/Filament/Admin/Resources/AuthorityReportSettingResource/Pages/FieldMapping.php`
- **Features**:
  - Automatische Feld-Extraktion beim PDF-Upload
  - Separate Field-Mapping Pages für:
    - Beschäftigungserklärung
    - Fachkenntnisüberprüfung
    - Zusatzbescheinigung
  - Table Actions mit Links zum Field Mapping
  - Versteckte JSON-Felder für Mapping-Storage

### 4. Datenbank-Struktur
- **Migration**: `2025_11_04_190605_add_pdf_template_fields_to_authority_report_settings_table.php`
- **Felder**:
  - `employment_declaration_template` (string, nullable)
  - `employment_declaration_field_mapping` (json, nullable)
  - `competence_check_template` (string, nullable)
  - `competence_check_field_mapping` (json, nullable)
  - `certificate_proof_template` (string, nullable)
  - `certificate_proof_field_mapping` (json, nullable)

### 5. Verfügbare Placeholders
```php
'employee' => [
    'full_name', 'first_name', 'last_name', 'employee_number',
    'birth_date', 'birth_place', 'nationality_code'
],
'tenant' => ['name'],
'driving_license' => [
    'license_number', 'issue_date', 'expiry_date', 'issuing_authority'
],
'function_assignment' => ['start_date', 'end_date'],
'execution' => ['planned_date', 'actual_date'],
'report' => ['created_at', 'subject', 'message'],
'submitter' => ['name', 'email'],
'contact_person' => ['name', 'email'],
```

## ⚠️ Teilweise Implementiert

### PDF-Generierung mit gemappten Feldern
- **Datei**: `app/Services/AuthorityReportPdfService.php`
- **Aktueller Stand**:
  - ✅ Field Mapping wird aus Datenbank geladen
  - ✅ Placeholders werden aufgelöst
  - ✅ Datenkontext wird vorbereitet
  - ⚠️ **LIMITATION**: FPDI/TCPDF kann AcroForm-Felder NICHT direkt befüllen
  - ⚠️ Aktuell werden Werte nur geloggt, nicht ins PDF geschrieben

### Warum FPDI/TCPDF nicht ausreicht
- FPDI kann nur PDF-Seiten als Templates importieren
- TCPDF kann neue Formularfelder erstellen, aber nicht bestehende befüllen
- AcroForm-Felder sind interaktiv und haben spezifische Positionierungen
- Zum Befüllen werden die Feld-Koordinaten benötigt (nicht verfügbar)

## 🔧 Fehlende Komponenten für Production

### Option 1: pdftk (PDF Toolkit) - EMPFOHLEN
**Installation**:
```bash
# Ubuntu/Debian
sudo apt-get install pdftk

# CentOS/RHEL
sudo yum install pdftk

# macOS
brew install pdftk-java
```

**Implementation**:
```bash
# FDF-Datei erstellen mit Felddaten
php artisan pdftk:create-fdf

# PDF befüllen
pdftk template.pdf fill_form data.fdf output filled.pdf flatten
```

**Vorteile**:
- ✅ Echtes Form-Filling
- ✅ Felder werden korrekt positioniert
- ✅ Flatten-Option macht PDF unveränderlich
- ✅ Open Source und kostenlos

**Nachteile**:
- ❌ Systemabhängigkeit (pdftk muss installiert sein)
- ❌ Command-Line-Ausführung erforderlich

### Option 2: SetaPDF-FormFiller (Kommerzielle Lösung)
**Installation**:
```bash
composer require setasign/setapdf-formfiller
```

**Lizenz**: Ab €349 für 1 Domain

**Vorteile**:
- ✅ Reine PHP-Lösung (keine Systemabhängigkeit)
- ✅ Professionelle API
- ✅ Gute Dokumentation

**Nachteile**:
- ❌ Kostenpflichtig
- ❌ Lizenzkosten pro Domain

### Option 3: Text-Overlay Methode (Workaround)
**Ansatz**: Feld-Koordinaten manuell ermitteln und Text darüber schreiben

**Benötigt**:
- Manuelle Koordinaten-Bestimmung für jedes Feld
- Separate Coordinate-Mapping Tabelle
- Pixel-genaue Positionierung

**Vorteile**:
- ✅ Keine zusätzlichen Dependencies
- ✅ Funktioniert mit FPDI/TCPDF

**Nachteile**:
- ❌ Sehr mühsam (jedes Feld muss manuell positioniert werden)
- ❌ Template-Änderungen erfordern neue Koordinaten
- ❌ Schrift/Größe muss exakt passen
- ❌ Keine echten Formularfelder

## 📋 Empfohlener Implementierungsplan

### Kurzfristig (Für Testing/Development)
1. ✅ Aktuelles System nutzen (Field Mapping funktioniert)
2. ✅ Fallback zu HTML-PDF-Generierung wenn Template nicht vorhanden
3. ✅ Field-Mapping-Daten werden gespeichert
4. ⚠️ PDFs werden mit HTML generiert (nicht mit Template)

### Mittelfristig (Für Production)
1. **pdftk installieren** auf dem Production-Server
2. **FDF-Generator Service** erstellen:
   ```php
   app/Services/PdftkFormFillerService.php
   ```
3. **AuthorityReportPdfService** erweitern:
   - FDF-Datei aus Field Mapping generieren
   - pdftk via Process aufrufen
   - Gefülltes PDF zurückgeben
4. **Tests** mit echten PDF-Templates

### Langfristig (Optional)
1. **SetaPDF-FormFiller evaluieren** für kritische Anwendungen
2. **Alternative**: Eigenes PDF-Generation-System mit HTML-to-PDF

## 🧪 Testing Workflow

### 1. PDF-Template vorbereiten
- PDF mit Adobe Acrobat erstellen
- AcroForm-Felder einfügen
- Feldnamen vergeben (z.B. `employee_name`, `birth_date`)

### 2. Template hochladen
- Behördenmeldungen → Einstellungen
- "Vorlage: Beschäftigungserklärung" hochladen
- Automatische Feld-Extraktion

### 3. Field Mapping konfigurieren
- Action "📋 Beschäftigungserklärung" klicken
- Drag & Drop: Datenfelder auf PDF-Felder ziehen
- Oder "Auto-Zuordnung" nutzen
- "Speichern" klicken

### 4. PDF generieren
- Behördenmeldung erstellen
- PDF wird generiert mit:
  - **MIT pdftk**: Template wird befüllt
  - **OHNE pdftk**: HTML-Fallback wird verwendet

## 📁 Dateistruktur

```
app/
├── Livewire/Admin/
│   └── AuthorityReportFieldMapping.php        # Drag & Drop Component
├── Services/
│   ├── PdfFormFieldExtractorService.php       # PDF Field Extraction
│   └── AuthorityReportPdfService.php          # PDF Generation
├── Filament/Admin/Resources/
│   ├── AuthorityReportSettingResource.php     # Main Resource
│   └── AuthorityReportSettingResource/Pages/
│       ├── ManageAuthorityReportSettings.php
│       └── FieldMapping.php                   # Field Mapping Page
resources/views/
├── livewire/admin/
│   └── authority-report-field-mapping.blade.php  # Drag & Drop UI
└── filament/admin/pages/
    └── authority-report-field-mapping.blade.php  # Page Wrapper
database/migrations/
└── 2025_11_04_190605_add_pdf_template_fields_to_authority_report_settings_table.php
```

## 🚀 Next Steps

1. **Migration ausführen**:
   ```bash
   cd /home/daniel/railsky-app/src
   php artisan migrate
   ```

2. **System testen** ohne pdftk (Fallback-Modus)

3. **Entscheidung treffen**:
   - pdftk installieren? (Empfohlen für Production)
   - SetaPDF-FormFiller kaufen? (Für Enterprise)
   - Bei HTML-Fallback bleiben? (Für MVP)

## 📖 Dokumentation

- [ACROFORMS_GUIDE.md](src/ACROFORMS_GUIDE.md) - Detaillierte Anleitung
- [AUTHORITY_REPORT_PDF_TEMPLATES.md](src/AUTHORITY_REPORT_PDF_TEMPLATES.md) - Template-Guide

## 💡 Wichtige Hinweise

1. **Sicherheit**: Uploaded PDFs sollten validiert werden (Max-Größe, nur PDF)
2. **Performance**: Feld-Extraktion kann bei großen PDFs langsam sein
3. **Speicher**: Templates werden in `storage/app/authority-templates/` gespeichert
4. **Backup**: Field Mappings sind in JSON gespeichert (einfach zu sichern)
