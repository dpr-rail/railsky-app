# Software Bill of Materials (SBOM)
## BSI-TR-03185 & BSI-TR-03183 Compliance

**Produkt:** Railsky - Railway Infrastructure & Personnel Management System
**Version:** 1.1
**Erstellt:** 2025-10-24
**Zuletzt überarbeitet:** 2026-07-14 (Open-Source-Pivot: Stripe-Payment-Dependency entfernt,
Lieferant/Lizenz-Angaben an self-hosted AGPL-3.0-Modell angepasst)
**Format:** CycloneDX JSON / Composer JSON

---

## 1. Übersicht

Dieses Verzeichnis enthält die Software Bill of Materials (SBOM) für Railsky gemäß:
- **BSI-TR-03183-2:** Cyber Resilience Requirements - Part 2: SBOM
- **BSI-TR-03185:** Sicherer Software-Lebenszyklus (PROD.DEV.L.2)
- **NTIA Minimum Elements:** https://www.ntia.gov/sbom

---

## 2. SBOM-Dateien

### 2.1 Aktuell verfügbare SBOMs

| Datei | Beschreibung | Format | Generiert |
|-------|--------------|--------|-----------|
| `sbom-composer.json` | Alle PHP-Dependencies (inkl. transitive) | Composer JSON | Automatisch |
| `sbom-composer-direct.json` | Nur direkte PHP-Dependencies | Composer JSON | Automatisch |
| `sbom-cyclonedx.json` | CycloneDX SBOM (Standard-Format) | CycloneDX 1.4 | Bei Release |

### 2.2 Generierung

#### Composer-basierte SBOM (Täglich/Bei Build)
```bash
# Alle Dependencies
composer show --format=json > sbom-composer.json

# Nur direkte Dependencies
composer show --direct --format=json > sbom-composer-direct.json

# Mit Details
composer show --all --format=json > sbom-composer-full.json
```

#### CycloneDX SBOM (Bei Release)
```bash
# Installation des Tools (einmalig)
composer require --dev cyclonedx/cyclonedx-php-composer

# SBOM generieren
composer make-sbom --output-format=JSON --spec-version=1.4 --output-file=sbom-cyclonedx.json
```

---

## 3. SBOM-Inhalte (Minimum Elements nach NTIA)

### 3.1 Supplier Name (Lieferant)
**Railsky-Projekt** (Open Source, self-hosted — jeder Betreiber installiert seine eigene
Instanz aus dem GitHub-Repository, es gibt keinen zentralen Hosting-Anbieter)
Für Dependencies: Siehe jeweilige Pakete in SBOM

### 3.2 Component Name (Komponenten-Name)
```
railsky/railsky (Hauptprodukt)
laravel/framework
filament/filament
spatie/laravel-permission
... (siehe SBOM-Dateien)
```

### 3.3 Version
Siehe `version` Feld in SBOM-Dateien

### 3.4 Other Unique Identifiers
- **Composer Package Name:** z.B. `laravel/framework:^12.0`
- **Git Commit Hash:** Bei Releases
- **PURL (Package URL):** `pkg:composer/laravel/framework@12.0`

### 3.5 Dependency Relationship
- **Direct Dependencies:** In `require` (composer.json)
- **Transitive Dependencies:** Automatisch aufgelöst durch Composer

### 3.6 Author (SBOM Data)
**Railsky Security Team** (security@railsky.app)
**Tool:** Composer + CycloneDX

### 3.7 Timestamp
Siehe `generated` Feld in CycloneDX SBOM

---

## 4. Hauptkomponenten (Direkte Dependencies)

### 4.1 Framework & Core
| Package | Version | License | Purpose | Security-Relevant |
|---------|---------|---------|---------|-------------------|
| laravel/framework | ^12.0 | MIT | PHP Framework | ✅ Ja |
| filament/filament | ^4.0 | MIT | Admin Panel | ✅ Ja |
| livewire/livewire | ^3.0 | MIT | Frontend Framework | ✅ Ja |

### 4.2 Authentication & Authorization
| Package | Version | License | Purpose | Security-Relevant |
|---------|---------|---------|---------|-------------------|
| laravel/sanctum | ^4.0 | MIT | API Authentication | ✅ Ja |
| spatie/laravel-permission | ^6.0 | MIT | Role-Based Access Control | ✅ Ja |

### 4.3 Database & Storage
| Package | Version | License | Purpose | Security-Relevant |
|---------|---------|---------|---------|-------------------|
| doctrine/dbal | ^4.3 | MIT | Database Schema Abstraction (Migrationen) | ⚠️ Mittel |

### 4.4 2FA & QR-Code
| Package | Version | License | Purpose | Security-Relevant |
|---------|---------|---------|---------|-------------------|
| pragmarx/google2fa-laravel | ^3.0 | MIT | TOTP-basierte Zwei-Faktor-Authentifizierung | ✅ Ja |
| simplesoftwareio/simple-qrcode | ^4.2 | MIT | QR-Code-Generierung (Mobile-App-Onboarding) | ✅ Ja |

### 4.5 PDF & Dokumente
| Package | Version | License | Purpose | Security-Relevant |
|---------|---------|---------|---------|-------------------|
| barryvdh/laravel-dompdf | ^3.1 | MIT | PDF-Generierung | ⚠️ Mittel |
| tecnickcom/tcpdf | ^7.0 | LGPL-3.0-or-later | PDF-Generierung (HTML → PDF; Schriftdefinitionen in `resources/pdf-fonts`). Zieht die `tecnickcom/tc-lib-*`-Pakete (ebenfalls LGPL-3.0-or-later) nach | ⚠️ Mittel |
| phpoffice/phpspreadsheet | ^5.5 | MIT | Excel-Import/-Export | ⚠️ Mittel |

*(Vollständige Liste siehe sbom-composer.json)*

---

## 5. Known Vulnerabilities (PROD.DEV.G.3)

### 5.1 Automatisches Scanning
```bash
# Täglich ausführen (automatisiert via CI/CD):
composer audit

# Output:
# - Keine bekannten Schwachstellen: OK
# - Schwachstellen gefunden: Sofortige Benachrichtigung an Security Team
```

### 5.2 Vulnerability Tracking
Bekannte Schwachstellen werden getrackt in:
- `SECURITY.md` (Security Advisories)
- GitHub Security Advisories
- Internes Ticketsystem

### 5.3 Patch-Strategie
Siehe `SECURITY.md` Abschnitt 8: Dependency-Management

---

## 6. Lizenzen-Compliance

### 6.1 Verwendete Lizenzen
```bash
# Lizenz-Übersicht generieren:
composer licenses
```

### 6.2 Erlaubte Lizenzen
- ✅ MIT
- ✅ Apache-2.0
- ✅ BSD-3-Clause
- ✅ ISC
- ⚠️ GPL (nur als separates Projekt, nicht verlinkt)

### 6.3 Nicht erlaubte Lizenzen
- ❌ AGPL (Copyleft-Konflikt mit proprietärem Code)
- ❌ Proprietary ohne kommerzielle Lizenz

---

## 7. Herkunftsnachweise (Provenance)

### 7.1 Vertrauenswürdige Quellen (PROD.DEV.G.1)
Alle Komponenten stammen aus:
- ✅ **Packagist.org** (offizielle Composer-Registry)
- ✅ **GitHub.com** (offizielle Repositories)
- ✅ **NPM Registry** (für JavaScript-Dependencies)

### 7.2 Integritätssicherung (PROD.DEV.G.2)
```json
// composer.lock enthält SHA256-Hashes für alle Pakete:
{
    "packages": [
        {
            "name": "laravel/framework",
            "version": "v12.0.0",
            "source": {
                "type": "git",
                "url": "https://github.com/laravel/framework.git",
                "reference": "abc123def456..." // Git Commit Hash
            },
            "dist": {
                "type": "zip",
                "url": "https://api.github.com/repos/laravel/framework/zipball/abc123",
                "reference": "abc123def456...",
                "shasum": "sha256:..." // Integrität
            }
        }
    ]
}
```

### 7.3 Verifikation
```bash
# Bei jeder Installation prüft Composer automatisch:
composer install --prefer-dist

# Verifiziert:
# 1. SHA256 Checksums
# 2. Git Commit Hashes
# 3. Package Signatures (wenn verfügbar)
```

---

## 8. Build-Reproduzierbarkeit (PROD.DEV.I.3 & I.4)

### 8.1 Deterministische Builds
```bash
# composer.lock garantiert identische Dependency-Versionen
# Bei jedem Build wird exakt die gleiche Version verwendet

# Build Command:
composer install --no-dev --optimize-autoloader --no-interaction
```

### 8.2 Build-Logs
Alle Builds loggen:
- Timestamp
- Composer Version
- PHP Version
- Installierte Packages + Versionen
- Git Commit Hash (des Hauptprojekts)

Speicherort: `storage/logs/build.log` (bei CI/CD)

---

## 9. SBOM-Updates

### 9.1 Aktualisierungszyklen
- **Bei jedem Dependency-Update:** SBOM neu generieren
- **Bei jedem Release:** CycloneDX SBOM erstellen
- **Täglich:** Automatisches Vulnerability-Scanning

### 9.2 Versionierung
SBOMs werden mit folgender Namenskonvention archiviert:
```
sbom-railsky-v1.0.0-cyclonedx.json
sbom-railsky-v1.0.0-composer.json
```

### 9.3 Distribution
SBOMs werden bereitgestellt:
- ✅ Im GitHub Repository (öffentlich)
- ✅ Bei Releases (Download-Link)
- ✅ Auf Anfrage (security@railsky.app)

---

## 10. CycloneDX SBOM-Struktur (Beispiel)

```json
{
  "bomFormat": "CycloneDX",
  "specVersion": "1.4",
  "serialNumber": "urn:uuid:...",
  "version": 1,
  "metadata": {
    "timestamp": "2025-10-24T12:00:00Z",
    "tools": [
      {
        "vendor": "CycloneDX",
        "name": "cyclonedx-php-composer",
        "version": "4.x"
      }
    ],
    "component": {
      "type": "application",
      "bom-ref": "pkg:composer/railsky/railsky@1.0.0",
      "name": "railsky",
      "version": "1.0.0",
      "description": "Railway Infrastructure & Personnel Management",
      "licenses": [
        {
          "license": {
            "id": "AGPL-3.0-or-later"
          }
        }
      ]
    }
  },
  "components": [
    {
      "type": "library",
      "bom-ref": "pkg:composer/laravel/framework@12.0.0",
      "name": "laravel/framework",
      "version": "12.0.0",
      "licenses": [
        {
          "license": {
            "id": "MIT"
          }
        }
      ],
      "purl": "pkg:composer/laravel/framework@12.0.0",
      "externalReferences": [
        {
          "type": "website",
          "url": "https://laravel.com"
        },
        {
          "type": "vcs",
          "url": "https://github.com/laravel/framework"
        }
      ]
    }
    // ... weitere Komponenten
  ],
  "dependencies": [
    {
      "ref": "pkg:composer/railsky/railsky@1.0.0",
      "dependsOn": [
        "pkg:composer/laravel/framework@12.0.0",
        "pkg:composer/filament/filament@4.0.0"
        // ...
      ]
    }
  ]
}
```

---

## 11. Integration in CI/CD (Geplant)

```yaml
# .github/workflows/sbom.yml
name: Generate SBOM
on:
  release:
    types: [published]
  push:
    branches: [main]

jobs:
  sbom:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'

      - name: Install Dependencies
        run: composer install --no-dev

      - name: Generate Composer SBOM
        run: composer show --format=json > sbom-composer-${{ github.ref_name }}.json

      - name: Generate CycloneDX SBOM
        run: |
          composer require --dev cyclonedx/cyclonedx-php-composer
          composer make-sbom --output-format=JSON --output-file=sbom-cyclonedx-${{ github.ref_name }}.json

      - name: Upload SBOM as Artifact
        uses: actions/upload-artifact@v3
        with:
          name: sbom
          path: sbom-*.json

      - name: Attach SBOM to Release
        if: github.event_name == 'release'
        uses: softprops/action-gh-release@v1
        with:
          files: sbom-*.json
```

---

## 12. Kontakt

### 12.1 SBOM-Anfragen
📧 **E-Mail:** security@railsky.app
**Betreff:** SBOM Request - Version [X.Y.Z]

### 12.2 Schwachstellen in Dependencies
Siehe `SECURITY.md` für Reporting-Prozess

---

## 13. Compliance-Checkliste

- ✅ SBOM wird bei jedem Release generiert (PROD.DEV.L.1)
- ✅ SBOM enthält NTIA Minimum Elements
- ✅ Herkunftsnachweise dokumentiert (PROD.DEV.L.2)
- ✅ Integritätsprüfung vor Verwendung (composer.lock)
- ✅ Lizenzen-Compliance geprüft
- ✅ Vulnerability-Scanning automatisiert
- ✅ SBOM öffentlich verfügbar (GitHub/Releases)
- ⏳ CycloneDX-Format (bei nächstem Release)

---

**Erstellt:** 2025-10-24
**Nächste Review:** Bei jedem Release
**Verantwortlich:** Security Team + DevOps
**Format-Version:** CycloneDX 1.4 / Composer JSON

---

## Anhang: Nützliche Links

- **NTIA SBOM:** https://www.ntia.gov/sbom
- **CycloneDX Spec:** https://cyclonedx.org/specification/overview/
- **BSI-TR-03183-2:** https://www.bsi.bund.de/dok/TR-03183
- **Composer SBOM:** https://getcomposer.org/doc/03-cli.md#show
