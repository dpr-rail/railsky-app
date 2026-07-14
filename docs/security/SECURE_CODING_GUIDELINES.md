# Secure Coding Guidelines
## BSI-TR-03185 Compliance Dokument

**Produkt:** Railsky - Railway Infrastructure & Personnel Management System
**Version:** 1.1
**Datum:** 2026-07-14
**Status:** Mandatory for all Developers
**Verantwortlich:** Lead Developer + Security Team

---

## 1. Übersicht

Dieses Dokument definiert verbindliche Coding-Standards für Railsky gemäß:
- **BSI-TR-03185 PROD.DEV.A.1-20:** Secure Development Practices
- **OWASP Top 10 2021**
- **CWE Top 25 Most Dangerous Software Weaknesses**
- **Laravel Security Best Practices**

---

## 2. Allgemeine Prinzipien

### 2.1 Defense in Depth (Mehrschichtige Sicherheit)

**Prinzip:** Sicherheit auf mehreren Ebenen, nicht nur einer.

**Beispiel:**
```php
// ❌ FALSCH - Nur clientseitige Validierung
<form>
  <input type="email" required>
</form>

// ✅ RICHTIG - Client UND Server-Validierung
<form>
  <input type="email" required>
</form>

// Im Controller:
public function store(Request $request)
{
    $validated = $request->validate([
        'email' => 'required|email|max:255',
    ]);
    // ...
}
```

### 2.2 Principle of Least Privilege

**Prinzip:** Minimale Berechtigungen, nur was nötig ist.

**Beispiel:**
```php
// ❌ FALSCH - User kriegt alle Rechte
$user->givePermissionTo(Permission::all());

// ✅ RICHTIG - Nur benötigte Permissions
$user->givePermissionTo('view-employees', 'create-employees');

// ❌ FALSCH - DB-User mit allen Rechten
GRANT ALL PRIVILEGES ON railsky.* TO 'app'@'localhost';

// ✅ RICHTIG - Nur benötigte Rechte
GRANT SELECT, INSERT, UPDATE, DELETE ON railsky.* TO 'app'@'localhost';
```

### 2.3 Fail Securely

**Prinzip:** Bei Fehlern sicher scheitern, nicht offen.

**Beispiel:**
```php
// ❌ FALSCH - Bei Fehler wird Zugriff gewährt
public function authorize()
{
    try {
        return $this->user()->can('view', $this->employee);
    } catch (\Exception $e) {
        return true; // GEFÄHRLICH!
    }
}

// ✅ RICHTIG - Bei Fehler wird Zugriff verweigert
public function authorize()
{
    try {
        return $this->user()->can('view', $this->employee);
    } catch (\Exception $e) {
        Log::error('Authorization failed', ['error' => $e->getMessage()]);
        return false; // Sicher
    }
}
```

### 2.4 Never Trust User Input

**Prinzip:** ALLE Eingaben sind potentiell bösartig.

**Betroffen:**
- GET/POST Parameter
- Cookies
- HTTP Headers
- File Uploads
- API Request Bodies
- Webhooks (auch von "vertrauenswürdigen" Quellen wie TrassenFlix)

---

## 3. Input Validation (OWASP A03:2021)

### 3.1 Laravel FormRequests verwenden

**✅ Best Practice:**
```php
// app/Http/Requests/StoreEmployeeRequest.php
class StoreEmployeeRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user()->can('create', Employee::class);
    }

    public function rules()
    {
        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:employees,email',
            'birth_date' => 'required|date|before:today',
            'hire_date' => 'required|date|after_or_equal:birth_date',
        ];
    }

    public function messages()
    {
        return [
            'hire_date.after_or_equal' => 'Das Einstellungsdatum muss nach dem Geburtsdatum liegen.',
        ];
    }
}

// Im Controller:
public function store(StoreEmployeeRequest $request)
{
    // $request->validated() enthält nur validierte Daten
    $employee = Employee::create($request->validated());
}
```

### 3.2 Whitelist vs. Blacklist

**❌ FALSCH - Blacklist (unvollständig):**
```php
$filename = str_replace(['../', '../'], '', $filename); // Bypassable!
```

**✅ RICHTIG - Whitelist (nur erlaubte Zeichen):**
```php
// Nur alphanumerisch + Bindestrich + Unterstrich
$filename = preg_replace('/[^a-zA-Z0-9_-]/', '', $filename);
```

### 3.3 Filament Form Validation

**✅ Best Practice:**
```php
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;

public static function form(Form $form): Form
{
    return $form->schema([
        TextInput::make('first_name')
            ->required()
            ->maxLength(255)
            ->regex('/^[a-zA-ZäöüÄÖÜß\s-]+$/') // Nur Buchstaben + Umlaute
            ->label('Vorname'),

        TextInput::make('email')
            ->required()
            ->email()
            ->unique(ignoreRecord: true)
            ->maxLength(255),

        DatePicker::make('birth_date')
            ->required()
            ->maxDate(now()) // Nicht in der Zukunft
            ->minDate(now()->subYears(100)), // Max. 100 Jahre alt
    ]);
}
```

### 3.4 Integer/Float Casting

**❌ FALSCH - String-Vergleich:**
```php
if ($request->id == '1') { // Gefährlich! Type Juggling
    // ...
}
```

**✅ RICHTIG - Type Casting:**
```php
$id = (int) $request->id;
if ($id === 1) { // Strict comparison
    // ...
}

// Oder mit Laravel Validation:
$validated = $request->validate([
    'id' => 'required|integer|min:1',
]);
```

---

## 4. SQL Injection Prevention (CWE-89)

### 4.1 NIEMALS Raw SQL mit User Input

**❌ VERBOTEN:**
```php
// EXTREM GEFÄHRLICH!
$users = DB::select("SELECT * FROM users WHERE email = '$email'");

// EBENFALLS GEFÄHRLICH!
$users = DB::table('users')
    ->whereRaw("email = '$email'")
    ->get();
```

**✅ RICHTIG - Eloquent ORM:**
```php
// Automatisch Prepared Statements
$user = User::where('email', $email)->first();

// Oder Query Builder mit Bindings:
$users = DB::table('users')
    ->where('email', '=', $email)
    ->get();
```

### 4.2 whereRaw mit Bindings

**✅ Wenn Raw SQL nötig ist (selten):**
```php
// MIT Bindings (sicher)
$users = DB::table('users')
    ->whereRaw('created_at > DATE_SUB(NOW(), INTERVAL ? DAY)', [30])
    ->get();

// OHNE Bindings (NIEMALS!)
$users = DB::table('users')
    ->whereRaw("created_at > DATE_SUB(NOW(), INTERVAL $days DAY)") // ❌
    ->get();
```

### 4.3 Order By / Column Names

**Problem:** Column Names können nicht gebunden werden.

**✅ Lösung - Whitelist:**
```php
$allowedColumns = ['name', 'email', 'created_at'];
$sortColumn = $request->get('sort', 'created_at');

if (!in_array($sortColumn, $allowedColumns)) {
    $sortColumn = 'created_at'; // Fallback
}

$users = User::orderBy($sortColumn)->get();
```

---

## 5. Cross-Site Scripting (XSS) Prevention (CWE-79)

### 5.1 Blade Escaping

**✅ Automatisches Escaping in Blade:**
```blade
{{-- Automatisch escaped --}}
<p>{{ $user->name }}</p>  {{-- Sicher --}}

{{-- NIEMALS unescaped, außer bei vertrauenswürdigem HTML --}}
<p>{!! $user->bio !!}</p>  {{-- ⚠️ Nur bei sanitized HTML! --}}
```

**✅ HTML Purifier für User-HTML:**
```php
use Stevebauman\Purify\Facades\Purify;

// User-generiertes HTML reinigen
$cleanHtml = Purify::clean($request->bio);
$user->bio = $cleanHtml;
$user->save();
```

### 5.2 JavaScript Context

**❌ FALSCH - Ungefiltert in JS:**
```blade
<script>
    var userName = "{{ $user->name }}"; // Gefährlich!
</script>
```

**✅ RICHTIG - JSON Encoding:**
```blade
<script>
    var userName = @json($user->name); // Sicher
    var userData = @json($user->only(['name', 'email'])); // Auch sicher
</script>
```

### 5.3 Filament Rich Editor

**✅ Safe Configuration:**
```php
use Filament\Forms\Components\RichEditor;

RichEditor::make('description')
    ->toolbarButtons([
        'bold',
        'italic',
        'link',
        'bulletList',
        'orderedList',
        // KEINE JavaScript-Events, KEINE iframes
    ])
    ->disableToolbarButtons([
        'codeBlock', // Kein HTML-Code
    ])
```

---

## 6. Cross-Site Request Forgery (CSRF) Prevention (CWE-352)

### 6.1 Laravel CSRF Middleware

**✅ Automatisch aktiviert für alle POST/PUT/PATCH/DELETE Requests:**

```php
// In bootstrap/app.php (bereits konfiguriert)
->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: [
        \App\Http\Middleware\VerifyCsrfToken::class,
    ]);
})
```

### 6.2 Blade Forms

**✅ CSRF Token automatisch:**
```blade
<form method="POST" action="/employees">
    @csrf  {{-- IMMER verwenden! --}}
    <input type="text" name="name">
    <button type="submit">Speichern</button>
</form>
```

### 6.3 Livewire

**✅ Automatisch geschützt:**
```php
// Livewire-Komponenten haben automatisch CSRF-Schutz
class CreateEmployee extends Component
{
    public $name;

    public function save()
    {
        // CSRF ist automatisch geprüft
        Employee::create(['name' => $this->name]);
    }
}
```

### 6.4 AJAX Requests

**✅ CSRF Token in AJAX:**
```javascript
// In HTML Head:
<meta name="csrf-token" content="{{ csrf_token() }}">

// In JavaScript (Axios):
axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

// Oder pro Request:
axios.post('/api/employees', data, {
    headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    }
});
```

---

## 7. Authentication & Authorization

### 7.1 Password Hashing

**✅ Laravel verwendet automatisch bcrypt:**
```php
// ❌ NIEMALS Klartext-Passwörter
$user->password = $request->password; // VERBOTEN!

// ❌ NIEMALS eigene Hash-Funktionen
$user->password = md5($request->password); // UNSICHER!
$user->password = sha1($request->password); // UNSICHER!

// ✅ RICHTIG - Hash Facade verwenden
use Illuminate\Support\Facades\Hash;

$user->password = Hash::make($request->password); // Bcrypt mit Salt

// Vergleich:
if (Hash::check($plainPassword, $user->password)) {
    // Passwort korrekt
}
```

### 7.2 Password Validation

**✅ Strong Password Rules:**
```php
use Illuminate\Validation\Rules\Password;

$request->validate([
    'password' => [
        'required',
        'confirmed',
        Password::min(12)
            ->letters()
            ->mixedCase()
            ->numbers()
            ->symbols()
            ->uncompromised(), // Prüft gegen Have I Been Pwned
    ],
]);
```

### 7.3 Authorization (Modul-/Feature-Gating + RBAC)

Railsky ist self-hosted/single-tenant — es gibt keine Tenant-Trennung mehr. Zugriffskontrolle
läuft über zwei Ebenen: (1) ist das Modul/Feature überhaupt aktiviert, (2) hat die Rolle des
Users die passende CRUD-Berechtigung dafür.

**✅ Resource/Page hinter Modul + Feature gaten (`HasModuleAccess`-Trait):**
```php
// app/Filament/Admin/Resources/EmployeeResource.php
use App\Filament\Concerns\HasModuleAccess;

class EmployeeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';
    protected static ?string $requiredFeature = null; // Core-Feature des Moduls
}
```

Der Trait überschreibt `canViewAny()/canCreate()/canEdit()/canDelete()/canView()` und prüft
dabei zwei Dinge, bevor Zugriff gewährt wird:
1. Ist `personal_management` (bzw. `$requiredFeature`) in `installed_modules` aktiviert?
   (`ModuleAccessService`, gecacht)
2. Hat der eingeloggte User über seine Rolle die Berechtigung
   `{view|create|update|delete}_personal_management`? (Spatie `laravel-permission`)

**✅ Zusätzliche datensatzbezogene Regeln (z.B. Mitarbeiter-Hierarchie) als eigenes Trait,
nicht per Tenant-Filter:**
```php
// app/Filament/Concerns/HasEmployeeAccessControl.php
public static function canView($record): bool
{
    if (! static::hasModulePermission('view')) {
        return false;
    }

    return app(EmployeeAccessControlService::class)->canAccessEmployee(auth()->user(), $record);
}
```

**Wichtig:** Es gibt aktuell **keine** feingranulare Per-Resource-CRUD-Policy (klassische
Laravel-`Policy`-Klassen pro Model) — die Berechtigungsprüfung ist grobkörnig je Modul/Feature.
Wer `update_personal_management` hat, darf jeden Employee-Datensatz bearbeiten (vorbehaltlich
zusätzlicher Traits wie `HasEmployeeAccessControl`).

---

## 8. Session Management

### 8.1 Session Configuration

**✅ Sichere Einstellungen in `config/session.php`:**
```php
return [
    'lifetime' => 120, // 2 Stunden (nicht zu lang!)
    'expire_on_close' => true, // Session beim Browser-Schließen löschen
    'encrypt' => true, // Session-Daten verschlüsseln
    'http_only' => true, // Kein JavaScript-Zugriff
    'same_site' => 'lax', // CSRF-Schutz
    'secure' => env('SESSION_SECURE_COOKIE', true), // Nur HTTPS (Production)
];
```

### 8.2 Session Fixation Prevention

**✅ Nach Login Session-ID wechseln (Laravel macht das automatisch):**
```php
// In LoginController (Laravel Standard):
Auth::attempt($credentials);
$request->session()->regenerate(); // Neue Session-ID
```

### 8.3 Logout

**✅ Session vollständig löschen:**
```php
public function logout(Request $request)
{
    Auth::logout();
    $request->session()->invalidate(); // Session löschen
    $request->session()->regenerateToken(); // CSRF-Token neu
    return redirect('/');
}
```

---

## 9. File Upload Security

### 9.1 File Type Validation

**✅ Mime-Type UND Extension prüfen:**
```php
$request->validate([
    'document' => [
        'required',
        'file',
        'mimes:pdf,jpg,jpeg,png', // Erlaubte Mime-Types
        'max:10240', // 10MB
    ],
]);
```

**✅ Zusätzliche Prüfung:**
```php
$file = $request->file('document');

// 1. Extension prüfen
$allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
if (!in_array(strtolower($file->getClientOriginalExtension()), $allowedExtensions)) {
    throw new \Exception('Invalid file type');
}

// 2. Mime-Type prüfen (nicht nur clientseitig)
$allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
if (!in_array($file->getMimeType(), $allowedMimes)) {
    throw new \Exception('Invalid MIME type');
}

// 3. Dateinamen sanitizen
$filename = Str::random(40) . '.' . $file->getClientOriginalExtension();

// 4. In private Storage speichern (nicht public!)
$path = $file->storeAs('documents', $filename, 'private');
```

### 9.2 Directory Traversal Prevention

**❌ VERBOTEN - User-Input in Pfad:**
```php
$filename = $request->filename; // z.B. "../../.env"
Storage::get('documents/' . $filename); // GEFÄHRLICH!
```

**✅ RICHTIG - Whitelist oder Hash:**
```php
// Entweder: Nur IDs verwenden
$document = Document::findOrFail($request->id);
Storage::get($document->file_path); // Pfad aus DB

// Oder: Filename vollständig ersetzen
$filename = Str::random(40) . '.pdf';
Storage::put('documents/' . $filename, $file);
```

### 9.3 Virus Scanning (geplant)

**✅ Best Practice für Production:**
```php
use Xenolope\Quahog\Client as ClamAVClient;

$clamav = new ClamAVClient('unix:///var/run/clamav/clamd.sock');
$result = $clamav->scanFile($file->getRealPath());

if ($result['status'] !== 'OK') {
    throw new \Exception('Virus detected: ' . $result['reason']);
}
```

---

## 10. API Security

### 10.1 API Authentication

**✅ Laravel Sanctum verwenden:**
```php
// In routes/api.php
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/employees', [EmployeeController::class, 'index']);
});

// Oder Custom API Key Middleware:
Route::middleware('api.key')->group(function () {
    // ...
});
```

### 10.2 Rate Limiting

**✅ Konfiguration in `app/Http/Middleware/ApiRateLimitMiddleware.php`:**
```php
protected function resolveRequestSignature($request)
{
    // Rate Limit per Tenant (nicht global)
    if ($tenant = $request->user()?->tenant) {
        return $tenant->id;
    }

    // Fallback: IP-Adresse
    return $request->ip();
}

public function handle($request, Closure $next)
{
    $key = $this->resolveRequestSignature($request);

    $maxAttempts = 1000; // 1000 Requests
    $decayMinutes = 60;  // Pro Stunde

    if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
        return response()->json(['error' => 'Too many requests'], 429);
    }

    RateLimiter::hit($key, $decayMinutes * 60);

    return $next($request);
}
```

### 10.3 API Input Validation

**✅ Strict Validation:**
```php
// app/Http/Requests/Api/StoreEmployeeRequest.php
class StoreEmployeeRequest extends FormRequest
{
    public function rules()
    {
        return [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:employees,email',
        ];
    }

    // Bei fehlerhafter Validierung: 422 Unprocessable Entity (nicht 200!)
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
```

### 10.4 Webhook Token Verification (TrassenFlix)

**✅ IMMER das Secret timing-safe vergleichen, nie mit `===`:**
```php
// app/Http/Middleware/TrassenFlixWebhookMiddleware.php
class TrassenFlixWebhookMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = Settings::current();
        $expectedSecret = $settings->trassenflix_settings['webhook_secret'] ?? null;

        if (! $expectedSecret) {
            return response()->json(['error' => 'TrassenFlix integration not configured'], 503);
        }

        $providedSecret = $request->bearerToken();

        // hash_equals() statt === verhindert Timing-Angriffe auf den String-Vergleich
        if (! $providedSecret || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
```

Das Secret wird pro Installation auf der Infrastruktur-Einstellungsseite konfiguriert und muss
mit dem in TrassenFlix hinterlegten Wert übereinstimmen (siehe `docs/modules/infrastructure.md`).

---

## 11. Logging & Error Handling

### 11.1 Sensitive Data NIEMALS loggen

**❌ VERBOTEN:**
```php
Log::info('User login', [
    'email' => $request->email,
    'password' => $request->password, // ❌ NIEMALS!
]);

Log::debug('API Request', [
    'api_key' => $request->header('X-API-Key'), // ❌ NIEMALS!
]);
```

**✅ RICHTIG - Sensitive Data redacted:**
```php
Log::info('User login attempt', [
    'email' => $request->email,
    'ip' => $request->ip(),
    // Passwort NICHT loggen
]);

Log::debug('API Request', [
    'endpoint' => $request->path(),
    'method' => $request->method(),
    'api_key_prefix' => substr($apiKey, 0, 8) . '...', // Nur Präfix
]);
```

### 11.2 Error Messages

**❌ FALSCH - Stack Traces in Production:**
```php
// In .env
APP_DEBUG=true // ❌ NIEMALS in Production!
```

**✅ RICHTIG - Custom Error Pages:**
```php
// In .env
APP_DEBUG=false // Production

// In resources/views/errors/500.blade.php
<h1>Ein Fehler ist aufgetreten</h1>
<p>Bitte kontaktieren Sie den Support.</p>
{{-- KEINE technischen Details! --}}
```

### 11.3 Audit Logging (für Security-relevante Events)

**✅ Separate audit.log:**
```php
// In config/logging.php
'channels' => [
    'audit' => [
        'driver' => 'daily',
        'path' => storage_path('logs/audit.log'),
        'level' => 'info',
        'days' => 90, // 90 Tage aufbewahren
    ],
],

// In Code:
use Illuminate\Support\Facades\Log;

Log::channel('audit')->info('Employee updated', [
    'user_id' => auth()->id(),
    'employee_id' => $employee->id,
    'ip' => request()->ip(),
    'changes' => $employee->getChanges(),
    'timestamp' => now()->toIso8601String(),
]);
```

---

## 12. Cryptography

### 12.1 Verschlüsselung (Laravel Encryption)

**✅ Sensitive Data verschlüsseln:**
```php
use Illuminate\Support\Facades\Crypt;

// Verschlüsseln
$encrypted = Crypt::encryptString($plaintext);
$employee->encrypted_notes = $encrypted;

// Entschlüsseln
$decrypted = Crypt::decryptString($employee->encrypted_notes);
```

**✅ Model Attribute Cast (automatische Verschlüsselung):**
```php
// In app/Models/Employee.php
protected $casts = [
    'social_security_number' => 'encrypted', // Automatisch ver-/entschlüsselt
];
```

### 12.2 NIEMALS eigene Crypto-Funktionen

**❌ VERBOTEN:**
```php
// NIEMALS selbst implementieren!
function myEncrypt($data, $key) {
    return base64_encode(str_rot13($data)); // UNSICHER!
}
```

**✅ RICHTIG - Laravel/PHP Standard-Funktionen verwenden:**
```php
use Illuminate\Support\Facades\Crypt; // AES-256-CBC
use Illuminate\Support\Facades\Hash;  // Bcrypt/Argon2
```

### 12.3 Random Values

**✅ Kryptographisch sichere Zufallswerte:**
```php
use Illuminate\Support\Str;

// Für Tokens, API Keys, etc.
$token = Str::random(64); // Verwendet random_bytes() (kryptographisch sicher)

// Für UUIDs
$uuid = Str::uuid(); // RFC 4122 UUID v4

// ❌ NIEMALS mt_rand() für Security-relevante Zwecke!
$token = md5(mt_rand()); // UNSICHER!
```

---

## 13. Dependencies & Third-Party Code

### 13.1 Vertrauenswürdige Quellen

**✅ Nur offizielle Registries:**
- Packagist.org (PHP)
- NPM Registry (JavaScript)
- GitHub.com (Source Code)

**❌ VERBOTEN:**
- Inoffizielle Mirrors
- Ungepflegte Forks
- Packages ohne Lizenz

**Siehe auch:** `THIRD_PARTY_COMPONENTS.md`

### 13.2 Composer Audit

**✅ Regelmäßig prüfen:**
```bash
# Täglich im CI/CD
composer audit

# Bei bekannten Schwachstellen: SOFORT patchen!
composer update vendor/package-name
```

---

## 14. Modul-/Feature-Zugriffskontrolle

Railsky ist self-hosted/single-tenant — es gibt keine Mandantentrennung zu schützen. Der
sicherheitsrelevante Zugriffsschutz besteht stattdessen darin, dass deaktivierte Module/
Features und fehlende RBAC-Berechtigungen tatsächlich den Zugriff verweigern (siehe auch
Abschnitt 7.3).

### 14.1 Neue Resource korrekt gaten

**✅ MUSS bei jeder neuen Resource/Page mit Modul-Bezug:**
```php
use App\Filament\Concerns\HasModuleAccess;

class InfLineResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';
    protected static ?string $requiredFeature = null; // oder z.B. 'inf_train_control'
}
```

Danach `config/resource_modules.php` ergänzen und `php artisan modules:assign-resources
--dry-run` laufen lassen, um zu prüfen, dass das Trait/die Properties korrekt gesetzt wurden.

### 14.2 Tests für Modul-/Feature-Zugriffskontrolle

**✅ Sowohl den positiven als auch den negativen Fall testen:**
```php
it('blocks a user without the matching module permission from a gated resource', function () {
    $user = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    $user->syncRoles([]); // Rolle ohne Berechtigungen

    $this->actingAs($user)->get('/employees')->assertForbidden();
});

it('lets a role scoped to a single module through, but not other modules', function () {
    $role = Role::firstOrCreate(['name' => 'infrastructure_only', 'guard_name' => 'web']);
    $role->syncPermissions([
        'view_infrastructure_module', 'create_infrastructure_module',
        'update_infrastructure_module', 'delete_infrastructure_module',
    ]);

    $user = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    $user->syncRoles([$role]);

    $this->actingAs($user);
    $this->get('/inf-lines')->assertOk();       // eigenes Modul: erlaubt
    $this->get('/employees')->assertForbidden(); // anderes Modul: verweigert
});
```

**Wichtig:** `RefreshDatabase` migriert nur, es seedet nicht — `installed_modules` ist ohne
expliziten Seeder-Aufruf leer, wodurch `update()` darauf zum No-Op wird und jede gegatete
Resource fälschlich mit 403 statt 200 antwortet. Immer zuerst `(new
InstalledModuleSeeder)->run()` aufrufen, bevor Module aktiviert werden.

---

## 15. Code Review Checklist

**Vor jedem Pull Request prüfen:**

### 15.1 Input Validation
- [ ] Alle User-Inputs validiert (FormRequests)?
- [ ] Whitelist statt Blacklist?
- [ ] Type Casting korrekt?
- [ ] File Uploads validiert (MIME + Extension)?

### 15.2 SQL Injection
- [ ] Keine Raw SQL Queries mit User Input?
- [ ] Eloquent ORM oder Query Builder mit Bindings?
- [ ] whereRaw() nur mit Bindings?

### 15.3 XSS
- [ ] Blade {{ }} statt {!! !!}?
- [ ] User-HTML mit Purifier gereinigt?
- [ ] JSON Encoding für JavaScript-Context (@json)?

### 15.4 CSRF
- [ ] @csrf in allen Forms?
- [ ] X-CSRF-TOKEN in AJAX Requests?

### 15.5 Authentication & Authorization
- [ ] Policies für alle Resources?
- [ ] Multi-Tenancy Global Scope?
- [ ] Password Hashing mit Hash::make()?

### 15.6 Sensitive Data
- [ ] Keine Passwörter/API Keys in Logs?
- [ ] Verschlüsselung für sensitive Daten?
- [ ] APP_DEBUG=false in Production?

### 15.7 Dependencies
- [ ] Nur vertrauenswürdige Packages?
- [ ] composer audit durchgelaufen?
- [ ] Lizenzen kompatibel?

---

## 16. Tools & Automation

### 16.1 Static Analysis (Psalm)

**✅ In CI/CD integriert:**
```bash
# Lokal ausführen
./vendor/bin/psalm --show-info=false

# In .github/workflows/ci-cd.yml
- name: Run Psalm
  run: ./vendor/bin/psalm
```

### 16.2 Laravel Pint (Code Style)

**✅ Pre-Commit Hook:**
```bash
# In .git/hooks/pre-commit
./vendor/bin/pint --test
```

### 16.3 Pest Tests

**✅ Feature Tests für Security:**
```php
// tests/Feature/Security/MultiTenancyTest.php
test('tenant cannot access other tenant employees', function () {
    // ...
});

test('api rate limiting works', function () {
    // ...
});

test('csrf protection is active', function () {
    // ...
});
```

---

## 17. Incident Response

**Bei Sicherheitsvorfall:**

1. **Sofortige Maßnahmen:**
   - Betroffene Systeme isolieren
   - Security Team benachrichtigen (security@railsky.app)
   - Log-Dateien sichern (nicht überschreiben!)

2. **Analyse:**
   - Siehe `SECURITY.md` Abschnitt 4: Incident Response

3. **Kommunikation:**
   - Intern: Slack #security-incidents
   - Extern: Koordinierte Disclosure gemäß `SECURITY.md`

---

## 18. Training & Awareness

### 18.1 Onboarding neuer Entwickler

**Pflichtlektüre:**
1. Dieses Dokument (SECURE_CODING_GUIDELINES.md)
2. SECURITY.md
3. THREAT_MODEL.md
4. OWASP Top 10 2021

### 18.2 Jährliche Security Reviews

**Für alle Entwickler:**
- OWASP Top 10 Update
- Laravel Security Best Practices
- Review aktueller Schwachstellen

---

## 19. Compliance-Mapping

| BSI-TR-03185 Requirement | Implementierung |
|--------------------------|-----------------|
| **PROD.DEV.A.1:** Input Validation | Laravel FormRequests, Whitelist-Ansatz |
| **PROD.DEV.A.3:** SQL Injection Prevention | Eloquent ORM, Query Builder Bindings |
| **PROD.DEV.A.5:** XSS Prevention | Blade Escaping, HTML Purifier |
| **PROD.DEV.A.7:** CSRF Protection | Laravel CSRF Middleware |
| **PROD.DEV.A.10:** Secure Password Storage | Bcrypt/Argon2 via Hash Facade |
| **PROD.DEV.A.12:** Session Management | Secure Cookies, Lifetime Limits |
| **PROD.DEV.A.15:** File Upload Security | MIME + Extension Validation, Private Storage |
| **PROD.DEV.A.18:** API Security | Rate Limiting, Sanctum Auth |

---

## 20. Referenzen

**Externe Dokumentation:**
- **OWASP Top 10 2021:** https://owasp.org/Top10/
- **CWE Top 25:** https://cwe.mitre.org/top25/
- **Laravel Security:** https://laravel.com/docs/11.x/security
- **Filament Security:** https://filamentphp.com/docs/4.x/admin/security

**Interne Dokumentation:**
- **SECURITY.md** - Vulnerability Management
- **THREAT_MODEL.md** - Threat Analysis
- **THIRD_PARTY_COMPONENTS.md** - Dependency Management

---

**Erstellt:** 2025-10-24
**Nächste Review:** Jährlich oder bei Security-Incident
**Verantwortlich:** Lead Developer + Security Team
**Version:** 1.0
**Status:** Mandatory for all Developers
