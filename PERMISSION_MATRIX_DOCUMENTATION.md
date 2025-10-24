# Dynamische Permission Matrix - Dokumentation

## Übersicht

Das dynamische Permission-Matrix-System ermöglicht es dem Super-Admin, granular zu steuern, welche Module und Features auf welche Filament Resources und Pages zugreifen dürfen. Die Konfiguration erfolgt vollständig über die UI im Super-Admin Panel - **keine Config-Dateien mehr erforderlich**.

## Architektur

### Datenbank-Tabellen

#### `resource_permissions`
Speichert alle entdeckten Filament Resources und Pages:
- `resource_type`: `resource`, `page`, oder `table`
- `resource_class`: Vollqualifizierter Klassenname (z.B. `App\Filament\Admin\Resources\EmployeeResource`)
- `resource_name`: Anzeigename (z.B. "Mitarbeiter")
- `resource_group`: Gruppierung (z.B. "Personalmanagement")
- `is_system_resource`: System-Ressourcen sind immer zugänglich (keine Subscription erforderlich)

#### `module_feature_resource_access`
Matrix: Welches Modul/Feature hat Zugriff auf welche Resource:
- `billable_item_code`: Modul- oder Feature-Code (z.B. `personnel_module`)
- `resource_permission_id`: FK zu `resource_permissions`
- `can_access`: Boolean - Zugriff gewährt/verweigert

### Komponenten

1. **Models**:
   - `App\Models\ResourcePermission`
   - `App\Models\ModuleFeatureResourceAccess`

2. **Service**:
   - `App\Services\SubscriptionAccessService`
   - Neue Methoden: `canAccessResourceByClass()`, `getAccessibleResources()`

3. **Trait**:
   - `App\Filament\Concerns\HasSubscriptionAccess`
   - Nutzt jetzt die dynamische Permission Matrix

4. **Command**:
   - `php artisan resources:discover` - Entdeckt alle Filament Resources/Pages automatisch

5. **Observer**:
   - `App\Observers\ModuleFeatureResourceAccessObserver` - Löscht Cache bei Änderungen

6. **Super-Admin UI**:
   - `App\Filament\SuperAdmin\Pages\PermissionMatrix` - Interaktive Matrix-Ansicht

## Workflow für Super-Admin

### 1. Resources entdecken

Beim ersten Start oder nach Hinzufügen neuer Resources:

```bash
php artisan resources:discover
```

Oder über die UI: **Super-Admin → Permission Matrix → "Refresh Resources"**

Dies scannt automatisch:
- Alle Filament Resources in `app/Filament/Admin/Resources/`
- Alle Filament Pages in `app/Filament/Admin/Pages/`

### 2. Permission Matrix konfigurieren

Navigiere zu: **Super-Admin → System Settings → Permission Matrix**

Die Matrix zeigt:
- **Zeilen**: Alle Resources/Pages (gruppiert nach `resource_group`)
- **Spalten**: Alle Module und Features
- **Checkboxen**: Zugriff gewähren (✓) oder verweigern ( )

#### Einzelne Permission setzen
- Klicke auf Checkbox um Zugriff zu gewähren/entziehen
- Änderung wird sofort gespeichert
- Cache wird automatisch geleert

#### Bulk-Operationen pro Modul
- **"Grant All"**: Gibt dem Modul/Feature Zugriff auf alle Resources
- **"Revoke All"**: Entzieht alle Zugriffe für dieses Modul/Feature

### 3. System-Resources

Resources mit dem Badge **"System"** sind:
- Immer zugänglich (keine Subscription erforderlich)
- Können nicht in der Matrix konfiguriert werden
- Beispiele: TenantUserResource, DesignThemeResource, Marketplace

Definiert in: `App\Console\Commands\DiscoverResources::isSystemResource()`

## Workflow für Entwickler

### Neue Resource hinzufügen

1. **Resource erstellen** (wie gewohnt):
```bash
php artisan make:filament-resource Employee --panel=admin
```

2. **HasSubscriptionAccess Trait hinzufügen**:
```php
use App\Filament\Concerns\HasSubscriptionAccess;

class EmployeeResource extends Resource
{
    use HasSubscriptionAccess;

    // Keine weiteren Properties erforderlich!
    // Zugriffskontrolle erfolgt über Permission Matrix
}
```

3. **Resources neu entdecken**:
```bash
php artisan resources:discover
```

4. **Super-Admin konfiguriert Zugriff** über Permission Matrix UI

### Migration von alter Config zu neuer Matrix

**Alt** (statisch in Config):
```php
// config/resource_subscriptions.php
'EmployeeResource' => [
    'module' => 'personnel_module',
    'feature' => null,
],
```

**Neu** (dynamisch in DB):
1. Resources automatisch entdecken: `php artisan resources:discover`
2. Super-Admin öffnet Permission Matrix
3. Aktiviert Checkbox bei: `personnel_module` × `EmployeeResource`

**Hinweis**: Die alten Properties `$requiredModule` und `$requiredFeature` sind noch supported (Legacy), werden aber ignoriert wenn die Permission Matrix aktiviert ist.

## Zugriffsprüfung - Technische Details

### Automatische Prüfung (via Trait)

Wenn eine Resource das `HasSubscriptionAccess` Trait nutzt:

```php
// Wird automatisch aufgerufen
EmployeeResource::canAccess()
→ SubscriptionAccessService::canAccessResourceByClass($tenant, 'App\Filament\Admin\Resources\EmployeeResource')
→ Prüft Permission Matrix in DB
→ Result wird 5 Minuten gecacht
```

### Manuelle Prüfung

Im Controller/Service:

```php
use App\Services\SubscriptionAccessService;

$service = app(SubscriptionAccessService::class);

// Prüfe Zugriff auf spezifische Resource
if ($service->canAccessResourceByClass($tenant, EmployeeResource::class)) {
    // Zugriff erlaubt
}

// Hole alle zugänglichen Resources
$accessibleResources = $service->getAccessibleResources($tenant);
// Returns: ['App\Filament\Admin\Resources\EmployeeResource', ...]
```

## Cache-Management

### Automatisches Cache-Löschen

Cache wird automatisch geleert bei:
- ✅ Änderung in Permission Matrix (Observer)
- ✅ Subscription-Änderung (Observer)
- ✅ Module/Feature Buchung/Kündigung

### Manuelles Cache-Löschen

```php
// Für einen Tenant
$tenant->clearSubscriptionCache();

// Oder über Service
$service = app(SubscriptionAccessService::class);
$service->clearTenantCache($tenant);
```

### Cache-Keys

```
tenant_{id}_resource_access_{resourceClass}  // Zugriff auf spezifische Resource
tenant_{id}_accessible_resources            // Liste aller zugänglichen Resources
tenant_{id}_module_{code}                  // Hat Modul
tenant_{id}_feature_{code}                 // Hat Feature
```

**TTL**: 5 Minuten

## Artisan Commands

### Resources entdecken

```bash
# Standard-Scan (update existing)
php artisan resources:discover

# Fresh start (löscht alle und scannt neu)
php artisan resources:discover --fresh
```

**Ausgabe**:
```
Discovering Filament Resources and Pages...
  ✅ Discovered: Mitarbeiter (EmployeeResource)
  ✅ Discovered: Qualifikation (QualificationResource)
  ✅ Discovered: Marketplace (Page)

✅ Discovery complete!
📊 New resources: 38
🔄 Updated resources: 0
📝 Total in database: 38
```

## Beispiel-Szenario

### Szenario: Training Management Feature

1. **Super-Admin erstellt BillableItem**:
   - Code: `training_management`
   - Type: `feature`
   - Requires Module: `personnel_module`
   - Price: €15/month

2. **Entwickler erstellt neue Resources**:
   ```bash
   php artisan make:filament-resource TrainingPlan --panel=admin
   php artisan make:filament-resource TrainingSession --panel=admin
   ```

3. **Resources entdecken**:
   ```bash
   php artisan resources:discover
   ```

4. **Super-Admin konfiguriert Zugriff**:
   - Öffnet Permission Matrix
   - Aktiviert Checkboxen:
     - `training_management` × `TrainingPlanResource` ✓
     - `training_management` × `TrainingSessionResource` ✓

5. **Tenant bucht Feature**:
   - Navigiert zu Marketplace
   - Klickt "Subscribe" bei Training Management
   - Checkout via Stripe

6. **Zugriff ist sofort aktiv**:
   - TrainingPlanResource erscheint in Navigation
   - TrainingSessionResource erscheint in Navigation
   - Zugriffsprüfungen passieren automatisch

## Troubleshooting

### Resource erscheint nicht in Permission Matrix

**Lösung**:
```bash
php artisan resources:discover --fresh
```

### Permission-Änderung wird nicht übernommen

**Lösung**: Cache manuell leeren
```bash
php artisan cache:clear
```

Oder in Tinker:
```php
$tenant = App\Models\Tenant::find(1);
$tenant->clearSubscriptionCache();
```

### Navigation-Item verschwindet nicht nach Zugriffsentzug

**Ursachen**:
1. Resource ist als "System Resource" markiert
2. Cache ist noch nicht abgelaufen (5 Min)
3. User ist im SuperAdmin Panel (bypassed alle Checks)

**Lösung**: Warte 5 Minuten oder lösche Cache

### Resource hat falschen Namen/Gruppe

**Lösung**: Resource-Klasse anpassen und neu entdecken

```php
class EmployeeResource extends Resource
{
    protected static ?string $navigationLabel = 'Mitarbeiter';
    protected static ?string $navigationGroup = 'Personalmanagement';
}
```

```bash
php artisan resources:discover
```

## Performance

### Optimierungen

- ✅ **5 Min Cache** für alle Access-Checks
- ✅ **Observer** für automatisches Cache-Löschen
- ✅ **Indexierte Queries** auf `billable_item_code` und `resource_permission_id`

### Expected Load

- **Discovery Command**: ~2-3 Sekunden für 50 Resources
- **Permission Check**: <5ms (mit Cache), ~50ms (ohne Cache)
- **Matrix UI**: ~200ms Ladezeit für 10 Module × 50 Resources

## Migration von altem System

### Schritt 1: Migrieren

```bash
# Migrationen laufen
php artisan migrate

# Resources entdecken
php artisan resources:discover
```

### Schritt 2: Config zu DB übertragen

Für jedes Mapping in `config/resource_subscriptions.php`:

```php
// Alt
'EmployeeResource' => [
    'module' => 'personnel_module',
    'feature' => null,
],
```

Im Super-Admin Panel:
1. Permission Matrix öffnen
2. Finde `EmployeeResource` (Zeile)
3. Finde `personnel_module` (Spalte)
4. Aktiviere Checkbox

Oder via Tinker:
```php
use App\Models\ModuleFeatureResourceAccess;
use App\Models\ResourcePermission;

$resource = ResourcePermission::where('resource_class', 'App\Filament\Admin\Resources\EmployeeResource')->first();

ModuleFeatureResourceAccess::grant('personnel_module', $resource->id);
```

### Schritt 3: Config-Datei entfernen (optional)

```bash
rm config/resource_subscriptions.php
```

**Hinweis**: Die alte Config wird nicht mehr verwendet, kann aber als Backup behalten werden.

## Sicherheit

### Wichtige Punkte

1. **Super-Admin Panel** bypassed alle Subscription-Checks
2. **System Resources** sind immer zugänglich
3. **Keine direkte DB-Manipulation** durch Tenants möglich
4. **Cache-Keys sind tenant-spezifisch** - keine Cross-Tenant-Leaks

### Permission-Hierarchie

```
1. Parent::canAccess() = false → DENY
2. SuperAdmin Panel (*/super-admin/*) → ALLOW
3. !Auth::check() → DENY
4. !$tenant → DENY
5. is_system_resource = true → ALLOW
6. Permission Matrix Check → ALLOW/DENY based on DB
```

## Best Practices

### Für Super-Admins

✅ **DO**:
- Regelmäßig `resources:discover` nach Code-Updates ausführen
- System-Resources bewusst setzen (nur Core-Funktionalität)
- Bulk-Operations für Module nutzen (schneller als einzeln)

❌ **DON'T**:
- Alle Resources als "System" markieren (umgeht Billing)
- Permission Matrix ohne Backup ändern

### Für Entwickler

✅ **DO**:
- Immer `HasSubscriptionAccess` Trait verwenden
- Sinnvolle `navigationGroup` setzen (bessere Matrix-Übersicht)
- Nach neuen Resources: `resources:discover` ausführen

❌ **DON'T**:
- Hardcoded Subscription-Checks in Resources
- `$requiredModule`/`$requiredFeature` Properties verwenden (Legacy)
- Cache manuell manipulieren

## API-Referenz

### SubscriptionAccessService

```php
// Check if tenant can access a resource by class name
canAccessResourceByClass(Tenant $tenant, string $resourceClass): bool

// Get all resources tenant can access
getAccessibleResources(Tenant $tenant): array

// Clear all caches for a tenant
clearTenantCache(Tenant $tenant): void

// LEGACY: Check by module/feature codes
canAccessResource(Tenant $tenant, ?string $module, ?string $feature): bool
```

### ResourcePermission Model

```php
// Scopes
ResourcePermission::resources()      // Only Resources
ResourcePermission::pages()          // Only Pages
ResourcePermission::tables()         // Only Tables
ResourcePermission::systemResources()     // System-only
ResourcePermission::subscriptionBased()   // Non-system

// Methods
$resource->hasAccess(string $itemCode): bool
$resource->getAccessibleByItemCodes(): array
```

### ModuleFeatureResourceAccess Model

```php
// Static methods
ModuleFeatureResourceAccess::grant(string $itemCode, int $resourceId): self
ModuleFeatureResourceAccess::deny(string $itemCode, int $resourceId): self
ModuleFeatureResourceAccess::revoke(string $itemCode, int $resourceId): bool

// Scopes
ModuleFeatureResourceAccess::granted()
ModuleFeatureResourceAccess::denied()
ModuleFeatureResourceAccess::forItem(string $itemCode)
```

## Weiterführende Informationen

- **CLAUDE.md**: Subscription & Billing System Overview
- **app/Services/SubscriptionAccessService.php**: Complete Service Implementation
- **app/Filament/SuperAdmin/Pages/PermissionMatrix.php**: Matrix UI Logic
- **app/Console/Commands/DiscoverResources.php**: Discovery Logic
