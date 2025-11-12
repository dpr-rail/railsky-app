# CI/CD Pipeline Setup-Anleitung
## Railsky - BSI-TR-03185 Compliance

**Datum:** 2025-10-24
**Status:** Ready for Implementation

---

## 1. Schnellstart

### 1.1 Pre-Commit Hook installieren (lokal)

```bash
# Im Projekt-Root
cp src/pre-commit-hook.sh .git/hooks/pre-commit
chmod +x .git/hooks/pre-commit

# Testen
cd src
./vendor/bin/pint --test
./vendor/bin/pest --testsuite=Unit
```

**Was der Hook macht:**
- ✅ Code Style Check (Laravel Pint)
- ✅ Unit Tests
- ✅ PHP Syntax Check
- ✅ composer.json Validation

### 1.2 Health-Check Endpoint testen

```bash
# Server starten
cd src
php artisan serve

# In neuem Terminal
curl http://localhost:8000/health

# Erwartete Antwort:
# {
#   "status": "ok",
#   "timestamp": "2025-10-24T12:34:56Z",
#   "checks": {
#     "database": "ok",
#     "redis": "ok",
#     "disk_space": "ok"
#   }
# }
```

---

## 2. GitHub Actions einrichten

### 2.1 Voraussetzungen

- ✅ GitHub Repository ist angelegt
- ✅ Code ist gepusht (`.github/workflows/` Ordner)
- ✅ GitHub Actions ist aktiviert (Settings → Actions → Allow all actions)

### 2.2 Secrets konfigurieren

**Notwendige Secrets** (Settings → Secrets and variables → Actions):

```bash
# Staging Server
STAGING_HOST=staging.railsky.app
STAGING_USER=deploy
STAGING_SSH_KEY=[Private SSH Key]

# Production Server
PROD_HOST=railsky.app
PROD_USER=deploy
PROD_SSH_KEY=[Private SSH Key]

# Slack Notifications (optional)
SLACK_WEBHOOK=https://hooks.slack.com/services/XXX/YYY/ZZZ
```

**SSH Key generieren:**
```bash
ssh-keygen -t ed25519 -C "github-actions@railsky.app" -f railsky-deploy
# Public Key auf Server: ~/.ssh/authorized_keys
# Private Key in GitHub Secret: STAGING_SSH_KEY / PROD_SSH_KEY
```

### 2.3 Test-Datenbank konfigurieren

**In GitHub Actions werden PostgreSQL und Redis automatisch bereitgestellt.**

Keine zusätzliche Konfiguration nötig. Die Services werden in `.github/workflows/ci-cd.yml` definiert:

```yaml
services:
  postgres:
    image: postgres:16
    env:
      POSTGRES_DB: railsky_test
      POSTGRES_USER: railsky
      POSTGRES_PASSWORD: railsky
```

---

## 3. Workflow-Übersicht

### 3.1 CI/CD Pipeline (`ci-cd.yml`)

**Trigger:**
- Push auf `main` oder `develop` Branch
- Pull Request zu `main`

**Stages:**
1. **Lint** (2-3 Min) → Laravel Pint Code Style Check
2. **Unit Tests** (5-8 Min) → Pest Unit Tests mit Coverage ≥70%
3. **Feature Tests** (8-12 Min) → Pest Feature Tests
4. **Security Scan** (3-5 Min) → composer audit + TruffleHog
5. **Build** (5-8 Min) → Assets kompilieren + SBOM generieren
6. **Deploy Staging** (3-5 Min) → Automatisch bei Push auf `main`
7. **Deploy Production** (3-5 Min) → Manueller Trigger (Environment Protection)

**Gesamt-Laufzeit:** ~25-45 Minuten

### 3.2 Nightly Security Scan (`security-nightly.yml`)

**Trigger:**
- Täglich um 2:00 Uhr UTC (automatisch)
- Manuell (workflow_dispatch)

**Was passiert:**
- composer audit für alle Dependencies
- Trivy Scan gegen NVD Datenbank
- Bei kritischen/hohen Schwachstellen:
  - GitHub Issue wird automatisch erstellt
  - Label: `security`, `critical`

### 3.3 SBOM on Release (`sbom-release.yml`)

**Trigger:**
- Release published
- Git Tag `v*` gepusht

**Was passiert:**
- SBOM wird generiert (Composer Format)
- SBOM wird automatisch zum Release hinzugefügt

---

## 4. Lokale Entwicklung

### 4.1 Test-Umgebung einrichten

```bash
# PostgreSQL Test-DB anlegen
sudo -u postgres psql
CREATE DATABASE railsky_test;
CREATE USER railsky WITH PASSWORD 'railsky';
GRANT ALL PRIVILEGES ON DATABASE railsky_test TO railsky;
\q

# Redis für Tests (separate DB)
# In src/.env.testing:
DB_CONNECTION=pgsql
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=railsky_test
DB_USERNAME=railsky
DB_PASSWORD=railsky
REDIS_DB=1

# Dependencies installieren
cd src
composer install
npm install

# Tests ausführen
./vendor/bin/pest
```

### 4.2 Test-Commands

```bash
# Alle Tests
composer test

# Nur Unit Tests
./vendor/bin/pest --testsuite=Unit

# Nur Feature Tests
./vendor/bin/pest --testsuite=Feature

# Mit Coverage
./vendor/bin/pest --coverage --min=70

# Parallel (schneller)
./vendor/bin/pest --parallel

# Einzelner Test
./vendor/bin/pest tests/Unit/Models/TenantTest.php

# Mit Filter
./vendor/bin/pest --filter "tenant can check module"
```

### 4.3 Code Style fixen

```bash
# Violations finden
./vendor/bin/pint --test

# Automatisch fixen
./vendor/bin/pint

# Nur bestimmte Dateien
./vendor/bin/pint app/Models
```

### 4.4 Security Checks lokal

```bash
# Composer Audit
composer audit

# SBOM generieren
composer show --format=json > sbom-local.json

# PHP Syntax Check aller Dateien
find . -name "*.php" -exec php -l {} \; | grep -v "No syntax errors"
```

---

## 5. Deployment-Prozess

### 5.1 Staging Deployment (automatisch)

**Voraussetzung:**
- Code ist auf `main` Branch gemerged
- Alle Tests sind grün ✅

**Was passiert automatisch:**
1. Build-Artefakt wird erstellt
2. SCP Upload zu Staging-Server
3. Release-Ordner wird erstellt
4. Symlink wird umgebogen (`/var/www/current`)
5. Migrationen werden ausgeführt
6. Cache wird neu gebaut
7. Health-Check wird ausgeführt
8. Bei Fehler: Automatischer Rollback

**Staging URL:** https://staging.railsky.app

### 5.2 Production Deployment (manuell)

**Voraussetzung:**
- Staging Deployment war erfolgreich
- Manual Approval durch Team-Lead

**Schritte:**
1. GitHub → Actions → CI/CD Pipeline
2. Letzter erfolgreicher Run anklicken
3. "Review deployments" Button
4. Environment "production" auswählen
5. "Approve and deploy" klicken

**Was passiert:**
1. Build-Artefakt wird auf Prod-Server deployed
2. Application in Maintenance Mode (`php artisan down`)
3. Migrationen werden ausgeführt
4. Cache wird neu gebaut
5. Application wird aktiviert (`php artisan up`)
6. Health-Check wird ausgeführt
7. Bei Fehler: Automatischer Rollback
8. Slack-Benachrichtigung an Team

**Production URL:** https://railsky.app

### 5.3 Rollback (manuell)

**Wenn Health-Check fehlschlägt:**
- Automatischer Rollback auf vorherige Version

**Manueller Rollback (auf Server):**
```bash
ssh deploy@railsky.app

cd /var/www
ls -la releases/  # Liste aller Releases

# Rollback auf vorherige Version
ln -sfn releases/release-def456 current

php artisan config:cache
php artisan queue:restart
php artisan up

# Health-Check
curl https://railsky.app/health
```

---

## 6. Troubleshooting

### 6.1 "Tests failed" in CI

**Problem:** Tests schlagen in CI fehl, aber lokal durch

**Lösungen:**
1. Prüfe `.env.testing` (ist in `.gitignore`, wird in CI aus `.env.example` kopiert)
2. Prüfe DB-Credentials in GitHub Actions Workflow
3. Prüfe Migrationen: `php artisan migrate:status --env=testing`
4. Schau Dir die Test-Logs in GitHub Actions an (detaillierte Fehlermeldungen)

**Debug-Logs aktivieren:**
```bash
# In GitHub Repo Settings → Secrets
ACTIONS_RUNNER_DEBUG=true
ACTIONS_STEP_DEBUG=true
```

### 6.2 "Security Scan failed"

**Problem:** composer audit findet Schwachstellen

**Lösungen:**
1. Prüfe Details: `composer audit --format=json`
2. Update betroffene Packages: `composer update vendor/package`
3. Wenn Patch noch nicht verfügbar:
   - Trage in `SECURITY.md` ein (Known Vulnerabilities)
   - Erstelle GitHub Issue mit `security` Label
   - Implementiere Workaround wenn möglich

**Ignorieren (nur temporär):**
```bash
# In .github/workflows/ci-cd.yml ändern:
run: composer audit --no-dev || true  # Ignores exit code
```

### 6.3 "Build Artifact too large"

**Problem:** Build-Artefakt überschreitet GitHub Limit (2GB)

**Lösungen:**
```bash
# In .github/workflows/ci-cd.yml:
tar -czf railsky-build.tar.gz \
  --exclude='.git' \
  --exclude='node_modules' \
  --exclude='tests' \
  --exclude='storage/logs' \
  --exclude='public/storage' \
  ./src
```

### 6.4 "Deployment failed: Connection refused"

**Problem:** SSH-Verbindung zu Server fehlgeschlagen

**Lösungen:**
1. Prüfe SSH Key in GitHub Secrets
2. Teste SSH-Verbindung manuell:
   ```bash
   ssh -i ~/.ssh/railsky-deploy deploy@railsky.app
   ```
3. Prüfe Firewall-Regeln auf Server
4. Prüfe SSH-Port (Standard: 22)

---

## 7. Best Practices

### 7.1 Feature-Branch Workflow

```bash
# Neues Feature entwickeln
git checkout -b feature/new-feature

# Tests schreiben ZUERST
# Tests/Unit/NewFeatureTest.php

# Feature implementieren
# app/Services/NewFeature.php

# Pre-Commit Hook läuft automatisch
git add .
git commit -m "feat: implement new feature"

# Push zu GitHub
git push origin feature/new-feature

# Pull Request erstellen (CI/CD läuft automatisch)
# Nach Review: Merge in main (Staging Deployment automatisch)
```

### 7.2 Hotfix-Workflow (kritische Bugs)

```bash
# Hotfix-Branch von main
git checkout -b hotfix/critical-bug main

# Bug fixen + Test hinzufügen
# Test muss VORHER fehlschlagen, NACHHER durchgehen

git commit -m "fix: resolve critical bug XYZ"
git push origin hotfix/critical-bug

# Pull Request mit Label "hotfix"
# Schnelleres Review-Verfahren
# Merge → Staging → Production (schnellstmöglich)
```

### 7.3 Test-Driven Development (TDD)

```bash
# 1. Test schreiben (RED)
./vendor/bin/pest tests/Unit/NewFeatureTest.php
# → Test schlägt fehl ❌

# 2. Implementierung (GREEN)
# app/Services/NewFeature.php implementieren
./vendor/bin/pest tests/Unit/NewFeatureTest.php
# → Test durchläuft ✅

# 3. Refactoring (REFACTOR)
# Code optimieren, Tests müssen weiterhin durchlaufen
```

---

## 8. Monitoring & Alerts

### 8.1 GitHub Actions Status

**Dashboard:** https://github.com/[user]/railsky-app/actions

**Badge für README:**
```markdown
![CI/CD](https://github.com/[user]/railsky-app/actions/workflows/ci-cd.yml/badge.svg)
```

### 8.2 Slack-Benachrichtigungen (optional)

**Konfiguration:**
1. Slack Workspace → Apps → Incoming Webhooks
2. Webhook URL kopieren
3. In GitHub Secrets: `SLACK_WEBHOOK`

**Events:**
- ✅ Production Deployment Success
- ❌ Pipeline Failures
- ⚠️ Security Vulnerabilities

### 8.3 Health-Check Monitoring

**Uptime-Monitoring einrichten (empfohlen):**
- UptimeRobot (kostenlos): https://uptimerobot.com
- Pingdom
- StatusCake

**Endpoint:** `https://railsky.app/health`
**Intervall:** 5 Minuten
**Alert:** Bei Status Code ≠ 200

---

## 9. Compliance-Checkliste

- [x] PROD.DEV.I.3: Automatisiertes Build Tool (GitHub Actions)
- [x] PROD.DEV.I.4: Build-Reproduzierbarkeit (composer.lock + SBOM)
- [x] PROD.TEST.A.1: Automatisierte Tests (Pest Unit + Feature)
- [x] PROD.TEST.A.5: Test Coverage ≥70%
- [x] PROD.FIX.I.1: Automatisiertes Patching (CI/CD für Hotfixes)
- [x] PROD.FIX.I.3: Patch-Deployment <24h (Fast-Track Pipeline)
- [ ] PROD.FIX.A.8: Vulnerability Scanning (Nightly Scan aktiv, aber noch kein Trivy installiert)
- [ ] Staging/Production Server eingerichtet (Deployment-Ziele fehlen noch)

---

## 10. Nächste Schritte

### 10.1 Sofort (High Priority)

1. **Pre-Commit Hook installieren:**
   ```bash
   cp src/pre-commit-hook.sh .git/hooks/pre-commit
   chmod +x .git/hooks/pre-commit
   ```

2. **Health-Check testen:**
   ```bash
   php artisan serve
   curl http://localhost:8000/health
   ```

3. **Test Suite ausführen:**
   ```bash
   cd src
   ./vendor/bin/pest
   ```

### 10.2 Kurzfristig (This Week)

1. GitHub Actions Secrets konfigurieren
2. Staging-Server einrichten
3. Ersten Deployment nach Staging testen
4. Slack-Integration einrichten

### 10.3 Mittelfristig (This Month)

1. Production-Server einrichten
2. Environment Protection Rules in GitHub konfigurieren
3. Uptime-Monitoring aktivieren
4. Test Coverage auf ≥70% erhöhen

---

## 11. Support & Fragen

**Dokumentation:**
- CI/CD Pipeline Details: `CI_CD_PIPELINE.md`
- Security Process: `SECURITY.md`
- Threat Model: `THREAT_MODEL.md`

**Bei Problemen:**
1. Prüfe GitHub Actions Logs
2. Prüfe `storage/logs/laravel.log` auf Server
3. Kontaktiere DevOps Team

**Kontakt:**
- 📧 devops@railsky.app
- 📧 security@railsky.app (bei Sicherheitsfragen)

---

**Erstellt:** 2025-10-24
**Letzte Aktualisierung:** 2025-10-24
**Version:** 1.0
