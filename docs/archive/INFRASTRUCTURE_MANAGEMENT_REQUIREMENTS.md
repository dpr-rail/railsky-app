# Infrastruktur-Modul - Anforderungen und Implementierungsplan

## Status (2026-05-11)

> **Backend (Laravel/Filament): ~85% IMPLEMENTIERT**
> - 46 Eloquent Models (`Inf*.php`), 39 Filament Resources, 56 Migrations
> - Alle 13 Hauptmodule im Backend vorhanden
> - Subscription-Gating integriert (`infrastructure_module`, `inf_inspection_management`, `inf_level_crossing` etc.)
>
> **Flutter Mobile App: 0% — NICHT BEGONNEN**
> - `AppModule.infrastructure` im Enum definiert, aber deaktiviert
> - `module_provider.dart` hardcodiert nur `[AppModule.personnel]`
> - Kein Feature-Ordner `lib/features/infrastructure/` vorhanden
> - Vollständiger Implementierungsplan: `FLUTTER_APP_IMPLEMENTATION_PLAN.md` Phase 11
> - Nächste Schritte: Backend-API-Endpoints → Isar-Modelle → Datasources → Screens
>
> **Anforderungserhebung: abgeschlossen**

---

## Teil 1: Anforderungen

### 1. Elementverwaltung (Infrastruktur-Komponenten)

**Konzept:**
- Hierarchische Struktur mit Parent-Child-Beziehungen
- Elementtypen vom **Tenant-Admin** definierbar (nicht Super-Admin)
- Typen folgen einer Baumstruktur

**Beispiel Typ-Hierarchie:**
```
Ingenieurbauwerke
  ├── Tunnel
  ├── Brücke
  ├── Durchlass
  ├── Damm
  ├── Böschung
  └── Stützbauwerk

Gleisgeometrie
  ├── Neigungsanfang
  ├── Neigungsende
  ├── Bogenanfang
  └── Bogenende

Signaltechnik
  ├── Hauptsignal
  ├── Vorsignal
  └── Rangiersignal
```

**Beispiel Element-Hierarchie:**
```
Strecke 6100 (Hamburg - Berlin)
  └── Betriebsstelle "Bf Wittenberge"
        └── Gleis 1
              ├── Weiche W1
              └── Signal N1
```

**Anforderungen:**
- [ ] Typen-Verwaltung durch Tenant-Admin (CRUD, Baumstruktur)
- [ ] Element-Verwaltung (CRUD, Verknüpfung mit Typ und Parent)
- [ ] Tiefe Hierarchien unterstützen (endlich, aber flexibel)
- [ ] RailML-Typen als Basis, aber erweiterbar

---

### 2. Visualisierung (Pläne & Karten)

**Darstellungsformen:**
- Schematische Pläne:
  - Streckenband
  - Bahnhofsplan
  - Gleisgeometrischer Lageplan
  - Signallageplan
- Geografische Karten:
  - OpenStreetMap-Integration
  - Flurkarte mit EIU-Grundstücken (Bayern: BayernAtlas/ALKIS)

**Geo-Koordinaten Erfassung:**
- Manuelle Eingabe (Lat/Lng)
- Click-to-Place auf Karte
- Import (GPX/GeoJSON) - optional

**Flurkarte:**
- Datenquelle: BayernAtlas WMS-Dienst oder ALKIS-Import
- Tenant-Admin ordnet Grundstücke zu: EIU-eigene vs. Dritte

**Layer-System:**
- Benutzer kann eigene Layer erstellen
- Vordefinierte Layer pro Elementtyp (ein/aus schaltbar)
- Benutzerdefinierte Layer (z.B. "Meine Prüfroute")

**Interaktivität bei Klick auf Element:**
- Popup mit Kurzinfo
- Seitenleiste mit Details
- Navigation zur Detail-Seite
- (Alle Optionen implementieren)

---

### 3. Geschwindigkeitsverzeichnis (VzG)

**Konzept:**
Das VzG wird **nicht manuell erstellt**, sondern automatisch aus den Infrastruktur-Elementen generiert. Geschwindigkeitsangaben sind selbst Elemente (z.B. Typ "Geschwindigkeitstafel", "Geschwindigkeitsänderung").

**Struktur:**
- Pro Strecke und Richtungsgleis
- Automatische Generierung aus Elementen
- Versioniert mit Gültigkeitsdatum

**Spalten (Tenant-Admin konfigurierbar, welche Elementtypen erscheinen):**
| Spalte | Beschreibung |
|--------|--------------|
| Kilometrierung (Änderung) | Wo ändert sich die Geschwindigkeit |
| Geschwindigkeit | km/h (aus Element-Attribut) |
| Elementname/Typ | Bezeichnung oder Typ des Elements |
| Tunnel | Tunnelbereich markiert |
| Neigung | Sägelinie-Darstellung |
| Kilometrierung | Laufende km-Angabe |

**Export:**
- PDF (druckfähig)
- Excel

**Versionierung:**
- "VzG gültig ab 01.01.2025"
- Historie abrufbar (basierend auf Element-Versionen)

---

### 4. Nicht technisch gesicherte Bahnübergänge (ntg-BÜ)

**Konzept:**
Erfassung und Verwaltung von Bahnübergängen ohne technische Sicherung (Schranke, Lichtzeichen). Aus den Gegebenheiten werden Signalisierungsanforderungen abgeleitet.

**Erfassung pro BÜ:**
- Lage (Strecke, Kilometrierung)
- Kreuzungswinkel
- Straßen-/Wegbezeichnung
- Verkehrsaufkommen (geschätzt)

**Sichtflächen-Erfassung:**
- Sichtdreiecke für beide Richtungen
- Sichtstrecke links/rechts für Straßenverkehr
- Berechnung erforderlicher Sichtweiten basierend auf:
  - Zulässige Streckengeschwindigkeit
  - Annäherungszeit Straßenverkehr
  - Räumzeit für Fahrzeuge

**Abgeleitete Signalisierung:**
- Erforderliche Geschwindigkeitsbeschränkung (wenn Sicht nicht ausreicht)
- Pfeiftafeln (Bü 4 / Bü 5) - Position und Abstand
- Andreaskreuze (Bü 3)
- Übersichtstafeln (Bü 6/7)

**Prüfung/Nachweis:**
- Jährliche Sichtflächenprüfung
- Protokoll mit Fotos
- Maßnahmen bei eingeschränkter Sicht (z.B. Vegetationsschnitt)

**Integration:**
- BÜ-Elemente erscheinen automatisch im VzG (mit abgeleiteter Geschwindigkeit)
- Pfeiftafeln als separate Elemente mit Bezug zum BÜ

---

### 5. Langsamfahrstellen und Besonderheiten (La)

**Erfassung:**
- Über km-Bereich (von-bis) ODER
- Verknüpfung mit bestehendem Element
- Je Richtung eigene Tabelle

**Datenfelder:**
- Strecke, Richtung
- Start-km, End-km (oder Element-Referenz)
- Geschwindigkeitsbeschränkung (optional, wenn La)
- Sonstige Besonderheit (Freitext, frei definierbar)
- Gültigkeitszeitraum
- Grund

**Icons:**
- Import aus XML-Datei (base64-encoded)
- Eigene Icons hochladbar durch Tenant-Admin

**Workflow:**
```
Entwurf ──┬──> Genehmigt ──> Aktiv ──> Aufgehoben
          └──────────────> Aktiv (Direktfreigabe)
```

---

### 6. Infrastruktur-Prüfungen/Wartungen

**Prüfzyklus-Definition (Tenant-Admin):**
- Pro Elementtyp
- Unterschiedliche Intervalle möglich
- Mehrere Prüfungsarten können aufeinander folgen
- Kann von Strecke/Betriebsteil zu Betriebsteil unterschiedlich sein

**Beispiel:**
```
Weiche (Elementtyp)
  ├── Sichtprüfung: alle 3 Monate
  └── Hauptuntersuchung: alle 2 Jahre

Brücke (Elementtyp)
  ├── Begehung: alle 6 Monate
  ├── Einfache Prüfung: alle 3 Jahre
  └── Hauptprüfung: alle 6 Jahre
```

**Prüfungsarten:**
- Vom Tenant-Admin selbst definierbar
- Mit Checkliste/Kriterien (wie Monitoring Events)

**Prüfungsdurchführung:**
- Datum, Prüfer
- Checkliste mit Kriterien
- Freitext-Bemerkungen
- Fotos/Dokumente
- Festgestellte Mängel

**Mängelmanagement:**
- Mangel als eigenes Objekt
- Priorität/Schweregrad
- Frist zur Behebung
- Workflow: Offen → In Bearbeitung → Behoben → Geprüft

**Benachrichtigungen:**
- Erinnerung vor fälliger Prüfung
- Mahnung bei überfälliger Prüfung
- Benachrichtigung bei neuen Mängeln

---

### 7. Gleislagemessung (GLM)

**Konzept:**
Import und Auswertung von Gleislagemessungsergebnissen (z.B. Diamond S Messwagen).

**Import-System:**
- Tenant-Admin definiert Import-Modell für CSV/DAT-Dateien
- Konfigurierbare Spalten-Zuordnung (Mapping)
- Header-Zeilen überspringbar (z.B. 62 Zeilen bei Diamond S)

**Typische Sensordaten:**
| Sensor | Beschreibung | Einheit |
|--------|--------------|---------|
| Spurweite | Abstand zwischen Schienen | mm |
| Verwindung 1m | Verdrehung auf 1m Basis | Promille |
| Verwindung 3m | Verdrehung auf 3m Basis | Promille |
| Linke Rillenweite | Rillenweite linke Schiene | mm |
| Rechte Rillenweite | Rillenweite rechte Schiene | mm |
| GPS | Position | DDMM-Format |
| Entfernung | Streckenkilometer | m |

**Grenzwert-System (Tenant-Admin konfiguriert):**
- Pro Sensor mehrere Grenzwert-Stufen (z.B. Warnung, Sofortmaßnahme)
- Farbe pro Stufe konfigurierbar
- Beispiel Spurweite:
  - Grün: 1435-1460 mm (OK)
  - Gelb: 1430-1435 mm oder 1460-1470 mm (Warnung)
  - Rot: <1430 mm oder >1470 mm (Sofortmaßnahme)

**Visualisierung:**
- Charts pro Sensor (X-Achse: Kilometer, Y-Achse: Messwert)
- Grenzwert-Linien in Charts
- Kartenansicht mit GPS-Markern (farbig nach Grenzwert)
- Synchronisierte X-Achse zwischen Charts

**Stationierungs-Korrektur:**
- Importeur kann Stationierung anpassen
- Angabe: Ab welcher Zeile, vorwärts/rückwärts rechnen, neuer Wert
- Sensorwerte bleiben unverändert (nicht manipulierbar)

**Mängel-Generierung:**
- Automatische Erkennung von Grenzwertüberschreitungen
- Generierung einer Mängeltabelle
- Übernahme in das Mängel-System (mit Streckenkilometer + GPS)
- Export als Report (PDF/Excel)

**Speicherung:**
- Messergebnisse werden mit Strecke/Gleis verknüpft
- Historische Messdaten abrufbar
- Vergleich zwischen Messungen möglich

---

### 8. Trassenmanagement (Grundlagen) - Details folgen später

**Phase 1 (Initial):**
- Manuelle Fahrzeiten zwischen Betriebsstellen (Tenant-Admin)
- Default Haltart pro Betriebsstelle und Richtung (Fahrgastwechsel, Bedarfshalt, etc.)

**Phase 2 (Später):**
- Automatische Fahrzeitberechnung
- JavaScript-Beispiel für UI kommt noch

**Konfliktprüfung:**
- Erkennung von Konflikten (z.B. zwei Züge auf eingleisiger Strecke)

**Kunden (EVU):**
- EVU wird als Kunde im System verwaltet
- Kontaktdaten, Vertragsdaten

**Bestellungen:**
- Mehrere Trassen + Verkehrstage = eine Bestellung
- Einzelne Trassen anpassbar trotz gleicher Anlage

**Trassenentgelte:**
- Berechnung von Entgelten
- (Details später)

---

### 9. Bauten in Bahnnähe

**Erfassung:**
- Antragsteller (Name, Adresse, Kontakt)
- Art des Bauvorhabens
- Verknüpfung zu Infrastruktur-Element (Strecke, km-Bereich)
- Abstand zur Bahnanlage

**Workflow (nur Dokumentation, Entscheidung extern):**
```
Antrag eingegangen → In Bearbeitung → Freigegeben/Abgelehnt
```

**Dokumente:**
- Bauanträge, Pläne, Stellungnahmen als Dateianhänge
- Korrespondenz als Dateianhänge

**Fristen:**
- Gesetzliche Fristen für Stellungnahmen überwachen
- Benachrichtigungen bei nahender/überschrittener Frist

---

### 10. Kreuzungsverträge

**Kreuzungsarten:**
- Leitungskreuzung (Strom, Gas, Wasser, Telekom)
- Wegkreuzung (Überführung, Unterführung)
- Längsverlegung (Kabel entlang Strecke)
- Sonstige

**Vertragspartner:**
- Als Kontakt im System verwaltet
- Versorgungsunternehmen, Kommune, Privatperson

**Vertragsdaten:**
- Vertragsnummer, Datum
- Laufzeit (befristet/unbefristet)
- Entgelt/Gebühren
- Vertragsdokument als Anhang

**Technische Details (Tenant-Admin definiert Attribute):**
- Bauart
- Durchmesser
- Überdeckung
- Weitere frei definierbare Felder

**Lageangabe:**
- Strecke + Kilometrierung (Beginn und Ende)

**Wiedervorlagen:**
- Vertragsverlängerung
- Gebührenzahlung
- Benachrichtigungen

---

### 11. Flutter App (Mobile)

**Lesend (Anzeige):**
- [x] Infrastruktur-Elemente (Strecken, Gleise, etc.)
- [x] Karte mit Elementen
- [x] VzG / Langsamfahrstellen (nur online)
- [x] Anstehende Prüfungen
- [x] Mängelliste

**Schreibend (Erfassung):**
- [x] Prüfungen durchführen (wie Personal-Überwachungen)
- [x] Mängel erfassen (mit Foto + GPS-Position)
- [ ] ~~Langsamfahrstellen anlegen/ändern~~ (nicht mobil)
- [ ] ~~Neue Elemente anlegen~~ (nicht mobil)

**Mängelerfassung:**
- Verknüpfung mit bestehendem Element ODER
- Freie Standortangabe (GPS/manuell) wenn kein Element betroffen

**Offline-Fähigkeit:**
- [x] Alle Elemente der zugewiesenen Strecken
- [x] Alle Prüfungen und Prüfungsergebnisse
- [x] Mängel (Eingabe und Ausgabe)
- [ ] VzG und La (nur online)

**GPS-Nutzung:**
- Automatische Kilometrierung ("Ich bin bei km 12,345")
- Position automatisch bei Mängelerfassung eintragen

**Kamera:**
- Mängelfotos
- Prüfungsdokumentation

---

### 12. Berechtigungen & Rollen

**Rollen (Beispiele):**
- Infrastruktur-Admin (voller Zugriff auf alle Strecken)
- Prüfer (Prüfungen durchführen)
- Sachbearbeiter Trassen
- Sachbearbeiter Kreuzungen/Bauten
- Nur-Lese-Zugriff

**Strecken-Zuordnung:**
- Tenant-Admin legt fest, welche User auf welche Strecken zugreifen können
- **Umsetzung**: User-Strecken-Zuordnungstabelle (`inf_user_line_assignments`)
- User sieht nur zugewiesene Strecken im Strecken-Wechsler
- Analog zu Betriebsteil-Zuordnung im Personal-Modul

**Berechtigungsmatrix:**
| Rolle | Alle Strecken | Zugewiesene Strecken |
|-------|---------------|----------------------|
| Infrastruktur-Admin | ✓ | - |
| Prüfer | - | ✓ |
| Sachbearbeiter | - | ✓ |

**Externe Benutzer:**
- Derzeit NICHT vorgesehen (kein EVU-Login)

---

### 13. API & Integration

**API-Zugriff:**
- Alle Infrastruktur-Daten über API exponiert
- Elemente, Typen, Hierarchien
- VzG, Langsamfahrstellen
- Prüfungen, Mängel
- Trassen, Bestellungen

**Import/Export-Formate:**
- RailML (Import/Export)
- CSV/Excel (Massendaten)
- GeoJSON (Geodaten)
- PDF (Berichte: VzG, La-Verzeichnis)

**Externe Systeme:**
- Derzeit standalone
- Später evtl. Fahrplanauskunft, Stellwerkstechnik

---

## Subscription-Modell & Features

### Modul: `infrastructure_module`
Das Basis-Modul für Infrastrukturverwaltung. Enthält:
- Elementverwaltung (Typen, Elemente, Hierarchien)
- Visualisierung (Karte, Pläne)
- VzG (automatisch generiert)
- Langsamfahrstellen (La)
- Bauten in Bahnnähe
- Kreuzungsverträge

### Operating Unit: `inf_operating_unit` (Strecke)
- **1 Strecke im Modul-Abo enthalten**
- Weitere Strecken kostenpflichtig
- Analog zu Betriebsteilen im Personal-Modul

### Strecken-Kontext (UI/UX)
- User kann zwischen abonnierten Strecken wechseln
- **Aktive Strecke wird prominent angezeigt** (z.B. in der Topbar/Header)
- Alle Ansichten filtern automatisch nach aktiver Strecke
- Strecken-Wechsler als Dropdown oder Selector im Header

### Zusatz-Features (separat buchbar):

| Feature-Code | Beschreibung |
|--------------|--------------|
| `inf_event_management` | Ereignismanagement (analog Personal-Modul) |
| `inf_inspection_management` | Prüfmanagement / Wartungszyklen |
| `inf_timetable_management` | Trassen- und Fahrplanbearbeitung |
| `inf_track_geometry` | Gleislagemessung (GLM) |
| `inf_level_crossing` | ntg-BÜ-Betrachtung mit Sichtflächen |

---

## Datenbank-Konventionen

### Tabellen-Präfix: `inf_`
Alle Infrastruktur-Tabellen beginnen mit `inf_` zur klaren Abgrenzung.

**Beispiele:**
- `inf_element_types` - Elementtypen
- `inf_elements` - Elemente
- `inf_speed_restrictions` - Langsamfahrstellen
- `inf_inspections` - Prüfungen
- `inf_defects` - Mängel
- `inf_level_crossings` - Bahnübergänge
- `inf_track_measurements` - Gleislagemessungen
- `inf_train_paths` - Trassen
- `inf_crossing_contracts` - Kreuzungsverträge
- `inf_nearby_constructions` - Bauten in Bahnnähe

### Migrationen
Die RailML-Migrationen (001-006) enthalten das RailML-Schema, aber für das Infrastruktur-Modul werden **eigene Migrationen** mit dem `inf_`-Präfix erstellt. RailML kann später für Import/Export genutzt werden.

---

## Technische Richtlinien

### Filament 4 Standards (aus FILAMENT4_REFERENCE.md)

**Pflicht bei allen Resources/Pages:**
- `Schema` statt `Form` verwenden: `public static function form(Schema $schema): Schema`
- Actions über `use Filament\Actions;` importieren, dann `Actions\EditAction::make()`
- Navigation als Methoden: `getNavigationIcon()`, `getNavigationGroup()`, `getNavigationLabel()`
- View-Property **nicht static**: `protected string $view = '...'`
- Layout-Komponenten aus `Filament\Schemas\Components\*`
- Input-Komponenten aus `Filament\Forms\Components\*`
- Entry-Komponenten aus `Filament\Infolists\Components\*`
- Get-Typ in Closures: `use Filament\Schemas\Components\Utilities\Get;`

### Lokalisierung (aus TRANSLATION_MANAGEMENT_UI_IMPLEMENTATION_PLAN.md)

**Alle Labels lokalisieren:**
```php
// Tabellennamen
->label(trans_table('inf_elements'))

// Spaltennamen
TextColumn::make('name')->label(trans_column('inf_elements', 'name'))

// Enumerations
->options(fn () => collect(DB::table('inf_element_types')->pluck('code'))
    ->mapWithKeys(fn ($code) => [$code => trans_enum('inf_element_types', $code)]))

// Navigation
public static function getNavigationLabel(): string
{
    return __('railsky.navigation.infrastructure_elements');
}
```

**Neue Übersetzungsschlüssel:**
- Alle neuen Keys in `lang/de/railsky.php` und `lang/en/railsky.php` anlegen
- Gruppe: `infrastructure` für Infrastruktur-Modul

### Secure Coding Guidelines

**Input-Validierung:**
- Alle User-Inputs validieren (Laravel Validation Rules)
- Kilometrierung: Numerisch, positive Werte, max. 3 Dezimalstellen
- Koordinaten: Lat -90 bis 90, Lng -180 bis 180

**SQL-Injection Prevention:**
- Keine Raw-Queries ohne Bindings
- Eloquent-ORM verwenden
- Bei Raw-Queries: `DB::select('... WHERE id = ?', [$id])`

**XSS Prevention:**
- Blade: `{{ }}` statt `{!! !!}` für User-Content
- Markdown-Felder sanitizen

**API Security:**
- Rate Limiting: 1000 Requests/Stunde pro Tenant (aus CLAUDE.md)
- Authentication via Sanctum/API-Keys
- Tenant-Isolation: Alle Queries auf `tenant_id` filtern

**Audit Logging:**
- Alle CRUD-Operationen loggen (User, IP, alte/neue Werte)
- Infrastruktur-Änderungen besonders wichtig (Sicherheitsrelevanz)

**File Uploads:**
- Dateitypen validieren (PDF, JPG, PNG für Dokumente)
- Max. Dateigröße begrenzen
- Virus-Scan bei kritischen Uploads (optional)

**Tenant-Isolation:**
```php
// IMMER tenant_id Filter anwenden
InfElement::query()
    ->where('tenant_id', auth()->user()->tenant_id)
    ->where('line_id', session('active_line_id'))
```

---

## Dynamisches Attribut-System (basierend auf RailML 3.3 Analyse)

### Konzept

Der Tenant-Admin definiert für jeden Elementtyp, welche Attribute erfasst werden müssen/können. Das System unterscheidet zwischen:

1. **System-Attribute** (immer vorhanden, nicht änderbar)
2. **Basis-Attribute** (RailML-basiert, können aktiviert/deaktiviert werden)
3. **Benutzerdefinierte Attribute** (vom Tenant-Admin frei definierbar)

### System-Attribute (für ALLE Elementtypen)

Diese Attribute sind **immer erforderlich** und werden vom System verwaltet:

| Attribut | Typ | Beschreibung |
|----------|-----|--------------|
| `id` | UUID | Eindeutige ID |
| `code` | String | Kurzbezeichnung (z.B. "W1", "N1") |
| `name` | String | Vollständiger Name |
| `element_type_id` | FK | Referenz zum Elementtyp |
| `parent_id` | FK (nullable) | Hierarchie-Parent |
| `line_id` | FK | Zugehörige Strecke |
| `km_from` | Decimal(8,3) | Streckenkilometer Start |
| `km_to` | Decimal(8,3) (nullable) | Streckenkilometer Ende (bei Bereichen) |
| `latitude` | Decimal(10,7) (nullable) | Breitengrad |
| `longitude` | Decimal(10,7) (nullable) | Längengrad |
| `state` | Enum | operational, planned, closed, dismantled |
| `valid_from` | Date (nullable) | Gültig ab |
| `valid_to` | Date (nullable) | Gültig bis |
| `notes` | Text (nullable) | Bemerkungen |
| `created_at` | Timestamp | Erstellungsdatum |
| `updated_at` | Timestamp | Änderungsdatum |

### Basis-Attribute nach Elementtyp-Kategorie (RailML-basiert)

Der Tenant-Admin kann für jeden Elementtyp entscheiden, welche der folgenden Basis-Attribute aktiviert werden.

#### Kategorie: Gleisinfrastruktur

**Strecke (Line)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `line_number` | designator | ✓ | Streckennummer (z.B. "6100") |
| `line_category` | lineCategory | ○ | EN 15528 Kategorie (A, B1, C2...) |
| `line_type` | lineType | ○ | Hauptstrecke, Nebenstrecke |
| `begins_in_op` | beginsInOP | ○ | Referenz Anfangs-Betriebsstelle |
| `ends_in_op` | endsInOP | ○ | Referenz End-Betriebsstelle |
| `length_km` | length | ○ | Streckenlänge in km |
| `infrastructure_manager` | infrastructureManagerRef | ○ | EIU-Referenz |
| `traffic_type` | lineTrafficCode | ○ | Personen/Güter/Gemischt |

**Gleis (Track)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `track_number` | designator | ✓ | Gleisnummer |
| `track_type` | type | ○ | mainTrack, stationTrack, sidingTrack |
| `main_direction` | mainDirection | ○ | Hauptfahrtrichtung |
| `track_begin_ref` | trackBegin | ○ | Referenz Gleisanfang |
| `track_end_ref` | trackEnd | ○ | Referenz Gleisende |
| `length_m` | length | ○ | Gleislänge in Metern |

**Betriebsstelle (OperationalPoint)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `op_code` | designator | ✓ | DS100-Code oder intern |
| `op_type` | operationalType | ✓ | station, halt, junction, blockPost |
| `traffic_type` | trafficType | ○ | Personen/Güter/Gemischt |
| `timezone` | timezone | ○ | Zeitzone (z.B. "Europe/Berlin") |

#### Kategorie: Weichen und Kreuzungen

**Weiche (Switch)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `switch_number` | designator | ✓ | Weichennummer |
| `switch_type` | type | ✓ | ordinarySwitch, doubleSwitchCrossing... |
| `branch_course` | branchCourse | ○ | left, right |
| `continue_course` | continueCourse | ○ | left, right |
| `tangent_length_m` | tangentLength | ○ | Tangentenlänge |
| `is_switchable` | isSwitchable | ○ | Ob Weiche stellbar ist |
| `left_branch_radius` | leftBranch.radius | ○ | Radius linker Zweig |
| `right_branch_radius` | rightBranch.radius | ○ | Radius rechter Zweig |
| `left_branch_speed` | leftBranch.branchingSpeed | ○ | Geschw. linker Zweig |
| `right_branch_speed` | rightBranch.branchingSpeed | ○ | Geschw. rechter Zweig |

**Prellbock (BufferStop)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `buffer_stop_type` | type | ○ | fixed, braking, headRamp, sleeperCross |

#### Kategorie: Signaltechnik

**Signal (Signal)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `signal_type` | Kombi | ✓ | mainSignal, distantSignal, shuntingSignal... |
| `signal_function` | is*Signal | ✓ | speedSignal, levelCrossingSignal... |
| `mount_type` | signalConstruction.mountType | ○ | pole, gantry, ground, wall |
| `is_switchable` | isSwitchable | ○ | Schaltbar oder Festanzeige |
| `facing_direction` | direction | ○ | Signalrichtung |

**Geschwindigkeitssignal (SpeedSignal) - Untertyp von Signal**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `speed_value` | maxSpeed | ✓ | Angezeigte Geschwindigkeit km/h |
| `speed_type` | speedType | ○ | permanent, conditional, temporary |
| `is_signalized` | isSignalized | ○ | Beschildert oder nur im Buchfahrplan |

#### Kategorie: Bahnübergänge

**Bahnübergang (LevelCrossing)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `crossing_name` | designator | ✓ | Bezeichnung des BÜ |
| `road_name` | crossedElement.name | ○ | Straßen-/Wegbezeichnung |
| `road_type` | crossedElement.type | ○ | motorway, primaryRoad, footway... |
| `crossing_angle` | - | ○ | Kreuzungswinkel in Grad |
| `activation` | activation | ○ | automatic, manual, none |
| `supervision` | supervision | ○ | automatic, manual, none |
| `obstacle_detection` | obstacleDetection | ○ | automatic, manual, none |
| `has_active_protection` | protection.hasActiveProtection | ✓ | Technisch gesichert? |
| `protection_barriers` | protection.barriers | ○ | none, halfBarrier, fullBarrier |
| `protection_lights` | protection.lights | ○ | none, flashing, continuous |
| `protection_acoustic` | protection.acoustic | ○ | none, bell |
| `opens_on_demand` | opensOnDemand | ○ | Auf Anforderung öffnend |

**Zusatzattribute für ntg-BÜ (wenn has_active_protection = false):**
| Attribut | Beschreibung |
|----------|--------------|
| `sight_distance_left` | Sichtstrecke links (m) |
| `sight_distance_right` | Sichtstrecke rechts (m) |
| `required_sight_distance` | Erforderliche Sicht (berechnet) |
| `max_approach_speed` | Max. Annäherungsgeschw. (berechnet) |
| `whistle_board_distance` | Pfeiftafel-Abstand (m) |
| `has_st_andrew_cross` | Andreaskreuz vorhanden |

#### Kategorie: Ingenieurbauwerke

**Brücke / Überführung (OverCrossing)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `structure_type` | constructionType | ✓ | bridge, tunnel, movableBridge |
| `crossed_element_type` | crossedElement.type | ○ | river, road, railway... |
| `crossed_element_name` | crossedElement.name | ○ | Name des überquerten Elements |
| `length_m` | length | ○ | Bauwerkslänge |
| `clearance_height_m` | clearance | ○ | Lichte Höhe |
| `max_speed` | maxSpeed | ○ | Geschwindigkeitsbeschränkung |
| `weight_limit_t` | weightLimit | ○ | Gewichtsbeschränkung |
| `construction_year` | - | ○ | Baujahr |
| `last_inspection` | - | ○ | Letzte Hauptprüfung |

**Tunnel (UnderCrossing mit type=tunnel)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `tunnel_resistance` | tunnelResistance | ○ | Luftwiderstand |
| `has_emergency_exits` | - | ○ | Notausgänge vorhanden |
| `emergency_exit_count` | - | ○ | Anzahl Notausgänge |
| `ventilation_type` | - | ○ | Art der Belüftung |

#### Kategorie: Gleisgeometrie

**Neigungsänderung (GradientCurve)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `gradient_start` | startGradient | ✓ | Neigung am Start (‰) |
| `gradient_end` | endGradient | ✓ | Neigung am Ende (‰) |
| `curve_type` | gradientCurveType | ○ | arc, straight, mixed |
| `radius_m` | radius | ○ | Kuppen-/Wannenradius |

**Horizontalkurve (HorizontalCurve)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `curve_type` | curveType | ✓ | arc, clothoide, straight... |
| `radius_m` | radius | ✓ | Kurvenradius |
| `cant_mm` | appliedCant | ○ | Überhöhung in mm |
| `direction` | direction | ○ | left, right |

#### Kategorie: Elektrifizierung

**Fahrleitungsabschnitt (ElectrificationSection)**
| Attribut | RailML-Quelle | Erforderlich | Beschreibung |
|----------|---------------|--------------|--------------|
| `is_electrified` | isElectrified | ✓ | Elektrifiziert? |
| `contact_line_type` | contactLineType | ○ | overhead, 3rdRail... |
| `voltage` | voltage | ○ | Spannung (V) |
| `frequency` | frequency | ○ | Frequenz (Hz) |
| `max_train_current` | maxTrainCurrent | ○ | Max. Zugstrom (A) |

### Benutzerdefinierte Attribute

Der Tenant-Admin kann für jeden Elementtyp zusätzliche Attribute definieren:

**Attribut-Definition durch Tenant-Admin:**
| Feld | Beschreibung |
|------|--------------|
| `attribute_code` | Technischer Name (snake_case) |
| `label_de` | Deutsches Label |
| `label_en` | Englisches Label |
| `data_type` | string, integer, decimal, boolean, date, enum, reference |
| `is_required` | Pflichtfeld? |
| `default_value` | Standardwert |
| `validation_rules` | Laravel-Validierungsregeln |
| `enum_options` | Bei Enums: Liste der Optionen |
| `reference_type_id` | Bei Referenzen: Ziel-Elementtyp |
| `display_order` | Reihenfolge im Formular |
| `show_in_list` | In Listenansicht anzeigen? |
| `show_in_map_popup` | Im Karten-Popup anzeigen? |

**Unterstützte Datentypen:**
- `string` - Einzeiliger Text
- `text` - Mehrzeiliger Text
- `integer` - Ganze Zahl
- `decimal` - Dezimalzahl (Precision konfigurierbar)
- `boolean` - Ja/Nein
- `date` - Datum
- `datetime` - Datum mit Uhrzeit
- `enum` - Auswahlliste (Optionen vom Admin definiert)
- `reference` - Referenz auf anderes Element
- `file` - Dateianhang
- `image` - Bildanhang

### Datenbank-Schema für dynamische Attribute

```sql
-- Attribut-Definitionen pro Elementtyp
CREATE TABLE inf_element_type_attributes (
    id UUID PRIMARY KEY,
    element_type_id UUID REFERENCES inf_element_types(id),
    attribute_code VARCHAR(100) NOT NULL,
    label_de VARCHAR(255) NOT NULL,
    label_en VARCHAR(255),
    data_type VARCHAR(50) NOT NULL,
    is_required BOOLEAN DEFAULT FALSE,
    is_system_attribute BOOLEAN DEFAULT FALSE,
    is_railml_attribute BOOLEAN DEFAULT FALSE,
    railml_source VARCHAR(255), -- Original RailML-Pfad
    default_value TEXT,
    validation_rules JSONB,
    enum_options JSONB, -- [{value: 'a', label_de: 'Option A', label_en: 'Option A'}]
    reference_element_type_id UUID REFERENCES inf_element_types(id),
    display_order INTEGER DEFAULT 0,
    show_in_list BOOLEAN DEFAULT FALSE,
    show_in_map_popup BOOLEAN DEFAULT FALSE,
    show_in_vzg BOOLEAN DEFAULT FALSE, -- Für VzG-Generierung relevant
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    UNIQUE(element_type_id, attribute_code)
);

-- Attribut-Werte (EAV-Pattern)
CREATE TABLE inf_element_attribute_values (
    id UUID PRIMARY KEY,
    element_id UUID REFERENCES inf_elements(id) ON DELETE CASCADE,
    attribute_id UUID REFERENCES inf_element_type_attributes(id),
    value_string TEXT,
    value_integer BIGINT,
    value_decimal DECIMAL(20,6),
    value_boolean BOOLEAN,
    value_date DATE,
    value_datetime TIMESTAMP,
    value_reference UUID REFERENCES inf_elements(id),
    value_json JSONB, -- Für komplexe Werte
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    UNIQUE(element_id, attribute_id)
);

-- Index für schnelle Abfragen
CREATE INDEX idx_element_attribute_values_element ON inf_element_attribute_values(element_id);
CREATE INDEX idx_element_attribute_values_attribute ON inf_element_attribute_values(attribute_id);
CREATE INDEX idx_element_attribute_values_string ON inf_element_attribute_values(value_string) WHERE value_string IS NOT NULL;
CREATE INDEX idx_element_attribute_values_reference ON inf_element_attribute_values(value_reference) WHERE value_reference IS NOT NULL;
```

### Vorgeschlagene Standard-Elementtypen (Seeding)

Bei der Einrichtung eines neuen Tenants werden folgende Elementtypen als Vorlagen angelegt:

```
Infrastruktur (Wurzel)
├── Strecke
│   ├── Betriebsstelle
│   │   ├── Gleis
│   │   │   ├── Weiche
│   │   │   ├── Kreuzung
│   │   │   └── Prellbock
│   │   └── Bahnsteig
│   └── Freie Strecke
│       ├── Gleis
│       └── Bahnübergang
├── Signaltechnik
│   ├── Hauptsignal
│   ├── Vorsignal
│   ├── Rangiersignal
│   ├── Geschwindigkeitstafel
│   ├── Pfeiftafel
│   └── Sonstige Signale
├── Ingenieurbauwerke
│   ├── Brücke
│   ├── Tunnel
│   ├── Durchlass
│   ├── Stützbauwerk
│   └── Damm/Einschnitt
├── Gleisgeometrie
│   ├── Neigungsänderung
│   ├── Bogenanfang
│   └── Bogenende
└── Elektrifizierung
    ├── Fahrleitungsabschnitt
    ├── Schutzstrecke
    └── Systemtrennstelle
```

Der Tenant-Admin kann:
- Vorhandene Typen umbenennen/deaktivieren
- Neue Typen hinzufügen
- Attribute pro Typ aktivieren/deaktivieren
- Eigene Attribute hinzufügen

### UI/UX für Attributverwaltung

**Für Tenant-Admin (Einstellungen → Elementtypen):**

1. **Typ-Hierarchie-Editor**
   - Baumansicht mit Drag & Drop
   - Neuen Typ anlegen (unter Parent)
   - Typ umbenennen/löschen

2. **Attribut-Konfiguration pro Typ**
   - Tab "Basis-Attribute" (RailML)
     - Checkboxen zum Aktivieren/Deaktivieren
     - Pflichtfeld-Toggle
   - Tab "Benutzerdefinierte Attribute"
     - Attribute hinzufügen/bearbeiten/löschen
     - Reihenfolge per Drag & Drop
   - Tab "Anzeige-Optionen"
     - Welche Attribute in Liste/Popup/VzG

**Für User (Element-Formular):**

Das Formular wird dynamisch generiert:
1. System-Attribute (immer oben, Sections)
2. Basis-Attribute (aktivierte RailML-Felder)
3. Benutzerdefinierte Attribute
4. Notizen/Dokumente (immer unten)

---

## Teil 2: Implementierungsplan

### Exploration-Ergebnisse (abgeschlossen)

#### A. Personal-Modul Patterns (übertragbar auf Infrastruktur)

**Prüfzyklen-Hierarchie:**
```
MonitoringCycle (Zyklus-Definition)
    └── MonitoringEvent (Event-Templates mit Kriterien)
            └── EmployeeMonitoringEventExecution (Ausführungen)
                    └── MonitoringEventCriteriaResult (Ergebnisse)
```

**Übertragung auf Infrastruktur:**
```
InfInspectionCycle (z.B. "Weichenprüfung alle 3 Monate")
    └── InfInspectionEvent (z.B. "Sichtprüfung", "Hauptuntersuchung")
            └── InfInspectionExecution (konkrete Prüfung am Element)
                    └── InfInspectionCriteriaResult (Checklisten-Ergebnisse)
```

**Schlüssel-Patterns:**
- **Scheduling-Typen**: `relative`, `absolute`, `hybrid`
- **Dynamische Kriterien**: JSON `evaluation_criteria` → DynamicCriterionField Widget
- **Status-Workflow**: `allocated` → `scheduled` → `in_progress` → `completed` → `cancelled`
- **Inline-Actions**: Datum/Prüfer direkt in Tabelle ändern

**Referenz-Dateien:**
- `src/app/Models/MonitoringCycle.php`
- `src/app/Models/MonitoringEvent.php`
- `src/app/Models/EmployeeMonitoringEventExecution.php`
- `src/app/Filament/Admin/Resources/MonitoringCycleResource/Pages/ManageMonitoringCycleEvents.php`

---

#### B. Subscription-System Integration

**BillableItems für Infrastructure-Modul:**

```php
// 1. Modul (Basis)
[
    'code' => 'infrastructure_module',
    'name' => 'Infrastrukturmanagement',
    'item_type' => 'module',
    'module_identifier' => 'infrastructure_module',
    'price_monthly' => 99.00,
    'price_yearly' => 990.00,
    'is_core_feature' => true,
]

// 2. Features (separat buchbar)
[
    'code' => 'inf_inspection_management',
    'name' => 'Prüfmanagement',
    'item_type' => 'feature',
    'requires_module' => 'infrastructure_module',
    'price_monthly' => 29.00,
    'price_yearly' => 290.00,
]

[
    'code' => 'inf_track_geometry',
    'name' => 'Gleislagemessung',
    'item_type' => 'feature',
    'requires_module' => 'infrastructure_module',
    'price_monthly' => 39.00,
    'price_yearly' => 390.00,
]

[
    'code' => 'inf_level_crossing',
    'name' => 'ntg-BÜ-Betrachtung',
    'item_type' => 'feature',
    'requires_module' => 'infrastructure_module',
    'price_monthly' => 19.00,
    'price_yearly' => 190.00,
]

[
    'code' => 'inf_timetable_management',
    'name' => 'Trassenmanagement',
    'item_type' => 'feature',
    'requires_module' => 'infrastructure_module',
    'price_monthly' => 49.00,
    'price_yearly' => 490.00,
]

// 3. Operating Unit (zusätzliche Strecken)
[
    'code' => 'inf_operating_unit',
    'name' => 'Zusätzliche Strecke',
    'item_type' => 'operating_unit',
    'requires_module' => 'infrastructure_module',
    'price_monthly' => 19.00,
    'price_yearly' => 190.00,
]
```

**Resource-Subscription-Mapping (config/resource_subscriptions.php):**
```php
'resources' => [
    // Infrastructure Core
    'InfElementTypeResource' => ['module' => 'infrastructure_module', 'feature' => null],
    'InfElementResource' => ['module' => 'infrastructure_module', 'feature' => null],
    'InfLineResource' => ['module' => 'infrastructure_module', 'feature' => null],

    // Inspection Management Feature
    'InfInspectionCycleResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_inspection_management'],
    'InfInspectionResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_inspection_management'],
    'InfDefectResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_inspection_management'],

    // Track Geometry Feature
    'InfTrackMeasurementResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_track_geometry'],

    // Level Crossing Feature
    'InfLevelCrossingResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_level_crossing'],

    // Timetable Management Feature
    'InfTrainPathResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
    'InfTrainPathOrderResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
],

'pages' => [
    'InfrastructureMapPage' => ['module' => 'infrastructure_module', 'feature' => null],
    'SpeedChartPage' => ['module' => 'infrastructure_module', 'feature' => null],
    'InspectionDashboardPage' => ['module' => 'infrastructure_module', 'feature' => 'inf_inspection_management'],
    'TrackGeometryViewerPage' => ['module' => 'infrastructure_module', 'feature' => 'inf_track_geometry'],
],
```

**Referenz-Dateien:**
- `src/app/Models/BillableItem.php`
- `src/app/Models/SubscriptionItem.php`
- `src/app/Services/SubscriptionAccessService.php`
- `src/app/Filament/Concerns/HasSubscriptionAccess.php`
- `config/resource_subscriptions.php`

---

#### C. Flutter App Patterns

**Feature-Struktur für Infrastructure:**
```
railsky_mobile/lib/features/infrastructure/
├── data/
│   ├── datasources/
│   │   ├── infrastructure_remote_datasource.dart    # Retrofit API
│   │   └── infrastructure_local_datasource.dart     # Isar Queries
│   ├── models/
│   │   ├── inf_element_model.dart                   # @collection
│   │   ├── inf_line_model.dart
│   │   ├── inf_inspection_execution_model.dart
│   │   ├── inf_defect_model.dart
│   │   └── criteria_result.dart
│   └── repositories/
│       └── infrastructure_repository_impl.dart
├── domain/
│   └── repositories/
│       └── infrastructure_repository.dart
└── presentation/
    ├── pages/
    │   ├── inf_element_list_page.dart
    │   ├── inf_element_detail_page.dart
    │   ├── inf_inspection_execution_page.dart
    │   └── inf_defect_form_page.dart
    ├── providers/
    │   ├── inf_element_provider.dart               # @riverpod
    │   ├── inf_inspection_provider.dart
    │   └── inf_defect_provider.dart
    └── widgets/
        ├── inf_element_list_item.dart
        ├── inf_map_widget.dart                      # Leaflet/OSM
        └── inf_defect_photo_widget.dart
```

**Isar Model Pattern:**
```dart
@collection
class InfElementModel {
  Id id = Isar.autoIncrement;

  @Index()
  late int elementId;           // Server ID

  @Index()
  late int lineId;              // Strecken-Filter

  late String code;
  late String name;
  late int elementTypeId;
  late double? kmFrom;
  late double? kmTo;
  late double? latitude;
  late double? longitude;

  // Dynamische Attribute als JSON
  String? attributeValuesJson;

  // Offline-Tracking
  bool hasLocalChanges = false;
  DateTime? lastSyncedAt;
  bool needsUpload = false;
}
```

**API Endpoints (Backend):**
```
GET  /api/v1/infrastructure/sync          # Initial sync payload
GET  /api/v1/infrastructure/elements      # Alle Elemente
GET  /api/v1/infrastructure/elements/{id} # Element-Details
POST /api/v1/infrastructure/defects       # Mangel erfassen
POST /api/v1/infrastructure/inspections/{id}/execute  # Prüfung durchführen
```

**Referenz-Dateien:**
- `railsky_mobile/lib/features/personnel/data/models/employee_monitoring_event_execution_model.dart`
- `railsky_mobile/lib/features/personnel/presentation/providers/monitoring_event_execution_provider.dart`
- `railsky_mobile/lib/features/sync/presentation/providers/sync_provider.dart`
- `railsky_mobile/lib/core/storage/isar_service.dart`

---

### Implementierungs-Phasen (Priorisiert)

#### Phase 1: Basis-Modul (Web) ⭐ PRIORITÄT
**Ziel:** Grundlegende Infrastruktur-Verwaltung mit Karte und Visualisierungen

1. [ ] Datenbank-Migrationen erstellen (`inf_*` Tabellen)
   - `inf_lines` (Strecken)
   - `inf_element_types` (Elementtypen-Baum)
   - `inf_elements` (Element-Instanzen)
   - `inf_element_type_attributes` (Attribut-Definitionen)
   - `inf_element_attribute_values` (Attribut-Werte EAV)
   - `inf_user_line_assignments` (User-Strecken-Zuordnung)
   - `inf_speed_restrictions` (Langsamfahrstellen)
2. [ ] Models erstellen (InfLine, InfElementType, InfElement, etc.)
3. [ ] BillableItem-Seeder für `infrastructure_module`
4. [ ] Filament Resources:
   - `InfLineResource` (Strecken-Verwaltung)
   - `InfElementTypeResource` (Elementtypen mit Baumansicht)
   - `InfElementResource` (Elemente mit dynamischen Attributen)
   - `InfSpeedRestrictionResource` (Langsamfahrstellen)
5. [ ] Strecken-Wechsler im Header (analog Betriebsteil-Wechsler)
6. [ ] `HasInfrastructureLineAccess` Trait für Resources
7. [ ] InfrastructureMapPage:
   - Leaflet/OSM Integration
   - Layer-System pro Elementtyp
   - Click-to-Place für Koordinaten
   - Popup/Seitenleiste bei Klick
8. [ ] SpeedChartPage (VzG):
   - Automatische Generierung aus Geschwindigkeits-Elementen
   - PDF/Excel Export
   - Versionierung
9. [ ] TemporaryRestrictionPage (La-Verzeichnis):
   - Workflow: Entwurf → Genehmigt → Aktiv → Aufgehoben
   - Icon-Verwaltung (XML-Import)

#### Phase 2: Trassenmanagement (Feature) ⭐ ZWEITE PRIORITÄT
**Ziel:** Vollständiges Trassenmanagement für EIU

1. [ ] Datenbank-Migrationen:
   - `inf_operational_points` (Betriebsstellen mit Fahrzeiten)
   - `inf_travel_times` (Fahrzeiten zwischen Betriebsstellen)
   - `inf_railway_operators` (EVU/Kunden)
   - `inf_train_paths` (Trassen)
   - `inf_train_path_orders` (Bestellungen)
   - `inf_train_path_prices` (Trassenentgelte)
2. [ ] Models und Filament Resources
3. [ ] TrainPathPlannerPage:
   - Grafischer Trassenplaner
   - Konfliktprüfung (zwei Züge auf eingleisiger Strecke)
4. [ ] EVU-Kundenverwaltung
5. [ ] Bestellungs-Workflow
6. [ ] Trassenentgelt-Berechnung

#### Phase 3: Flutter App (Nachgelagert)
**Ziel:** Mobile Infrastruktur-Ansicht (zunächst nur lesend)

1. [ ] Infrastructure Feature-Modul erstellen
2. [ ] Isar Models für Elemente
3. [ ] Sync-Integration (`/api/v1/infrastructure/sync`)
4. [ ] Element-Liste mit Suche
5. [ ] Element-Detail-Ansicht
6. [ ] Kartenansicht (flutter_map/leaflet)
7. [ ] Offline-Cache für zugewiesene Strecken

#### Phase 4: Prüfmanagement (Feature)
**Ziel:** Wartungszyklen und Mängelmanagement

1. [ ] Datenbank-Migrationen (Inspection-Tabellen)
2. [ ] InfInspectionCycle, InfInspectionEvent Models
3. [ ] Prüfzyklus-Definition pro Elementtyp
4. [ ] InfInspectionExecution mit Kriterien
5. [ ] Mängelmanagement (InfDefect)
6. [ ] Benachrichtigungen (vor/überfällige Prüfungen)
7. [ ] Flutter: Prüfungen durchführen, Mängel erfassen

#### Phase 5: Weitere Zusatz-Features
1. [ ] Gleislagemessung (`inf_track_geometry`)
   - CSV/DAT Import mit Spalten-Mapping
   - Grenzwert-System
   - Visualisierung (Charts, Karte)
2. [ ] ntg-BÜ (`inf_level_crossing`)
   - Sichtflächen-Erfassung
   - Abgeleitete Signalisierung
   - Jährliche Prüfung

---

## Teil 3: Technische Architektur

### Datenbank-Schema (Haupttabellen)

```sql
-- Strecken (Operating Unit für Infrastruktur)
CREATE TABLE inf_lines (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id UUID REFERENCES tenants(id),
    code VARCHAR(50) NOT NULL,              -- z.B. "6100"
    name VARCHAR(255) NOT NULL,             -- z.B. "Hamburg - Berlin"
    description TEXT,
    infrastructure_manager VARCHAR(255),
    line_category VARCHAR(50),              -- EN 15528
    line_type VARCHAR(50),                  -- mainLine, branchLine
    length_km DECIMAL(10,3),
    begins_in_op_id UUID,                   -- Anfangs-Betriebsstelle
    ends_in_op_id UUID,                     -- End-Betriebsstelle
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    deleted_at TIMESTAMP,
    UNIQUE(tenant_id, code)
);

-- Elementtypen (Baumstruktur, Tenant-definierbar)
CREATE TABLE inf_element_types (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id UUID REFERENCES tenants(id),
    parent_id UUID REFERENCES inf_element_types(id),
    code VARCHAR(100) NOT NULL,
    name_de VARCHAR(255) NOT NULL,
    name_en VARCHAR(255),
    icon VARCHAR(100),                      -- Heroicon oder Custom
    color VARCHAR(7),                       -- Hex-Color für Karte
    railml_type VARCHAR(100),               -- Mapping zu RailML
    is_system_type BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    sort_order INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    deleted_at TIMESTAMP,
    UNIQUE(tenant_id, code)
);

-- Elemente (Instanzen)
CREATE TABLE inf_elements (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id UUID REFERENCES tenants(id),
    line_id UUID REFERENCES inf_lines(id),
    element_type_id UUID REFERENCES inf_element_types(id),
    parent_id UUID REFERENCES inf_elements(id),
    code VARCHAR(100) NOT NULL,             -- z.B. "W1", "N1"
    name VARCHAR(255) NOT NULL,
    km_from DECIMAL(10,3),
    km_to DECIMAL(10,3),
    latitude DECIMAL(10,7),
    longitude DECIMAL(10,7),
    state VARCHAR(50) DEFAULT 'operational', -- operational, planned, closed, dismantled
    valid_from DATE,
    valid_to DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    deleted_at TIMESTAMP,
    UNIQUE(tenant_id, line_id, code)
);

-- Dynamische Attribut-Werte (EAV)
-- Siehe "Dynamisches Attribut-System" Abschnitt

-- Prüfzyklen
CREATE TABLE inf_inspection_cycles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id UUID REFERENCES tenants(id),
    element_type_id UUID REFERENCES inf_element_types(id),
    line_id UUID REFERENCES inf_lines(id),  -- Optional: Strecken-spezifisch
    code VARCHAR(100) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    interval_months INTEGER NOT NULL,
    warning_days_before INTEGER DEFAULT 30,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    deleted_at TIMESTAMP
);

-- Prüfungs-Events (Templates)
CREATE TABLE inf_inspection_events (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    inspection_cycle_id UUID REFERENCES inf_inspection_cycles(id),
    code VARCHAR(100) NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    is_mandatory BOOLEAN DEFAULT TRUE,
    evaluation_criteria JSONB,              -- Analog MonitoringEvent
    instructions TEXT,
    required_documentation JSONB,
    scheduling_type VARCHAR(20) DEFAULT 'relative',
    due_after_days INTEGER,
    due_before_days INTEGER,
    duration_minutes INTEGER,
    sort_order INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Prüfungs-Ausführungen
CREATE TABLE inf_inspection_executions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    element_id UUID REFERENCES inf_elements(id),
    inspection_event_id UUID REFERENCES inf_inspection_events(id),
    planned_date DATE,
    executed_at TIMESTAMP,
    executor_id UUID REFERENCES users(id),
    status VARCHAR(20) DEFAULT 'scheduled',  -- allocated, scheduled, in_progress, completed, cancelled
    result VARCHAR(20),                       -- passed, failed, conditional
    notes TEXT,
    signature_data TEXT,                      -- Base64 Unterschrift
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Prüfungs-Kriterien-Ergebnisse
CREATE TABLE inf_inspection_criteria_results (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    inspection_execution_id UUID REFERENCES inf_inspection_executions(id),
    criterion_key VARCHAR(100) NOT NULL,
    criterion_type VARCHAR(50),
    score DECIMAL(10,2),
    max_score DECIMAL(10,2),
    text_value TEXT,
    boolean_value BOOLEAN,
    timestamp_value TIMESTAMP,
    note_value TEXT,
    additional_data JSONB,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- Mängel
CREATE TABLE inf_defects (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    tenant_id UUID REFERENCES tenants(id),
    element_id UUID REFERENCES inf_elements(id),  -- Optional
    line_id UUID REFERENCES inf_lines(id),
    inspection_execution_id UUID REFERENCES inf_inspection_executions(id),  -- Optional
    code VARCHAR(100),
    title VARCHAR(255) NOT NULL,
    description TEXT,
    km_location DECIMAL(10,3),
    latitude DECIMAL(10,7),
    longitude DECIMAL(10,7),
    severity VARCHAR(20) NOT NULL,           -- critical, major, minor
    status VARCHAR(20) DEFAULT 'open',       -- open, in_progress, resolved, verified
    due_date DATE,
    reported_by_id UUID REFERENCES users(id),
    assigned_to_id UUID REFERENCES users(id),
    resolved_at TIMESTAMP,
    resolved_by_id UUID REFERENCES users(id),
    photos JSONB,                            -- Array von Datei-Referenzen
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    deleted_at TIMESTAMP
);

-- User-Strecken-Zuordnung
CREATE TABLE inf_user_line_assignments (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id),
    line_id UUID REFERENCES inf_lines(id),
    role VARCHAR(50),                        -- admin, inspector, viewer
    assigned_at TIMESTAMP DEFAULT NOW(),
    assigned_by_id UUID REFERENCES users(id),
    created_at TIMESTAMP DEFAULT NOW(),
    UNIQUE(user_id, line_id)
);
```

### Geplante Filament Resources:

- `InfrastructureElementTypeResource` - Elementtypen (Baumstruktur)
- `InfrastructureElementResource` - Elemente (hierarchisch)
- `SpeedChartResource` - Geschwindigkeitsverzeichnis (generiert aus Elementen)
- `LevelCrossingResource` - Bahnübergänge (ntg-BÜ mit Sichtflächen)
- `TemporaryRestrictionResource` - Langsamfahrstellen
- `InfrastructureInspectionCycleResource` - Prüfzyklen
- `InfrastructureInspectionResource` - Prüfungen
- `InfrastructureDefectResource` - Mängel
- `TrainPathResource` - Trassen
- `TrainPathOrderResource` - Bestellungen
- `RailwayOperatorResource` - EVU/Kunden
- `NearbyConstructionResource` - Bauten in Bahnnähe
- `CrossingContractResource` - Kreuzungsverträge

### Geplante Filament Pages:

- `InfrastructureMapPage` - Kartenansicht mit Layern
- `SpeedChartPage` - VzG-Ansicht
- `TemporaryRestrictionChartPage` - La-Verzeichnis
- `InspectionDashboardPage` - Prüfungs-Übersicht
- `TrainPathPlannerPage` - Trassenplanung (später mit JS)

---

## Nächste Schritte

1. [x] ~~Exploration der bestehenden RailML-Migrationen~~ (RailML vorhanden, aber eigene `inf_*` Tabellen)
2. [x] ~~Exploration des Personal-Moduls (Prüfzyklen-Pattern)~~ (Patterns dokumentiert)
3. [x] ~~Detaillierten Implementierungsplan erstellen~~ (Phasen 1-5 definiert)
4. [ ] **Priorisierung der Features mit Benutzer abstimmen**
5. [ ] Datenbank-Migrationen für Phase 1 erstellen
6. [ ] BillableItem-Seeder für `infrastructure_module` erstellen
7. [ ] Erste Filament Resources implementieren

---

## Appendix: Referenz-Dateien aus Exploration

### Personal-Modul (Patterns)
| Datei | Zweck |
|-------|-------|
| `src/app/Models/MonitoringCycle.php` | Zyklus-Definition |
| `src/app/Models/MonitoringEvent.php` | Event-Templates mit Scheduling |
| `src/app/Models/EmployeeMonitoringEventExecution.php` | Ausführungs-Instanzen |
| `src/app/Models/MonitoringEventCriteriaResult.php` | Kriterien-Ergebnisse |
| `src/app/Filament/Admin/Resources/MonitoringCycleResource/Pages/ManageMonitoringCycleEvents.php` | Timeline-Visualisierung |
| `src/app/Filament/Concerns/HasSubscriptionAccess.php` | Subscription-Prüfung |
| `src/app/Filament/Concerns/HasEmployeeAccessControl.php` | Divisions-Filter |

### Subscription-System
| Datei | Zweck |
|-------|-------|
| `src/app/Models/BillableItem.php` | Module/Features/Units Definition |
| `src/app/Models/SubscriptionItem.php` | Tenant-Subscriptions |
| `src/app/Services/SubscriptionAccessService.php` | Zugriffsprüfung (cached) |
| `config/resource_subscriptions.php` | Resource-Mapping |
| `src/database/seeders/TrainingAndExamBillableItemsSeeder.php` | Seeder-Pattern |

### Flutter App
| Datei | Zweck |
|-------|-------|
| `railsky_mobile/lib/features/personnel/data/models/employee_monitoring_event_execution_model.dart` | Isar-Model mit Offline-Tracking |
| `railsky_mobile/lib/features/personnel/presentation/providers/monitoring_event_execution_provider.dart` | Riverpod State |
| `railsky_mobile/lib/features/personnel/presentation/widgets/dynamic_criterion_field.dart` | Dynamische Kriterien-UI |
| `railsky_mobile/lib/features/sync/presentation/providers/sync_provider.dart` | Sync-Logik |
| `railsky_mobile/lib/core/storage/isar_service.dart` | Isar-Initialisierung |
