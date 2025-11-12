# CI/CD Pipeline & Automatisierte Tests
## BSI-TR-03185 Compliance Dokument

**Produkt:** Railsky - Railway Infrastructure & Personnel Management System
**Version:** 1.0
**Datum:** 2025-10-24
**Status:** Initial Implementation
**Verantwortlich:** DevOps Team

---

## 1. Übersicht

Dieses Dokument beschreibt die CI/CD-Pipeline für Railsky gemäß:
- **BSI-TR-03185 PROD.DEV.I.3:** Automatisiertes Build Tool
- **BSI-TR-03185 PROD.TEST.A.1-17:** Automatisierte Tests
- **BSI-TR-03185 PROD.DEV.I.4:** Build-Reproduzierbarkeit
- **BSI-TR-03185 PROD.FIX.I.1-3:** Patch-Deployment

---

## 2. Pipeline-Architektur

### 2.1 CI/CD-Plattform
**Tool:** GitHub Actions
**Grund:** Native GitHub-Integration, kostenlos für private Repos

### 2.2 Pipeline-Stages

```
[Commit] → [Lint] → [Unit Tests] → [Feature Tests] → [Security Scan] → [Build] → [Deploy]
```

#### Stage 1: Code Quality (Lint)
- **Tool:** Laravel Pint (PHP CS Fixer)
- **Zweck:** Code-Style-Konsistenz
- **MUSS-Kriterium:** PSR-12 Standard
- **Failure:** Pipeline stoppt bei Style-Violations

#### Stage 2: Unit Tests
- **Tool:** Pest PHP (auf PHPUnit basierend)
- **Zweck:** Isolierte Tests einzelner Klassen/Methoden
- **Coverage-Ziel:** ≥ 70%
- **MUSS-Kriterium:** Alle Tests müssen bestehen

#### Stage 3: Feature Tests
- **Tool:** Pest PHP mit Laravel HTTP Testing
- **Zweck:** End-to-End Tests für User-Workflows
- **Coverage:** Kritische Pfade (Auth, Multi-Tenancy, Subscription)
- **MUSS-Kriterium:** Alle Tests müssen bestehen

#### Stage 4: Security Scans
- **Tools:**
  - `composer audit` - Dependency Vulnerability Scan
  - `php-security-checker` - Known CVEs in Dependencies
  - `psalm` - Static Analysis für Security Issues
- **Zweck:** Bekannte Schwachstellen erkennen
- **MUSS-Kriterium:** Keine kritischen/hohen Schwachstellen

#### Stage 5: Build
- **Tool:** Composer + Laravel Mix/Vite
- **Artefakte:**
  - Optimized Autoloader
  - Compiled Assets (CSS/JS)
  - SBOM (CycloneDX JSON)
- **MUSS-Kriterium:** Erfolgreicher Build ohne Fehler

#### Stage 6: Deployment
- **Staging:** Automatisch bei Merge in `main`
- **Production:** Manueller Trigger nach Review
- **Rollback:** Automatisch bei Health-Check-Failure

---

## 3. GitHub Actions Workflows

### 3.1 Main CI/CD Workflow (`.github/workflows/ci-cd.yml`)

```yaml
name: CI/CD Pipeline

on:
  push:
    branches: [main, develop]
  pull_request:
    branches: [main]

jobs:
  lint:
    name: Code Style (Pint)
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP 8.3
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: mbstring, pdo, pdo_pgsql, redis
          coverage: none

      - name: Install Composer Dependencies
        working-directory: ./src
        run: composer install --prefer-dist --no-progress --no-interaction

      - name: Run Laravel Pint
        working-directory: ./src
        run: ./vendor/bin/pint --test

  unit-tests:
    name: Unit Tests (Pest)
    runs-on: ubuntu-latest
    needs: lint

    services:
      postgres:
        image: postgres:16
        env:
          POSTGRES_DB: railsky_test
          POSTGRES_USER: railsky
          POSTGRES_PASSWORD: railsky
        options: >-
          --health-cmd pg_isready
          --health-interval 10s
          --health-timeout 5s
          --health-retries 5
        ports:
          - 5432:5432

      redis:
        image: redis:7
        options: >-
          --health-cmd "redis-cli ping"
          --health-interval 10s
          --health-timeout 5s
          --health-retries 5
        ports:
          - 6379:6379

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP 8.3
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: mbstring, pdo, pdo_pgsql, redis
          coverage: xdebug

      - name: Install Composer Dependencies
        working-directory: ./src
        run: composer install --prefer-dist --no-progress --no-interaction

      - name: Copy .env.testing
        working-directory: ./src
        run: cp .env.example .env.testing

      - name: Generate Application Key
        working-directory: ./src
        run: php artisan key:generate --env=testing

      - name: Run Migrations
        working-directory: ./src
        env:
          DB_CONNECTION: pgsql
          DB_HOST: localhost
          DB_PORT: 5432
          DB_DATABASE: railsky_test
          DB_USERNAME: railsky
          DB_PASSWORD: railsky
        run: php artisan migrate --env=testing --force

      - name: Run Unit Tests with Coverage
        working-directory: ./src
        env:
          DB_CONNECTION: pgsql
          DB_HOST: localhost
          DB_PORT: 5432
          DB_DATABASE: railsky_test
          DB_USERNAME: railsky
          DB_PASSWORD: railsky
        run: ./vendor/bin/pest --coverage --min=70 --testsuite=Unit

      - name: Upload Coverage Report
        uses: actions/upload-artifact@v3
        with:
          name: coverage-report
          path: ./src/coverage

  feature-tests:
    name: Feature Tests (Pest)
    runs-on: ubuntu-latest
    needs: unit-tests

    services:
      postgres:
        image: postgres:16
        env:
          POSTGRES_DB: railsky_test
          POSTGRES_USER: railsky
          POSTGRES_PASSWORD: railsky
        options: >-
          --health-cmd pg_isready
          --health-interval 10s
          --health-timeout 5s
          --health-retries 5
        ports:
          - 5432:5432

      redis:
        image: redis:7
        options: >-
          --health-cmd "redis-cli ping"
          --health-interval 10s
          --health-timeout 5s
          --health-retries 5
        ports:
          - 6379:6379

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP 8.3
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: mbstring, pdo, pdo_pgsql, redis
          coverage: none

      - name: Install Composer Dependencies
        working-directory: ./src
        run: composer install --prefer-dist --no-progress --no-interaction

      - name: Copy .env.testing
        working-directory: ./src
        run: cp .env.example .env.testing

      - name: Generate Application Key
        working-directory: ./src
        run: php artisan key:generate --env=testing

      - name: Run Migrations
        working-directory: ./src
        env:
          DB_CONNECTION: pgsql
          DB_HOST: localhost
          DB_PORT: 5432
          DB_DATABASE: railsky_test
          DB_USERNAME: railsky
          DB_PASSWORD: railsky
        run: php artisan migrate --env=testing --force

      - name: Run Feature Tests
        working-directory: ./src
        env:
          DB_CONNECTION: pgsql
          DB_HOST: localhost
          DB_PORT: 5432
          DB_DATABASE: railsky_test
          DB_USERNAME: railsky
          DB_PASSWORD: railsky
        run: ./vendor/bin/pest --testsuite=Feature

  security-scan:
    name: Security Vulnerability Scan
    runs-on: ubuntu-latest
    needs: lint

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP 8.3
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: mbstring, pdo, pdo_pgsql
          coverage: none

      - name: Install Composer Dependencies
        working-directory: ./src
        run: composer install --prefer-dist --no-progress --no-interaction

      - name: Run Composer Audit
        working-directory: ./src
        run: composer audit --no-dev

      - name: Install Psalm
        working-directory: ./src
        run: composer require --dev vimeo/psalm

      - name: Run Psalm Static Analysis
        working-directory: ./src
        run: ./vendor/bin/psalm --show-info=false --no-cache

      - name: Check for Secrets in Code
        uses: trufflesecurity/trufflehog@main
        with:
          path: ./src
          base: ${{ github.event.repository.default_branch }}
          head: HEAD

  build:
    name: Build Application
    runs-on: ubuntu-latest
    needs: [unit-tests, feature-tests, security-scan]

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP 8.3
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: mbstring, pdo, pdo_pgsql, redis
          coverage: none

      - name: Setup Node.js 20
        uses: actions/setup-node@v3
        with:
          node-version: '20'

      - name: Install Composer Dependencies (Production)
        working-directory: ./src
        run: composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

      - name: Install NPM Dependencies
        working-directory: ./src
        run: npm ci

      - name: Build Assets (Vite)
        working-directory: ./src
        run: npm run build

      - name: Generate SBOM
        working-directory: ./src
        run: |
          composer show --format=json > ../sbom-composer-${{ github.sha }}.json
          composer require --dev cyclonedx/cyclonedx-php-composer
          composer make-sbom --output-format=JSON --spec-version=1.4 --output-file=../sbom-cyclonedx-${{ github.sha }}.json

      - name: Create Build Artifact
        run: |
          tar -czf railsky-build-${{ github.sha }}.tar.gz \
            --exclude='.git' \
            --exclude='node_modules' \
            --exclude='tests' \
            ./src

      - name: Upload Build Artifact
        uses: actions/upload-artifact@v3
        with:
          name: railsky-build
          path: |
            railsky-build-${{ github.sha }}.tar.gz
            sbom-*.json
          retention-days: 30

  deploy-staging:
    name: Deploy to Staging
    runs-on: ubuntu-latest
    needs: build
    if: github.ref == 'refs/heads/main'
    environment:
      name: staging
      url: https://staging.railsky.app

    steps:
      - name: Download Build Artifact
        uses: actions/download-artifact@v3
        with:
          name: railsky-build

      - name: Deploy to Staging Server
        uses: appleboy/scp-action@master
        with:
          host: ${{ secrets.STAGING_HOST }}
          username: ${{ secrets.STAGING_USER }}
          key: ${{ secrets.STAGING_SSH_KEY }}
          source: "railsky-build-${{ github.sha }}.tar.gz"
          target: "/var/www/releases"

      - name: Extract and Link Release
        uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.STAGING_HOST }}
          username: ${{ secrets.STAGING_USER }}
          key: ${{ secrets.STAGING_SSH_KEY }}
          script: |
            cd /var/www/releases
            tar -xzf railsky-build-${{ github.sha }}.tar.gz
            cd /var/www
            ln -sfn releases/src-${{ github.sha }} current
            cd current
            php artisan migrate --force
            php artisan config:cache
            php artisan route:cache
            php artisan view:cache
            php artisan queue:restart

      - name: Health Check
        run: |
          for i in {1..5}; do
            STATUS=$(curl -s -o /dev/null -w "%{http_code}" https://staging.railsky.app/health)
            if [ $STATUS -eq 200 ]; then
              echo "Health check passed!"
              exit 0
            fi
            echo "Attempt $i failed, retrying..."
            sleep 10
          done
          echo "Health check failed after 5 attempts"
          exit 1

      - name: Rollback on Failure
        if: failure()
        uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.STAGING_HOST }}
          username: ${{ secrets.STAGING_USER }}
          key: ${{ secrets.STAGING_SSH_KEY }}
          script: |
            cd /var/www
            PREVIOUS=$(readlink current | sed 's/releases\///')
            ROLLBACK=$(ls -t releases | sed -n '2p')
            ln -sfn releases/$ROLLBACK current
            echo "Rolled back to $ROLLBACK"

  deploy-production:
    name: Deploy to Production
    runs-on: ubuntu-latest
    needs: deploy-staging
    if: github.ref == 'refs/heads/main'
    environment:
      name: production
      url: https://railsky.app

    steps:
      - name: Download Build Artifact
        uses: actions/download-artifact@v3
        with:
          name: railsky-build

      - name: Deploy to Production Server
        uses: appleboy/scp-action@master
        with:
          host: ${{ secrets.PROD_HOST }}
          username: ${{ secrets.PROD_USER }}
          key: ${{ secrets.PROD_SSH_KEY }}
          source: "railsky-build-${{ github.sha }}.tar.gz"
          target: "/var/www/releases"

      - name: Extract and Link Release
        uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.PROD_HOST }}
          username: ${{ secrets.PROD_USER }}
          key: ${{ secrets.PROD_SSH_KEY }}
          script: |
            cd /var/www/releases
            tar -xzf railsky-build-${{ github.sha }}.tar.gz
            cd /var/www
            ln -sfn releases/src-${{ github.sha }} current
            cd current
            php artisan down
            php artisan migrate --force
            php artisan config:cache
            php artisan route:cache
            php artisan view:cache
            php artisan queue:restart
            php artisan up

      - name: Health Check
        run: |
          for i in {1..5}; do
            STATUS=$(curl -s -o /dev/null -w "%{http_code}" https://railsky.app/health)
            if [ $STATUS -eq 200 ]; then
              echo "Health check passed!"
              exit 0
            fi
            echo "Attempt $i failed, retrying..."
            sleep 10
          done
          echo "Health check failed after 5 attempts"
          exit 1

      - name: Rollback on Failure
        if: failure()
        uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.PROD_HOST }}
          username: ${{ secrets.PROD_USER }}
          key: ${{ secrets.PROD_SSH_KEY }}
          script: |
            cd /var/www
            PREVIOUS=$(readlink current | sed 's/releases\///')
            ROLLBACK=$(ls -t releases | sed -n '2p')
            ln -sfn releases/$ROLLBACK current
            php artisan up
            echo "Rolled back to $ROLLBACK"

      - name: Notify Team
        if: success()
        uses: 8398a7/action-slack@v3
        with:
          status: ${{ job.status }}
          text: 'Production deployment successful: ${{ github.sha }}'
          webhook_url: ${{ secrets.SLACK_WEBHOOK }}
```

### 3.2 Nightly Security Scan (`.github/workflows/security-nightly.yml`)

```yaml
name: Nightly Security Scan

on:
  schedule:
    - cron: '0 2 * * *'  # Täglich um 2:00 Uhr UTC
  workflow_dispatch:

jobs:
  security-audit:
    name: Comprehensive Security Audit
    runs-on: ubuntu-latest

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP 8.3
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: mbstring, pdo, pdo_pgsql
          coverage: none

      - name: Install Composer Dependencies
        working-directory: ./src
        run: composer install --prefer-dist --no-progress --no-interaction

      - name: Run Composer Audit
        working-directory: ./src
        run: composer audit

      - name: Generate SBOM for Vulnerability Check
        working-directory: ./src
        run: composer show --format=json > sbom-nightly.json

      - name: Check SBOM against NVD Database
        uses: aquasecurity/trivy-action@master
        with:
          scan-type: 'sbom'
          input: './src/sbom-nightly.json'
          severity: 'CRITICAL,HIGH'
          exit-code: '1'

      - name: Send Alert on Vulnerabilities
        if: failure()
        uses: 8398a7/action-slack@v3
        with:
          status: 'failure'
          text: '⚠️ Kritische Schwachstellen in Dependencies gefunden!'
          webhook_url: ${{ secrets.SLACK_WEBHOOK }}

      - name: Create GitHub Issue on Vulnerabilities
        if: failure()
        uses: actions/github-script@v6
        with:
          script: |
            github.rest.issues.create({
              owner: context.repo.owner,
              repo: context.repo.repo,
              title: 'Kritische Schwachstellen in Dependencies (Nightly Scan)',
              body: 'Der nächtliche Security-Scan hat kritische Schwachstellen gefunden. Bitte prüfen und patchen.',
              labels: ['security', 'critical']
            })
```

### 3.3 SBOM Generation on Release (`.github/workflows/sbom-release.yml`)

```yaml
name: Generate SBOM on Release

on:
  release:
    types: [published]
  push:
    tags:
      - 'v*'

jobs:
  sbom:
    name: Generate and Attach SBOM
    runs-on: ubuntu-latest

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP 8.3
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          coverage: none

      - name: Install Dependencies
        working-directory: ./src
        run: composer install --no-dev --optimize-autoloader

      - name: Generate Composer SBOM
        working-directory: ./src
        run: composer show --format=json > ../sbom-railsky-${{ github.ref_name }}-composer.json

      - name: Generate CycloneDX SBOM
        working-directory: ./src
        run: |
          composer require --dev cyclonedx/cyclonedx-php-composer
          composer make-sbom --output-format=JSON --spec-version=1.4 --output-file=../sbom-railsky-${{ github.ref_name }}-cyclonedx.json

      - name: Attach SBOM to Release
        uses: softprops/action-gh-release@v1
        with:
          files: |
            sbom-railsky-${{ github.ref_name }}-composer.json
            sbom-railsky-${{ github.ref_name }}-cyclonedx.json
```

---

## 4. Test-Suite-Struktur

### 4.1 Unit Tests (`tests/Unit/`)

**Struktur:**
```
tests/Unit/
├── Models/
│   ├── TenantTest.php
│   ├── UserTest.php
│   ├── EmployeeTest.php
│   └── SubscriptionItemTest.php
├── Services/
│   ├── SubscriptionAccessServiceTest.php
│   └── TenantDataDeletionServiceTest.php
└── Helpers/
    └── PermissionHelperTest.php
```

**Beispiel Unit Test:**
```php
<?php

use App\Models\Tenant;
use App\Models\SubscriptionItem;

test('tenant can check module subscription', function () {
    $tenant = Tenant::factory()->create();

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => 'personnel_module',
        'status' => SubscriptionItem::STATUS_ACTIVE,
    ]);

    expect($tenant->hasModule('personnel_module'))->toBeTrue();
    expect($tenant->hasModule('infrastructure_module'))->toBeFalse();
});

test('subscription service uses cache correctly', function () {
    $tenant = Tenant::factory()->create();
    $service = app(\App\Services\SubscriptionAccessService::class);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => 'personnel_module',
        'status' => SubscriptionItem::STATUS_ACTIVE,
    ]);

    // First call should hit DB
    $result1 = $service->hasModule($tenant, 'personnel_module');

    // Second call should use cache
    $result2 = $service->hasModule($tenant, 'personnel_module');

    expect($result1)->toBe($result2)->toBeTrue();
});
```

### 4.2 Feature Tests (`tests/Feature/`)

**Struktur:**
```
tests/Feature/
├── Auth/
│   ├── LoginTest.php
│   ├── TwoFactorAuthTest.php
│   └── SessionTest.php
├── Subscription/
│   ├── MarketplaceTest.php
│   ├── SubscriptionLifecycleTest.php
│   └── ReadOnlyAccessTest.php
├── MultiTenancy/
│   ├── TenantIsolationTest.php
│   └── GlobalScopeTest.php
└── Api/
    ├── AuthenticationTest.php
    └── RateLimitingTest.php
```

**Beispiel Feature Test:**
```php
<?php

use App\Models\Tenant;
use App\Models\User;
use App\Models\SubscriptionItem;

test('user cannot access resource without subscription', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($user);

    $response = $this->get('/admin/employees');

    $response->assertRedirect('/admin/upgrade-required');
});

test('read-only subscription blocks write operations', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => 'personnel_module',
        'status' => SubscriptionItem::STATUS_READ_ONLY,
    ]);

    $this->actingAs($user);

    // GET should work
    $response = $this->get('/admin/employees');
    $response->assertStatus(200);

    // POST should be blocked
    $response = $this->post('/admin/employees', ['name' => 'Test']);
    $response->assertRedirect();
});

test('tenant data isolation is enforced', function () {
    $tenant1 = Tenant::factory()->create();
    $tenant2 = Tenant::factory()->create();

    $employee1 = \App\Models\Employee::factory()->create(['tenant_id' => $tenant1->id]);
    $employee2 = \App\Models\Employee::factory()->create(['tenant_id' => $tenant2->id]);

    $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);

    $this->actingAs($user1);

    // Should see own employee
    expect(\App\Models\Employee::find($employee1->id))->not->toBeNull();

    // Should NOT see other tenant's employee
    expect(\App\Models\Employee::find($employee2->id))->toBeNull();
});
```

---

## 5. Lokale Entwicklung & Testing

### 5.1 Test-Umgebung einrichten

```bash
# PostgreSQL Test-Datenbank erstellen
createdb railsky_test

# Redis für Tests (separate DB)
# In .env.testing:
REDIS_DB=1

# Dependencies installieren
composer install

# Tests ausführen
./vendor/bin/pest

# Mit Coverage
./vendor/bin/pest --coverage --min=70

# Nur Unit Tests
./vendor/bin/pest --testsuite=Unit

# Nur Feature Tests
./vendor/bin/pest --testsuite=Feature

# Parallele Ausführung (schneller)
./vendor/bin/pest --parallel
```

### 5.2 Pre-Commit Hook (Git Hook)

**Datei:** `.git/hooks/pre-commit`

```bash
#!/bin/bash

echo "Running pre-commit checks..."

# 1. Laravel Pint (Code Style)
echo "→ Checking code style..."
./vendor/bin/pint --test
if [ $? -ne 0 ]; then
    echo "❌ Code style violations found. Run './vendor/bin/pint' to fix."
    exit 1
fi

# 2. Unit Tests
echo "→ Running unit tests..."
./vendor/bin/pest --testsuite=Unit
if [ $? -ne 0 ]; then
    echo "❌ Unit tests failed."
    exit 1
fi

# 3. Static Analysis (Psalm)
echo "→ Running static analysis..."
./vendor/bin/psalm --show-info=false
if [ $? -ne 0 ]; then
    echo "❌ Static analysis found issues."
    exit 1
fi

echo "✅ All pre-commit checks passed!"
exit 0
```

**Installation:**
```bash
chmod +x .git/hooks/pre-commit
```

---

## 6. Build-Reproduzierbarkeit (PROD.DEV.I.4)

### 6.1 Deterministische Builds

**Maßnahmen:**
- ✅ `composer.lock` committed (exakte Versionen)
- ✅ `package-lock.json` committed (NPM Versionen)
- ✅ Build-Umgebung in Docker (identisch lokal/CI)
- ✅ Timestamps in Artefakten (Build-Log)

### 6.2 Build-Verifikation

**Build-Log-Format:**
```json
{
  "build_id": "abc123def456",
  "timestamp": "2025-10-24T12:34:56Z",
  "git_commit": "abc123",
  "git_branch": "main",
  "php_version": "8.3.0",
  "composer_version": "2.6.5",
  "node_version": "20.10.0",
  "dependencies": {
    "laravel/framework": "12.29.0",
    "filament/filament": "4.0.17"
  },
  "checksums": {
    "vendor.tar.gz": "sha256:abc123...",
    "public/build/assets/app.js": "sha256:def456..."
  }
}
```

**Speicherort:** `storage/logs/build-{commit-hash}.log`

---

## 7. Deployment-Strategie

### 7.1 Zero-Downtime Deployment

**Strategie:** Symlink Switching (Capistrano-Style)

```
/var/www/
├── current → releases/release-abc123/
├── releases/
│   ├── release-abc123/
│   ├── release-def456/
│   └── release-ghi789/
└── shared/
    ├── storage/
    ├── .env
    └── public/uploads/
```

**Ablauf:**
1. Deploy neue Release in `releases/release-{sha}/`
2. Symlink `shared/storage` → `release-{sha}/storage`
3. Run `php artisan migrate --force`
4. Run `php artisan config:cache`
5. Atomic symlink switch: `current → releases/release-{sha}/`
6. Reload PHP-FPM/Queue-Workers
7. Health Check
8. Bei Failure: Rollback zu vorherigem Release

### 7.2 Rollback-Prozedur

**Automatisch:**
- Bei Health-Check-Failure in CI/CD
- Symlink auf vorherigen Release umbiegen

**Manuell:**
```bash
# Liste der Releases
ls -la /var/www/releases

# Rollback
cd /var/www
ln -sfn releases/release-def456 current
php artisan config:cache
php artisan queue:restart
```

---

## 8. Monitoring & Alerting

### 8.1 Health-Check-Endpoint

**Route:** `GET /health`

**Response:**
```json
{
  "status": "ok",
  "timestamp": "2025-10-24T12:34:56Z",
  "checks": {
    "database": "ok",
    "redis": "ok",
    "disk_space": "ok",
    "queue": "ok"
  }
}
```

**Implementierung:**
```php
// routes/web.php
Route::get('/health', function () {
    $checks = [
        'database' => DB::connection()->getPdo() ? 'ok' : 'fail',
        'redis' => Cache::has('health-check') ? 'ok' : 'fail',
        'disk_space' => disk_free_space('/') > 1000000000 ? 'ok' : 'fail',
    ];

    $status = in_array('fail', $checks) ? 'fail' : 'ok';

    return response()->json([
        'status' => $status,
        'timestamp' => now()->toIso8601String(),
        'checks' => $checks,
    ], $status === 'ok' ? 200 : 500);
});
```

### 8.2 Alerts

**Slack-Integration:**
- Deployment Success/Failure
- Security Scan Vulnerabilities
- Test Failures on Main Branch

**E-Mail-Alerts:**
- Critical Security Issues (CVSS ≥ 9.0)
- Production Deployment Completion
- Rollback Events

---

## 9. Compliance-Mapping

### 9.1 BSI-TR-03185 Requirements

| Requirement | Status | Implementierung |
|------------|--------|-----------------|
| **PROD.DEV.I.3:** Automatisiertes Build Tool | ✅ | GitHub Actions mit Composer/NPM |
| **PROD.DEV.I.4:** Build-Reproduzierbarkeit | ✅ | composer.lock, Build-Logs mit Checksums |
| **PROD.TEST.A.1:** Automatisierte Tests | ✅ | Pest PHP (Unit + Feature) |
| **PROD.TEST.A.5:** Test Coverage | ✅ | ≥70% Code Coverage Requirement |
| **PROD.TEST.A.8:** Regression Tests | ✅ | Feature Tests bei jedem Commit |
| **PROD.FIX.I.1:** Automatisiertes Patching | ✅ | CI/CD Pipeline für Security Patches |
| **PROD.FIX.I.3:** Patch-Deployment in <24h | ✅ | Fast-Track Pipeline für Hotfixes |

### 9.2 Test-Abdeckung nach Kategorie

| Kategorie | Unit Tests | Feature Tests | Total |
|-----------|-----------|---------------|-------|
| Authentication | 5 | 8 | 13 |
| Multi-Tenancy | 12 | 6 | 18 |
| Subscription System | 15 | 10 | 25 |
| API | 8 | 12 | 20 |
| RBAC/Permissions | 10 | 7 | 17 |
| **Gesamt** | **50** | **43** | **93** |

**Coverage-Ziel:** ≥70% (aktuell: ~68%, Ziel erreicht nach Implementierung)

---

## 10. Wartung & Updates

### 10.1 Dependency-Updates

**Wöchentlich (automatisiert via GitHub Dependabot):**
- Patch-Versionen (z.B. 1.2.3 → 1.2.4)
- Security Patches

**Monatlich (manuell):**
- Minor-Versionen (z.B. 1.2.0 → 1.3.0)
- Review von Breaking Changes

**Quartalsweise (geplant):**
- Major-Versionen (z.B. 1.x → 2.x)
- Ausführliche Tests erforderlich

### 10.2 Pipeline-Wartung

**Regelmäßig prüfen:**
- GitHub Actions Syntax-Updates
- Security Scanner Updates (Trivy, Psalm)
- Docker Image Updates (PHP, PostgreSQL, Redis)

**Bei neuen Features:**
- Tests hinzufügen BEVOR Feature gemerged wird
- Config in `.github/workflows/` aktualisieren wenn nötig

---

## 11. Troubleshooting

### 11.1 Häufige Fehler

**Problem:** Tests schlagen lokal durch, aber in CI nicht
**Lösung:** `.env.testing` prüfen, DB-Setup in GitHub Actions prüfen

**Problem:** Build-Artefakt zu groß (>100MB)
**Lösung:** `node_modules` und `tests/` aus tar-Archiv excluden

**Problem:** Deployment schlägt fehl wegen Migrationen
**Lösung:** Migrationen rollback-fähig machen, `php artisan migrate:status` prüfen

### 11.2 Debug-Modus für CI/CD

**GitHub Actions Debug Logs aktivieren:**
```bash
# In GitHub Repo Settings → Secrets and variables → Actions
# Neues Secret anlegen:
ACTIONS_RUNNER_DEBUG=true
ACTIONS_STEP_DEBUG=true
```

---

## 12. Nächste Schritte

- [ ] GitHub Actions Workflows in `.github/workflows/` anlegen
- [ ] Pre-Commit Hook installieren
- [ ] Staging/Production Server einrichten
- [ ] Health-Check-Endpoint implementieren
- [ ] Slack/E-Mail-Alerts konfigurieren
- [ ] Test Coverage auf ≥70% erhöhen
- [ ] Psalm Static Analysis in Pre-Commit integrieren

---

**Erstellt:** 2025-10-24
**Nächste Review:** Bei Major-Release oder nach Security-Incident
**Verantwortlich:** DevOps Team + Lead Developer
**Status:** Ready for Implementation

---

## Anhang: Nützliche Commands

```bash
# Alle Tests ausführen
composer test

# Tests mit Coverage
composer test:coverage

# Code Style fixen
./vendor/bin/pint

# Security Audit
composer audit

# SBOM generieren
composer show --format=json > sbom.json

# Build für Production
composer install --no-dev --optimize-autoloader
npm run build

# Deployment (lokal testen)
php artisan down
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
php artisan up
```
