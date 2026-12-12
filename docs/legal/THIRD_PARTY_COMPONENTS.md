# Drittkomponenten-Management
## BSI-TR-03185 Compliance Dokument

**Produkt:** Railsky - Railway Infrastructure & Personnel Management System
**Version:** 1.2
**Datum:** 2026-10-05
**Status:** Active
**Verantwortlich:** Security Team + DevOps

---

## 1. Übersicht

Dieses Dokument beschreibt den Umgang mit Drittkomponenten (Third-Party Dependencies) gemäß:
- **BSI-TR-03185 PROD.DEV.G.1:** Vertrauenswürdige Quellen
- **BSI-TR-03185 PROD.DEV.G.2:** Integritätssicherung
- **BSI-TR-03185 PROD.DEV.G.3:** Vulnerability Management
- **BSI-TR-03185 PROD.DEV.L.2:** Herkunftsnachweise (SBOM)

---

## 2. Vertrauenswürdige Quellen (PROD.DEV.G.1)

### 2.1 Erlaubte Package-Registries

| Registry | Verwendung | Vertrauensstufe | Verifizierung |
|----------|------------|-----------------|---------------|
| **Packagist.org** | PHP/Composer Packages | ✅ Hoch | SHA256 Checksums via composer.lock |
| **NPM Registry** | JavaScript/Node Packages | ✅ Hoch | package-lock.json Integrity Hashes |
| **GitHub.com** | Source Code (Git) | ✅ Hoch | Git Commit Hashes |
| **Docker Hub** | Container Images (offiziell) | ✅ Hoch | Image Digest SHA256 |

### 2.2 Nicht erlaubte Quellen

- ❌ **Inoffizielle Mirrors** (z.B. chinesische Packagist-Mirrors)
- ❌ **Private Composer Repositories** ohne Signatur-Verifizierung
- ❌ **Ungepflegte Forks** (älter als 6 Monate ohne Updates)
- ❌ **Packages ohne Lizenz** (Copyright-Risiko)

### 2.3 Prüfung vor Aufnahme

**Checkliste für neue Dependencies:**

```markdown
- [ ] Package auf offizieller Registry verfügbar (Packagist/NPM)?
- [ ] GitHub Repository existiert und ist aktiv (letzter Commit < 6 Monate)?
- [ ] Maintainer ist vertrauenswürdig (bekannter Autor oder Organisation)?
- [ ] Lizenz ist kompatibel (MIT, Apache-2.0, BSD-3)?
- [ ] Keine bekannten kritischen Schwachstellen (composer audit)?
- [ ] Downloads > 10.000 (bei Packagist) ODER bekannter Maintainer?
- [ ] Tests vorhanden im Repository?
- [ ] Dokumentation vorhanden?
- [ ] Keine Abhängigkeit von problematischen Sub-Dependencies?
```

**Tool für Prüfung:**
```bash
# Packagist-Informationen abrufen
composer show --all vendor/package-name

# GitHub Repository prüfen
gh repo view vendor/package-name

# Security Advisories prüfen
composer audit vendor/package-name
```

---

## 3. Integritätssicherung (PROD.DEV.G.2)

### 3.1 Composer Lock-File

**Datei:** `composer.lock`

**Zweck:** Garantiert identische Versionen auf allen Systemen

**Enthält für jedes Package:**
- Exakte Version (z.B. `v12.29.0`)
- Git Commit Hash (z.B. `abc123def456...`)
- SHA256 Checksum der ZIP-Datei
- Source URL (GitHub Repository)

**Beispiel-Eintrag:**
```json
{
    "name": "laravel/framework",
    "version": "v12.29.0",
    "source": {
        "type": "git",
        "url": "https://github.com/laravel/framework.git",
        "reference": "abc123def456789..." // Git Commit Hash
    },
    "dist": {
        "type": "zip",
        "url": "https://api.github.com/repos/laravel/framework/zipball/abc123",
        "reference": "abc123def456789...",
        "shasum": "sha256:def456abc789..." // SHA256 Checksum
    }
}
```

**Verifizierung:**
```bash
# Bei jeder Installation prüft Composer automatisch:
composer install --prefer-dist

# Verifiziert:
# 1. SHA256 Checksums der ZIP-Archive
# 2. Git Commit Hashes
# 3. Package Signatures (wenn verfügbar)
```

### 3.2 NPM Lock-File

**Datei:** `package-lock.json`

**Enthält für jedes Package:**
- Exakte Version
- Integrity Hash (SRI - Subresource Integrity)
- Resolved URL

**Beispiel-Eintrag:**
```json
{
  "packages": {
    "node_modules/axios": {
      "version": "1.6.0",
      "resolved": "https://registry.npmjs.org/axios/-/axios-1.6.0.tgz",
      "integrity": "sha512-AbC123XyZ..."
    }
  }
}
```

**Verifizierung:**
```bash
# NPM prüft automatisch Integrity Hashes
npm ci  # Verwendet package-lock.json (empfohlen für CI/CD)
```

### 3.3 Manuelle Verifizierung (bei kritischen Packages)

**GPG-Signatur prüfen (wenn verfügbar):**
```bash
# Für signierte Packages
gpg --verify package.sig package.tar.gz

# Laravel/Framework Releases auf GitHub sind signiert
# Siehe: https://github.com/laravel/framework/releases
```

---

## 4. Vulnerability Management (PROD.DEV.G.3)

### 4.1 Automatisches Scanning

**Täglich (via GitHub Actions):**
```bash
# Composer Audit (PHP Dependencies)
composer audit

# Output-Beispiel:
# Found 2 security vulnerability advisories affecting 1 package:
# - laravel/framework (v11.0.0) [CVE-2024-12345] High Severity
#   Description: SQL Injection vulnerability
#   Fix: Upgrade to v11.0.1 or later
```

**Wöchentlich (via GitHub Dependabot):**
- Automatische Pull Requests für Patch-Updates
- Security Advisories aus GitHub Advisory Database

**Bei jedem Release (SBOM-Scan):**
```bash
# Trivy Scan gegen NVD Database
trivy sbom sbom-cyclonedx.json
```

### 4.2 Manuelles Review (monatlich)

**Aufgaben:**
1. Veraltete Dependencies identifizieren (`composer outdated`)
2. Major-Version-Updates planen
3. Abandoned Packages identifizieren
4. Alternativen evaluieren

**Command:**
```bash
# Liste veralteter Packages
composer outdated --direct

# Nur sicherheitsrelevante Updates
composer outdated --direct --minor-only

# Abandoned Packages finden
composer show --all | grep "abandoned"
```

### 4.3 Patch-Strategie

**Siehe:** `SECURITY.md` Abschnitt 8: Dependency-Management

**Zusammenfassung:**

| Severity | Patch-Zeitfenster | Verantwortlich |
|----------|-------------------|----------------|
| **Critical** (CVSS ≥ 9.0) | 7 Tage | Security Team (Priorität 1) |
| **High** (CVSS 7.0-8.9) | 30 Tage | Security Team |
| **Medium** (CVSS 4.0-6.9) | 90 Tage | DevOps Team |
| **Low** (CVSS < 4.0) | Next Release | DevOps Team (Best Effort) |

### 4.4 Bekannte Schwachstellen dokumentieren

**Wenn Patch noch nicht verfügbar:**

1. **Issue erstellen** (GitHub Issues mit Label `security`)
2. **SECURITY.md aktualisieren** (Abschnitt "Known Vulnerabilities")
3. **Workaround implementieren** (wenn möglich)
4. **Kommunizieren** (via GitHub Security Advisory, siehe `SECURITY.md`)

**Beispiel-Entry in SECURITY.md:**
```markdown
### Known Vulnerabilities

| Package | Version | CVE | Severity | Status | ETA |
|---------|---------|-----|----------|--------|-----|
| laravel/framework | 12.29.0 | CVE-2024-XXXXX | Medium | Patch in Entwicklung | 2025-11-01 |
| **Workaround:** Rate Limiting auf betroffenem Endpunkt verschärfen
```

---

## 5. Lizenzen-Compliance

Railsky selbst ist unter **AGPL-3.0-or-later** lizenziert (siehe `LICENSE` im Repository-Root).
Das ändert die Lizenzpolitik gegenüber einem proprietären Produkt grundlegend: Copyleft-
Lizenzen bei Dependencies sind kein Problem mehr, da Railsky selbst bereits Copyleft ist.

### 5.1 Erlaubte Lizenzen

| Lizenz | Status | Bedingungen | Verwendung |
|--------|--------|-------------|------------|
| **MIT** | ✅ Erlaubt | Copyright-Hinweis erforderlich | Laravel, Filament, Livewire |
| **Apache-2.0** | ✅ Erlaubt | Copyright + Lizenztext + NOTICE-Inhalt erforderlich | Apache ECharts (Report-Builder) |
| **BSD-3-Clause** | ✅ Erlaubt | Copyright-Hinweis erforderlich | ZRender (Abhängigkeit von ECharts) |
| **0BSD** | ✅ Erlaubt | keine Bedingungen | tslib (Abhängigkeit von ECharts/ZRender) |
| **ISC** | ✅ Erlaubt | Copyright-Hinweis erforderlich | Viele NPM-Packages |
| **LGPL-3.0** | ✅ Erlaubt | Kompatibel mit AGPL-3.0 | tecnickcom/tcpdf, tecnickcom/tc-lib-* |
| **Adobe AFM-Lizenz** | ✅ Erlaubt | Lizenztext muss den Schriftdateien beiliegen (`resources/pdf-fonts/core/LICENSE`), Änderungen kennzeichnen | Core-14-Schriftmetriken (Helvetica, Times, Courier), als JSON für TCPDF 7 gebündelt |
| **GPL / AGPL** | ✅ Erlaubt | Kompatibel, da Railsky selbst AGPL-3.0 ist | — |

### 5.2 Nicht erlaubte Lizenzen

| Lizenz | Status | Grund |
|--------|--------|-------|
| **Proprietary ohne kompatible OSS-Lizenz** | ❌ Nicht erlaubt | Nicht mit AGPL-3.0-Weitergabe vereinbar |
| **No License** | ❌ Nicht erlaubt | Copyright-Risiko, keine Nutzungserlaubnis |
| **Lizenzen mit AGPL-inkompatiblen Zusatzbedingungen** | ❌ Nicht erlaubt | Einzelfallprüfung erforderlich |

### 5.3 Lizenz-Überprüfung

**Tool:** Composer Licenses
```bash
# Alle Lizenzen auflisten
composer licenses

# Output-Format:
# Name                            Version  License
# laravel/framework               v12.29.0 MIT
# filament/filament               v4.0.17  MIT
# spatie/laravel-permission       v6.21.0  MIT
# tecnickcom/tcpdf                7.0.31   LGPL-3.0-or-later

# JSON-Format für Automatisierung
composer licenses --format=json > licenses.json
```

**Automatisierte Prüfung (in CI/CD):**
```bash
# .github/workflows/license-check.yml
- name: Check Licenses
  run: |
    composer licenses --format=json > licenses.json
    # Prüfe auf Lizenzen ohne erkennbare OSI-Zulassung (nicht GPL/AGPL — die sind erlaubt)
    if grep -q '"license": \[\s*\]' licenses.json; then
      echo "⚠️ Package ohne erkennbare Lizenzangabe gefunden — manuell prüfen"
      exit 1
    fi
```

### 5.4 Copyright-Hinweise

**Datei:** `THIRD_PARTY_LICENSES.md` (automatisch generiert)

```markdown
# Third-Party Licenses

This product includes the following open-source software:

## Laravel Framework (v12.29.0)
- **License:** MIT
- **Copyright:** Taylor Otwell
- **Repository:** https://github.com/laravel/framework
- **License Text:** [MIT License]

## Filament (v4.0.17)
- **License:** MIT
- **Copyright:** Filament Contributors
- **Repository:** https://github.com/filamentphp/filament
- **License Text:** [MIT License]

[... weitere Packages ...]
```

**Generierung:**
```bash
# Automatisch generieren (Custom Script)
php artisan licenses:generate > THIRD_PARTY_LICENSES.md
```

### 5.5 Im Frontend-Bundle ausgelieferte Bibliotheken (Report-Builder)

Der Report-Builder bindet **Apache ECharts** für Diagramme ein. Die Bibliothek wird per
`npm` installiert und von Vite in das eigene Bundle (`public/build/`) eingebaut — es wird
kein CDN verwendet, die Auslieferung erfolgt ausschließlich vom eigenen Server.

| Komponente | Version | Lizenz | Quelle | Aufnahmeprüfung |
|------------|---------|--------|--------|-----------------|
| `echarts` | 6.1.0 | Apache-2.0 | NPM / Apache Software Foundation | ✅ Apache-Top-Level-Projekt, aktiv gepflegt |
| `zrender` | 6.1.0 | BSD-3-Clause | NPM / Apache ECharts-Projekt | ✅ Rendering-Engine von ECharts |
| `tslib` | 2.8.1 | 0BSD | NPM / Microsoft | ✅ Laufzeit-Helfer, keine Bedingungen |

**Lizenzkompatibilität:** Apache-2.0 ist einseitig mit GPLv3/AGPLv3 kompatibel (Apache-2.0-
Code darf in ein AGPL-3.0-Werk aufgenommen werden); BSD-3-Clause und 0BSD sind ebenfalls
kompatibel. Railsky selbst bleibt unverändert unter AGPL-3.0.

**Pflichten und deren Erfüllung (Apache-2.0 §4):**
- Lizenztext liegt bei: `docs/legal/licenses/echarts-LICENSE-Apache-2.0.txt`
- NOTICE-Inhalt wird weitergegeben: `NOTICE` im Repository-Root und
  `docs/legal/licenses/echarts-NOTICE.txt`
- Lizenztexte von ZRender und tslib: `docs/legal/licenses/`
- Änderungen an ECharts: keine (unverändert eingebunden; es werden nur die benötigten
  Module importiert, `resources/js/reporting/chart.js`)

**Nicht verwendet:** Bibliotheken mit AGPL-inkompatiblen oder kommerziellen Lizenzen für
Diagramme/Pivot-Tabellen (z. B. Highcharts, AG Grid Enterprise, WebDataRocks, FusionCharts).
Die Pivot-Berechnung erfolgt serverseitig in PostgreSQL, nicht in einer Pivot-Bibliothek.

**Bei Aktualisierung von `echarts`:** Prüfen, ob sich `LICENSE`/`NOTICE` geändert haben, und
die Dateien unter `docs/legal/licenses/` sowie `NOTICE` entsprechend aktualisieren.

---

## 6. Dependency-Kategorisierung

### 6.1 Kritische Dependencies (Security-Relevant)

**Framework & Core:**
- `laravel/framework` - ✅ Offiziell, aktiv gewartet, Security Team
- `filament/filament` - ✅ Offiziell, aktiv gewartet
- `livewire/livewire` - ✅ Laravel-Ökosystem, aktiv gewartet

**Authentication & Authorization:**
- `laravel/sanctum` - ✅ Offiziell, Laravel Core Team
- `spatie/laravel-permission` - ✅ Spatie (vertrauenswürdiger Maintainer)
- `pragmarx/google2fa-laravel` - ✅ Aktiv gewartet, viele Downloads
- `lab404/laravel-impersonate` - ✅ Aktiv gewartet (Admin-Impersonation)

**Monitoring:**
- Priority 1 für Security Updates
- Monatliches Review erforderlich
- Patch-Zeitfenster: ≤ 7 Tage bei Critical Issues

### 6.2 Wichtige Dependencies (Medium Risk)

**Database & Storage:**
- `doctrine/dbal` - ✅ Doctrine Project, sehr aktiv (für Migrationen mit `->change()`)

**PDF Generation:**
- `barryvdh/laravel-dompdf` - ✅ Barry vd. Heuvel (bekannter Maintainer)
- `tecnickcom/tcpdf` (7.x, Kompatibilitätsschicht über `tecnickcom/tc-lib-pdf`) - ✅ Tecnick.com, sehr aktiv. Die Schriftdefinitionen (JSON) werden nicht vom Paket geliefert, sondern liegen in `resources/pdf-fonts` (aus `tecnickcom/tc-font-mirror` mit dem Konverter von `tc-lib-pdf-font` erzeugt, nur die Core-14-Schriften).

**Frontend (Bundle):**
- `echarts` (+ `zrender`, `tslib`) - ✅ Apache Software Foundation (Diagramme im Report-Builder, siehe 5.5)

**Utilities:**
- `spatie/browsershot` - ✅ Spatie
- `simplesoftwareio/simple-qrcode` - ✅ Aktiv gewartet (Mobile-App-Onboarding)
- `phpoffice/phpspreadsheet` - ✅ PHPOffice, sehr aktiv (Excel-Import/-Export)
- `darkaonline/l5-swagger` + `zircote/swagger-php` - ✅ API-Dokumentation

**Monitoring:**
- Priority 2 für Security Updates
- Quartalsweises Review
- Patch-Zeitfenster: ≤ 30 Tage bei High Issues

### 6.3 Development Dependencies (Low Risk)

**Testing:**
- `pestphp/pest` - ✅ Offiziell, Laravel-Ökosystem
- `phpunit/phpunit` - ✅ PHP Foundation
- `mockery/mockery` - ✅ Mockery Contributors
- `fakerphp/faker` - ✅ FakerPHP (Fork von fzaninotto/faker)

**Code Quality:**
- `laravel/pint` - ✅ Offiziell, Laravel Core Team
- `nunomaduro/collision` - ✅ Nuno Maduro (Laravel Core Team)

**Monitoring:**
- Keine Security-Updates erforderlich (nicht in Production)
- Jährliches Review

---

## 7. Update-Strategie

### 7.1 Automatische Updates (via Dependabot)

**GitHub Dependabot Konfiguration:**

**Datei:** `.github/dependabot.yml`
```yaml
version: 2
updates:
  # Composer Dependencies
  - package-ecosystem: "composer"
    directory: "/src"
    schedule:
      interval: "weekly"
      day: "monday"
    open-pull-requests-limit: 10
    reviewers:
      - "devops-team"
    labels:
      - "dependencies"
      - "composer"
    # Automatisch mergen bei Patch-Updates
    auto-merge: true
    # Nur Security Updates automatisch
    security-updates-only: false

  # NPM Dependencies
  - package-ecosystem: "npm"
    directory: "/src"
    schedule:
      interval: "weekly"
      day: "monday"
    open-pull-requests-limit: 5
    reviewers:
      - "devops-team"
    labels:
      - "dependencies"
      - "npm"
```

**Was Dependabot macht:**
- ✅ Erstellt automatisch Pull Requests für Updates
- ✅ Fügt Release Notes hinzu
- ✅ Führt Compatibility-Score an
- ✅ Markiert Security Updates mit `security` Label

### 7.2 Manuelle Update-Prozedur

**Wöchentlich (Patch-Versionen):**
```bash
# 1. Prüfe verfügbare Patch-Updates
composer outdated --direct --patch-only

# 2. Update Patches (z.B. 1.2.3 → 1.2.4)
composer update --with-dependencies

# 3. Tests ausführen
./vendor/bin/pest

# 4. Commit + Push
git add composer.lock
git commit -m "chore: update dependencies (patches)"
git push
```

**Monatlich (Minor-Versionen):**
```bash
# 1. Prüfe verfügbare Minor-Updates
composer outdated --direct --minor-only

# 2. Update einzelne Packages (vorsichtig)
composer update vendor/package-name --with-dependencies

# 3. Tests ausführen + Code Review
./vendor/bin/pest
git diff composer.lock  # Prüfe welche Sub-Dependencies sich ändern

# 4. Release Notes lesen
# GitHub Release Page des Packages

# 5. Commit + Pull Request
git checkout -b deps/update-package-name
git add composer.lock
git commit -m "chore: update vendor/package-name to v2.5.0"
git push origin deps/update-package-name
```

**Quartalsweise (Major-Versionen):**
```bash
# 1. Prüfe Breaking Changes in Release Notes
# 2. Erstelle Feature-Branch
git checkout -b deps/major-upgrade-package-name

# 3. Update Package
composer update vendor/package-name --with-dependencies

# 4. Code-Anpassungen für Breaking Changes
# Siehe Migration Guide des Packages

# 5. Ausführliche Tests
./vendor/bin/pest
# Manuelle Tests im Staging-Environment

# 6. Pull Request mit ausführlicher Beschreibung
# Breaking Changes dokumentieren
# Testing-Checkliste anhängen
```

### 7.3 Rollback-Strategie

**Bei Problemen nach Update:**
```bash
# 1. Git Rollback
git revert HEAD
git push

# 2. Oder: composer.lock wiederherstellen
git checkout HEAD~1 composer.lock
composer install
./vendor/bin/pest  # Tests prüfen

# 3. Oder: Spezifische Version downgraden
composer require vendor/package-name:1.2.3
./vendor/bin/pest

# 4. Issue erstellen
# Dokumentiere welches Update Probleme verursacht hat
```

---

## 8. Abandoned & Deprecated Packages

### 8.1 Prüfung

**Command:**
```bash
# Abandoned Packages finden
composer show --all | grep "abandoned"

# Output-Beispiel:
# vendor/old-package  v1.0.0  abandoned (replacement: vendor/new-package)
```

**Maßnahmen:**
1. ⚠️ **Warnung loggen** (in Issue-Tracker)
2. 🔍 **Alternative suchen** (siehe `abandoned` Hinweis)
3. 📝 **Migration planen** (in nächstem Sprint)
4. ✅ **Ersetzen** (Pull Request mit Tests)

### 8.2 Fork-Strategie (als letzter Ausweg)

**Nur wenn:**
- Package ist kritisch für Funktionalität
- Keine Alternative verfügbar
- Maintainer reagiert nicht auf Issues

**Prozess:**
1. **Fork erstellen** auf GitHub (`railsky/package-name`)
2. **Composer Repository anpassen:**
   ```json
   {
     "repositories": [
       {
         "type": "vcs",
         "url": "https://github.com/railsky/package-name"
       }
     ]
   }
   ```
3. **Dokumentieren** (in diesem File + SBOM)
4. **Security Updates selbst durchführen**
5. **Langfristig ersetzen** (durch aktive Alternative)

**Aktuelle Forks:** Keine (Stand: 2025-10-24)

---

## 9. SBOM-Integration

**Siehe auch:** `SBOM_README.md`

### 9.1 SBOM-Generierung

**Bei jedem Release:**
```bash
# Composer SBOM
composer show --format=json > sbom-composer.json

# CycloneDX SBOM (Standard-Format)
composer require --dev cyclonedx/cyclonedx-php-composer
composer make-sbom --output-format=JSON --spec-version=1.4 --output-file=sbom-cyclonedx.json
```

### 9.2 SBOM-Inhalte (NTIA Minimum Elements)

Jeder SBOM-Eintrag enthält:
- **Supplier Name:** z.B. "Spatie bvba"
- **Component Name:** z.B. "spatie/laravel-permission"
- **Version:** z.B. "6.21.0"
- **Unique Identifiers:** PURL (`pkg:composer/spatie/laravel-permission@6.21.0`)
- **Dependency Relationship:** Transitive Dependencies aufgelöst
- **Timestamp:** Generierungszeitpunkt

### 9.3 Vulnerability Scanning via SBOM

```bash
# SBOM mit Trivy gegen NVD Database scannen
trivy sbom sbom-cyclonedx.json

# Output:
# Total: 2 (UNKNOWN: 0, LOW: 0, MEDIUM: 1, HIGH: 1, CRITICAL: 0)
# pkg:composer/laravel/framework@12.29.0 (composer)
# ├── CVE-2024-XXXXX [HIGH] SQL Injection
# └── Fix: Upgrade to v12.30.0
```

**Automatisiert in CI/CD:**
- Täglich: Nightly Security Scan (`.github/workflows/security-nightly.yml`)
- Bei Release: SBOM-Scan vor Deployment

---

## 10. Compliance-Mapping

### 10.1 BSI-TR-03185 Requirements

| Requirement | Status | Implementierung |
|-------------|--------|-----------------|
| **PROD.DEV.G.1:** Vertrauenswürdige Quellen | ✅ | Packagist, NPM, GitHub (offiziell) |
| **PROD.DEV.G.2:** Integritätssicherung | ✅ | composer.lock SHA256, package-lock.json SRI |
| **PROD.DEV.G.3:** Vulnerability Management | ✅ | composer audit (täglich), Dependabot |
| **PROD.DEV.L.2:** Herkunftsnachweise | ✅ | SBOM (CycloneDX + Composer JSON) |
| **PROD.FIX.A.8:** Dependency Scanning | ✅ | Trivy Scan, GitHub Advisory Database |

### 10.2 Best Practices

- ✅ Automatische Dependency-Updates (Dependabot)
- ✅ Pre-Commit Hook prüft composer.json Validity
- ✅ CI/CD Pipeline blockiert bei Known Vulnerabilities
- ✅ Monatliches Review veralteter Dependencies
- ✅ SBOM bei jedem Release generiert und veröffentlicht

---

## 11. Monitoring & Reporting

### 11.1 Dashboards

**GitHub Insights:**
- https://github.com/[user]/railsky-app/network/dependencies
- Dependency Graph mit Vulnerability Alerts

**Composer Outdated (lokal):**
```bash
# Wöchentlich ausführen
composer outdated --direct > dependencies-report.txt

# Format:
# Direct dependencies required in composer.json:
# laravel/framework     v12.29.0  v12.30.0  Latest compatible
# filament/filament     v4.0.17   v4.0.18   Latest compatible
```

### 11.2 Reports

**Monatlicher Dependency-Report:**
- Anzahl veralteter Packages
- Anzahl Packages mit Security Advisories
- Geplante Major-Upgrades
- Abandoned Packages

**Template:**
```markdown
# Dependency Report - Oktober 2025

## Summary
- Total Dependencies: 145 (PHP) + 320 (NPM)
- Outdated: 12 (8%)
- Security Advisories: 1 (MEDIUM)
- Abandoned: 0

## Action Items
- [ ] Update laravel/framework (v12.29.0 → v12.30.0) - Security
- [ ] Update filament/filament (v4.0.17 → v4.0.18) - Feature
- [ ] Evaluate alternatives for X (maintenance concern)

## Major Upgrades Planned
- Q1 2026: Laravel 13 Migration
- Q2 2026: Filament 5 Migration
```

---

## 12. Kontakt & Verantwortlichkeiten

### 12.1 Rollen

| Rolle | Verantwortlichkeit | Kontakt |
|-------|-------------------|---------|
| **Security Team** | Kritische Vulnerabilities (CVSS ≥ 9.0) | security@railsky.app |
| **DevOps Team** | Dependency-Updates, CI/CD | devops@railsky.app |
| **Lead Developer** | Architecture Decisions, Major Upgrades | lead@railsky.app |

### 12.2 Prozesse

**Neue Dependency hinzufügen:**
1. Developer erstellt Pull Request
2. Checkliste in PR-Beschreibung (siehe Abschnitt 2.3)
3. Review durch Lead Developer (Lizenz + Security)
4. Approval → Merge

**Security Advisory gefunden:**
1. GitHub Issue mit Label `security` erstellen
2. Security Team benachrichtigen (E-Mail)
3. Patch gemäß `SECURITY.md` Zeitfenster
4. Update in `SECURITY.md` Known Vulnerabilities

---

## 13. Werkzeuge & Automation

### 13.1 Composer Commands

```bash
# Alle Dependencies auflisten
composer show

# Nur direkte Dependencies
composer show --direct

# Veraltete Packages
composer outdated

# Security Audit
composer audit

# Lizenzen prüfen
composer licenses

# Dependency-Graph (als JSON)
composer show --format=json

# Package-Details
composer show vendor/package-name

# Update prüfen (Dry-Run)
composer update --dry-run
```

### 13.2 Custom Artisan Commands (geplant)

```bash
# SBOM generieren
php artisan sbom:generate

# Dependency-Report erstellen
php artisan deps:report

# Abandoned Packages prüfen
php artisan deps:check-abandoned

# Lizenzen-Datei generieren
php artisan licenses:generate
```

### 13.3 GitHub Actions

**Workflows:**
- `.github/workflows/security-nightly.yml` - Täglich 2:00 UTC
- `.github/workflows/sbom-release.yml` - Bei jedem Release
- `.github/dependabot.yml` - Automatische Pull Requests

---

## 14. Audit-Trail

### 14.1 Änderungshistorie

| Datum | Änderung | Autor | Grund |
|-------|----------|-------|-------|
| 2025-10-24 | Initial Version | Security Team | BSI-TR-03185 Compliance |
| 2026-07-14 | Stripe/Cashier/stancl-tenancy als Dependencies entfernt, Lizenzpolitik an AGPL-3.0-Eigenlizenz angepasst (GPL/AGPL sind jetzt erlaubt statt verboten), Dependency-Liste korrigiert | Security Team | Open-Source-Pivot |
| 2026-12-12 | TCPDF 6 → 7 (inkl. `tc-lib-*`), `setasign/fpdi` entfernt, Core-Schriftmetriken (Adobe AFM-Lizenz) gebündelt, google2fa-laravel 3 | Security Team | Behebung Advisory PKSA-2q83-1815-s24b, Release v0.3.0 |

### 14.2 Review-Zyklus

- **Regelmäßig:** Bei jedem Major-Release
- **Anlassbezogen:** Bei Security-Incident oder neuen BSI-Anforderungen
- **Nächstes Review:** Bei Release v2.0.0

---

**Erstellt:** 2025-10-24
**Nächste Review:** Bei Major-Release oder Security-Incident
**Verantwortlich:** Security Team + DevOps Team
**Version:** 1.1

---

## Anhang: Nützliche Links

**Dokumentation:**
- **Composer Security:** https://getcomposer.org/doc/articles/security.md
- **NPM Security:** https://docs.npmjs.com/auditing-package-dependencies-for-security-vulnerabilities
- **GitHub Advisory Database:** https://github.com/advisories
- **CycloneDX Spec:** https://cyclonedx.org/specification/overview/
- **NTIA SBOM:** https://www.ntia.gov/sbom

**Tools:**
- **Trivy:** https://trivy.dev/
- **Dependabot:** https://github.com/dependabot
- **Snyk:** https://snyk.io/ (optional, kommerziell)
- **OWASP Dependency-Check:** https://owasp.org/www-project-dependency-check/

---

## Mitgelieferte Frontend-Bibliotheken (`public/vendor/`)

Diese Bibliotheken liegen als unveränderte, gepinnte Release-Dateien im Repository und werden von der
eigenen Installation ausgeliefert. Es werden keine Skripte oder Stylesheets von Drittanbieter-CDNs geladen,
dadurch erfährt kein externer Server die IP-Adresse der Benutzer. Beim Aktualisieren: neue Version herunterladen,
Pfad in den Blade-Templates anpassen, alte Version entfernen und diese Tabelle pflegen.

| Bibliothek | Version | Lizenz | Verwendet in |
|---|---|---|---|
| signature_pad | 4.1.7 | MIT | Unterschriftenfeld |
| fabric.js | 5.3.0 | MIT | Symbol-Editor, Foto-/Unterschriftenfunktionen |
| Treant.js | 1.0 | MIT | Organigramme (Elementtypen, Mitarbeiterhierarchie) |
| Raphaël | 2.3.0 | MIT | Voraussetzung von Treant.js |
| Plotly.js | 3.0.1 | MIT | Fahrzeitberechnung (Diagramm) |
| Leaflet | 1.9.4 | BSD-2-Clause | Infrastrukturkarte |
| Cropper.js | 1.6.1 | MIT | Passbild zuschneiden |
| PDF.js | 3.11.174 | Apache-2.0 | PDF-Vorschau beim Passbild |
| Chart.js | 4.4.7 | MIT | Ereignis-Gantt der Überwachungszyklen |

Nicht selbst auslieferbar sind die **Kartenkacheln** der Infrastrukturkarte (OpenStreetMap, OpenRailwayMap, OpenTopoMap,
Esri World Imagery). Der Browser des Benutzers lädt sie direkt von den jeweiligen Anbietern, sobald die Kartenseite
geöffnet wird. Die Kartenseite ist der einzige Ort, an dem Daten an Dritte fließen; darauf ist in der
Datenschutzerklärung des Betreibers hinzuweisen.
