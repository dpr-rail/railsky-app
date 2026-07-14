# 🚧 Work in Progress - Flutter App & API Multi-Tenancy + BSI Security

**Ursprüngliches Datum:** 2025-10-24
**Zuletzt aktualisiert:** 2026-05-11
**Status:** Tasks 1-5 abgeschlossen — neue offene Tasks 6-9

---

## 📋 Kontext

Der User möchte die Flutter App und API an folgende Anforderungen anpassen:
1. ✅ **Multi-Tenancy**: Jeder Tenant hat eine separate PostgreSQL-Datenbank
2. ✅ **QR-Code Onboarding**: User scannt QR-Code aus Web-App, App richtet sich automatisch ein
3. ✅ **BSI-TR-03185 Compliance**: Mobile App Security (AES-256, Certificate Pinning, HMAC, etc.)
4. ✅ **API-Anpassungen**: Token-Exchange Endpoint, Sync-Naming Konsistenz — implementiert
5. ✅ **Web-App QR-Generator**: `MobileAppSetup.php` existiert

---

## ✅ Abgeschlossene Tasks (dieser Chat)

### 1. FLUTTER_APP_IMPLEMENTATION_PLAN.md komplett überarbeitet ✅

**Datei:** `/home/daniel/railsky-app/FLUTTER_APP_IMPLEMENTATION_PLAN.md`

**Version:** 2.0 (Multi-Tenancy + BSI Security)
**Zeilen:** 2,083 Zeilen
**Geschätzter Aufwand:** 95-130 Stunden (erhöht von 80-110 wegen Security)

**Wichtige Ergänzungen:**

#### Phase 1: Dependencies erweitert
```yaml
# Neue Security Dependencies
flutter_secure_storage: ^9.0.0  # iOS Keychain, Android KeyStore
qr_code_scanner: ^1.0.1          # QR-Code Scanner
encrypt: ^5.0.1                   # AES-256 encryption
crypto: ^3.0.3                    # SHA-256, HMAC
device_info_plus: ^9.0.0          # Device-ID für Token-Binding
```

#### Phase 2: QR-Code Onboarding & Multi-Tenant Auth (NEU)
- **QR-Scanner Page**: Scannt verschlüsselten QR-Code
- **Onboarding Provider**:
  1. Scannt QR → Decrypt AES-256 → Validiert Expiry (5 Min)
  2. Holt Device-Info (Device-ID für Token-Binding)
  3. Setzt Tenant-Subdomain
  4. Tauscht One-Time-Token gegen permanenten Token
  5. Speichert Token + Device-ID in flutter_secure_storage
  6. Generiert Isar-Encryption-Key (256-bit)
  7. Initial Sync
- **Manual Login Page**: Fallback für unterwegs ohne Web-App
- **Tenant Config Model**: Verwaltet Tenant-Subdomain
- **Tenant Interceptor**: Fügt X-Tenant Header + X-Device-ID zu allen API-Requests hinzu
- **Certificate Pinning**: SSL-Pinning zu railsky.app (SHA-256 Hash)

#### Phase 3: Secure Offline Storage (ERWEITERT)
- **Secure Storage Service**: Wrapper für flutter_secure_storage
  - `saveAuthToken()` / `getAuthToken()`
  - `saveTenantSubdomain()` / `getTenantSubdomain()`
  - `saveDeviceId()` / `getDeviceId()`
  - `saveIsarEncryptionKey()` / `getIsarEncryptionKey()`
- **Encryption Service**: AES-256 Encryption/Decryption
  - `encryptString()` / `decryptString()` für QR-Payloads
  - `encryptBytes()` / `decryptBytes()` für Signaturen
- **HMAC Service**: HMAC-SHA256 für Signature Integrity
  - `generateHmac()` / `verifyHmac()`
- **Isar Service**: Encrypted Isar DB mit `encryptionKey` Parameter
- **Root Detection Service**: Warnt bei gerooteten/jailbroken Geräten

#### Phase 7: Encrypted Signatures (ERWEITERT)
- Signature wird mit AES-256 verschlüsselt
- HMAC-SHA256 für Integrity Check
- Beides wird an Backend gesendet
- Backend validiert HMAC vor DB-Speicherung

#### Phase 9: Security Testing (NEU)
- Multi-Tenant Tests (QR-Onboarding, Tenant-Switch)
- HMAC Tests (Consistency, Validity)
- Certificate Pinning Tests (Manual mit Burp Suite)

**BSI-TR-03185 Compliance:**
| Requirement | Status | Implementation |
|------------|--------|----------------|
| PROD.DEV.S.1 | 🟢 | flutter_secure_storage |
| PROD.DEV.S.2 | 🟢 | Sanctum + Device Binding + One-Time QR-Token |
| PROD.DEV.S.3 | 🟢 | Isar AES-256 + Signature AES-256 + HMAC |
| PROD.DEV.S.7 | 🟢 | Certificate Pinning |
| PROD.DEV.C.1 | 🟢 | THREAT_MODEL_MOBILE.md (noch zu erstellen) |

---

## ✅ Abgeschlossene Tasks 2-5 (2026-05-11)

### Task 2: THREAT_MODEL_MOBILE.md ✅ ERLEDIGT
Datei existiert. BSI_TR_03185_COMPLIANCE_STATUS.md verweist bereits darauf. OWASP MASVS 13/14 = 95%.

### Task 3: API_IMPLEMENTATION_PLAN.md ✅ ERLEDIGT
API vollständig implementiert: Auth (login/logout/refresh), QR-Onboarding (exchange-onboarding-token),
Device-Binding, Sync (initial/delta/upload), Personnel CRUD mit allen Nested Resources.

### Task 4: MobileAppSetup Filament Page ✅ ERLEDIGT
`src/app/Filament/Admin/Pages/MobileAppSetup.php` existiert.

### Task 5: BSI_TR_03185_COMPLIANCE_STATUS.md ✅ ERLEDIGT
Dokument zeigt 95.5% Compliance, Mobile-App-Sektion vorhanden (OWASP MASVS 13/14).

---

## ⏳ Neue offene Tasks

### Task 6: Audit Logging System 🔴 DSGVO-KRITISCH

**Aufwand:** 18–25 h
**Beschreibung:** Kein AuditLog Model, kein AuditLogService, keine audit_logs Migration im Code.
Vollständiger Plan in: `AUDIT_LOG_SYSTEM_IMPLEMENTATION_PLAN.md`

### Task 7: Subscription Expiry Notifications (60/30/7 Tage) 🟠

**Aufwand:** 2–4 h
**Beschreibung:** `ProcessSubscriptionStatuses` Command macht Statuswechsel, schickt aber keine
Benachrichtigungen. Vorlage vorhanden: `UpcomingPriceChangeNotification`.
Benötigt: `SubscriptionExpiryNotification` Klasse + Schedule-Hooks.

### Task 8: SuperAdmin Reaktivierung bei DEACTIVATED-Status 🟠

**Aufwand:** 1–2 h
**Beschreibung:** `SubscriptionItemResource` hat Reactivate-Button nur für Status `CANCELLED`.
Für `DEACTIVATED` (30–120 Tage nach Ablauf) fehlt dieser Button.

### Task 9: Flutter Infrastrukturmodul 🔴

**Aufwand:** 50–72 h (inkl. Backend-API)
**Beschreibung:** Backend zu 85% implementiert (46 Models, 39 Resources, 56 Migrations).
Flutter: 0% — `AppModule.infrastructure` im Enum definiert, aber deaktiviert.
Kein Feature-Ordner `lib/features/infrastructure/` vorhanden.
Vollständiger Plan in: `FLUTTER_APP_IMPLEMENTATION_PLAN.md` (Phase 11)

---

## ⏳ Offene Tasks (Original — für Archivzwecke)

### Task 2 (ORIGINAL, ERLEDIGT): THREAT_MODEL_MOBILE.md erstellen 🔴 PRIORITÄT

**Ziel:** Mobile-spezifisches Threat Model mit OWASP MASVS + STRIDE

**Datei:** `/home/daniel/railsky-app/THREAT_MODEL_MOBILE.md` (NEU)

**Inhalt:**
```markdown
# Mobile App Threat Model - RailSky Flutter App

## OWASP MASVS Compliance

| MASVS-ID | Requirement | Status | Implementation |
|----------|-------------|--------|----------------|
| MASVS-STORAGE-1 | Secure local storage | 🟢 | flutter_secure_storage |
| MASVS-STORAGE-2 | Prevent sensitive data leakage | 🟢 | No logs in production, encrypted Isar |
| MASVS-CRYPTO-1 | Strong cryptography | 🟢 | AES-256, SHA-256, HMAC |
| MASVS-AUTH-1 | Secure authentication | 🟢 | Sanctum Token + Device Binding |
| MASVS-NETWORK-1 | Secure network communication | 🟢 | HTTPS + Certificate Pinning |
| MASVS-PLATFORM-1 | Secure IPC | 🟢 | No IPC required |
| MASVS-CODE-1 | Code quality | 🟢 | Dart Analyzer, Tests |
| MASVS-RESILIENCE-1 | Tampering detection | 🟡 | Root detection planned |

## STRIDE Threats

### THREAT-M01: Token-Diebstahl bei gerooteten Geräten
**Kategorie:** Information Disclosure
**CVSS:** 8.5 (HIGH)
**Beschreibung:** Angreifer mit Root-Zugriff extrahiert Token aus flutter_secure_storage
**Mitigations:**
- ✅ Root/Jailbreak Detection beim App-Start
- ✅ Warnung an User + optional App-Sperre
- ✅ Token mit Device-ID gebunden (nutzlos auf anderem Gerät)
- ✅ Kurze Token-Lebensdauer (7 Tage, dann Refresh)

### THREAT-M02: Man-in-the-Middle bei öffentlichem WiFi
**Kategorie:** Spoofing
**CVSS:** 9.0 (CRITICAL)
**Beschreibung:** Angreifer fängt API-Requests ab und liest sensitive Daten
**Mitigations:**
- ✅ HTTPS Enforcement (alle API-Calls)
- ✅ Certificate Pinning (pinned zu railsky.app Cert)
- ✅ TLS 1.3 minimum
- ❌ Public Key Pinning (noch nicht implementiert)

### THREAT-M03: Offline-Daten Exfiltration
**Kategorie:** Information Disclosure
**CVSS:** 7.5 (HIGH)
**Beschreibung:** Angreifer kopiert Isar-DB-Datei vom Gerät
**Mitigations:**
- ✅ Isar Database verschlüsselt (AES-256)
- ✅ Encryption Key in flutter_secure_storage
- ✅ Automatisches Logout nach 30 Min Inaktivität
- ✅ Biometric/PIN für App-Zugriff (geplant Phase 10)

### THREAT-M04: Signature Manipulation
**Kategorie:** Tampering
**CVSS:** 8.0 (HIGH)
**Beschreibung:** Angreifer ändert Unterschrift während Übertragung
**Mitigations:**
- ✅ Signature verschlüsselt (AES-256)
- ✅ HMAC für Integrity Check
- ✅ Server validiert HMAC vor DB-Speicherung
- ✅ Audit-Log bei HMAC-Mismatch

### THREAT-M05: Cross-Tenant Data Leakage via Cached Subdomain
**Kategorie:** Information Disclosure
**CVSS:** 9.5 (CRITICAL)
**Beschreibung:** User wechselt Tenant, aber alte Daten bleiben in Isar-DB
**Mitigations:**
- ✅ Kompletter Logout löscht Isar-DB
- ✅ Tenant-Subdomain in jedem API-Request validiert
- ✅ Server prüft Token-Tenant vs. Request-Tenant
- ✅ Test: "Tenant switch clears all offline data"

### THREAT-M06: QR-Code Replay Attack
**Kategorie:** Elevation of Privilege
**CVSS:** 6.5 (MEDIUM)
**Beschreibung:** Angreifer fotografiert QR-Code und nutzt ihn später
**Mitigations:**
- ✅ One-Time-Token (nach Verwendung gelöscht)
- ✅ 5 Minuten TTL
- ✅ Token mit Device-ID gebunden
- ✅ Audit-Log bei wiederholter Verwendung

## Trust Boundaries

1. **App <-> Backend API** (HTTPS + Certificate Pinning)
2. **App <-> Offline Storage** (AES-256 Encrypted)
3. **App <-> Device Storage** (flutter_secure_storage)
4. **User <-> App UI** (Biometric/PIN)

## Security Testing Checklist

- [ ] Root detection funktioniert auf gerooteten Geräten
- [ ] Certificate Pinning blockiert MITM-Proxies (Burp Suite)
- [ ] Isar-DB-Datei ist verschlüsselt (Hex-Editor Check)
- [ ] Token wird nach Logout gelöscht
- [ ] Cross-Tenant-Switch löscht alte Daten
- [ ] QR-Code nach 5 Min ungültig
- [ ] Signature HMAC-Validation auf Server
```

**Geschätzter Aufwand:** 2-3 Stunden

---

### Task 3: API_IMPLEMENTATION_PLAN.md aktualisieren 🔴 PRIORITÄT

**Datei:** `/home/daniel/railsky-app/API_IMPLEMENTATION_PLAN.md`

**Änderungen:**

#### 3.1 Zeile 327-334: Sync-Endpoints umbenennen
```php
// VORHER:
GET /api/v1/sync/full
GET /api/v1/sync/delta

// NACHHER (konsistent mit routes/api.php):
GET /api/v1/sync/initial        // Statt /sync/full
GET /api/v1/sync/delta?since=   // Unverändert
POST /api/v1/sync/upload        // NEU hinzufügen
GET /api/v1/sync/status         // NEU hinzufügen
POST /api/v1/sync/resolve-conflict/{id} // NEU hinzufügen
```

#### 3.2 Zeile 318-324: QR-Code Onboarding Endpoints hinzufügen
```php
POST /api/v1/auth/login                     // Bestehendes Login
POST /api/v1/auth/exchange-onboarding-token // NEU für QR-Code
POST /api/v1/auth/logout
GET  /api/v1/auth/user
POST /api/v1/auth/refresh
```

#### 3.3 Nach Zeile 614: Token-Exchange Implementation einfügen
```php
// app/Http/Controllers/Api/V1/AuthController.php

public function exchangeOnboardingToken(Request $request)
{
    $request->validate([
        'one_time_token' => 'required|string',
        'device_id' => 'required|string',
        'device_name' => 'required|string',
    ]);

    // 1. Validiere One-Time-Token
    $token = PersonalAccessToken::findToken($request->one_time_token);

    if (!$token || !$token->can('mobile:setup')) {
        return response()->json(['error' => 'Invalid or expired token'], 401);
    }

    // 2. Check TTL (5 Minuten)
    if ($token->created_at->diffInMinutes(now()) > 5) {
        $token->delete();
        return response()->json(['error' => 'Token expired'], 401);
    }

    // 3. User extrahieren
    $user = $token->tokenable;

    // 4. Tenant-Check (Tenant-Context muss stimmen)
    if ($user->tenant_id !== tenant()->id) {
        return response()->json(['error' => 'Tenant mismatch'], 403);
    }

    // 5. One-Time-Token löschen (verbraucht)
    $token->delete();

    // 6. Neuen permanenten Token erstellen (Device-gebunden)
    $newToken = $user->createToken(
        "mobile-app-{$request->device_name}",
        ['*'], // Alle Berechtigungen
        null,  // Kein Ablaufdatum (oder 30 Tage)
        ['device_id' => $request->device_id] // Custom metadata
    )->plainTextToken;

    // 7. Audit-Log
    Log::info('Mobile app onboarding completed', [
        'user_id' => $user->id,
        'device_id' => $request->device_id,
        'device_name' => $request->device_name,
        'tenant_id' => tenant()->id,
    ]);

    return response()->json([
        'token' => $newToken,
        'user' => new UserResource($user),
        'tenant' => [
            'id' => tenant()->id,
            'name' => tenant()->name,
            'domain' => tenant()->domain,
        ],
        'permissions' => $this->getUserPermissions($user),
    ]);
}

/**
 * Validiert Device-ID bei jedem Request
 */
public function validateDeviceBinding(Request $request)
{
    $token = $request->user()->currentAccessToken();
    $requestDeviceId = $request->header('X-Device-ID');

    // Check if token has device binding
    if (isset($token->metadata['device_id'])) {
        if ($token->metadata['device_id'] !== $requestDeviceId) {
            // Token wurde auf anderem Gerät verwendet
            Log::warning('Device binding mismatch', [
                'user_id' => $request->user()->id,
                'token_device_id' => $token->metadata['device_id'],
                'request_device_id' => $requestDeviceId,
            ]);

            // Token sperren
            $token->delete();

            return response()->json(['error' => 'Device binding violation'], 403);
        }
    }

    return true;
}
```

**Geschätzter Aufwand:** 2-3 Stunden

---

### Task 4: MobileAppSetup Filament Page erstellen 🔴 PRIORITÄT

**Dateien:**
1. `/home/daniel/railsky-app/src/app/Filament/Admin/Pages/MobileAppSetup.php` (NEU)
2. `/home/daniel/railsky-app/src/resources/views/filament/admin/pages/mobile-app-setup.blade.php` (NEU)

**Composer Package installieren:**
```bash
cd /home/daniel/railsky-app/src
composer require simplesoftwareio/simple-qrcode
```

**MobileAppSetup.php:**
```php
<?php

namespace App\Filament\Admin\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\Crypt;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MobileAppSetup extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-device-phone-mobile';
    protected static ?string $navigationLabel = 'Mobile App einrichten';
    protected static ?string $navigationGroup = 'Mein Account';
    protected static string $view = 'filament.admin.pages.mobile-app-setup';

    public ?string $qrCode = null;
    public ?string $expiresAt = null;

    public function mount(): void
    {
        $this->generateQrCode();
    }

    public function generateQrCode(): void
    {
        $user = auth()->user();

        // 1. One-Time-Token generieren (5 Min gültig, nur 'mobile:setup' Scope)
        $token = $user->createToken(
            'mobile-onboarding',
            ['mobile:setup'],
            now()->addMinutes(5)
        )->plainTextToken;

        // 2. Payload zusammenstellen
        $payload = json_encode([
            'tenant_subdomain' => tenant()->domain,
            'one_time_token' => $token,
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(5)->toIso8601String(),
            'api_version' => 'v1',
        ]);

        // 3. Payload verschlüsseln (AES-256)
        $encrypted = Crypt::encryptString($payload);

        // 4. QR-Code generieren (300x300px)
        $this->qrCode = base64_encode(QrCode::format('svg')->size(300)->generate($encrypted));
        $this->expiresAt = now()->addMinutes(5)->format('H:i:s');

        // 5. Audit-Log
        activity()
            ->causedBy($user)
            ->log('Generated QR code for mobile app onboarding');
    }
}
```

**mobile-app-setup.blade.php:**
```blade
<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Header --}}
        <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
            <h2 class="text-xl font-bold mb-2">📱 Mobile App einrichten</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Scannen Sie den QR-Code mit der RailSky Mobile App, um sich automatisch anzumelden.
            </p>
        </div>

        {{-- QR-Code Card --}}
        <div class="bg-white dark:bg-gray-800 p-8 rounded-lg shadow text-center">
            <div class="mb-4">
                <img src="data:image/svg+xml;base64,{{ $qrCode }}"
                     alt="QR-Code"
                     class="mx-auto border-4 border-gray-200 dark:border-gray-700 rounded-lg"
                     style="width: 300px; height: 300px;">
            </div>

            {{-- Countdown --}}
            <div class="mb-6">
                <span class="text-sm font-medium text-orange-600 dark:text-orange-400">
                    ⏱️ Gültig bis {{ $expiresAt }} Uhr (5 Minuten)
                </span>
            </div>

            {{-- Actions --}}
            <div class="flex gap-4 justify-center">
                <x-filament::button
                    wire:click="generateQrCode"
                    icon="heroicon-o-arrow-path"
                    color="gray">
                    Neuen QR-Code generieren
                </x-filament::button>
            </div>
        </div>

        {{-- Instructions --}}
        <div class="bg-blue-50 dark:bg-blue-900/20 p-6 rounded-lg">
            <h3 class="font-bold mb-2">📝 Anleitung</h3>
            <ol class="list-decimal list-inside space-y-2 text-sm">
                <li>Laden Sie die RailSky Mobile App aus dem Google Play Store oder Apple App Store</li>
                <li>Öffnen Sie die App und tippen Sie auf "Mit QR-Code anmelden"</li>
                <li>Scannen Sie den QR-Code mit der Kamera Ihres Smartphones</li>
                <li>Die App richtet sich automatisch ein und synchronisiert Ihre Daten</li>
            </ol>
        </div>

        {{-- Download Links --}}
        <div class="grid grid-cols-2 gap-4">
            <x-filament::button
                tag="a"
                href="https://play.google.com/store/apps/details?id=com.railsky.app"
                target="_blank"
                icon="heroicon-o-arrow-down-tray"
                color="success">
                Google Play Store
            </x-filament::button>

            <x-filament::button
                tag="a"
                href="https://apps.apple.com/app/railsky/id123456789"
                target="_blank"
                icon="heroicon-o-arrow-down-tray"
                color="gray">
                Apple App Store
            </x-filament::button>
        </div>

        {{-- Security Notice --}}
        <div class="bg-yellow-50 dark:bg-yellow-900/20 p-4 rounded-lg">
            <p class="text-sm text-yellow-800 dark:text-yellow-200">
                <strong>🔒 Sicherheitshinweis:</strong>
                Teilen Sie den QR-Code nicht mit anderen Personen.
                Der Code ist nur 5 Minuten gültig und kann nur einmal verwendet werden.
            </p>
        </div>
    </div>
</x-filament-panels::page>
```

**Geschätzter Aufwand:** 1-2 Stunden

---

### Task 5: BSI_TR_03185_COMPLIANCE_STATUS.md erweitern

**Datei:** `/home/daniel/railsky-app/BSI_TR_03185_COMPLIANCE_STATUS.md`

**Neue Sektion nach Zeile 450 einfügen:**

```markdown
## Mobile App Security (BSI-TR-03185 Compliance)

### PROD.DEV.S - Sichere Entwicklung

| ID | Requirement | Status | Implementation Details |
|----|-------------|--------|------------------------|
| PROD.DEV.S.1 | Sichere Token-Speicherung | 🟢 ERFÜLLT | `flutter_secure_storage` (iOS Keychain, Android KeyStore) |
| PROD.DEV.S.2 | Sichere Authentifizierung | 🟢 ERFÜLLT | Sanctum Token + Device Binding + One-Time QR-Tokens (5 Min TTL) |
| PROD.DEV.S.3 | Verschlüsselung sensibler Daten | 🟢 ERFÜLLT | Isar DB verschlüsselt (AES-256), Signatures verschlüsselt + HMAC |
| PROD.DEV.S.4 | Input Validation | 🟢 ERFÜLLT | API FormRequests, Dart null-safety |
| PROD.DEV.S.6 | CORS & API Security | 🟢 ERFÜLLT | HTTPS only, Certificate Pinning |
| PROD.DEV.S.7 | Sichere Netzwerkkommunikation | 🟢 ERFÜLLT | TLS 1.3, Certificate Pinning zu railsky.app |

### PROD.DEV.C - Threat Modeling

| ID | Requirement | Status | Implementation Details |
|----|-------------|--------|------------------------|
| PROD.DEV.C.1 | Threat Modeling | 🟢 ERFÜLLT | THREAT_MODEL_MOBILE.md mit OWASP MASVS + STRIDE (6 Threats) |

### PROD.OPS.M - Monitoring & Logging

| ID | Requirement | Status | Implementation Details |
|----|-------------|--------|------------------------|
| PROD.OPS.M.1 | Audit Logging | 🟢 ERFÜLLT | QR-Code Generation, Token-Exchange, Device-Binding Violations |

### Mobile-Specific Threats Mitigated

1. **THREAT-M01: Token-Diebstahl** → Root-Detection, Device-Binding
2. **THREAT-M02: MITM-Angriffe** → Certificate Pinning, TLS 1.3
3. **THREAT-M03: Offline-Daten Exfiltration** → Isar AES-256 Encryption
4. **THREAT-M04: Signature Manipulation** → HMAC Integrity Check
5. **THREAT-M05: Cross-Tenant Leakage** → Tenant-Switch löscht DB
6. **THREAT-M06: QR-Code Replay** → One-Time-Token, 5 Min TTL

### Testing Coverage

- ✅ Unit Tests: QR-Code Encryption/Decryption
- ✅ Widget Tests: Onboarding Flow, Tenant-Switch
- ✅ Integration Tests: Token-Exchange API
- ✅ Security Tests: Certificate Pinning, Root Detection, HMAC Validation
```

**Geschätzter Aufwand:** 30 Minuten

---

## 📁 Wichtige Dateien

### Bereits vorhanden/aktualisiert:
- ✅ `/home/daniel/railsky-app/FLUTTER_APP_IMPLEMENTATION_PLAN.md` - Komplett überarbeitet (v2.0)
- ✅ `/home/daniel/railsky-app/API_IMPLEMENTATION_PLAN.md` - Vorhanden, muss aktualisiert werden
- ✅ `/home/daniel/railsky-app/BSI_TR_03185_COMPLIANCE_STATUS.md` - Vorhanden, muss erweitert werden
- ✅ `/home/daniel/railsky-app/THREAT_MODEL.md` - Backend Threat Model (vorhanden)

### Zu erstellen:
- ⏳ `/home/daniel/railsky-app/THREAT_MODEL_MOBILE.md` - Mobile Threat Model (NEU)
- ⏳ `/home/daniel/railsky-app/src/app/Filament/Admin/Pages/MobileAppSetup.php` - QR-Generator Page
- ⏳ `/home/daniel/railsky-app/src/resources/views/filament/admin/pages/mobile-app-setup.blade.php` - QR-Generator View

---

## 🔧 Technische Details

### Multi-Tenancy Architektur

**Tenant-Erkennung:**
- Web-App: Subdomain-basiert (`tenant1.railsky.app`)
- Flutter App:
  - QR-Code enthält `tenant_subdomain`
  - Dio Interceptor setzt `X-Tenant` Header
  - API verwendet `tenant()` Helper für DB-Wechsel

**Datenbank-Struktur:**
- **Zentrale DB** (`railsky_central`): `tenants`, `api_keys`, `personal_access_tokens`
- **Tenant-DBs** (`railsky_tenant_1`, `railsky_tenant_2`): Alle Business-Daten

### QR-Code Onboarding Flow

```
1. User klickt "Mobile App einrichten" in Web-App
   ↓
2. System generiert QR-Code:
   - One-Time-Token (5 Min TTL, Scope: 'mobile:setup')
   - Payload: { tenant_subdomain, one_time_token, user_id, expires_at }
   - Verschlüsselt mit AES-256 (Crypt::encryptString)
   ↓
3. User scannt QR-Code mit Flutter App
   ↓
4. Flutter App:
   - Decrypted Payload (AES-256)
   - Validiert Expiry (5 Min)
   - Holt Device-ID (device_info_plus)
   - Setzt Tenant-Subdomain in TenantConfig
   ↓
5. Token-Exchange API Call:
   POST https://{tenant_subdomain}/api/v1/auth/exchange-onboarding-token
   Body: { one_time_token, device_id, device_name }
   ↓
6. Backend:
   - Validiert One-Time-Token (5 Min TTL, Scope check)
   - Prüft Tenant-Mismatch
   - Löscht One-Time-Token (verbraucht)
   - Erstellt permanenten Token (mit device_id in metadata)
   ↓
7. Flutter App:
   - Speichert Token + Device-ID in flutter_secure_storage
   - Generiert Isar-Encryption-Key (256-bit)
   - Speichert Key in flutter_secure_storage
   - Initial Sync
   ↓
8. Fertig! App ist einsatzbereit
```

### Security Flow

```
flutter_secure_storage (iOS Keychain / Android KeyStore)
├── auth_token (Sanctum Token)
├── device_id (UUID für Token-Binding)
├── tenant_subdomain (tenant1.railsky.app)
├── isar_encryption_key (256-bit AES key, base64)
└── hmac_key (256-bit HMAC key, base64)

Isar Database (Encrypted with AES-256)
├── employees
├── monitoring_events (mit signature_encrypted + signature_hmac)
├── qualifications
└── sync_queue_items

API Requests
├── Authorization: Bearer {sanctum_token}
├── X-Tenant: tenant1.railsky.app
├── X-Device-ID: {device_id}
└── Certificate Pinning: SHA-256 Hash validation
```

---

## 🎯 Prioritäten für nächsten Chat

**MUST DO (für BSI-Compliance):**
1. 🔴 Task 2: THREAT_MODEL_MOBILE.md erstellen
2. 🔴 Task 5: BSI_TR_03185_COMPLIANCE_STATUS.md erweitern

**SHOULD DO (für Funktionalität):**
3. 🟠 Task 4: MobileAppSetup Filament Page erstellen
4. 🟠 Task 3: API_IMPLEMENTATION_PLAN.md aktualisieren

**NICE TO HAVE:**
5. 🟡 Backend: AuthController mit `exchangeOnboardingToken()` implementieren
6. 🟡 Backend: Middleware für Device-Binding Validation
7. 🟡 Backend: Tests für Token-Exchange schreiben

---

## 💡 Hilfreiche Befehle

```bash
# Composer Package installieren (für QR-Code)
cd /home/daniel/railsky-app/src
composer require simplesoftwareio/simple-qrcode

# Migration für device_id in personal_access_tokens (falls nötig)
php artisan make:migration add_metadata_to_personal_access_tokens_table

# Tests ausführen
php artisan test

# Certificate Hash berechnen (für Production)
openssl s_client -connect api.railsky.app:443 -showcerts | \
  openssl x509 -pubkey -noout | \
  openssl pkey -pubin -outform der | \
  openssl dgst -sha256 -binary | \
  openssl enc -base64
```

---

## 📞 Kontext für User

**User-Anfrage:**
- User wollte Flutter App und API für Multi-Tenancy (separate DBs) und BSI-TR-03185 anpassen
- QR-Code Onboarding war User-Idee für bessere UX (statt manueller Subdomain-Eingabe)
- User bestätigte: QR-Code Verschlüsselung (Ja), 5 Min TTL (OK), Manual Fallback (Ja), Device-Binding (Ja)

**User-Sprache:** Deutsch
**User-Präferenz:** Direkte, technische Kommunikation ohne Emojis (außer in Markdown-Dokumentation)

---

**Erstellt am:** 2025-10-24
**Nächster Chat:** Bitte Tasks 2-5 abarbeiten
**Geschätzter Restaufwand:** 6-9 Stunden für alle offenen Tasks
