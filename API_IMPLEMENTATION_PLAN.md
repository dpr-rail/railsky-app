# API-Implementierung für RailSky - Multi-Tenant Architecture

> **Status (2026-05-11): PHASEN 1, 1.5, 2 IMPLEMENTIERT**
> Phasen 1 (Foundation & Auth), 1.5 (QR-Code Onboarding) und 2 (REST API Personnel) sind vollständig implementiert.
> Vorhandene Endpoints (Code-Scan bestätigt): Auth (login/logout/refresh/me), exchange-onboarding-token,
> Device-Binding, Sync (initial/delta/upload), Personnel CRUD mit allen Nested Resources, Lookup-Endpoints.
> Phase 3 (Swagger): zu prüfen ob bereits integriert.
> Phase 4 (GraphQL): optional/offen.
> Infrastructure API-Endpoints: noch nicht in `routes/api.php` vorhanden — benötigt für Flutter Infrastrukturmodul.
> **Letzte Aktualisierung**: 2026-05-11
> **Multi-Tenancy**: Separate Datenbank pro Tenant

## Übersicht
Hybride API-Lösung (REST + GraphQL) mit Laravel Sanctum, subscription-basierter Zugriffskontrolle und getrennter Swagger-Dokumentation für Personal- und Infrastrukturmanagement.

**Multi-Tenant Besonderheit**: Jeder Tenant hat seine eigene PostgreSQL-Datenbank. API-Requests müssen Tenant-Context erkennen und zur richtigen DB wechseln.

## Technologie-Stack
- **REST API**: Laravel API Resources + OpenAPI/Swagger (L5-Swagger)
- **GraphQL**: Lighthouse PHP (für komplexe Queries)
- **Auth**: Laravel Sanctum (Token-based für User + API-Keys für Drittanbieter)
- **Multi-Tenancy**: Stancl/Tenancy (bereits vorhanden)
- **Dokumentation**: Zwei getrennte Swagger-UIs (gefiltert nach Subscription)
- **Rate Limiting**: 1000 Requests/Stunde pro Tenant
- **Versionierung**: URL-basiert (`/api/v1/`)

## Multi-Tenant Architektur-Entscheidungen

### Tenant-Erkennung in API-Requests

**Option 1: Subdomain (empfohlen)**
```
https://tenant1.railsky.app/api/v1/personnel/employees
https://tenant2.railsky.app/api/v1/personnel/employees
```
- ✅ Sauber, keine zusätzlichen Header nötig
- ✅ Tenancy-Middleware erkennt automatisch Tenant
- ❌ Benötigt Wildcard-DNS und SSL-Zertifikate

**Option 2: Custom Domain mit Header**
```
https://custom-domain.com/api/v1/personnel/employees
Header: X-Tenant-Domain: tenant1.railsky.app
```
- ✅ Funktioniert mit Custom Domains
- ❌ Zusätzlicher Header in jedem Request

**Entscheidung**: Option 1 (Subdomain) für SaaS, Option 2 als Fallback für Custom Domains

### Datenbank-Struktur

**Zentrale DB** (`railsky_central`):
- `tenants` - Tenant-Metadaten
- `api_keys` - API-Keys für Drittanbieter (mit tenant_id)
- `api_logs` - Zentrale API-Logs (optional, anonymisiert)
- `users` - Nur für SuperAdmin
- System-Tabellen (migrations, jobs, cache)

**Tenant-DBs** (`railsky_tenant_1`, `railsky_tenant_2`, ...):
- Alle Business-Daten (employees, monitoring_events, etc.)
- `users` - Tenant-spezifische User
- `sync_queue_items` - Offline-Sync Queue
- Keine `tenant_id` Spalten nötig (Isolation durch separate DB)

### Authentication Flow

```
1. Client sendet Request zu https://tenant1.railsky.app/api/v1/auth/login
2. Tenancy-Middleware erkennt "tenant1" → Wechsel zu tenant1_db
3. User-Login in Tenant-DB validieren
4. Sanctum-Token generieren mit tenant_context
5. Token enthält: user_id (aus Tenant-DB) + tenant_domain
6. Bei nachfolgenden Requests:
   - Tenancy-Middleware erkennt Tenant → DB-Wechsel
   - Sanctum validiert Token gegen Tenant-DB
   - API-Logic arbeitet auf Tenant-DB
```

### API-Key Flow (für Drittanbieter)

```
1. Tenant-Admin erstellt API-Key in Web-UI
2. API-Key wird in zentrale DB gespeichert (mit tenant_id)
3. Client sendet Request mit API-Key: Authorization: Bearer {api_key}
4. Custom Middleware prüft:
   - API-Key in zentraler DB
   - Gültig, nicht abgelaufen, aktiv
   - Tenant-Zuordnung extrahieren
5. Tenancy-Middleware wechselt zu Tenant-DB
6. Request wird verarbeitet mit Scopes-Prüfung
```

## Phase 1: Foundation & Authentication (3-4 Stunden)

### 1.1 Laravel Sanctum Setup
```bash
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan migrate # In zentrale + alle Tenant-DBs
```

**Tenant-Context in Sanctum-Token**:
```php
// app/Models/User.php
public function createApiToken(string $name, array $abilities = ['*'])
{
    return $this->createToken($name, $abilities)->accessToken;
}

// Token enthält automatisch User-ID aus aktueller Tenant-DB
// Tenancy-Middleware stellt sicher, dass richtige DB aktiv ist
```

### 1.2 API-Key Management (für Drittanbieter)

**Migration in ZENTRALE DB**: `create_api_keys_table.php`
```php
// database/migrations/central/
Schema::create('api_keys', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->string('name'); // z.B. "HR-System Integration"
    $table->string('key')->unique(); // Generated hash
    $table->json('scopes'); // ['read:personnel', 'write:personnel']
    $table->timestamp('expires_at')->nullable();
    $table->timestamp('last_used_at')->nullable();
    $table->string('ip_whitelist')->nullable(); // Comma-separated IPs
    $table->boolean('is_active')->default(true);
    $table->timestamps();

    $table->index(['tenant_id', 'is_active']);
});
```

**Filament Resource**: `ApiKeyResource` (in Tenant-Panel)
- Nur sichtbar mit `api_access` Feature
- Erstellt Key in zentraler DB (mit aktuellem tenant_id)
- Scopes auswählbar: `read:personnel`, `write:personnel`, `read:infrastructure`, `write:infrastructure`
- Key wird automatisch generiert (Hash) und nur einmal angezeigt
- Ablaufdatum + IP-Whitelist konfigurierbar

### 1.3 Rate Limiting & Logging

**API-Logs in zentraler DB** (Option A - empfohlen):
```php
// database/migrations/central/create_api_logs_table.php
Schema::create('api_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained();
    $table->string('tenant_domain'); // Für schnellere Queries
    $table->unsignedBigInteger('user_id')->nullable(); // User in Tenant-DB
    $table->foreignId('api_key_id')->nullable()->constrained();
    $table->string('method'); // GET, POST, etc.
    $table->string('endpoint');
    $table->integer('response_code');
    $table->string('ip_address');
    $table->float('response_time')->nullable(); // Milliseconds
    $table->timestamps();

    $table->index(['tenant_id', 'created_at']);
    $table->index(['tenant_domain', 'created_at']);
});
```

**Rate Limiter**: `app/Http/Middleware/ApiRateLimiting.php`
```php
public function handle($request, Closure $next)
{
    $tenant = tenant(); // Stancl Tenancy Helper
    $cacheKey = "rate_limit_{$tenant->id}_{$request->ip()}";

    $attempts = Cache::get($cacheKey, 0);

    if ($attempts >= 1000) {
        return response()->json([
            'error' => 'Rate limit exceeded',
            'retry_after' => 3600
        ], 429);
    }

    Cache::put($cacheKey, $attempts + 1, now()->addHour());

    $response = $next($request);

    $response->headers->set('X-RateLimit-Limit', 1000);
    $response->headers->set('X-RateLimit-Remaining', 1000 - $attempts - 1);

    return $response;
}
```

### 1.4 Custom Middleware für API-Key Authentication

```php
// app/Http/Middleware/AuthenticateApiKey.php
class AuthenticateApiKey
{
    public function handle($request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return $next($request); // Sanctum wird es prüfen
        }

        // Prüfe in zentraler DB ob es ein API-Key ist
        $centralDb = DB::connection('central');

        $apiKey = $centralDb->table('api_keys')
            ->where('key', hash('sha256', $token))
            ->where('is_active', true)
            ->where(function($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
            })
            ->first();

        if (!$apiKey) {
            return $next($request); // Sanctum prüft User-Token
        }

        // API-Key gefunden → Tenant wechseln
        $tenant = Tenant::find($apiKey->tenant_id);

        if (!$tenant) {
            return response()->json(['error' => 'Invalid tenant'], 403);
        }

        // IP-Whitelist prüfen
        if ($apiKey->ip_whitelist) {
            $allowedIps = explode(',', $apiKey->ip_whitelist);
            if (!in_array($request->ip(), $allowedIps)) {
                return response()->json(['error' => 'IP not whitelisted'], 403);
            }
        }

        // Tenancy initialisieren
        tenancy()->initialize($tenant);

        // Scopes in Request speichern für spätere Prüfung
        $request->merge([
            'api_key_scopes' => json_decode($apiKey->scopes, true),
            'api_key_id' => $apiKey->id
        ]);

        // last_used_at aktualisieren (async)
        dispatch(function() use ($apiKey, $centralDb) {
            $centralDb->table('api_keys')
                ->where('id', $apiKey->id)
                ->update(['last_used_at' => now()]);
        })->afterResponse();

        return $next($request);
    }
}
```

## Phase 1.5: QR-Code Onboarding & Device-Binding (2-3 Stunden)

### 1.5.1 QR-Code Token-Exchange Endpoint

**Zweck**: Ermöglicht Flutter App Onboarding über QR-Code statt manueller Eingabe von Credentials.

**Flow**:
1. User öffnet Web-App → Navigiert zu "Mobile App Setup"
2. Backend generiert One-Time-Token (5 min TTL)
3. QR-Code wird generiert mit AES-256 verschlüsseltem Payload
4. User scannt QR-Code in Flutter App
5. App sendet One-Time-Token + Device-ID an `/auth/exchange-onboarding-token`
6. Backend validiert Token → Gibt device-bound Sanctum Token zurück

**Migration in TENANT-DB**: `add_device_binding_to_personal_access_tokens.php`
```php
Schema::table('personal_access_tokens', function (Blueprint $table) {
    $table->string('device_id')->nullable()->index();
    $table->string('device_name')->nullable();
    $table->timestamp('device_bound_at')->nullable();
});
```

**Model: OnboardingToken** (stored in zentrale DB):
```php
// database/migrations/central/create_onboarding_tokens_table.php
Schema::create('onboarding_tokens', function (Blueprint $table) {
    $table->id();
    $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // User in Tenant-DB
    $table->string('token')->unique(); // SHA-256 hash
    $table->timestamp('expires_at');
    $table->boolean('used')->default(false);
    $table->timestamp('used_at')->nullable();
    $table->string('used_by_device_id')->nullable();
    $table->timestamps();

    $table->index(['token', 'expires_at', 'used']);
});
```

**Controller Method**: `AuthController::exchangeOnboardingToken()`
```php
// app/Http/Controllers/Api/V1/AuthController.php

/**
 * Exchange One-Time-Token (from QR-Code) for device-bound Sanctum Token
 *
 * @param Request $request
 * @return JsonResponse
 */
public function exchangeOnboardingToken(Request $request): JsonResponse
{
    $validated = $request->validate([
        'one_time_token' => 'required|string',
        'device_id' => 'required|string|max:255',
        'device_name' => 'nullable|string|max:255',
    ]);

    // 1. Validate One-Time-Token in zentrale DB
    $centralDb = DB::connection('central');
    $onboardingToken = $centralDb->table('onboarding_tokens')
        ->where('token', hash('sha256', $validated['one_time_token']))
        ->where('expires_at', '>', now())
        ->where('used', false)
        ->first();

    if (!$onboardingToken) {
        return response()->json([
            'error' => 'Invalid or expired onboarding token'
        ], 401);
    }

    // 2. Initialize Tenant from token
    $tenant = Tenant::find($onboardingToken->tenant_id);
    if (!$tenant) {
        return response()->json(['error' => 'Tenant not found'], 404);
    }

    tenancy()->initialize($tenant);

    // 3. Get User from Tenant-DB
    $user = User::find($onboardingToken->user_id);
    if (!$user) {
        return response()->json(['error' => 'User not found'], 404);
    }

    // 4. Mark token as used (in central DB)
    $centralDb->table('onboarding_tokens')
        ->where('id', $onboardingToken->id)
        ->update([
            'used' => true,
            'used_at' => now(),
            'used_by_device_id' => $validated['device_id'],
        ]);

    // 5. Create device-bound Sanctum Token (in Tenant-DB)
    $token = $user->createToken(
        name: $validated['device_name'] ?? 'Mobile Device',
        abilities: ['*'],
        expiresAt: now()->addYear()
    );

    // 6. Store Device-ID in token metadata
    $token->accessToken->forceFill([
        'device_id' => $validated['device_id'],
        'device_name' => $validated['device_name'],
        'device_bound_at' => now(),
    ])->save();

    // 7. Return Token + User Info
    return response()->json([
        'token' => $token->plainTextToken,
        'token_type' => 'Bearer',
        'expires_at' => $token->accessToken->expires_at,
        'user' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'tenant_subdomain' => $tenant->id, // For API base URL
        ],
    ]);
}
```

**QR-Code Generation (Web-App)**: `app/Filament/Admin/Pages/MobileAppSetup.php`
```php
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Crypt;

public function generateQrCode(): string
{
    $user = auth()->user();
    $tenant = tenant();

    // 1. Generate One-Time-Token
    $oneTimeToken = Str::random(64);

    // 2. Store in zentrale DB
    DB::connection('central')->table('onboarding_tokens')->insert([
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
        'token' => hash('sha256', $oneTimeToken),
        'expires_at' => now()->addMinutes(5),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 3. Create QR Payload
    $payload = [
        'tenant_subdomain' => $tenant->id,
        'one_time_token' => $oneTimeToken,
        'user_id' => $user->id,
        'expires_at' => now()->addMinutes(5)->toIso8601String(),
        'api_version' => 'v1',
    ];

    // 4. Encrypt Payload (AES-256)
    $encryptedPayload = Crypt::encryptString(json_encode($payload));

    // 5. Generate QR-Code
    return QrCode::size(300)
        ->format('svg')
        ->generate($encryptedPayload);
}
```

### 1.5.2 Device-Binding Middleware

**Zweck**: Validiert bei jedem API-Request, dass der Token vom gleichen Gerät verwendet wird.

**Middleware**: `app/Http/Middleware/ValidateDeviceBinding.php`
```php
class ValidateDeviceBinding
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user('sanctum');

        if (!$user) {
            return $next($request); // Kein User → Sanctum wird 401 zurückgeben
        }

        // Get current token
        $token = $user->currentAccessToken();

        // Check if token is device-bound
        if ($token && $token->device_id) {
            $requestDeviceId = $request->header('X-Device-ID');

            if (!$requestDeviceId || $requestDeviceId !== $token->device_id) {
                // Device mismatch → Log security event
                Log::warning('Device-ID mismatch detected', [
                    'user_id' => $user->id,
                    'token_id' => $token->id,
                    'expected_device_id' => $token->device_id,
                    'provided_device_id' => $requestDeviceId,
                    'ip' => $request->ip(),
                ]);

                // Revoke token
                $token->delete();

                return response()->json([
                    'error' => 'Device binding validation failed. Token revoked.',
                    'code' => 'DEVICE_MISMATCH'
                ], 401);
            }
        }

        return $next($request);
    }
}
```

**Registrierung in `bootstrap/app.php`**:
```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->api(append: [
        \App\Http\Middleware\ValidateDeviceBinding::class,
    ]);
})
```

**Route-Definition** (in `routes/api.php`):
```php
// Public: QR-Code Token Exchange (no auth required)
Route::prefix('v1')->group(function () {
    Route::post('/auth/exchange-onboarding-token', [AuthController::class, 'exchangeOnboardingToken']);
});

// Protected: All other API routes (Sanctum + Device-Binding)
Route::prefix('v1')->middleware(['auth:sanctum', 'validate.device.binding'])->group(function () {
    // ... existing routes
});
```

### 1.5.3 Security Considerations

**CSRF Protection**: QR-Code Token-Exchange ist öffentlich zugänglich, aber:
- One-Time-Token (nur 1x verwendbar)
- 5 Minuten TTL
- AES-256 verschlüsselt im QR-Code
- Device-ID Binding verhindert Token-Diebstahl

**Audit Logging**: Alle QR-Code Generierungen + Token-Exchanges werden geloggt:
```php
// In API-Logs (zentrale DB)
DB::connection('central')->table('api_logs')->insert([
    'tenant_id' => $tenant->id,
    'user_id' => $user->id,
    'method' => 'POST',
    'endpoint' => '/auth/exchange-onboarding-token',
    'response_code' => 200,
    'ip_address' => $request->ip(),
    'created_at' => now(),
]);
```

**Token Revocation**: Bei Device-ID Mismatch wird Token automatisch revoked → User muss neuen QR-Code scannen.

---

## Phase 2: REST API - Personalmanagement (8-10 Stunden)

### 2.1 Datensynchronisation für Flutter App

**Berechtigungsbasierte Synchronisation**:
- User erhält **alle Mitarbeiter mit vollständigen Details**, die er basierend auf seinen Berechtigungen sehen darf
- Berechtigungsprüfung erfolgt über das bestehende Rollen- und Rechtesystem
- Respektiert Betriebsteil-Zuordnungen und Sichtbarkeitsregeln

**Zu synchronisierende Tabellen**:

**Mitarbeiter-Stammdaten** (alle berechtigten Mitarbeiter):
- `employees` (vollständige Details für alle berechtigten MA)

**Mitarbeiter-Details** (für alle berechtigten Mitarbeiter):
- `employee_qualifications`
- `medical_examinations`
- `psychological_examinations`
- `driving_licenses`
- `additional_certificates`
- `employee_function_assignments`
- `employee_division_assignments`
- `employee_suspensions`
- `employee_blockings`
- `security_events`
- `language_skills`

**Überwachungs-Daten** (gefiltert nach Berechtigung):
- `employee_monitoring_event_executions` (alle des Users + alle sichtbaren)
- `monitoring_event_criteria_results`
- `employee_monitorings`

**Lookup-Tabellen** (vollständig, für Offline-Nutzung):
- `event_types`, `event_statuses`, `severity_levels`
- `monitoring_event_types`, `monitoring_event_categories`
- `employee_functions`, `competency_types`
- `operating_units`, `operational_divisions`, `deployment_locations`
- `medical_examination_types`, `psychological_examination_types`
- `blocking_reasons`, `security_event_types`

### 2.2 Sync-Queue in Tenant-DB

**Migration in TENANT-DB**: `create_sync_queue_items_table.php`
```php
// database/migrations/tenant/
Schema::create('sync_queue_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('client_id')->index(); // UUID vom Client-Gerät
    $table->string('action'); // 'create', 'update', 'delete'
    $table->string('model'); // 'MonitoringEventExecution'
    $table->unsignedBigInteger('model_id')->nullable();
    $table->json('payload');
    $table->string('status')->default('pending'); // pending, syncing, success, failed, conflict
    $table->integer('retries')->default(0);
    $table->text('error_message')->nullable();
    $table->json('server_data')->nullable(); // Bei Konflikten: Server-Version
    $table->timestamps();

    $table->index(['user_id', 'status']);
    $table->index(['client_id', 'created_at']);
});
```

### 2.3 REST Endpoints

**Authentifizierung**:
```
POST   /api/v1/auth/login                      - Login (email, password) → Token
POST   /api/v1/auth/exchange-onboarding-token  - QR-Code Token-Exchange (NEW)
POST   /api/v1/auth/logout                     - Logout (Token revoken)
POST   /api/v1/auth/logout-all                 - Logout all devices
GET    /api/v1/auth/me                         - Aktueller User + Tenant Info
POST   /api/v1/auth/refresh                    - Token erneuern
```

**Sync-Endpoints** (für Flutter App):
```
GET    /api/v1/sync/initial        - Initiale Daten für Offline (alle berechtigten MA)
GET    /api/v1/sync/delta?since=   - Änderungen seit Timestamp
POST   /api/v1/sync/upload         - Batch-Upload von Offline-Änderungen
GET    /api/v1/sync/status         - Sync-Status (pending, conflicts)
POST   /api/v1/sync/resolve-conflict/{id} - Konflikt manuell auflösen
GET    /api/v1/sync/permissions    - Berechtigungen des aktuellen Users
```

**Mitarbeiter**:
```
GET    /api/v1/personnel/employees                    - Liste (minimal)
GET    /api/v1/personnel/employees/{id}               - Details
GET    /api/v1/personnel/employees/{id}/complete      - Komplett (Offline-Sync)
GET    /api/v1/personnel/employees/search?q=          - Suche
```

**Überwachungen**:
```
GET    /api/v1/personnel/monitoring-events/scheduled  - Geplante Events für User
GET    /api/v1/personnel/monitoring-events/{id}       - Event-Details
POST   /api/v1/personnel/monitoring-events/{id}/execute - Event durchführen + Unterschrift
PUT    /api/v1/personnel/monitoring-events/{id}       - Event aktualisieren
GET    /api/v1/personnel/monitoring-events/history?months=12 - Verlauf
```

**Dashboard**:
```
GET    /api/v1/personnel/dashboard  - Dashboard-Daten (Stats, Fristen)
```

**CRUD für alle anderen Tabellen**:
```
GET/POST/PUT/DELETE /api/v1/personnel/{resource}
```

### 2.4 Sync-Controller (Beispiel)

```php
// app/Http/Controllers/Api/V1/SyncController.php
class SyncController extends Controller
{
    public function initial(Request $request)
    {
        $user = $request->user();

        // ALLE Mitarbeiter die der User sehen darf basierend auf Berechtigungen
        $employees = $this->getAuthorizedEmployees($user)
            ->with([
                'qualifications',
                'medicalExaminations',
                'psychologicalExaminations',
                'drivingLicenses',
                'additionalCertificates',
                'functionAssignments.employeeFunction',
                'functionAssignments.operationalDivision',
                'divisionAssignments.operatingUnit',
                'divisionAssignments.operationalDivision',
                'suspensions.blockingReason',
                'blockings.blockingReason',
                'languageSkills',
                'securityEvents' => fn($q) => $q->where('created_at', '>', now()->subYear())
            ])
            ->get();

        // Monitoring Events: Eigene + alle sichtbaren
        $monitoringEvents = $this->getAuthorizedMonitoringEvents($user)
            ->where('created_at', '>', now()->subYear())
            ->with(['criteriaResults', 'monitoringEvent.monitoringEventType'])
            ->get();

        // Alle Lookup-Tabellen für Offline-Betrieb
        $lookups = [
            'event_types' => EventType::select('id', 'name_de', 'name', 'code')->get(),
            'event_statuses' => EventStatus::select('id', 'name_de', 'name', 'code')->get(),
            'severity_levels' => SeverityLevel::select('id', 'name_de', 'name', 'code')->get(),
            'monitoring_event_types' => MonitoringEventType::select('id', 'name_de', 'name', 'code')->get(),
            'monitoring_event_categories' => MonitoringEventCategory::select('id', 'name_de', 'name', 'code')->get(),
            'employee_functions' => EmployeeFunction::select('id', 'name', 'code', 'is_driver_function')->get(),
            'competency_types' => CompetencyType::select('id', 'name_de', 'name', 'code')->get(),
            'operating_units' => OperatingUnit::select('id', 'name', 'code')->get(),
            'operational_divisions' => OperationalDivision::select('id', 'name', 'code', 'operating_unit_id')->get(),
            'deployment_locations' => DeploymentLocation::select('id', 'name', 'code')->get(),
            'medical_examination_types' => MedicalExaminationType::select('id', 'name_de', 'name', 'code')->get(),
            'psychological_examination_types' => PsychologicalExaminationType::select('id', 'name_de', 'name', 'code')->get(),
            'blocking_reasons' => BlockingReason::select('id', 'name_de', 'name', 'code')->get(),
            'security_event_types' => SecurityEventType::select('id', 'name_de', 'name', 'code')->get(),
        ];

        return response()->json([
            'employees' => EmployeeCompleteResource::collection($employees),
            'monitoring_events' => MonitoringEventResource::collection($monitoringEvents),
            'lookups' => $lookups,
            'user_permissions' => $this->getUserPermissions($user),
            'sync_timestamp' => now()->toIso8601String()
        ]);
    }

    /**
     * Get all employees the user is authorized to see
     * Based on roles, permissions, and division assignments
     */
    protected function getAuthorizedEmployees(User $user): Builder
    {
        $query = Employee::query();

        // SuperAdmin sieht alle
        if ($user->hasRole('super_admin')) {
            return $query;
        }

        // Tenant-Admin sieht alle in seinem Tenant
        if ($user->hasRole('tenant_admin')) {
            return $query->where('tenant_id', $user->tenant_id);
        }

        // Normale User: Filtern nach Betriebsteil-Zuordnungen
        // User sieht Mitarbeiter aus Betriebsteilen, denen er zugeordnet ist
        $userDivisionIds = $user->divisionAssignments()->pluck('operational_division_id');

        if ($userDivisionIds->isEmpty()) {
            // Keine Zuordnung → keine Mitarbeiter
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('divisionAssignments', function ($q) use ($userDivisionIds) {
            $q->whereIn('operational_division_id', $userDivisionIds);
        });
    }

    /**
     * Get all monitoring events the user is authorized to see
     */
    protected function getAuthorizedMonitoringEvents(User $user): Builder
    {
        $query = EmployeeMonitoringEventExecution::query();

        // SuperAdmin/TenantAdmin sehen alle
        if ($user->hasRole(['super_admin', 'tenant_admin'])) {
            return $query;
        }

        // Eigene Events + Events von Mitarbeitern die man sehen darf
        $authorizedEmployeeIds = $this->getAuthorizedEmployees($user)->pluck('id');

        return $query->where(function ($q) use ($user, $authorizedEmployeeIds) {
            $q->where('executor_employee_id', $user->employee_id) // Eigene
              ->orWhereHas('employeeMonitoring', function ($subQ) use ($authorizedEmployeeIds) {
                  $subQ->whereIn('employee_id', $authorizedEmployeeIds); // Von berechtigten MA
              });
        });
    }

    /**
     * Get user permissions for client-side validation
     */
    protected function getUserPermissions(User $user): array
    {
        return [
            'can_create_employees' => $user->can('create', Employee::class),
            'can_update_employees' => $user->can('update', Employee::class),
            'can_delete_employees' => $user->can('delete', Employee::class),
            'can_execute_monitoring_events' => $user->can('execute', EmployeeMonitoringEventExecution::class),
            'can_view_sensitive_data' => $user->can('viewSensitive', Employee::class),
            'roles' => $user->roles->pluck('name'),
            'division_ids' => $user->divisionAssignments()->pluck('operational_division_id'),
        ];
    }

    public function delta(Request $request)
    {
        $since = Carbon::parse($request->query('since'));
        $user = $request->user();

        // Änderungen an ALLEN berechtigten Mitarbeitern
        $authorizedEmployeeIds = $this->getAuthorizedEmployees($user)->pluck('id');

        return response()->json([
            'employees' => Employee::whereIn('id', $authorizedEmployeeIds)
                ->where('updated_at', '>', $since)
                ->with([
                    'qualifications',
                    'medicalExaminations',
                    'psychologicalExaminations',
                    'drivingLicenses',
                    'additionalCertificates',
                    'functionAssignments.employeeFunction',
                    'functionAssignments.operationalDivision',
                    'divisionAssignments.operatingUnit',
                    'divisionAssignments.operationalDivision',
                    'suspensions.blockingReason',
                    'blockings.blockingReason',
                    'languageSkills',
                    'securityEvents' => fn($q) => $q->where('created_at', '>', now()->subYear())
                ])
                ->get(),
            'monitoring_events' => $this->getAuthorizedMonitoringEvents($user)
                ->where('updated_at', '>', $since)
                ->with(['criteriaResults', 'monitoringEvent.monitoringEventType'])
                ->get(),
            'deleted_ids' => [
                'employees' => Employee::onlyTrashed()
                    ->whereIn('id', $authorizedEmployeeIds)
                    ->where('deleted_at', '>', $since)
                    ->pluck('id'),
                'monitoring_events' => $this->getAuthorizedMonitoringEvents($user)
                    ->onlyTrashed()
                    ->where('deleted_at', '>', $since)
                    ->pluck('id')
            ],
            // Auch neue Mitarbeiter die jetzt sichtbar sind (z.B. neue Zuordnung)
            'new_employee_ids' => Employee::whereIn('id', $authorizedEmployeeIds)
                ->where('created_at', '>', $since)
                ->pluck('id'),
            'sync_timestamp' => now()->toIso8601String()
        ]);
    }

    public function permissions(Request $request)
    {
        // Endpoint für Flutter App um Berechtigungen zu prüfen
        return response()->json([
            'permissions' => $this->getUserPermissions($request->user()),
            'sync_timestamp' => now()->toIso8601String()
        ]);
    }

    public function upload(Request $request)
    {
        $items = $request->input('items'); // Array of queue items
        $results = [];

        DB::beginTransaction();

        try {
            foreach ($items as $item) {
                $result = $this->processQueueItem($item);
                $results[] = $result;
            }

            DB::commit();

            return response()->json(['results' => $results]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function processQueueItem(array $item): array
    {
        $model = app("App\\Models\\{$item['model']}");

        try {
            switch ($item['action']) {
                case 'create':
                    $created = $model::create($item['payload']);
                    return ['status' => 'success', 'client_id' => $item['client_id'], 'server_id' => $created->id];

                case 'update':
                    $record = $model::find($item['model_id']);

                    // Konflikt-Erkennung (Optimistic Locking)
                    if ($record->updated_at->isAfter($item['client_updated_at'])) {
                        return [
                            'status' => 'conflict',
                            'client_id' => $item['client_id'],
                            'server_data' => $record->toArray()
                        ];
                    }

                    $record->update($item['payload']);
                    return ['status' => 'success', 'client_id' => $item['client_id']];

                case 'delete':
                    $model::find($item['model_id'])?->delete();
                    return ['status' => 'success', 'client_id' => $item['client_id']];
            }
        } catch (\Exception $e) {
            return [
                'status' => 'failed',
                'client_id' => $item['client_id'],
                'error' => $e->getMessage()
            ];
        }
    }
}
```

## Phase 3: Swagger/OpenAPI Documentation (4-6 Stunden)

### 3.1 L5-Swagger Setup mit Multi-Tenancy

```bash
composer require darkaonline/l5-swagger
php artisan vendor:publish --provider="L5Swagger\L5SwaggerServiceProvider"
```

**Zwei Swagger-Konfigurationen**:
- `config/l5-swagger-personnel.php`
- `config/l5-swagger-infrastructure.php`

**Swagger-Routes mit Tenancy**:
```php
// routes/tenant.php (Stancl Tenancy)
Route::middleware(['auth:sanctum', 'subscription.access:personnel_module,api_access'])
    ->group(function () {
        Route::get('/api/documentation/personnel', function () {
            return view('vendor.l5-swagger.index', [
                'documentation' => 'personnel',
                'secure' => true
            ]);
        });
    });
```

### 3.2 Filament Integration

**API-Dokumentation-Pages** (pro Modul):
```php
// app/Filament/Admin/Pages/ApiDocumentationPersonnel.php
class ApiDocumentationPersonnel extends Page
{
    use HasSubscriptionAccess;

    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = 'api_access';
    protected static ?string $navigationLabel = 'API Documentation';
    protected static ?string $navigationGroup = 'Personnel Management';

    protected string $view = 'filament.admin.pages.api-documentation';

    public function getSwaggerUrl(): string
    {
        // Tenant-spezifische URL
        return tenant_route('api.documentation.personnel');
    }
}
```

**View mit Embedded Swagger**:
```blade
{{-- resources/views/filament/admin/pages/api-documentation.blade.php --}}
<x-filament-panels::page>
    <div class="space-y-4">
        <div class="bg-white p-4 rounded-lg shadow">
            <h2 class="text-lg font-bold mb-2">API Documentation</h2>
            <p class="text-sm text-gray-600">
                Interactive API documentation with "Try it out" functionality.
                Use your personal access token or create an API key below.
            </p>
        </div>

        <iframe
            src="{{ $this->getSwaggerUrl() }}"
            style="width: 100%; height: 800px; border: 1px solid #e5e7eb; border-radius: 8px;">
        </iframe>

        <div class="flex gap-4">
            <x-filament::button
                tag="a"
                href="{{ route('filament.admin.resources.api-keys.index') }}"
                icon="heroicon-o-key">
                Manage API Keys
            </x-filament::button>

            <x-filament::button
                tag="a"
                href="{{ route('filament.admin.resources.api-logs.index') }}"
                icon="heroicon-o-document-text"
                color="gray">
                View API Logs
            </x-filament::button>
        </div>
    </div>
</x-filament-panels::page>
```

## Phase 4: GraphQL API (Optional, später)

GraphQL mit Lighthouse - wird später implementiert bei Bedarf.

## Sicherheit & Best Practices

### 1. Tenant-Isolation
```php
// Middleware prüft IMMER ob richtiger Tenant aktiv ist
if (tenant()->id !== $request->user()->tenant_id) {
    abort(403, 'Tenant mismatch');
}
```

### 2. CORS-Konfiguration
```php
// config/cors.php - Tenant-spezifisch
'allowed_origins' => [
    'https://' . tenant()->domain,
    'https://www.' . tenant()->domain,
    // Flutter App: capacitor://localhost, http://localhost
],
```

### 3. Input Validation
- FormRequest für alle Mutations
- Sanitize File Uploads (Fotos, Unterschriften)
- Max Payload Size: 10MB

### 4. Output Filtering
- Nie sensitive Daten (Passwörter, Tokens) in Responses
- API-Resources verwenden (nie direkt Model→toJson())

## Testing

```php
// tests/Feature/Api/MultiTenantTest.php
use function Pest\Laravel\{actingAs, postJson};

beforeEach(function () {
    $this->tenant1 = Tenant::factory()->create(['id' => 'tenant1']);
    $this->tenant2 = Tenant::factory()->create(['id' => 'tenant2']);
});

it('isolates data between tenants', function () {
    tenancy()->initialize($this->tenant1);
    $user1 = User::factory()->create();
    $employee1 = Employee::factory()->create();

    tenancy()->initialize($this->tenant2);
    $user2 = User::factory()->create();

    // User2 darf Employee1 nicht sehen
    $response = actingAs($user2, 'sanctum')
        ->getJson('/api/v1/personnel/employees');

    expect($response->json('data'))->not->toContain(['id' => $employee1->id]);
});

it('prevents cross-tenant api key usage', function () {
    // API-Key für Tenant1
    $apiKey = DB::connection('central')->table('api_keys')->insert([
        'tenant_id' => $this->tenant1->id,
        'key' => hash('sha256', 'test-key'),
        'scopes' => json_encode(['read:personnel']),
        'is_active' => true
    ]);

    // Versuche API-Key für Tenant2 zu nutzen
    tenancy()->initialize($this->tenant2);

    $response = $this->withHeader('Authorization', 'Bearer test-key')
        ->getJson('/api/v1/personnel/employees');

    // Sollte zu Tenant1 wechseln, nicht Tenant2-Daten zeigen
    $response->assertForbidden(); // Oder redirect
});
```

## Deployment-Checkliste

- [ ] Sanctum CORS konfiguriert
- [ ] Rate Limiting aktiviert
- [ ] API-Logging aktiviert
- [ ] Swagger-Doku generiert
- [ ] API-Keys in zentraler DB
- [ ] Tenant-Isolation getestet
- [ ] SSL-Zertifikate für Subdomains
- [ ] Monitoring für API-Performance

## Nächste Schritte (bei Umsetzung)

1. Phase 1: Sanctum + API-Keys + Multi-Tenant Auth (3-4 Std)
2. **Phase 1.5: QR-Code Onboarding & Device-Binding** (2-3 Std) **← NEU**
3. Phase 2: Personnel-Endpoints für Flutter App (8-10 Std)
4. Phase 3: Swagger-Dokumentation (4-6 Std)
5. Phase 4: Infrastructure-Module (später)
6. Phase 5: GraphQL (optional)

---

**Geschätzter Gesamtaufwand**: 28-38 Stunden (nur Personnel-Modul + Mobile Onboarding)
**Zeitpunkt**: Später (nach anderen Prioritäten)

**Update 2025-10-24**: Phase 1.5 hinzugefügt für Flutter App QR-Code Onboarding mit Device-Binding Security.
