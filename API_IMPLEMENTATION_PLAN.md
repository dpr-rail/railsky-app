# API-Implementierung für RailSky - Multi-Tenant Architecture

> **Status**: Geplant für späteren Zeitpunkt
> **Letzte Aktualisierung**: 2025-10-18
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

## Phase 2: REST API - Personalmanagement (8-10 Stunden)

### 2.1 Datensynchronisation für Flutter App

**Zu synchronisierende Tabellen**:

**Mitarbeiter-Stammdaten** (nur Name, Vorname, Geburtsdatum, Foto):
- `employees` (id, first_name, last_name, date_of_birth, photo_url)

**Mitarbeiter-Details** (vollständig für vorgeplante Mitarbeiter):
- `employee_qualifications`
- `medical_examinations`
- `driving_licenses`
- `additional_certificates`
- `employee_function_assignments`
- `employee_division_assignments`
- `employee_suspensions`
- `security_events`

**Überwachungs-Daten** (letzte 12 Monate):
- `employee_monitoring_event_executions`
- `monitoring_event_criteria_results`
- `employee_monitorings`

**Lookup-Tabellen** (minimal, nur ID + Name):
- `event_types`, `event_statuses`, `severity_levels`
- `monitoring_event_types`, `employee_functions`
- `operating_units`, `deployment_locations`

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
POST   /api/v1/auth/login          - Login (email, password) → Token
POST   /api/v1/auth/logout         - Logout (Token revoken)
GET    /api/v1/auth/user           - Aktueller User
POST   /api/v1/auth/refresh        - Token erneuern
```

**Sync-Endpoints** (für Flutter App):
```
GET    /api/v1/sync/initial        - Initiale Daten für Offline (nur vorgeplante MA)
GET    /api/v1/sync/delta?since=   - Änderungen seit Timestamp
POST   /api/v1/sync/upload         - Batch-Upload von Offline-Änderungen
GET    /api/v1/sync/status         - Sync-Status (pending, conflicts)
POST   /api/v1/sync/resolve-conflict/{id} - Konflikt manuell auflösen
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

        // Nur Mitarbeiter mit vorgeplanten Überwachungen für diesen User
        $employeeIds = EmployeeMonitoringEventExecution::where('executor_id', $user->id)
            ->where('status', '!=', 'completed')
            ->pluck('employee_id')
            ->unique();

        $employees = Employee::whereIn('id', $employeeIds)
            ->with([
                'qualifications',
                'medicalExaminations',
                'drivingLicenses',
                'additionalCertificates',
                'functionAssignments',
                'divisionAssignments',
                'suspensions',
                'securityEvents' => fn($q) => $q->where('created_at', '>', now()->subYear())
            ])
            ->get();

        $monitoringEvents = EmployeeMonitoringEventExecution::where('executor_id', $user->id)
            ->where('created_at', '>', now()->subYear())
            ->with('criteriaResults')
            ->get();

        $lookups = [
            'event_types' => EventType::select('id', 'name')->get(),
            'event_statuses' => EventStatus::select('id', 'name')->get(),
            'severity_levels' => SeverityLevel::select('id', 'name')->get(),
            'monitoring_event_types' => MonitoringEventType::select('id', 'name')->get(),
            'employee_functions' => EmployeeFunction::select('id', 'name')->get(),
        ];

        return response()->json([
            'employees' => EmployeeCompleteResource::collection($employees),
            'monitoring_events' => MonitoringEventResource::collection($monitoringEvents),
            'lookups' => $lookups,
            'sync_timestamp' => now()->toIso8601String()
        ]);
    }

    public function delta(Request $request)
    {
        $since = Carbon::parse($request->query('since'));
        $user = $request->user();

        // Nur Änderungen an vorgeplanten Mitarbeitern
        $employeeIds = EmployeeMonitoringEventExecution::where('executor_id', $user->id)
            ->pluck('employee_id')
            ->unique();

        return response()->json([
            'employees' => Employee::whereIn('id', $employeeIds)
                ->where('updated_at', '>', $since)
                ->with([/* ... */])
                ->get(),
            'monitoring_events' => EmployeeMonitoringEventExecution::where('executor_id', $user->id)
                ->where('updated_at', '>', $since)
                ->get(),
            'deleted_ids' => [
                'employees' => Employee::onlyTrashed()
                    ->whereIn('id', $employeeIds)
                    ->where('deleted_at', '>', $since)
                    ->pluck('id'),
                'monitoring_events' => EmployeeMonitoringEventExecution::onlyTrashed()
                    ->where('executor_id', $user->id)
                    ->where('deleted_at', '>', $since)
                    ->pluck('id')
            ],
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

1. Phase 1: Sanctum + API-Keys + Multi-Tenant Auth
2. Phase 2: Personnel-Endpoints für Flutter App
3. Phase 3: Swagger-Dokumentation
4. Phase 4: Infrastructure-Module (später)
5. Phase 5: GraphQL (optional)

---

**Geschätzter Gesamtaufwand**: 25-35 Stunden (nur Personnel-Modul)
**Zeitpunkt**: Später (nach anderenPrioritäten)
