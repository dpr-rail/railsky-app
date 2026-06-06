# Pest Testing Implementation Plan - RailSky

## Übersicht

Umfassender Plan zur Implementierung einer vollständigen Test-Suite mit **Pest PHP** für die gesamte RailSky-Codebase.

**Ziele:**
- ✅ **Test-Coverage: 70-85%** (hoch)
- ✅ **Alle Test-Typen**: Unit, Feature, Integration, Browser (Dusk)
- ✅ **Git Hooks**: Pre-Commit + Pre-Push automatisch Tests ausführen
- ✅ **Komplette Codebase**: Bestehende + neue Features testen

**Status (2026-05-11): INSTALLIERT — TESTS MÜSSEN AKTUALISIERT WERDEN**

> ⚠️ 27 Test-Dateien vorhanden (Feature + Unit), Pest ^3.8 installiert.
> Die Tests wurden vor vielen Codeänderungen geschrieben (168+ Migrations, neue Module:
> ZLB, BÜV NE, Training, Exam, Infrastruktur). Vor Weiterentwicklung:
> `php artisan test` ausführen und Fehler beheben.
>
> Bekannte Skips (dokumentiert):
> - `EmployeeAccessControlTest`: deployment_location column not yet migrated
> - `ResourceAccessTest`: super admin bypass logic not yet defined
>
> **Sofortmaßnahme:**
> - [ ] `php artisan test` ausführen und Fehlerprotokoll erstellen
> - [ ] Fehlschlagende Tests identifizieren und fixen
> - [ ] Skipped Tests nachziehen
> - [ ] Tests für neue Module ergänzen: ZLB, BÜV NE, Training, Exam, Infrastruktur

**Aktuelle Situation:**
- ✅ Pest ^3.8 installiert
- ✅ 27 Test-Dateien vorhanden (22 Feature, 4 Unit, 1 Config)
- ⚠️ Tatsächlicher Pass/Fail-Status unbekannt — `php artisan test` ausführen
- ✅ PHPUnit-Konfiguration vorhanden
- ❌ Git Hooks nicht konfiguriert
- ❌ Keine Test-Coverage-Reports

## Status Quo

```bash
tests/
├── Feature/
│   └── ExampleTest.php          # Laravel Standard
├── Unit/
│   └── ExampleTest.php          # Laravel Standard
└── TestCase.php                 # Base Test Case
```

**Fehlende Tests für:**
- 🔐 Subscription & Billing System
- 👥 Personnel Management (370+ Tabellen)
- 🚂 RailML Infrastructure/Timetable/Rollingstock
- 🔒 2FA/MFA Authentication
- 📝 Audit Log System
- 🌐 Translation System
- 📱 API Endpoints
- 📧 Notification System
- 💳 Stripe Integration

## Implementierungsphasen

---

## Phase 1: Pest Installation & Konfiguration (2-3 Stunden)

### 1.1 Pest installieren

```bash
composer require pestphp/pest --dev --with-all-dependencies
composer require pestphp/pest-plugin-laravel --dev
composer require pestphp/pest-plugin-faker --dev
composer require pestphp/pest-plugin-watch --dev
```

### 1.2 Pest initialisieren

```bash
php artisan pest:install
```

**Was das macht:**
- Erstellt `tests/Pest.php`
- Konvertiert `tests/TestCase.php` für Pest
- Aktualisiert `phpunit.xml`
- Erstellt `tests/Helpers.php`

### 1.3 Coverage-Tools installieren

```bash
composer require pestphp/pest-plugin-coverage --dev
```

### 1.4 Laravel Dusk für Browser Tests

```bash
composer require laravel/dusk --dev
php artisan dusk:install
```

### 1.5 Pest-Konfiguration anpassen

**Datei: `tests/Pest.php`**

```php
<?php

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

uses(TestCase::class)
    ->beforeEach(function () {
        // Seed essential data before each test
        $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);
    })
    ->in('Feature', 'Integration', 'Browser');

uses(TestCase::class)
    ->in('Unit');

/*
|--------------------------------------------------------------------------
| Traits
|--------------------------------------------------------------------------
*/

uses(RefreshDatabase::class)->in('Feature', 'Integration');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

function createTenant(array $attributes = []): \App\Models\Tenant
{
    return \App\Models\Tenant::factory()->create($attributes);
}

function createUser(array $attributes = []): \App\Models\User
{
    return \App\Models\User::factory()->create($attributes);
}

function actingAsTenantAdmin(\App\Models\Tenant $tenant = null): \App\Models\User
{
    $tenant = $tenant ?? createTenant();
    $user = createUser(['tenant_id' => $tenant->id]);
    $user->assignRole('tenant_admin');
    test()->actingAs($user);
    return $user;
}

function actingAsSuperAdmin(): \App\Models\User
{
    $user = createUser();
    $user->assignRole('super_admin');
    test()->actingAs($user);
    return $user;
}
```

### 1.6 PHPUnit-Konfiguration für Coverage

**Datei: `phpunit.xml`** (erweitern)

```xml
<phpunit>
    <!-- ... existing config ... -->

    <coverage processUncoveredFiles="true">
        <include>
            <directory suffix=".php">./app</directory>
        </include>
        <exclude>
            <directory>./app/Console</directory>
            <directory>./app/Exceptions</directory>
            <file>./app/Providers/RouteServiceProvider.php</file>
        </exclude>
        <report>
            <html outputDirectory="./coverage-html"/>
            <text outputFile="php://stdout"/>
        </report>
    </coverage>
</phpunit>
```

### 1.7 Test-Commands definieren

**In `composer.json`:**

```json
"scripts": {
    "test": "pest",
    "test:unit": "pest --testsuite=Unit",
    "test:feature": "pest --testsuite=Feature",
    "test:integration": "pest --testsuite=Integration",
    "test:browser": "php artisan dusk",
    "test:coverage": "pest --coverage --min=70",
    "test:coverage-html": "pest --coverage-html=coverage-html",
    "test:parallel": "pest --parallel"
}
```

---

## Phase 2: Git Hooks einrichten (1 Stunde)

### 2.1 Pre-Commit Hook erstellen

**Datei: `.git/hooks/pre-commit`**

```bash
#!/bin/sh

echo "🧪 Running Pest tests before commit..."

# Run fast tests only (Unit + Feature, no Browser)
composer test:unit
UNIT_RESULT=$?

if [ $UNIT_RESULT -ne 0 ]; then
    echo "❌ Unit tests failed. Commit aborted."
    exit 1
fi

composer test:feature
FEATURE_RESULT=$?

if [ $FEATURE_RESULT -ne 0 ]; then
    echo "❌ Feature tests failed. Commit aborted."
    exit 1
fi

echo "✅ All tests passed. Proceeding with commit."
exit 0
```

```bash
chmod +x .git/hooks/pre-commit
```

### 2.2 Pre-Push Hook erstellen

**Datei: `.git/hooks/pre-push`**

```bash
#!/bin/sh

echo "🧪 Running full test suite before push..."

# Run all tests including Integration
composer test

TEST_RESULT=$?

if [ $TEST_RESULT -ne 0 ]; then
    echo "❌ Tests failed. Push aborted."
    exit 1
fi

# Check coverage
composer test:coverage

COVERAGE_RESULT=$?

if [ $COVERAGE_RESULT -ne 0 ]; then
    echo "⚠️ Coverage below 70%. Consider adding more tests."
    echo "❓ Do you want to proceed anyway? (y/n)"
    read -r response
    if [ "$response" != "y" ]; then
        echo "❌ Push aborted by user."
        exit 1
    fi
fi

echo "✅ All tests passed with sufficient coverage. Proceeding with push."
exit 0
```

```bash
chmod +x .git/hooks/pre-push
```

### 2.3 Husky Alternative (optional, für Team-Sharing)

```bash
npm install husky --save-dev
npx husky install
npx husky add .husky/pre-commit "composer test:unit && composer test:feature"
npx husky add .husky/pre-push "composer test && composer test:coverage"
```

---

## Phase 3: Test-Struktur anlegen (1-2 Stunden)

### Verzeichnisstruktur

```
tests/
├── Pest.php                          # Global config
├── TestCase.php                      # Base test case
├── Helpers.php                       # Test helpers
├── Datasets/                         # Shared test data
│   ├── EmployeeDataset.php
│   ├── SubscriptionDataset.php
│   └── TranslationDataset.php
├── Factories/                        # Additional factories
│   └── ...
├── Unit/                             # Unit Tests (70-80 Dateien erwartet)
│   ├── Models/
│   ├── Services/
│   ├── Helpers/
│   └── Traits/
├── Feature/                          # Feature Tests (100-120 Dateien)
│   ├── Auth/
│   ├── Subscription/
│   ├── Personnel/
│   ├── Infrastructure/
│   ├── Translation/
│   ├── API/
│   └── Commands/
├── Integration/                      # Integration Tests (40-50 Dateien)
│   ├── Billing/
│   ├── Notification/
│   ├── Cache/
│   └── Queue/
└── Browser/                          # Dusk Browser Tests (30-40 Dateien)
    ├── Auth/
    ├── Subscription/
    ├── Personnel/
    └── Translation/
```

### Pest-Suites konfigurieren

**In `phpunit.xml`:**

```xml
<testsuites>
    <testsuite name="Unit">
        <directory>tests/Unit</directory>
    </testsuite>
    <testsuite name="Feature">
        <directory>tests/Feature</directory>
    </testsuite>
    <testsuite name="Integration">
        <directory>tests/Integration</directory>
    </testsuite>
    <testsuite name="Browser">
        <directory>tests/Browser</directory>
    </testsuite>
</testsuites>
```

---

## Phase 4: Unit Tests (40-60 Stunden)

**Ziel**: Teste isolierte Klassen/Methoden ohne externe Dependencies

### 4.1 Model Tests (10-15h)

**Priority: Kritische Models**

#### Beispiel: `SubscriptionItemTest.php`

```php
<?php

use App\Models\SubscriptionItem;
use App\Models\Tenant;
use App\Models\BillableItem;

it('can be created with valid attributes', function () {
    $tenant = createTenant();
    $billableItem = BillableItem::factory()->create();

    $subscription = SubscriptionItem::create([
        'tenant_id' => $tenant->id,
        'item_code' => $billableItem->code,
        'subscription_start' => now(),
        'subscription_end' => now()->addYear(),
        'status' => 'active',
        'billing_period' => 'yearly',
    ]);

    expect($subscription)->toBeInstanceOf(SubscriptionItem::class)
        ->and($subscription->status)->toBe('active')
        ->and($subscription->isActive())->toBeTrue();
});

it('can check if in read-only period', function () {
    $subscription = SubscriptionItem::factory()->create([
        'subscription_end' => now()->subDays(15),
        'status' => 'read_only',
    ]);

    expect($subscription->isInReadOnlyPeriod())->toBeTrue();
});

it('can be reactivated by tenant within grace period', function () {
    $subscription = SubscriptionItem::factory()->create([
        'subscription_end' => now()->subDays(15),
        'status' => 'expired',
    ]);

    expect($subscription->canBeReactivatedByTenant())->toBeTrue();
});

it('cannot be reactivated by tenant after grace period', function () {
    $subscription = SubscriptionItem::factory()->create([
        'subscription_end' => now()->subDays(35),
        'status' => 'deactivated',
    ]);

    expect($subscription->canBeReactivatedByTenant())->toBeFalse();
});

it('moves to read-only status correctly', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => 'expired',
    ]);

    $subscription->moveToReadOnly();

    expect($subscription->status)->toBe('read_only');
});
```

**Alle Models testen** (geschätzt 60-80 Models):
- `Tenant`, `User`, `TenantUser`
- `SubscriptionItem`, `BillableItem`, `Invoice`
- `Employee`, `EmployeeFunction`, `EmployeeQualification`
- `MedicalExamination`, `DrivingLicense`, `AdditionalCertificate`
- `Translation`, `TranslationKey`, `TranslationValue`
- RailML Models (50+ Models)

**Struktur pro Model:**
- [ ] Factory existiert
- [ ] CRUD-Tests (create, read, update, delete)
- [ ] Relationship-Tests
- [ ] Scope-Tests
- [ ] Accessor/Mutator-Tests
- [ ] Custom Method-Tests
- [ ] Validation-Tests

### 4.2 Service Tests (15-20h)

**Priority: Business-Logic Services**

#### Beispiel: `TranslationServiceTest.php`

```php
<?php

use App\Services\TranslationService;
use App\Models\Translation;

beforeEach(function () {
    $this->service = new TranslationService();
});

it('can get translation from cache', function () {
    Translation::factory()->create([
        'key' => 'test.hello',
        'locale' => 'de',
        'value' => 'Hallo',
    ]);

    $result = $this->service->get('test.hello', 'de');

    expect($result)->toBe('Hallo')
        ->and(Cache::has('translation.null.de.test.hello'))->toBeTrue();
});

it('can set tenant-specific override', function () {
    $tenant = createTenant();

    $translation = $this->service->setTenantOverride(
        'test.override',
        'de',
        'Tenant-Spezifisch',
        $tenant->id
    );

    expect($translation->tenant_id)->toBe($tenant->id)
        ->and($translation->value)->toBe('Tenant-Spezifisch');
});

it('prefers tenant override over global translation', function () {
    $tenant = createTenant();

    // Global translation
    Translation::factory()->create([
        'key' => 'test.preference',
        'locale' => 'de',
        'value' => 'Global',
        'tenant_id' => null,
    ]);

    // Tenant override
    Translation::factory()->create([
        'key' => 'test.preference',
        'locale' => 'de',
        'value' => 'Tenant',
        'tenant_id' => $tenant->id,
    ]);

    $result = $this->service->get('test.preference', 'de', $tenant->id);

    expect($result)->toBe('Tenant');
});

it('can sync database schema', function () {
    $result = $this->service->syncDatabaseSchema();

    expect($result)->toHaveKeys(['imported', 'updated'])
        ->and($result['imported'])->toBeGreaterThan(0);

    expect(Translation::where('group', 'database_tables')->count())->toBeGreaterThan(0);
});
```

**Alle Services testen:**
- [x] `TranslationService`
- [ ] `SubscriptionAccessService`
- [ ] `InvoiceService`
- [ ] `TenantDataDeletionService`
- [ ] `AuditLogService`

### 4.3 Helper Function Tests (3-5h)

#### Beispiel: `HelpersTest.php`

```php
<?php

it('trans_db returns translation from database', function () {
    Translation::factory()->create([
        'key' => 'test.key',
        'locale' => 'de',
        'value' => 'Test Wert',
    ]);

    $result = trans_db('test.key', null, 'de');

    expect($result)->toBe('Test Wert');
});

it('trans_table returns humanized table name as fallback', function () {
    $result = trans_table('employee_functions');

    expect($result)->toBe('Employee Functions');
});

it('trans_column returns translation with fallback', function () {
    Translation::factory()->create([
        'key' => 'columns.employees.first_name',
        'locale' => 'de',
        'value' => 'Vorname',
    ]);

    $result = trans_column('employees', 'first_name', 'de');

    expect($result)->toBe('Vorname');
});
```

### 4.4 Trait Tests (2-3h)

#### Beispiel: `AuditableTraitTest.php`

```php
<?php

use App\Models\Employee;
use App\Models\AuditLog;

it('logs created event', function () {
    $employee = Employee::factory()->create();

    expect(AuditLog::where('auditable_type', Employee::class)
        ->where('auditable_id', $employee->id)
        ->where('event', 'created')
        ->exists())->toBeTrue();
});

it('logs updated event with old and new values', function () {
    $employee = Employee::factory()->create(['first_name' => 'John']);

    $employee->update(['first_name' => 'Jane']);

    $log = AuditLog::where('auditable_type', Employee::class)
        ->where('auditable_id', $employee->id)
        ->where('event', 'updated')
        ->latest()
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->old_values['first_name'])->toBe('John')
        ->and($log->new_values['first_name'])->toBe('Jane');
});
```

---

## Phase 5: Feature Tests (60-80 Stunden)

**Ziel**: Teste HTTP-Requests, Workflows, Filament Actions

### 5.1 Authentication Tests (8-10h)

#### Beispiel: `TwoFactorAuthenticationTest.php`

```php
<?php

use App\Models\User;

it('requires 2FA after grace period', function () {
    $user = User::factory()->create([
        'two_factor_confirmed_at' => null,
        'two_factor_grace_period_ends_at' => now()->subDay(),
    ]);

    actingAs($user)
        ->get('/admin')
        ->assertRedirect('/admin/two-factor/setup');
});

it('allows user within grace period to access without 2FA', function () {
    $user = User::factory()->create([
        'two_factor_confirmed_at' => null,
        'two_factor_grace_period_ends_at' => now()->addDays(5),
    ]);

    actingAs($user)
        ->get('/admin')
        ->assertOk();
});

it('can setup 2FA with valid secret', function () {
    $user = actingAsTenantAdmin();

    $response = $this->post('/admin/two-factor/setup', [
        'code' => '123456', // Mock TOTP code
    ]);

    $user->refresh();

    expect($user->two_factor_confirmed_at)->not->toBeNull();
});
```

**Weitere Auth Tests:**
- [ ] Login/Logout
- [ ] Password Reset
- [ ] 2FA Setup/Verify/Recovery
- [ ] Email Verification
- [ ] Session Management

### 5.2 Subscription & Billing Tests (15-20h)

#### Beispiel: `SubscriptionLifecycleTest.php`

```php
<?php

use App\Models\SubscriptionItem;
use App\Models\Tenant;

it('automatically expires active subscriptions after end date', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => 'active',
        'subscription_end' => now()->subDay(),
    ]);

    $this->artisan('subscriptions:process-statuses');

    $subscription->refresh();

    expect($subscription->status)->toBe('expired');
});

it('moves expired subscriptions to read-only', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => 'expired',
        'subscription_end' => now()->subDay(),
    ]);

    $this->artisan('subscriptions:process-statuses');

    $subscription->refresh();

    expect($subscription->status)->toBe('read_only');
});

it('blocks write operations in read-only mode', function () {
    $tenant = createTenant();
    SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'status' => 'read_only',
    ]);

    $user = actingAsTenantAdmin($tenant);

    $response = $this->post('/admin/employees', [
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);

    $response->assertRedirect(); // Should be blocked
});
```

**Weitere Subscription Tests:**
- [ ] Module/Feature Subscription
- [ ] Trial-Perioden
- [ ] Subscription Kündigung
- [ ] Reaktivierung (Tenant + SuperAdmin)
- [ ] Price Changes
- [ ] Stripe Checkout Integration
- [ ] Invoice Generation

### 5.3 Personnel Management Tests (20-25h)

#### Beispiel: `EmployeeManagementTest.php`

```php
<?php

use App\Models\Employee;

it('can create employee with valid data', function () {
    $user = actingAsTenantAdmin();

    $response = $this->post('/admin/employees', [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'date_of_birth' => '1990-01-01',
        'employee_number' => 'EMP001',
    ]);

    expect(Employee::where('employee_number', 'EMP001')->exists())->toBeTrue();
});

it('validates required fields on employee creation', function () {
    actingAsTenantAdmin();

    $response = $this->post('/admin/employees', [
        'first_name' => 'John',
        // missing last_name
    ]);

    $response->assertSessionHasErrors(['last_name']);
});

it('can assign function to employee', function () {
    $employee = Employee::factory()->create();
    $function = EmployeeFunction::factory()->create();

    actingAsTenantAdmin();

    $response = $this->post("/admin/employees/{$employee->id}/functions", [
        'employee_function_id' => $function->id,
        'valid_from' => now()->toDateString(),
    ]);

    expect($employee->functionAssignments()->count())->toBe(1);
});
```

**Weitere Personnel Tests:**
- [ ] Medical Examinations
- [ ] Driving Licenses
- [ ] Additional Certificates
- [ ] Employee Suspensions
- [ ] Monitoring Events
- [ ] Action Plans
- [ ] Qualifications

### 5.4 Translation Management Tests (8-10h)

#### Beispiel: `LiveTranslationModeTest.php`

```php
<?php

use App\Models\Translation;

it('tenant admin can enable live translation mode', function () {
    $user = actingAsTenantAdmin();

    $response = $this->post('/admin/settings', [
        'settings' => [
            'live_translation_mode' => true,
        ],
    ]);

    $user->tenant->refresh();

    expect($user->tenant->hasLiveTranslationMode())->toBeTrue();
});

it('can update translation in live mode', function () {
    $user = actingAsTenantAdmin();
    $user->tenant->setLiveTranslationMode(true);

    $response = $this->post('/admin/translations/live-update', [
        'key' => 'test.key',
        'locale' => 'de',
        'value' => 'Neuer Wert',
    ]);

    $response->assertJson(['success' => true]);

    expect(Translation::where('key', 'test.key')
        ->where('locale', 'de')
        ->where('tenant_id', $user->tenant_id)
        ->value('value'))->toBe('Neuer Wert');
});
```

**Weitere Translation Tests:**
- [ ] Import from Laravel Files
- [ ] Sync Database Schema
- [ ] Sync Enumerations
- [ ] Export to Laravel Files
- [ ] Tenant Overrides

### 5.5 Command Tests (5-8h)

#### Beispiel: `CommandTest.php`

```php
<?php

it('activates scheduled price changes', function () {
    $priceChange = PriceChange::factory()->create([
        'status' => 'scheduled',
        'effective_date' => now()->toDateString(),
    ]);

    $this->artisan('prices:activate-scheduled')
        ->assertExitCode(0);

    $priceChange->refresh();

    expect($priceChange->status)->toBe('active');
});

it('processes subscription statuses', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => 'active',
        'subscription_end' => now()->subDay(),
    ]);

    $this->artisan('subscriptions:process-statuses')
        ->assertExitCode(0);

    $subscription->refresh();

    expect($subscription->status)->toBe('expired');
});
```

---

## Phase 6: Integration Tests (25-35 Stunden)

**Ziel**: Teste Zusammenspiel mehrerer Komponenten

### 6.1 Billing Integration Tests (10-12h)

#### Beispiel: `StripeIntegrationTest.php`

```php
<?php

use Laravel\Cashier\Subscription;

it('creates stripe subscription on checkout', function () {
    $tenant = createTenant();
    $user = actingAsTenantAdmin($tenant);

    // Mock Stripe API
    Stripe::fake();

    $response = $this->post('/admin/subscriptions/checkout', [
        'item_code' => 'personnel_module',
        'billing_period' => 'yearly',
    ]);

    $response->assertRedirect(); // Redirect to Stripe

    expect(SubscriptionItem::where('tenant_id', $tenant->id)
        ->where('item_code', 'personnel_module')
        ->where('status', 'pending')
        ->exists())->toBeTrue();
});

it('activates subscription after stripe webhook', function () {
    $subscription = SubscriptionItem::factory()->create([
        'status' => 'pending',
        'stripe_subscription_id' => 'sub_test123',
    ]);

    // Simulate Stripe webhook
    $this->post('/stripe/webhook', [
        'type' => 'invoice.payment_succeeded',
        'data' => [
            'object' => [
                'subscription' => 'sub_test123',
            ],
        ],
    ]);

    $subscription->refresh();

    expect($subscription->status)->toBe('active');
});
```

**Weitere Billing Integration Tests:**
- [ ] Stripe Checkout Flow
- [ ] Webhook Handling
- [ ] Invoice Generation
- [ ] Payment Methods
- [ ] Subscription Renewal

### 6.2 Cache Integration Tests (3-5h)

```php
<?php

use Illuminate\Support\Facades\Cache;

it('caches subscription access checks', function () {
    $tenant = createTenant();
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => 'personnel_module',
        'status' => 'active',
    ]);

    $tenant->hasModule('personnel_module'); // First call, cache miss

    expect(Cache::has("tenant_{$tenant->id}_module_personnel_module"))->toBeTrue();

    // Second call, cache hit
    $result = $tenant->hasModule('personnel_module');

    expect($result)->toBeTrue();
});

it('clears cache when subscription changes', function () {
    $tenant = createTenant();
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'item_code' => 'personnel_module',
        'status' => 'active',
    ]);

    $tenant->hasModule('personnel_module'); // Cache it

    $subscription->update(['status' => 'expired']);

    expect(Cache::has("tenant_{$tenant->id}_module_personnel_module"))->toBeFalse();
});
```

### 6.3 Queue Integration Tests (5-7h)

```php
<?php

use Illuminate\Support\Facades\Queue;
use App\Jobs\SendNotificationJob;

it('dispatches notification job on subscription expiry', function () {
    Queue::fake();

    $subscription = SubscriptionItem::factory()->create([
        'status' => 'active',
        'subscription_end' => now()->subDay(),
    ]);

    $this->artisan('subscriptions:process-statuses');

    Queue::assertPushed(SendNotificationJob::class, function ($job) use ($subscription) {
        return $job->subscription->id === $subscription->id;
    });
});
```

### 6.4 Notification Integration Tests (4-6h)

```php
<?php

use Illuminate\Support\Facades\Notification;
use App\Notifications\SubscriptionExpiring;

it('sends email notification 30 days before subscription expires', function () {
    Notification::fake();

    $tenant = createTenant();
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $tenant->id,
        'subscription_end' => now()->addDays(30),
    ]);

    $this->artisan('subscriptions:notify-expiring');

    Notification::assertSentTo(
        $tenant->admins(),
        SubscriptionExpiring::class
    );
});
```

---

## Phase 7: Browser Tests mit Dusk (30-40 Stunden)

**Ziel**: End-to-End Tests der kompletten UI

### 7.1 Authentication Flow (5-7h)

```php
<?php

use Laravel\Dusk\Browser;

it('can login with valid credentials', function () {
    $user = User::factory()->create();

    $this->browse(function (Browser $browser) use ($user) {
        $browser->visit('/admin/login')
            ->type('email', $user->email)
            ->type('password', 'password')
            ->press('Login')
            ->assertPathIs('/admin')
            ->assertSee('Dashboard');
    });
});

it('redirects to 2FA setup after grace period', function () {
    $user = User::factory()->create([
        'two_factor_grace_period_ends_at' => now()->subDay(),
    ]);

    $this->browse(function (Browser $browser) use ($user) {
        $browser->loginAs($user)
            ->visit('/admin')
            ->assertPathIs('/admin/two-factor/setup')
            ->assertSee('Two-Factor Authentication Setup');
    });
});
```

### 7.2 Subscription Management (8-10h)

```php
<?php

it('can subscribe to module from marketplace', function () {
    $user = actingAsTenantAdmin();

    $this->browse(function (Browser $browser) use ($user) {
        $browser->loginAs($user)
            ->visit('/admin/marketplace')
            ->assertSee('Personnel Management')
            ->press('Subscribe Now')
            ->assertSee('Checkout') // Stripe overlay
            ->waitForText('Payment successful')
            ->assertSee('Subscribed');
    });
});

it('can cancel subscription', function () {
    $user = actingAsTenantAdmin();
    $subscription = SubscriptionItem::factory()->create([
        'tenant_id' => $user->tenant_id,
        'item_code' => 'personnel_module',
        'status' => 'active',
    ]);

    $this->browse(function (Browser $browser) use ($user) {
        $browser->loginAs($user)
            ->visit('/admin/marketplace')
            ->press('Cancel Subscription')
            ->whenAvailable('@confirmation-modal', function ($modal) {
                $modal->type('reason', 'Too expensive')
                    ->press('Confirm Cancellation');
            })
            ->assertSee('Subscription will end on');
    });
});
```

### 7.3 Live Translation Mode (5-7h)

```php
<?php

it('can enable live translation mode and edit texts inline', function () {
    $user = actingAsTenantAdmin();

    $this->browse(function (Browser $browser) use ($user) {
        $browser->loginAs($user)
            ->visit('/admin/settings')
            ->check('live_translation_mode')
            ->press('Save')
            ->assertSee('Live-Übersetzungs-Modus aktiv')
            ->visit('/admin/employees')
            ->click('.live-translation-editable')
            ->keys('.live-translation-editable', 'Mitarbeiter', '{enter}')
            ->waitForText('Saved')
            ->pause(1000); // Wait for auto-save

        // Verify translation was saved
        expect(Translation::where('key', 'menu.employees')
            ->where('locale', 'de')
            ->where('tenant_id', $user->tenant_id)
            ->value('value'))->toBe('Mitarbeiter');
    });
});
```

### 7.4 Employee Management (8-10h)

```php
<?php

it('can create employee through UI', function () {
    $user = actingAsTenantAdmin();

    $this->browse(function (Browser $browser) use ($user) {
        $browser->loginAs($user)
            ->visit('/admin/employees')
            ->press('New Employee')
            ->type('first_name', 'John')
            ->type('last_name', 'Doe')
            ->type('employee_number', 'EMP001')
            ->type('date_of_birth', '1990-01-01')
            ->press('Create')
            ->assertSee('Employee created successfully')
            ->assertSee('John Doe');
    });
});

it('validates employee form', function () {
    $user = actingAsTenantAdmin();

    $this->browse(function (Browser $browser) use ($user) {
        $browser->loginAs($user)
            ->visit('/admin/employees')
            ->press('New Employee')
            ->type('first_name', 'John')
            // Missing last_name
            ->press('Create')
            ->assertSee('The last name field is required');
    });
});
```

---

## Phase 8: Test-Datasets & Factories (10-15 Stunden)

### 8.1 Factories erweitern

**Priority: Kritische Models ohne Factories**

```php
// database/factories/SubscriptionItemFactory.php
class SubscriptionItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'item_code' => 'personnel_module',
            'subscription_start' => now(),
            'subscription_end' => now()->addYear(),
            'status' => 'active',
            'billing_period' => 'yearly',
            'is_trial' => false,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'subscription_end' => now()->subDay(),
            'status' => 'expired',
        ]);
    }

    public function readOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'subscription_end' => now()->subDays(15),
            'status' => 'read_only',
        ]);
    }
}
```

**Factories erstellen für:**
- [ ] SubscriptionItem
- [ ] BillableItem
- [ ] Invoice
- [ ] Translation
- [ ] Employee (+ related models)
- [ ] PriceChange

### 8.2 Shared Datasets

```php
// tests/Datasets/SubscriptionDataset.php
dataset('subscription_statuses', [
    'active',
    'pending',
    'expired',
    'cancelled',
    'read_only',
    'deactivated',
]);

dataset('billing_periods', [
    'monthly',
    'yearly',
]);

// Usage in tests:
it('handles all subscription statuses', function ($status) {
    $subscription = SubscriptionItem::factory()->create(['status' => $status]);
    // ...
})->with('subscription_statuses');
```

---

## Phase 9: Coverage-Optimierung & Refactoring (15-20 Stunden)

### 9.1 Coverage-Report generieren

```bash
composer test:coverage-html
```

**Öffne**: `coverage-html/index.html`

### 9.2 Low-Coverage Bereiche identifizieren

```bash
pest --coverage --min=70
```

### 9.3 Prioritäten für zusätzliche Tests

1. **Kritische Business-Logic** (Subscription, Billing, Auth)
2. **Daten-Integrität** (Soft-Delete, Cascades, Audit-Logs)
3. **Edge Cases** (Boundary Values, Error Handling)
4. **Integration Points** (Stripe, Cache, Queue)

### 9.4 Refactoring für Testbarkeit

**Beispiel: Dependency Injection statt statische Calls**

```php
// Before (schwer testbar)
class MyService
{
    public function doSomething()
    {
        $result = SomeClass::staticMethod();
        // ...
    }
}

// After (einfach testbar)
class MyService
{
    public function __construct(
        protected SomeClass $someClass
    ) {}

    public function doSomething()
    {
        $result = $this->someClass->method();
        // ...
    }
}
```

---

## Phase 10: CI/CD Integration (3-5 Stunden)

### 10.1 GitHub Actions Workflow

**Datei: `.github/workflows/tests.yml`**

```yaml
name: Tests

on:
  push:
    branches: [ main, develop ]
  pull_request:
    branches: [ main, develop ]

jobs:
  test:
    runs-on: ubuntu-latest

    services:
      postgres:
        image: postgres:15
        env:
          POSTGRES_DB: railsky_test
          POSTGRES_USER: railsky
          POSTGRES_PASSWORD: railsky
        ports:
          - 5432:5432
        options: >-
          --health-cmd pg_isready
          --health-interval 10s
          --health-timeout 5s
          --health-retries 5

      redis:
        image: redis:7
        ports:
          - 6379:6379

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 8.3
          extensions: mbstring, pdo, pdo_pgsql, redis
          coverage: xdebug

      - name: Copy .env
        run: php -r "file_exists('.env') || copy('.env.example', '.env');"

      - name: Install Dependencies
        run: composer install --prefer-dist --no-progress

      - name: Generate key
        run: php artisan key:generate

      - name: Run Migrations
        env:
          DB_CONNECTION: pgsql
          DB_HOST: localhost
          DB_PORT: 5432
          DB_DATABASE: railsky_test
          DB_USERNAME: railsky
          DB_PASSWORD: railsky
        run: php artisan migrate --force

      - name: Run Unit Tests
        run: composer test:unit

      - name: Run Feature Tests
        run: composer test:feature

      - name: Run Integration Tests
        run: composer test:integration

      - name: Generate Coverage Report
        run: composer test:coverage-html

      - name: Upload Coverage to Codecov
        uses: codecov/codecov-action@v3
        with:
          files: ./coverage-html/index.html
          fail_ci_if_error: true

      - name: Check Coverage Threshold
        run: composer test:coverage
```

### 10.2 GitLab CI (alternativ)

**Datei: `.gitlab-ci.yml`**

```yaml
stages:
  - test
  - coverage

test:
  stage: test
  image: php:8.3-cli
  services:
    - postgres:15
    - redis:7
  variables:
    DB_CONNECTION: pgsql
    DB_HOST: postgres
    DB_PORT: 5432
    DB_DATABASE: railsky_test
    DB_USERNAME: railsky
    DB_PASSWORD: railsky
  before_script:
    - apt-get update && apt-get install -y git unzip libpq-dev
    - docker-php-ext-install pdo pdo_pgsql
    - curl -sS https://getcomposer.org/installer | php
    - php composer.phar install
  script:
    - php artisan migrate --force
    - php composer.phar test

coverage:
  stage: coverage
  script:
    - php composer.phar test:coverage-html
  artifacts:
    paths:
      - coverage-html/
    expire_in: 1 week
  coverage: '/^\s*Lines:\s*\d+.\d+\%/'
```

---

## Geschätzter Zeitaufwand (Gesamt)

| Phase | Beschreibung | Stunden |
|-------|-------------|---------|
| 1 | Pest Installation & Konfiguration | 2-3 |
| 2 | Git Hooks einrichten | 1 |
| 3 | Test-Struktur anlegen | 1-2 |
| 4 | Unit Tests (Models, Services, Helpers, Traits) | 40-60 |
| 5 | Feature Tests (Auth, Subscription, Personnel, Translation, Commands) | 60-80 |
| 6 | Integration Tests (Billing, Cache, Queue, Notification) | 25-35 |
| 7 | Browser Tests mit Dusk | 30-40 |
| 8 | Test-Datasets & Factories | 10-15 |
| 9 | Coverage-Optimierung & Refactoring | 15-20 |
| 10 | CI/CD Integration | 3-5 |
| **TOTAL** | | **187-261 Stunden** |

**Aufgeteilt auf Entwickler:**
- 1 Entwickler: ~47-65 Arbeitstage (ca. 2-3 Monate)
- 2 Entwickler: ~24-33 Arbeitstage (ca. 1-1,5 Monate)
- 3 Entwickler: ~16-22 Arbeitstage (ca. 3-4 Wochen)

---

## Priorisierung (für schrittweise Umsetzung)

### Sprint 1: Grundlagen (10-15h)
- [x] Phase 1: Pest Installation
- [x] Phase 2: Git Hooks
- [x] Phase 3: Test-Struktur
- [ ] Unit Tests: SubscriptionItem, Tenant, User
- [ ] Feature Tests: Auth (Login, 2FA)

### Sprint 2: Kritische Business-Logic (30-40h)
- [ ] Unit Tests: All Subscription Models & Services
- [ ] Feature Tests: Subscription Lifecycle
- [ ] Integration Tests: Stripe Integration
- [ ] Feature Tests: Billing & Invoices

### Sprint 3: Personnel Management (40-50h)
- [ ] Unit Tests: Employee, MedicalExamination, DrivingLicense
- [ ] Feature Tests: Employee CRUD, Functions, Qualifications
- [ ] Browser Tests: Employee Management UI

### Sprint 4: Translation System (15-20h)
- [ ] Unit Tests: Translation Models & Service
- [ ] Feature Tests: Import/Export, Sync, Live Mode
- [ ] Browser Tests: Live Translation Mode

### Sprint 5: RailML & Infrastructure (30-40h)
- [ ] Unit Tests: RailML Models (selective)
- [ ] Feature Tests: Infrastructure Management

### Sprint 6: Remaining Features (30-40h)
- [ ] Feature Tests: Commands
- [ ] Integration Tests: Cache, Queue, Notifications
- [ ] Browser Tests: Remaining UI Flows

### Sprint 7: Coverage-Optimierung (15-20h)
- [ ] Phase 9: Coverage-Report analysieren
- [ ] Fehlende Tests ergänzen
- [ ] Edge Cases testen

### Sprint 8: CI/CD (3-5h)
- [ ] Phase 10: GitHub Actions / GitLab CI
- [ ] Coverage-Badges einrichten

---

## Best Practices & Guidelines

### 1. Test-Namenskonventionen

```php
// ✅ GOOD: Descriptive, action-based
it('can create employee with valid data', function () { ... });
it('validates required fields on employee creation', function () { ... });
it('prevents duplicate employee numbers', function () { ... });

// ❌ BAD: Vague, implementation-focused
it('test employee creation', function () { ... });
it('works correctly', function () { ... });
```

### 2. AAA-Pattern (Arrange, Act, Assert)

```php
it('can reactivate subscription within grace period', function () {
    // Arrange
    $subscription = SubscriptionItem::factory()->create([
        'status' => 'expired',
        'subscription_end' => now()->subDays(15),
    ]);

    // Act
    $subscription->reactivate('yearly');

    // Assert
    expect($subscription->status)->toBe('active')
        ->and($subscription->subscription_end->isFuture())->toBeTrue();
});
```

### 3. Test-Isolation

```php
// ✅ GOOD: Each test is independent
beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = actingAsTenantAdmin($this->tenant);
});

it('can create employee', function () {
    // Uses fresh tenant from beforeEach
});

// ❌ BAD: Tests depend on each other
$tenant = createTenant(); // Global state

it('creates tenant', function () use ($tenant) { ... });
it('adds user to tenant', function () use ($tenant) { ... }); // Depends on previous test
```

### 4. Mocking External Services

```php
// Stripe
Stripe::fake();
$response = $this->post('/checkout');
Stripe::assertCheckoutSessionCreated();

// Mail
Mail::fake();
$this->artisan('subscriptions:notify-expiring');
Mail::assertSent(SubscriptionExpiring::class);

// Notifications
Notification::fake();
// ...
Notification::assertSentTo($user, SomeNotification::class);

// Queue
Queue::fake();
// ...
Queue::assertPushed(SomeJob::class);
```

### 5. Database Assertions

```php
// ✅ GOOD: Assert on database state
$this->assertDatabaseHas('employees', [
    'employee_number' => 'EMP001',
    'first_name' => 'John',
]);

// ✅ GOOD: Assert record count
expect(Employee::count())->toBe(1);

// ❌ BAD: Only assert response
$response->assertOk(); // Not enough!
```

### 6. Coverage-Ausnahmen

**Dateien, die NICHT getestet werden müssen:**
- `app/Providers/RouteServiceProvider.php`
- `app/Exceptions/Handler.php`
- Auto-generated Migrations
- Config-Dateien

**In `phpunit.xml` ausschließen** (bereits oben konfiguriert).

---

## Erfolgs-Kriterien

✅ Test-Suite erfolgreich implementiert, wenn:

1. **Coverage >= 70%** für alle kritischen Module
2. **Alle 4 Test-Typen** vorhanden (Unit, Feature, Integration, Browser)
3. **Git Hooks** funktionieren (Pre-Commit + Pre-Push)
4. **CI/CD Pipeline** läuft automatisch bei PRs
5. **Keine Flaky Tests** (Tests sind stabil und reproduzierbar)
6. **Factories** für alle Models vorhanden
7. **Test-Laufzeit < 5 Minuten** für schnelle Test-Suite
8. **Test-Dokumentation** vorhanden (dieser Plan + inline comments)

---

## Maintenance & Weiterentwicklung

### Laufende Aktivitäten

1. **Bei jedem neuen Feature:**
   - [ ] Unit Tests für neue Models/Services schreiben
   - [ ] Feature Tests für neue Workflows
   - [ ] Browser Tests für neue UI-Komponenten
   - [ ] Coverage prüfen: `composer test:coverage`

2. **Wöchentlich:**
   - [ ] Flaky Tests identifizieren und fixen
   - [ ] Coverage-Report prüfen
   - [ ] Test-Performance optimieren

3. **Monatlich:**
   - [ ] Test-Code refactoren (DRY-Prinzip)
   - [ ] Obsolete Tests entfernen
   - [ ] Test-Dokumentation aktualisieren

---

## Ressourcen & Dokumentation

### Pest PHP Dokumentation
- https://pestphp.com/docs
- https://pestphp.com/docs/plugins
- https://pestphp.com/docs/datasets

### Laravel Testing
- https://laravel.com/docs/testing
- https://laravel.com/docs/dusk
- https://laravel.com/docs/mocking

### Filament Testing
- https://filamentphp.com/docs/testing

### Best Practices
- https://github.com/alexeymezenin/laravel-best-practices#follow-laravel-naming-conventions
- https://martinfowler.com/articles/practical-test-pyramid.html
