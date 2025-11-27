# 🧪 Feature Tests Plan für RailSky App

## Übersicht

Feature-Tests testen komplette User-Workflows und Interaktionen zwischen mehreren Komponenten. Im Gegensatz zu Unit-Tests (die einzelne Methoden testen) testen Feature-Tests das Zusammenspiel von Controller, Service, Model, Middleware und Datenbank.

## 🎯 Priorität 1: Subscription & Billing System (Kern-Features)

### 1.1 Subscription Lifecycle Tests
**Datei:** `tests/Feature/SubscriptionLifecycleTest.php`

- ✅ **Tenant kann Modul abonnieren (Trial)**
  - Trial-Subscription wird erstellt
  - Status ist "active" mit is_trial = true
  - subscription_end ist in 30 Tagen
  - Tenant kann auf Modul-Features zugreifen

- ✅ **Tenant kann Modul abonnieren (Paid - Yearly)**
  - Subscription wird mit billing_period "yearly" erstellt
  - Korrekte Preisberechnung (price_yearly)
  - subscription_end ist in 1 Jahr
  - is_trial = false

- ✅ **Tenant kann Feature zu bestehendem Modul hinzufügen**
  - Feature benötigt aktives Modul
  - Feature-Subscription läuft bis Ende des Modul-Subscriptions
  - Tenant kann auf Feature zugreifen

- ✅ **Subscription läuft automatisch ab nach subscription_end**
  - Status wechselt von "active" zu "expired"
  - Tenant verliert Zugriff auf Modul/Feature
  - Grace Period (Read-Only) beginnt

- ✅ **Tenant kann Subscription in Grace Period reaktivieren**
  - Innerhalb 30 Tage nach Ablauf
  - Status wechselt zurück zu "active"
  - Neue subscription_end wird gesetzt
  - Zugriff wird wiederhergestellt

- ✅ **Subscription wird nach Grace Period deaktiviert**
  - Nach 30 Tagen in "expired" → "read_only"
  - Nach weiteren 30 Tagen → "deactivated"
  - Tenant wird ausgeloggt bei "deactivated"

- ✅ **Super-Admin kann deaktivierte Subscription reaktivieren**
  - Zwischen 30-120 Tage nach Ablauf
  - Status wechselt zu "active"
  - Neue Laufzeit wird gesetzt

- ✅ **Subscription wird nach 120 Tagen lösch-berechtigt**
  - Status bleibt "deactivated"
  - Kann nicht mehr reaktiviert werden
  - Nur Löschung durch Super-Admin möglich

### 1.2 Subscription Cancellation Tests
**Datei:** `tests/Feature/SubscriptionCancellationTest.php`

- ✅ **Tenant-Admin kann Subscription kündigen**
  - Kündigung wird vorgemerkt
  - Subscription läuft bis subscription_end weiter
  - Keine automatische Verlängerung
  - Status wechselt zu "cancelled" nach Ablauf

- ✅ **Tenant-Admin kann Kündigung widerrufen**
  - Nur möglich solange Subscription aktiv
  - cancellation_requested_at wird auf null gesetzt
  - Automatische Verlängerung wieder möglich

- ✅ **Gekündigte Subscription wird nicht automatisch verlängert**
  - Nach subscription_end → "cancelled"
  - Zugriff endet sofort
  - Keine Grace Period für gekündigte Subscriptions

- ✅ **Super-Delete: Tenant kann alle Modul-Daten löschen**
  - Nur für gekündigte/expired/deactivated Subscriptions
  - Zweifache Bestätigung erforderlich
  - Alle Modul-Daten werden unwiderruflich gelöscht
  - Audit-Log per E-Mail an Tenant-Admin

### 1.3 Operating Units Tests
**Datei:** `tests/Feature/OperatingUnitsTest.php`

- ✅ **Tenant kann Operating Units hinzufügen**
  - quantity wird erhöht
  - Preis wird neu berechnet (pro Einheit)
  - Subscription bleibt aktiv

- ✅ **Tenant kann Operating Units reduzieren**
  - quantity wird verringert
  - Preis wird neu berechnet
  - Minimum 1 Operating Unit bleibt erhalten

- ✅ **Operating Unit Subscription läuft mit Modul ab**
  - Wenn Modul gekündigt wird, werden Operating Units mit gekündigt
  - Gleiche subscription_end wie Modul

## 🎯 Priorität 2: Authentifizierung & Zugriffskontrolle

### 2.1 Authentication Tests
**Datei:** `tests/Feature/Auth/LoginTest.php`

- ✅ **User kann sich mit korrekten Credentials einloggen**
  - Email + Passwort korrekt
  - Redirect zu Dashboard
  - Session wird erstellt

- ✅ **User kann sich nicht mit falschen Credentials einloggen**
  - Fehlermeldung wird angezeigt
  - Keine Session erstellt
  - Rate Limiting nach 5 Versuchen

- ✅ **User kann sich ausloggen**
  - Session wird zerstört
  - Redirect zu Login
  - Kein Zugriff auf geschützte Routen

- ✅ **Deaktivierter Tenant kann sich nicht einloggen**
  - Subscription ist "deactivated"
  - Login wird blockiert mit Meldung
  - User wird ausgeloggt wenn Subscription während Session deaktiviert wird

### 2.2 Two-Factor Authentication Tests
**Datei:** `tests/Feature/Auth/TwoFactorAuthTest.php`

- ✅ **User kann 2FA aktivieren**
  - QR-Code wird generiert
  - Secret wird gespeichert
  - Recovery Codes werden angezeigt

- ✅ **User kann sich mit 2FA einloggen**
  - Email + Passwort korrekt
  - 2FA-Code abgefragt
  - Nur mit korrektem Code Zugriff

- ✅ **User kann 2FA-Code nicht wiederverwenden**
  - Code ist einmalig gültig
  - Ablauf nach 30 Sekunden

- ✅ **User kann Recovery Code verwenden**
  - Bei verlorener 2FA-App
  - Recovery Code wird nach Verwendung gelöscht

- ✅ **User kann 2FA deaktivieren**
  - Mit aktuellem 2FA-Code bestätigen
  - Secret und Recovery Codes werden gelöscht

### 2.3 Resource Access Control Tests
**Datei:** `tests/Feature/Auth/ResourceAccessTest.php`

- ✅ **Tenant mit Modul kann auf Modul-Resources zugreifen**
  - Navigation zeigt Modul-Einträge
  - Direkter Zugriff auf Resource-URLs erlaubt

- ✅ **Tenant ohne Modul kann nicht auf Modul-Resources zugreifen**
  - Navigation versteckt Modul-Einträge
  - Direkter Zugriff wird blockiert → "Upgrade Required" Seite

- ✅ **Tenant mit Modul+Feature kann auf Feature-Resources zugreifen**
  - Beide Subscriptions erforderlich
  - Zugriff nur wenn beide aktiv

- ✅ **System-Resources sind immer zugänglich**
  - Tenant-Einstellungen, User-Verwaltung, etc.
  - Unabhängig von Subscriptions

- ✅ **Super-Admin kann auf alle Resources zugreifen**
  - Bypass aller Subscription-Checks
  - Voller Zugriff auf Super-Admin Panel

## 🎯 Priorität 3: Marketplace & Billing

### 3.1 Marketplace Tests
**Datei:** `tests/Feature/MarketplaceTest.php`

- ✅ **Tenant sieht verfügbare Module im Marketplace**
  - Alle aktiven BillableItems werden angezeigt
  - Preise werden korrekt angezeigt
  - Trial-Option wird angezeigt

- ✅ **Tenant kann Modul im Marketplace abonnieren**
  - "Subscribe Now" Button funktioniert
  - Redirect zu Checkout (oder direkte Erstellung bei Trial)
  - Subscription wird erstellt

- ✅ **Tenant sieht bereits abonnierte Module**
  - "Subscribed" Badge wird angezeigt
  - Ablaufdatum wird angezeigt
  - "Kündigen" Button wird angezeigt

- ✅ **Tenant kann abgelaufene Module im Marketplace reaktivieren**
  - Innerhalb Grace Period
  - "Reaktivieren" Button wird angezeigt
  - Subscription wird reaktiviert

- ✅ **Tenant sieht Hinweis für deaktivierte Module**
  - "Nur durch Super-Admin reaktivierbar"
  - Keine Aktion möglich

### 3.2 Stripe Integration Tests (Mock)
**Datei:** `tests/Feature/Billing/StripeCheckoutTest.php`

- ✅ **Checkout Session wird erstellt**
  - Stripe Checkout URL wird generiert
  - Korrekte Produkt- und Preis-IDs
  - Metadata enthält tenant_id und item_code

- ✅ **Webhook verarbeitet erfolgreiche Zahlung**
  - Subscription Status → "active"
  - subscription_start und subscription_end gesetzt
  - Tenant erhält Zugriff

- ✅ **Webhook verarbeitet fehlgeschlagene Zahlung**
  - Subscription bleibt "pending" oder wird auf "expired"
  - Benachrichtigung an Tenant-Admin

- ✅ **Rechnung wird nach Zahlung erstellt**
  - Invoice-PDF wird generiert
  - E-Mail mit Rechnung wird versendet
  - Rechnung ist im System abrufbar

## 🎯 Priorität 4: Read-Only Middleware

### 4.1 Read-Only Access Tests
**Datei:** `tests/Feature/Middleware/ReadOnlyAccessTest.php`

- ✅ **Tenant in Read-Only kann GET-Requests machen**
  - Subscription Status "read_only"
  - Daten können angezeigt werden
  - Persistent Warning Notification wird angezeigt

- ✅ **Tenant in Read-Only kann keine POST/PUT/PATCH/DELETE machen**
  - Alle Write-Operations werden blockiert
  - Fehlermeldung wird angezeigt
  - Redirect zurück zur vorherigen Seite

- ✅ **Tenant mit aktiver Subscription hat vollen Zugriff**
  - Alle HTTP-Methoden erlaubt
  - Keine Einschränkungen

- ✅ **Super-Admin bypassed Read-Only Mode**
  - Voller Zugriff auch wenn Subscription "read_only"
  - Für Wartung und Support

## 🎯 Priorität 5: Preisänderungen

### 5.1 Price Change Tests
**Datei:** `tests/Feature/Billing/PriceChangeTest.php`

- ✅ **Super-Admin kann Preisänderung planen**
  - Neue Preise werden berechnet (percentage, fixed_increase, fixed_value)
  - effective_date liegt in der Zukunft
  - Status ist "scheduled"

- ✅ **Benachrichtigungen werden 30 Tage vorher versendet**
  - E-Mail an alle betroffenen Tenant-Admins
  - In-App Notification
  - Inhalt: alter Preis, neuer Preis, Datum

- ✅ **Preisänderung wird automatisch aktiviert am effective_date**
  - Command läuft täglich um 1:00 Uhr
  - Status wechselt zu "active"
  - BillableItem.price_monthly/yearly wird aktualisiert

- ✅ **Neue Subscriptions verwenden neue Preise ab effective_date**
  - Nach effective_date automatisch neue Preise
  - Vor effective_date alte Preise

- ✅ **Bestehende Subscriptions verwenden neue Preise bei Verlängerung**
  - Nur bei nächster Verlängerung
  - Nicht während laufender Periode

## 🎯 Priorität 6: Permission Matrix (Dynamic)

### 6.1 Permission Matrix Tests
**Datei:** `tests/Feature/SuperAdmin/PermissionMatrixTest.php`

- ✅ **Super-Admin kann Resources entdecken**
  - Command findet alle Filament Resources und Pages
  - ResourcePermission Records werden erstellt
  - System-Resources werden markiert

- ✅ **Super-Admin kann Module/Features zu Resources zuordnen**
  - Checkbox-Matrix funktioniert
  - ModuleFeatureResourceAccess wird erstellt
  - Cache wird geleert

- ✅ **Tenant-Zugriff funktioniert nach Permission-Änderung**
  - Resource ist nur zugänglich wenn Permission gesetzt
  - Navigation zeigt/versteckt Einträge dynamisch

- ✅ **Bulk-Aktionen funktionieren**
  - "Grant All" erteilt alle Permissions für ein Modul
  - "Revoke All" entzieht alle Permissions

## 🎯 Priorität 7: Personal Management (wenn Zeit)

### 7.1 Employee Management Tests
**Datei:** `tests/Feature/Personnel/EmployeeManagementTest.php`

- ✅ **Tenant kann Mitarbeiter erstellen**
- ✅ **Tenant kann Mitarbeiter bearbeiten**
- ✅ **Tenant kann Mitarbeiter archivieren**
- ✅ **Qualifikationen können zugewiesen werden**
- ✅ **Medizinische Untersuchungen können erfasst werden**

## 📊 Geschätzte Testanzahl

- **Priorität 1 (Subscription):** ~25 Tests
- **Priorität 2 (Auth):** ~15 Tests
- **Priorität 3 (Marketplace):** ~10 Tests
- **Priorität 4 (Read-Only):** ~4 Tests
- **Priorität 5 (Preise):** ~5 Tests
- **Priorität 6 (Permissions):** ~4 Tests
- **Priorität 7 (Personnel):** ~5 Tests

**Gesamt:** ~68 Feature Tests

## ⏱️ Zeitaufwand (geschätzt)

- Priorität 1: ~3-4 Stunden
- Priorität 2: ~2 Stunden
- Priorität 3: ~1 Stunde
- Priorität 4: ~30 Minuten
- Priorität 5: ~45 Minuten
- Priorität 6: ~30 Minuten
- Priorität 7: ~1 Stunde

**Gesamt:** ~9-10 Stunden für alle Feature Tests

## 🎯 Empfohlene Reihenfolge

1. **Start:** Priorität 1 (Subscription Lifecycle) - Das ist Ihr Kern-Business-Logic
2. **Dann:** Priorität 4 (Read-Only) - Kritisch für Subscription-Enforcement
3. **Dann:** Priorität 2 (Auth) - Sicherheit ist wichtig
4. **Optional:** Priorität 3, 5, 6, 7 - Nach Bedarf

## 💡 Vorschlag

Soll ich mit **Priorität 1** starten? Das sind die wichtigsten Tests für Ihr Subscription-System und decken die meisten kritischen User-Workflows ab.

Ich würde vorschlagen, dass wir mit **1.1 Subscription Lifecycle Tests** beginnen - das sind etwa 8 Tests, die die komplette Subscription-Journey vom Abonnieren bis zur Löschung abdecken.

Was meinen Sie?
