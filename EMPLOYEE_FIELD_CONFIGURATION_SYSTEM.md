# Employee Field Configuration System

## Übersicht

Dieses System ermöglicht es Tenant-Admins, **ALLE** Employee-Felder dynamisch zu konfigurieren - entweder **tenantweit** oder **pro Funktion**. Jedes Feld kann als **Versteckt**, **Optional** oder **Pflichtfeld** markiert werden.

## ⚠️ Wichtige Änderungen

**ALLE Employee-Felder sind jetzt konfigurierbar**, einschließlich:
- `first_name`, `last_name`, `employee_number`
- `birth_date`, `nationality_code`
- `email`, `phone`

**Navigation**: Die Feld-Konfiguration befindet sich im **Administration**-Bereich (nicht Personalmanagement) und ist nur für **tenant_admin** zugänglich.

## Komponenten

### 1. Datenbank

**Migration**: `2025_11_09_100000_create_employee_field_requirements_table.php`

**Tabelle**: `employee_field_requirements`
- `employee_function_id` (nullable) - NULL = tenantweit, sonst funktionsspezifisch
- `field_name` - Name des Employee-Feldes
- `requirement_level` - `hidden`, `optional`, `required`
- `display_order` - Anzeigereihenfolge
- `description` - Optionale Beschreibung
- `validation_rules` (JSON) - Zusätzliche Validierungsregeln

### 2. Model

**Datei**: `app/Models/EmployeeFieldRequirement.php`

**Wichtige Methoden**:
```php
// Felder für einen Kontext abrufen (tenantweit + funktionsspezifisch)
EmployeeFieldRequirement::getFieldsForContext(?int $employeeFunctionId)

// Nur Pflichtfelder
EmployeeFieldRequirement::getRequiredFields(?int $employeeFunctionId)

// Nur optionale Felder
EmployeeFieldRequirement::getOptionalFields(?int $employeeFunctionId)

// Versteckte Felder
EmployeeFieldRequirement::getHiddenFields(?int $employeeFunctionId)

// Prüfen ob Feld angezeigt werden soll
EmployeeFieldRequirement::shouldDisplayField(string $fieldName, ?int $employeeFunctionId)

// Prüfen ob Feld Pflicht ist
EmployeeFieldRequirement::isFieldRequired(string $fieldName, ?int $employeeFunctionId)
```

**ALLE konfigurierbaren Felder**:

**Basis-Felder** (jetzt auch konfigurierbar):
- `first_name`, `last_name`, `employee_number`
- `birth_date`, `nationality_code`
- `email`, `phone`

**Persönliche Daten**:
- `title`, `birth_place`, `gender`, `passport_photo`

**Kontakt**:
- `mobile`, `emergency_contact`, `emergency_phone`

**Adresse**:
- `street`, `house_number`, `postal_code`, `city`, `country`

**Beschäftigung**:
- `entry_date`, `exit_date`, `employment_type`, `contract_type`
- `contract_end_date`, `weekly_hours`, `vacation_days`
- `department`, `position`

**Bankdaten**:
- `bank_name`, `iban`, `bic`

**Sozialversicherung**:
- `social_security_number`, `tax_id`, `tax_class`
- `health_insurance`, `pension_insurance_number`

**Sonstiges**:
- `notes`

### 3. Service

**Datei**: `app/Services/EmployeeFieldConfigService.php`

**Methoden**:
```php
// Generiere Formular-Komponenten für konfigurierte Felder
generateFormComponents(?int $employeeFunctionId, string $prefix = 'employee.')

// Nur tenantweit konfigurierte Felder
getTenantWideFields(string $prefix = 'employee.')

// Nur funktionsspezifische Felder
getFunctionSpecificFields(int $employeeFunctionId, string $prefix = 'employee.')

// Prüfe ob Funktion spezifische Felder hat
hasFunctionSpecificFields(int $employeeFunctionId)
```

### 4. Filament Resource

**Datei**: `app/Filament/Admin/Resources/EmployeeFieldRequirementResource.php`

**Navigation**: **Administration** → **Feld-Konfiguration**

**Zugriffskontrolle**: Nur `tenant_admin` und `super_admin` können diese Resource sehen

**Funktionen**:
- Feld-Anforderungen erstellen/bearbeiten/löschen
- Filtern nach Funktion (Tenantweit/spezifisch)
- Filtern nach Anforderungsstufe
- Sortierung nach Anzeigereihenfolge

### 5. Onboarding-Wizard Integration

**Datei**: `app/Filament/Admin/Pages/EmployeeOnboardingWizard.php`

**Änderungen**:
1. **Schritt 1** (Stammdaten):
   - Zeigt **NUR** die tenantweit konfigurierten Felder
   - Keine hart-codierten Basis-Felder mehr
   - Alle Felder kommen dynamisch aus der Konfiguration

2. **Neuer Schritt** (nach Funktionszuordnung):
   - "Funktionsspezifische Felder"
   - Wird nur angezeigt wenn Funktion gewählt UND funktionsspezifische Felder existieren
   - Lädt dynamisch die für die Funktion konfigurierten Felder

### 6. Behördenmeldungen Integration

**Datei**: `app/Services/PdfFormFieldExtractorService.php`

**Änderung**:
```php
// Berücksichtigt nur konfigurierte (nicht versteckte) Felder
getAvailablePlaceholders(?int $employeeFunctionId = null)
```

**Auswirkung**:
- Beim Mapping von PDF-Templates zu Employee-Feldern werden nur die Felder angeboten, die als `optional` oder `required` konfiguriert sind
- `hidden` Felder erscheinen nicht in der Placeholder-Liste
- Wenn ein Feld nicht konfiguriert ist, wird es als `optional` behandelt

### 7. Automatische Default-Konfiguration

**Datei**: `app/Observers/TenantObserver.php`

**Funktion**: Bei der Erstellung eines neuen Tenants werden automatisch Standard-Feld-Konfigurationen angelegt:

**Standard Pflichtfelder** (tenantweit):
- `first_name`, `last_name`, `employee_number`
- `birth_date`, `nationality_code`
- `email`, `phone`

**Standard Optionalfelder** (tenantweit):
- `title`, `birth_place`, `gender`, `mobile`, `passport_photo`
- `street`, `house_number`, `postal_code`, `city`, `country`
- `entry_date`, `employment_type`, `contract_type`
- `weekly_hours`, `vacation_days`, `position`

**Felder die NICHT in der Default-Konfiguration sind**:
- Werden automatisch als `optional` behandelt wenn sie im Wizard/Form verwendet werden
- Können jederzeit vom Tenant-Admin hinzugefügt werden

## Nutzung durch Tenant-Admin

### Feld-Konfiguration erstellen

1. Navigation: **Administration** → **Feld-Konfiguration** (nur für tenant_admin sichtbar)
2. Klick auf **Erstellen**
3. Ausfüllen:
   - **Funktion**: Leer = tenantweit, oder spezifische Funktion wählen
   - **Feld**: Welches Employee-Feld konfiguriert werden soll (ALLE Felder verfügbar)
   - **Anforderungsstufe**:
     - `Versteckt` - Feld wird nirgendwo angezeigt
     - `Optional` - Feld kann ausgefüllt werden (nicht Pflicht)
     - `Pflichtfeld` - Muss ausgefüllt werden
   - **Anzeigereihenfolge**: Bestimmt die Reihenfolge (niedrigere Zahl = früher)
   - **Beschreibung**: Optionale Hilfe für Benutzer

### Beispiel-Konfigurationen

**Beispiel 1: Vorname als optional markieren (statt Pflicht)**
```
Funktion: [leer]
Feld: Vorname (first_name)
Anforderungsstufe: Optional
Anzeigereihenfolge: 1
```
→ Vorname erscheint in Schritt 1 des Onboarding-Wizards als Optionalfeld für ALLE Mitarbeiter

**Beispiel 2: E-Mail komplett verstecken**
```
Funktion: [leer]
Feld: E-Mail (email)
Anforderungsstufe: Versteckt
```
→ E-Mail wird nirgendwo angezeigt und ist auch nicht in Behördenmeldungs-Mappings verfügbar

**Beispiel 3: Mobiltelefon nur für Triebfahrzeugführer als Pflicht**
```
Funktion: Triebfahrzeugführer
Feld: Mobiltelefon
Anforderungsstufe: Pflichtfeld
Anzeigereihenfolge: 5
```
→ Mobiltelefon erscheint im neuen "Funktionsspezifische Felder" Schritt nur wenn Funktion "Triebfahrzeugführer" gewählt wurde

**Beispiel 4: Personalnummer verstecken (wenn nicht benötigt)**
```
Funktion: [leer]
Feld: Personalnummer (employee_number)
Anforderungsstufe: Versteckt
```
→ Personalnummer wird komplett ausgeblendet

## Priorität der Konfigurationen

Funktionsspezifische Konfigurationen überschreiben tenantweit Konfigurationen:

1. Wenn ein Feld NUR tenantweit konfiguriert ist → gilt für alle
2. Wenn ein Feld NUR funktionsspezifisch konfiguriert ist → gilt nur für diese Funktion
3. Wenn ein Feld BEIDES ist → funktionsspezifisch überschreibt tenantweit für diese Funktion
4. Wenn ein Feld NICHT konfiguriert ist → wird als `optional` behandelt

## Workflow-Beispiel

1. **Tenant-Admin konfiguriert Felder**:
   ```
   - Vorname: Tenantweit Pflicht (Anzeigereihenfolge: 1)
   - Nachname: Tenantweit Pflicht (Anzeigereihenfolge: 2)
   - E-Mail: Tenantweit Versteckt
   - Mobiltelefon: Für Funktion "Tf" Pflicht (Anzeigereihenfolge: 5)
   - Passfoto: Für Funktion "Tf" Pflicht (Anzeigereihenfolge: 10)
   ```

2. **User startet Onboarding-Wizard**:
   - **Schritt 1**: Zeigt nur Vorname, Nachname (E-Mail ist versteckt)
   - **Schritt 2**: Betriebsteil-Zuordnung
   - **Schritt 3**: Funktionszuordnung → wählt "Tf"
   - **Schritt 4**: "Funktionsspezifische Felder" erscheint automatisch
     - Mobiltelefon (Pflicht) ← kommt zuerst (Anzeigereihenfolge 5)
     - Passfoto (Pflicht) ← kommt danach (Anzeigereihenfolge 10)
   - **Schritt 5-9**: Weitere Wizard-Schritte wie gewohnt

3. **Behördenmeldung erstellen**:
   - Beim Mapping erscheinen: Vorname, Nachname, Mobiltelefon, Passfoto
   - E-Mail erscheint NICHT (versteckt)

## Migration für bestehende Tenants

Wenn keine Konfiguration existiert:
- Alle Felder werden als `optional` behandelt
- System funktioniert weiter wie bisher

Automatische Default-Konfiguration:
- Wird automatisch beim Erstellen neuer Tenants angelegt (TenantObserver)
- Für bestehende Tenants kann sie manuell erstellt werden:

```bash
php artisan tinker

$tenant = App\Models\Tenant::find(1);
tenancy()->initialize($tenant);

# Erstelle Standard-Konfiguration
$defaults = [
    ['field_name' => 'first_name', 'level' => 'required', 'order' => 1],
    ['field_name' => 'last_name', 'level' => 'required', 'order' => 2],
    # ... etc.
];

foreach ($defaults as $field) {
    App\Models\EmployeeFieldRequirement::create([
        'employee_function_id' => null,
        'field_name' => $field['field_name'],
        'requirement_level' => $field['level'],
        'display_order' => $field['order'],
    ]);
}

tenancy()->end();
```

## Testing

```bash
# Migration ausführen (falls noch nicht geschehen)
php artisan migrate

# Tinker-Tests
php artisan tinker

# Feld-Konfiguration erstellen
$req = App\Models\EmployeeFieldRequirement::create([
    'employee_function_id' => null,
    'field_name' => 'first_name',
    'requirement_level' => 'optional', # Vorname als optional statt Pflicht
    'display_order' => 1
]);

# Felder für Kontext abrufen
App\Models\EmployeeFieldRequirement::getFieldsForContext(null);

# Service testen
$service = app(App\Services\EmployeeFieldConfigService::class);
$fields = $service->getTenantWideFields();
count($fields); // Anzahl konfigurierter Felder

# Prüfen ob ein Feld Pflicht ist
App\Models\EmployeeFieldRequirement::isFieldRequired('first_name', null); // false wenn optional konfiguriert
```

## Dateiübersicht

```
src/
├── app/
│   ├── Models/
│   │   └── EmployeeFieldRequirement.php ← ALLE Felder konfigurierbar
│   ├── Services/
│   │   ├── EmployeeFieldConfigService.php ← Unterstützt ALLE Felder
│   │   └── PdfFormFieldExtractorService.php (aktualisiert)
│   ├── Observers/
│   │   └── TenantObserver.php ← Erstellt Default-Konfiguration für neue Tenants
│   ├── Filament/
│   │   └── Admin/
│   │       ├── Resources/
│   │       │   └── EmployeeFieldRequirementResource.php ← Navigation: Administration
│   │       │       └── Pages/
│   │       │           ├── ListEmployeeFieldRequirements.php
│   │       │           ├── CreateEmployeeFieldRequirement.php
│   │       │           └── EditEmployeeFieldRequirement.php
│   │       └── Pages/
│   │           └── EmployeeOnboardingWizard.php ← Vollständig dynamisch
│   ├── Providers/
│   │   └── Filament/
│   │       └── AdminPanelProvider.php ← Resource registriert
├── database/
│   └── migrations/
│       └── 2025_11_09_100000_create_employee_field_requirements_table.php
└── EMPLOYEE_FIELD_CONFIGURATION_SYSTEM.md (diese Datei)
```

## Zusammenfassung

✅ **Implementiert**:
- Migration für employee_field_requirements Tabelle
- EmployeeFieldRequirement Model - **ALLE Felder konfigurierbar**
- EmployeeFieldConfigService - Unterstützt **ALLE Felder** inkl. Basis-Felder
- Filament Resource für Feld-Konfiguration (Navigation: **Administration**, nur **tenant_admin**)
- Onboarding-Wizard Integration - **Vollständig dynamisch** (keine hart-codierten Felder mehr)
- PdfFormFieldExtractorService Integration für Behördenmeldungen
- TenantObserver - Erstellt automatisch Default-Konfiguration für neue Tenants
- Cache-Clearing implementiert

✅ **Funktioniert**:
- Tenant-Admin kann **ALLE** Employee-Felder konfigurieren (tenantweit oder pro Funktion)
- Onboarding-Wizard lädt Felder komplett dynamisch basierend auf Konfiguration
- Neue Tenants bekommen automatisch sinnvolle Default-Konfiguration
- Behördenmeldungs-Mapping berücksichtigt nur nicht-versteckte Felder
- Navigation im **Administration**-Bereich (nur für tenant_admin)

✅ **Default-Konfiguration** für neue Tenants:
- 7 Pflichtfelder (Basis-Info)
- 16 Optionalfelder (zusätzliche Info)
- Alle anderen Felder: implizit optional wenn verwendet

🔄 **TODO** (noch zu implementieren):
- EmployeeResource refactoring (statische Felder → dynamisch)
- Server-seitige Validierung dass Pflichtfelder ausgefüllt werden müssen
- Migrations-Script für bestehende Tenants um Default-Konfiguration zu erstellen

## Wichtige Hinweise

1. **Alle Felder sind jetzt konfigurierbar** - auch die früher als "immer erforderlich" markierten
2. **Navigation im Administration-Bereich** - nicht mehr in Personalmanagement
3. **Nur tenant_admin Zugriff** - normale User sehen die Feld-Konfiguration nicht
4. **Automatische Default-Konfiguration** - neue Tenants bekommen sinnvolle Voreinstellungen
5. **Vollständig dynamischer Wizard** - keine hart-codierten Felder mehr
6. **Priorität**: Funktionsspezifisch überschreibt tenantweit
7. **Fallback**: Nicht konfigurierte Felder = optional
