# Übersetzungsmanagement UI - Implementierungsplan (Erweiterte Features)

## Übersicht

Erweiterung des **bereits vorhandenen** Übersetzungssystems um fehlende Features für vollständige Verwaltung aller Übersetzungen in RailSky.

**Status**: Basis-System bereits implementiert (Migration, Model, Filament Resource)

**Noch zu implementieren**: Service Layer, Helper-Funktionen, Commands, Import/Export-Logik, DB-Schema-Sync

## Bereits implementiert ✅

### Datenmodell
- ✅ Migration: `2025_09_19_075613_create_translations_table.php`
- ✅ Tabelle: `translations` (id, key, locale, value, group, context, notes, placeholders, is_html, is_system)
- ✅ Model: `App\Models\Translation` mit `getTranslation()`, `setTranslation()`

### Filament Resource (Super-Admin)
- ✅ `TranslationResource` vollständig implementiert
- ✅ CRUD-Formulare mit allen Feldern
- ✅ Tabellen-Ansicht mit Filtern (locale, group, is_html, is_system, missing_translations)
- ✅ Actions: Create Missing Locales, Export Key, Delete
- ✅ Bulk Actions: Change Group, Mark System, Delete
- ✅ 13 vordefinierte Gruppen (general, auth, users, tenants, permissions, billing, infrastructure, personnel, reports, notifications, validation, emails, api)
- ✅ Pages: ListTranslations, CreateTranslation, EditTranslation

## Noch zu implementieren ❌

### 1. TranslationService (zentrale Business-Logik)
### 2. Helper-Funktionen (vereinfachte Nutzung)
### 3. Artisan Commands (CLI-Tools)
### 4. Import/Export-Logik (funktional machen)
### 5. DB-Schema & Enumeration Sync
### 6. Cache-Management

## Implementierungsphasen

---

## Phase 1: TranslationService mit Cache (3-4 Stunden)

### Datei: `app/Services/TranslationService.php`

```php
<?php

namespace App\Services;

use App\Models\Translation;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Arr;

class TranslationService
{
    /**
     * Cache TTL in Sekunden (1 Stunde)
     */
    protected int $cacheTtl = 3600;

    /**
     * Get translation for a key and locale (mit Cache)
     */
    public function get(string $key, string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        $cacheKey = "translation.{$locale}.{$key}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($key, $locale) {
            return Translation::where('key', $key)
                ->where('locale', $locale)
                ->value('value');
        });
    }

    /**
     * Set translation for a key and locale
     */
    public function set(string $key, string $locale, string $value, string $group = 'general'): Translation
    {
        $translation = Translation::updateOrCreate(
            ['key' => $key, 'locale' => $locale],
            ['value' => $value, 'group' => $group]
        );

        // Clear cache
        Cache::forget("translation.{$locale}.{$key}");

        return $translation;
    }

    /**
     * Import translations from Laravel language files
     */
    public function importFromLaravelFiles(string $locale): array
    {
        $basePath = lang_path($locale);

        if (!File::isDirectory($basePath)) {
            throw new \Exception("Language directory not found: {$basePath}");
        }

        $imported = 0;
        $updated = 0;
        $failed = 0;
        $errors = [];

        $files = File::allFiles($basePath);

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $namespace = $file->getFilenameWithoutExtension();
            $translations = include $file->getPathname();

            $result = $this->importArray($translations, $namespace, $locale);

            $imported += $result['imported'];
            $updated += $result['updated'];
            $failed += $result['failed'];
            $errors = array_merge($errors, $result['errors']);
        }

        return compact('imported', 'updated', 'failed', 'errors');
    }

    /**
     * Recursively import array of translations
     */
    protected function importArray(array $translations, string $prefix, string $locale, string $group = 'general'): array
    {
        $imported = 0;
        $updated = 0;
        $failed = 0;
        $errors = [];

        foreach ($translations as $key => $value) {
            $fullKey = $prefix ? "{$prefix}.{$key}" : $key;

            if (is_array($value)) {
                // Recursive call for nested arrays
                $result = $this->importArray($value, $fullKey, $locale, $group);
                $imported += $result['imported'];
                $updated += $result['updated'];
                $failed += $result['failed'];
                $errors = array_merge($errors, $result['errors']);
            } else {
                try {
                    $existing = Translation::where('key', $fullKey)
                        ->where('locale', $locale)
                        ->first();

                    if ($existing) {
                        if ($existing->value !== $value) {
                            $existing->update(['value' => $value]);
                            $updated++;
                        }
                    } else {
                        Translation::create([
                            'key' => $fullKey,
                            'locale' => $locale,
                            'value' => $value,
                            'group' => $group,
                            'is_system' => true,
                        ]);
                        $imported++;
                    }

                    // Clear cache
                    Cache::forget("translation.{$locale}.{$fullKey}");
                } catch (\Exception $e) {
                    $failed++;
                    $errors[] = "Failed to import {$fullKey}: " . $e->getMessage();
                }
            }
        }

        return compact('imported', 'updated', 'failed', 'errors');
    }

    /**
     * Export translations to Laravel language file
     */
    public function exportToLaravelFile(string $locale, string $namespace): void
    {
        $translations = Translation::where('locale', $locale)
            ->where('key', 'like', "{$namespace}.%")
            ->get();

        $array = [];

        foreach ($translations as $translation) {
            // Remove namespace prefix
            $keyWithoutNamespace = substr($translation->key, strlen($namespace) + 1);

            // Convert dot notation to nested array
            Arr::set($array, $keyWithoutNamespace, $translation->value);
        }

        // Write to file
        $filePath = lang_path("{$locale}/{$namespace}.php");

        // Ensure directory exists
        File::ensureDirectoryExists(dirname($filePath));

        $content = "<?php\n\nreturn " . var_export($array, true) . ";\n";

        File::put($filePath, $content);
    }

    /**
     * Sync database table and column names from database schema
     */
    public function syncDatabaseSchema(): array
    {
        $imported = 0;
        $updated = 0;

        // Get all tables
        $tables = \DB::select('SELECT tablename FROM pg_tables WHERE schemaname = \'public\'');

        foreach ($tables as $table) {
            $tableName = $table->tablename;

            // Skip system tables
            if (in_array($tableName, ['migrations', 'password_reset_tokens', 'sessions', 'cache', 'jobs', 'failed_jobs', 'translations'])) {
                continue;
            }

            // Import table name for both locales
            foreach (['de', 'en'] as $locale) {
                $key = "tables.{$tableName}";
                $existing = Translation::where('key', $key)->where('locale', $locale)->exists();

                if (!$existing) {
                    Translation::create([
                        'key' => $key,
                        'locale' => $locale,
                        'value' => str($tableName)->replace('_', ' ')->title()->value(),
                        'group' => 'database_tables',
                        'is_system' => true,
                    ]);
                    $imported++;
                }
            }

            // Get columns for this table
            $columns = \DB::select("SELECT column_name FROM information_schema.columns WHERE table_name = '{$tableName}' AND table_schema = 'public'");

            foreach ($columns as $column) {
                $columnName = $column->column_name;

                // Skip standard columns
                if (in_array($columnName, ['id', 'created_at', 'updated_at', 'deleted_at', 'tenant_id'])) {
                    continue;
                }

                // Import column name for both locales
                foreach (['de', 'en'] as $locale) {
                    $key = "columns.{$tableName}.{$columnName}";
                    $existing = Translation::where('key', $key)->where('locale', $locale)->exists();

                    if (!$existing) {
                        Translation::create([
                            'key' => $key,
                            'locale' => $locale,
                            'value' => str($columnName)->replace('_', ' ')->title()->value(),
                            'group' => 'database_columns',
                            'is_system' => true,
                        ]);
                        $imported++;
                    }
                }
            }
        }

        return compact('imported', 'updated');
    }

    /**
     * Sync enumeration values from lookup tables
     */
    public function syncEnumerations(): array
    {
        $imported = 0;
        $updated = 0;

        // Get all enumeration lookup tables (ending with _types, _statuses, etc.)
        $tables = \DB::select('SELECT tablename FROM pg_tables WHERE schemaname = \'public\' AND (tablename LIKE \'%_types\' OR tablename LIKE \'%_statuses\' OR tablename LIKE \'%_categories\')');

        foreach ($tables as $table) {
            $tableName = $table->tablename;

            // Check if table has code column
            $hasCode = \DB::select("SELECT column_name FROM information_schema.columns WHERE table_name = '{$tableName}' AND column_name = 'code'");

            if (empty($hasCode)) {
                continue;
            }

            // Get all enum values
            $enumValues = \DB::select("SELECT code, name_de, name_en FROM {$tableName}");

            foreach ($enumValues as $enum) {
                $code = $enum->code;

                // Import for German
                $keyDe = "enums.{$tableName}.{$code}";
                $existingDe = Translation::where('key', $keyDe)->where('locale', 'de')->first();

                if (!$existingDe) {
                    Translation::create([
                        'key' => $keyDe,
                        'locale' => 'de',
                        'value' => $enum->name_de ?? str($code)->replace('_', ' ')->title()->value(),
                        'group' => 'enumerations',
                        'is_system' => true,
                    ]);
                    $imported++;
                } elseif (!empty($enum->name_de) && $existingDe->value !== $enum->name_de) {
                    $existingDe->update(['value' => $enum->name_de]);
                    $updated++;
                }

                // Import for English
                $keyEn = "enums.{$tableName}.{$code}";
                $existingEn = Translation::where('key', $keyEn)->where('locale', 'en')->first();

                if (!$existingEn) {
                    Translation::create([
                        'key' => $keyEn,
                        'locale' => 'en',
                        'value' => $enum->name_en ?? str($code)->replace('_', ' ')->title()->value(),
                        'group' => 'enumerations',
                        'is_system' => true,
                    ]);
                    $imported++;
                } elseif (!empty($enum->name_en) && $existingEn->value !== $enum->name_en) {
                    $existingEn->update(['value' => $enum->name_en]);
                    $updated++;
                }
            }
        }

        return compact('imported', 'updated');
    }

    /**
     * Clear all translation caches
     */
    public function clearCache(): void
    {
        Cache::flush();
    }

    /**
     * Get missing translations for a locale
     */
    public function getMissingTranslations(string $locale): array
    {
        $allKeys = Translation::select('key')->distinct()->pluck('key');
        $existingKeys = Translation::where('locale', $locale)->pluck('key');

        return $allKeys->diff($existingKeys)->values()->toArray();
    }
}
```

### Testing:
```bash
php artisan tinker

$service = app(\App\Services\TranslationService::class);

# Test get/set
$service->set('test.hello', 'de', 'Hallo Welt');
$service->get('test.hello', 'de'); // "Hallo Welt"

# Test cache
Cache::has('translation.de.test.hello'); // true
```

---

## Phase 2: Helper-Funktionen (1 Stunde)

### Datei: `app/helpers.php`

```php
<?php

if (!function_exists('trans_db')) {
    /**
     * Translate from database
     */
    function trans_db(string $key, string $default = null, string $locale = null): string
    {
        $service = app(\App\Services\TranslationService::class);
        $translation = $service->get($key, $locale);
        return $translation ?? $default ?? $key;
    }
}

if (!function_exists('trans_table')) {
    /**
     * Translate database table name
     */
    function trans_table(string $tableName, string $locale = null): string
    {
        return trans_db("tables.{$tableName}", str($tableName)->replace('_', ' ')->title()->value(), $locale);
    }
}

if (!function_exists('trans_column')) {
    /**
     * Translate database column name
     */
    function trans_column(string $tableName, string $columnName, string $locale = null): string
    {
        return trans_db("columns.{$tableName}.{$columnName}", str($columnName)->replace('_', ' ')->title()->value(), $locale);
    }
}

if (!function_exists('trans_enum')) {
    /**
     * Translate enumeration value
     */
    function trans_enum(string $tableName, string $code, string $locale = null): string
    {
        return trans_db("enums.{$tableName}.{$code}", str($code)->replace('_', ' ')->title()->value(), $locale);
    }
}
```

### Registrierung in `composer.json`:

```json
"autoload": {
    "psr-4": {
        "App\\": "app/",
        "Database\\Factories\\": "database/factories/",
        "Database\\Seeders\\": "database/seeders/"
    },
    "files": [
        "app/helpers.php"
    ]
}
```

### Commands ausführen:
```bash
composer dump-autoload
```

### Testing:
```bash
php artisan tinker

trans_table('employees'); // "Employees"
trans_column('employees', 'first_name'); // "First Name"
trans_enum('employee_statuses', 'active'); // "Active"
```

---

## Phase 3: Artisan Commands (1-2 Stunden)

### Datei: `app/Console/Commands/TranslationImportCommand.php`

```php
<?php

namespace App\Console\Commands;

use App\Services\TranslationService;
use Illuminate\Console\Command;

class TranslationImportCommand extends Command
{
    protected $signature = 'translations:import {locale=de} {--group=general}';

    protected $description = 'Import translations from Laravel language files';

    public function handle(TranslationService $service): int
    {
        $locale = $this->argument('locale');
        $group = $this->option('group');

        $this->info("Importing translations for locale: {$locale}");

        try {
            $result = $service->importFromLaravelFiles($locale);

            $this->info("Import completed:");
            $this->line("  ✅ Imported: {$result['imported']}");
            $this->line("  🔄 Updated: {$result['updated']}");
            $this->line("  ❌ Failed: {$result['failed']}");

            if (!empty($result['errors'])) {
                $this->error("Errors:");
                foreach ($result['errors'] as $error) {
                    $this->line("  - {$error}");
                }
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Import failed: " . $e->getMessage());
            return self::FAILURE;
        }
    }
}
```

### Datei: `app/Console/Commands/TranslationSyncCommand.php`

```php
<?php

namespace App\Console\Commands;

use App\Services\TranslationService;
use Illuminate\Console\Command;

class TranslationSyncCommand extends Command
{
    protected $signature = 'translations:sync {--schema} {--enums} {--all}';

    protected $description = 'Sync database schema and enumerations to translation system';

    public function handle(TranslationService $service): int
    {
        $syncSchema = $this->option('schema') || $this->option('all');
        $syncEnums = $this->option('enums') || $this->option('all');

        if (!$syncSchema && !$syncEnums) {
            $this->error("Please specify at least one option: --schema, --enums, or --all");
            return self::FAILURE;
        }

        if ($syncSchema) {
            $this->info("🔄 Syncing database schema...");

            $result = $service->syncDatabaseSchema();

            $this->info("✅ Schema sync completed:");
            $this->line("  Imported: {$result['imported']}");
            $this->line("  Updated: {$result['updated']}");
        }

        if ($syncEnums) {
            $this->info("🔄 Syncing enumerations...");

            $result = $service->syncEnumerations();

            $this->info("✅ Enumeration sync completed:");
            $this->line("  Imported: {$result['imported']}");
            $this->line("  Updated: {$result['updated']}");
        }

        $this->info("🎉 Sync completed successfully!");

        return self::SUCCESS;
    }
}
```

### Datei: `app/Console/Commands/TranslationExportCommand.php`

```php
<?php

namespace App\Console\Commands;

use App\Services\TranslationService;
use Illuminate\Console\Command;

class TranslationExportCommand extends Command
{
    protected $signature = 'translations:export {locale} {namespace=railsky}';

    protected $description = 'Export translations to Laravel language file';

    public function handle(TranslationService $service): int
    {
        $locale = $this->argument('locale');
        $namespace = $this->argument('namespace');

        $this->info("Exporting translations for locale: {$locale}, namespace: {$namespace}");

        try {
            $service->exportToLaravelFile($locale, $namespace);

            $filePath = lang_path("{$locale}/{$namespace}.php");
            $this->info("✅ Exported to: {$filePath}");

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Export failed: " . $e->getMessage());
            return self::FAILURE;
        }
    }
}
```

### Testing:
```bash
# Import from Laravel files
php artisan translations:import de

# Sync database schema and enums
php artisan translations:sync --all

# Export to Laravel file
php artisan translations:export de railsky
```

---

## Phase 4: Import/Export-Funktionalität im Resource (2-3 Stunden)

### Aktualisierung: `TranslationResource.php` (Header Actions)

**Ersetze die Platzhalter-Actions in `headerActions()` mit funktionaler Logik:**

```php
// In TranslationResource::table() -> headerActions()

Actions\Action::make('import_translations')
    ->label(__('railsky.actions.import_translations'))
    ->icon('heroicon-o-arrow-up-tray')
    ->color('success')
    ->form([
        Forms\Components\Select::make('source')
            ->label('Import Source')
            ->required()
            ->options([
                'laravel' => 'Laravel Language Files',
                'schema' => 'Database Schema',
                'enums' => 'Enumerations',
            ])
            ->default('laravel')
            ->reactive(),

        Forms\Components\Select::make('locale')
            ->label('Locale')
            ->options(['de' => 'German', 'en' => 'English'])
            ->default('de')
            ->visible(fn ($get) => $get('source') === 'laravel'),
    ])
    ->action(function (array $data) {
        $service = app(\App\Services\TranslationService::class);

        try {
            if ($data['source'] === 'laravel') {
                $result = $service->importFromLaravelFiles($data['locale']);
                $message = "Imported: {$result['imported']}, Updated: {$result['updated']}, Failed: {$result['failed']}";
            } elseif ($data['source'] === 'schema') {
                $result = $service->syncDatabaseSchema();
                $message = "Imported: {$result['imported']}, Updated: {$result['updated']}";
            } elseif ($data['source'] === 'enums') {
                $result = $service->syncEnumerations();
                $message = "Imported: {$result['imported']}, Updated: {$result['updated']}";
            }

            Notification::make()
                ->title('Import Successful')
                ->body($message)
                ->success()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Import Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }),

Actions\Action::make('export_all')
    ->label(__('railsky.actions.export_all'))
    ->icon('heroicon-o-arrow-down-tray')
    ->color('primary')
    ->form([
        Forms\Components\Select::make('locale')
            ->label('Locale')
            ->required()
            ->options([
                'de' => 'German',
                'en' => 'English',
            ])
            ->default('de'),

        Forms\Components\TextInput::make('namespace')
            ->label('Namespace')
            ->helperText('File name (e.g., "railsky" for lang/de/railsky.php)')
            ->default('railsky')
            ->required(),
    ])
    ->action(function (array $data) {
        $service = app(\App\Services\TranslationService::class);

        try {
            $service->exportToLaravelFile($data['locale'], $data['namespace']);

            Notification::make()
                ->title('Export Successful')
                ->body("Exported to lang/{$data['locale']}/{$data['namespace']}.php")
                ->success()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Export Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }),
```

---

## Phase 5: Cache-Management & Observer (1-2 Stunden)

### Datei: `app/Observers/TranslationObserver.php`

```php
<?php

namespace App\Observers;

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;

class TranslationObserver
{
    /**
     * Handle the Translation "created" event.
     */
    public function created(Translation $translation): void
    {
        $this->clearCache($translation);
    }

    /**
     * Handle the Translation "updated" event.
     */
    public function updated(Translation $translation): void
    {
        $this->clearCache($translation);
    }

    /**
     * Handle the Translation "deleted" event.
     */
    public function deleted(Translation $translation): void
    {
        $this->clearCache($translation);
    }

    /**
     * Clear cache for translation
     */
    protected function clearCache(Translation $translation): void
    {
        Cache::forget("translation.{$translation->locale}.{$translation->key}");
    }
}
```

### Registrierung in `app/Providers/AppServiceProvider.php`:

```php
use App\Models\Translation;
use App\Observers\TranslationObserver;

public function boot(): void
{
    Translation::observe(TranslationObserver::class);
}
```

### Testing:
```bash
php artisan tinker

# Create translation
$t = Translation::create(['key' => 'test.cache', 'locale' => 'de', 'value' => 'Test']);

# Check cache is cleared
Cache::has('translation.de.test.cache'); // false

# Use helper
trans_db('test.cache', null, 'de'); // "Test"

# Check cache is created
Cache::has('translation.de.test.cache'); // true

# Update translation
$t->update(['value' => 'Test Updated']);

# Check cache is cleared again
Cache::has('translation.de.test.cache'); // false
```

---

## Phase 6: Integration in bestehende Resources (2-3 Stunden)

### Beispiel: `EmployeeResource.php`

**Vorher:**
```php
Forms\Components\TextInput::make('first_name')
    ->label('First Name')
    ->required(),
```

**Nachher:**
```php
Forms\Components\TextInput::make('first_name')
    ->label(trans_column('employees', 'first_name'))
    ->required(),
```

### Beispiel: Navigation Label

**Vorher:**
```php
protected static ?string $navigationLabel = 'Employees';
```

**Nachher:**
```php
public static function getNavigationLabel(): string
{
    return trans_table('employees');
}
```

### Beispiel: Enum-Übersetzung

**Vorher:**
```php
Forms\Components\Select::make('status')
    ->options(\DB::table('employee_statuses')->pluck('name_de', 'code'))
```

**Nachher:**
```php
Forms\Components\Select::make('status')
    ->options(function () {
        $statuses = \DB::table('employee_statuses')->pluck('code');
        return $statuses->mapWithKeys(function ($code) {
            return [$code => trans_enum('employee_statuses', $code)];
        });
    })
```

### Automatisierung mit Command

Erstelle optional einen Command, der alle Resources durchgeht und Helper-Funktionen vorschlägt:

```bash
php artisan translations:suggest-integration
```

---

## Phase 7: Live-Übersetzungs-Modus für Tenant-Admins (3-4 Stunden)

### Konzept

Tenant-Admins können einen **Live-Translation-Mode** aktivieren, der:
- Alle übersetzten Texte im Frontend **inline editierbar** macht
- Änderungen **sofort speichert** (AJAX/Livewire)
- Übersetzungen **nur für den eigenen Tenant** anpasst (tenant-spezifische Overrides)
- Globale System-Übersetzungen **nicht überschreibt**, sondern tenant-spezifische Kopien erstellt

### Datenmodell-Erweiterung

#### Migration: `add_tenant_id_to_translations_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('translations', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->onDelete('cascade');
            $table->index(['tenant_id', 'key', 'locale']);
        });

        // Bestehende Übersetzungen haben tenant_id = NULL (= globale System-Übersetzungen)
    }

    public function down(): void
    {
        Schema::table('translations', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropColumn('tenant_id');
        });
    }
};
```

### Service-Erweiterung: `TranslationService.php`

```php
/**
 * Get translation with tenant override support
 */
public function get(string $key, string $locale = null, int $tenantId = null): ?string
{
    $locale = $locale ?? app()->getLocale();
    $tenantId = $tenantId ?? auth()->user()?->tenant_id;

    $cacheKey = "translation.{$tenantId}.{$locale}.{$key}";

    return Cache::remember($cacheKey, $this->cacheTtl, function () use ($key, $locale, $tenantId) {
        // First: Try tenant-specific translation
        if ($tenantId) {
            $tenantTranslation = Translation::where('key', $key)
                ->where('locale', $locale)
                ->where('tenant_id', $tenantId)
                ->value('value');

            if ($tenantTranslation) {
                return $tenantTranslation;
            }
        }

        // Fallback: Use global system translation
        return Translation::where('key', $key)
            ->where('locale', $locale)
            ->whereNull('tenant_id')
            ->value('value');
    });
}

/**
 * Set tenant-specific translation override
 */
public function setTenantOverride(string $key, string $locale, string $value, int $tenantId): Translation
{
    $translation = Translation::updateOrCreate(
        [
            'key' => $key,
            'locale' => $locale,
            'tenant_id' => $tenantId,
        ],
        [
            'value' => $value,
            'group' => 'tenant_overrides',
            'is_system' => false,
        ]
    );

    // Clear cache for this tenant
    Cache::forget("translation.{$tenantId}.{$locale}.{$key}");

    return $translation;
}

/**
 * Delete tenant-specific override (fallback to global)
 */
public function deleteTenantOverride(string $key, string $locale, int $tenantId): bool
{
    $deleted = Translation::where('key', $key)
        ->where('locale', $locale)
        ->where('tenant_id', $tenantId)
        ->delete();

    if ($deleted) {
        Cache::forget("translation.{$tenantId}.{$locale}.{$key}");
    }

    return $deleted > 0;
}
```

### Tenant Model Erweiterung

```php
// In app/Models/Tenant.php

/**
 * Check if live translation mode is enabled
 */
public function hasLiveTranslationMode(): bool
{
    return $this->settings['live_translation_mode'] ?? false;
}

/**
 * Enable/disable live translation mode
 */
public function setLiveTranslationMode(bool $enabled): void
{
    $settings = $this->settings ?? [];
    $settings['live_translation_mode'] = $enabled;
    $this->update(['settings' => $settings]);
}
```

### Middleware: `InjectLiveTranslationMode.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class InjectLiveTranslationMode
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if (!$user || !$user->tenant) {
            return $next($request);
        }

        // Check if user is tenant admin AND live mode is enabled
        $isLiveModeEnabled = $user->tenant->hasLiveTranslationMode() &&
                             $user->hasRole('tenant_admin');

        // Share with all views
        View::share('liveTranslationMode', $isLiveModeEnabled);

        return $next($request);
    }
}
```

**Registrierung in `bootstrap/app.php`:**

```php
$middleware->web(append: [
    \App\Http\Middleware\InjectLiveTranslationMode::class,
]);
```

### Helper-Funktion Anpassung

```php
// In app/helpers.php

if (!function_exists('trans_db')) {
    /**
     * Translate from database with live-edit support
     */
    function trans_db(string $key, string $default = null, string $locale = null): string
    {
        $service = app(\App\Services\TranslationService::class);
        $tenantId = auth()->user()?->tenant_id;
        $translation = $service->get($key, $locale, $tenantId);

        $value = $translation ?? $default ?? $key;

        // Wrap with live-edit markup if enabled
        if (view()->shared('liveTranslationMode', false)) {
            return view('components.live-translation', [
                'key' => $key,
                'value' => $value,
                'locale' => $locale ?? app()->getLocale(),
            ])->render();
        }

        return $value;
    }
}
```

### Blade Component: `resources/views/components/live-translation.blade.php`

```blade
<span
    class="live-translation-editable"
    data-translation-key="{{ $key }}"
    data-translation-locale="{{ $locale }}"
    contenteditable="true"
    style="background: rgba(59, 130, 246, 0.1); border: 1px dashed rgba(59, 130, 246, 0.5); padding: 2px 4px; cursor: text;"
    title="Live-Übersetzung (Klicken zum Bearbeiten)"
>{{ $value }}</span>
```

### JavaScript für Live-Editing

**Datei: `resources/js/live-translation.js`**

```javascript
document.addEventListener('DOMContentLoaded', function() {
    const editableElements = document.querySelectorAll('.live-translation-editable');

    editableElements.forEach(element => {
        let originalValue = element.textContent;
        let saveTimeout = null;

        // Highlight on hover
        element.addEventListener('mouseenter', function() {
            this.style.background = 'rgba(59, 130, 246, 0.2)';
        });

        element.addEventListener('mouseleave', function() {
            this.style.background = 'rgba(59, 130, 246, 0.1)';
        });

        // Auto-save on blur or after 2 seconds of inactivity
        element.addEventListener('input', function() {
            clearTimeout(saveTimeout);

            saveTimeout = setTimeout(() => {
                saveLiveTranslation(element);
            }, 2000); // Auto-save after 2 seconds
        });

        element.addEventListener('blur', function() {
            clearTimeout(saveTimeout);

            if (originalValue !== element.textContent) {
                saveLiveTranslation(element);
            }
        });

        // Prevent line breaks
        element.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                element.blur(); // Save on Enter
            }
        });
    });

    function saveLiveTranslation(element) {
        const key = element.dataset.translationKey;
        const locale = element.dataset.translationLocale;
        const value = element.textContent;

        // Show saving indicator
        element.style.background = 'rgba(251, 191, 36, 0.2)'; // Yellow = saving

        fetch('/admin/translations/live-update', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ key, locale, value }),
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success indicator
                element.style.background = 'rgba(34, 197, 94, 0.2)'; // Green = saved

                setTimeout(() => {
                    element.style.background = 'rgba(59, 130, 246, 0.1)'; // Back to normal
                }, 1000);

                // Update original value
                element.textContent = value;
            } else {
                // Show error
                element.style.background = 'rgba(239, 68, 68, 0.2)'; // Red = error
                alert('Fehler beim Speichern: ' + (data.message || 'Unbekannter Fehler'));
            }
        })
        .catch(error => {
            element.style.background = 'rgba(239, 68, 68, 0.2)'; // Red = error
            console.error('Save failed:', error);
            alert('Fehler beim Speichern der Übersetzung');
        });
    }
});
```

**Einbinden in `resources/views/filament/admin/layouts/app.blade.php`:**

```blade
@if($liveTranslationMode ?? false)
    <script src="{{ asset('js/live-translation.js') }}"></script>
@endif
```

### API-Endpoint: `LiveTranslationController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LiveTranslationController extends Controller
{
    public function __construct(
        protected TranslationService $translationService
    ) {}

    public function update(Request $request)
    {
        // Validate that user is tenant admin
        if (!auth()->user()->hasRole('tenant_admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Only tenant admins can edit translations',
            ], 403);
        }

        // Validate request
        $validator = Validator::make($request->all(), [
            'key' => 'required|string|max:255',
            'locale' => 'required|string|size:2',
            'value' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $tenantId = auth()->user()->tenant_id;

            $this->translationService->setTenantOverride(
                $request->key,
                $request->locale,
                $request->value,
                $tenantId
            );

            return response()->json([
                'success' => true,
                'message' => 'Translation saved successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
```

**Route registrieren in `routes/web.php`:**

```php
Route::middleware(['auth', 'tenant'])->prefix('admin')->group(function () {
    Route::post('/translations/live-update', [\App\Http\Controllers\Admin\LiveTranslationController::class, 'update']);
});
```

### Toggle-Button in Admin Panel

**Datei: `app/Filament/Admin/Pages/TenantSettings.php` (erweitern)**

```php
// In form schema hinzufügen:

Forms\Components\Section::make('Übersetzungen')
    ->schema([
        Forms\Components\Toggle::make('settings.live_translation_mode')
            ->label('Live-Übersetzungs-Modus')
            ->helperText('Ermöglicht Tenant-Admins, Übersetzungen direkt im Frontend zu bearbeiten')
            ->reactive()
            ->afterStateUpdated(function ($state) {
                auth()->user()->tenant->setLiveTranslationMode($state);

                Notification::make()
                    ->title($state ? 'Live-Modus aktiviert' : 'Live-Modus deaktiviert')
                    ->body($state
                        ? 'Sie können jetzt Übersetzungen direkt im Frontend bearbeiten. Klicken Sie einfach auf einen Text.'
                        : 'Live-Übersetzungs-Modus wurde deaktiviert.')
                    ->success()
                    ->send();
            }),

        Forms\Components\Placeholder::make('live_translation_help')
            ->label('')
            ->content(new \Illuminate\Support\HtmlString('
                <div class="text-sm text-gray-600">
                    <strong>Hinweis:</strong> Im Live-Modus können Sie Texte direkt im Frontend bearbeiten.
                    Ihre Änderungen überschreiben die System-Übersetzungen nur für Ihren Tenant.
                    <br><br>
                    <strong>So funktioniert es:</strong>
                    <ol>
                        <li>Aktivieren Sie den Live-Modus</li>
                        <li>Navigieren Sie zur gewünschten Seite</li>
                        <li>Klicken Sie auf einen hervorgehobenen Text</li>
                        <li>Bearbeiten Sie den Text direkt</li>
                        <li>Änderungen werden automatisch nach 2 Sekunden gespeichert</li>
                    </ol>
                </div>
            '))
            ->visible(fn ($get) => $get('settings.live_translation_mode')),
    ])
    ->collapsible(),
```

### Visual Indicator (Persistent Badge)

**In Layout-Datei (`app.blade.php`):**

```blade
@if($liveTranslationMode ?? false)
    <div style="position: fixed; bottom: 20px; right: 20px; z-index: 9999;">
        <div style="background: #3b82f6; color: white; padding: 12px 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 10px;">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
            </svg>
            <strong>Live-Übersetzungs-Modus aktiv</strong>
            <button
                onclick="window.location.href='/admin/settings'"
                style="background: rgba(255,255,255,0.2); border: none; color: white; padding: 4px 12px; border-radius: 4px; cursor: pointer; font-size: 12px;"
            >
                Deaktivieren
            </button>
        </div>
    </div>
@endif
```

### Testing

```bash
# 1. Migration ausführen
php artisan migrate

# 2. Als Tenant-Admin einloggen

# 3. Zu Settings navigieren

# 4. Live-Translation-Mode aktivieren

# 5. Zu einer beliebigen Seite navigieren

# 6. Auf einen Text klicken und bearbeiten

# 7. Warten (2 Sekunden) oder Enter drücken

# 8. Prüfen in DB:
php artisan tinker
Translation::where('tenant_id', 1)->get();

# 9. Cache prüfen:
Cache::get('translation.1.de.menu.employees');

# 10. Seite neu laden → geänderte Übersetzung sollte sichtbar sein
```

---

## Phase 8: Dokumentation (1 Stunde)

### README erstellen: `docs/TRANSLATION_SYSTEM.md`

```markdown
# Übersetzungssystem

## Übersicht

RailSky verwendet ein datenbankbasiertes Übersetzungssystem, das es Super-Admins ermöglicht, alle UI-Texte, Tabellen-/Spaltennamen und Enumeration-Werte zentral zu verwalten.

## Verfügbare Sprachen

- 🇩🇪 Deutsch (Standard)
- 🇬🇧 Englisch

## Helper-Funktionen

### `trans_db(string $key, string $default = null, string $locale = null): string`

Übersetzt einen beliebigen Key aus der Datenbank.

```php
trans_db('menu.employees', 'Employees'); // "Mitarbeiter"
trans_db('menu.employees', 'Employees', 'en'); // "Employees"
```

### `trans_table(string $tableName, string $locale = null): string`

Übersetzt einen Tabellennamen.

```php
trans_table('employees'); // "Mitarbeiter"
trans_table('medical_examinations'); // "Medizinische Untersuchungen"
```

### `trans_column(string $tableName, string $columnName, string $locale = null): string`

Übersetzt einen Spaltennamen.

```php
trans_column('employees', 'first_name'); // "Vorname"
trans_column('employees', 'date_of_birth'); // "Geburtsdatum"
```

### `trans_enum(string $tableName, string $code, string $locale = null): string`

Übersetzt einen Enumeration-Wert.

```php
trans_enum('employee_statuses', 'active'); // "Aktiv"
trans_enum('employee_function_types', 'driver'); // "Triebfahrzeugführer"
```

## Artisan Commands

### Import aus Laravel Language Files

```bash
php artisan translations:import de
php artisan translations:import en
```

### Sync Database Schema

```bash
php artisan translations:sync --schema
```

### Sync Enumerations

```bash
php artisan translations:sync --enums
```

### Sync All

```bash
php artisan translations:sync --all
```

### Export zu Laravel Language File

```bash
php artisan translations:export de railsky
```

## Filament Resource

Super-Admins können Übersetzungen über das Super-Admin Panel verwalten:

1. Navigiere zu "Translations"
2. Suche nach Key, Locale oder Group
3. Erstelle neue Übersetzungen oder bearbeite bestehende
4. Nutze Bulk Actions für Gruppen-Änderungen
5. Importiere/Exportiere Übersetzungen

## Cache

Übersetzungen werden für 1 Stunde gecacht. Bei Änderungen wird der Cache automatisch gelöscht (Observer).

Manuell Cache leeren:

```bash
php artisan cache:clear
```

## Best Practices

1. **Immer Helper-Funktionen verwenden** für datenbankbasierte Übersetzungen
2. **Nie direkt `trans()` verwenden** für Datenbank-Elemente
3. **Regelmäßig syncen** mit `translations:sync --all`
4. **System-Übersetzungen** nicht löschen (`is_system = true`)
5. **Gruppen korrekt zuweisen** für bessere Organisation

## Key-Namenskonventionen

- UI: `menu.employees`, `form.save`, `notification.success`
- Tables: `tables.employees`, `tables.medical_examinations`
- Columns: `columns.employees.first_name`, `columns.employees.status`
- Enums: `enums.employee_statuses.active`, `enums.employee_function_types.driver`
```

---

## Geschätzter Zeitaufwand (Gesamt)

| Phase | Beschreibung | Stunden |
|-------|-------------|---------|
| 1 | TranslationService mit Cache | 3-4 |
| 2 | Helper-Funktionen | 1 |
| 3 | Artisan Commands | 1-2 |
| 4 | Import/Export im Resource | 2-3 |
| 5 | Cache-Management & Observer | 1-2 |
| 6 | Integration in Resources | 2-3 |
| 7 | Live-Übersetzungs-Modus (Tenant-Admin) | 3-4 |
| 8 | Dokumentation | 1 |
| **TOTAL** | | **14-20 Stunden** |

## Testing-Checkliste

Nach jeder Phase:

- [ ] **Phase 1**: TranslationService get/set/import/export/sync testen
- [ ] **Phase 2**: Helper-Funktionen in Tinker testen
- [ ] **Phase 3**: Commands ausführen und Output prüfen
- [ ] **Phase 4**: Import/Export über UI testen
- [ ] **Phase 5**: Cache-Clearing bei CRUD-Operationen prüfen
- [ ] **Phase 6**: Resource-Labels in verschiedenen Locales prüfen
- [ ] **Phase 7**: Live-Modus aktivieren, Texte bearbeiten, tenant_id-Spalte prüfen
- [ ] **Phase 8**: Dokumentation durchlesen und validieren

## Erfolgs-Kriterien

✅ System erfolgreich implementiert, wenn:

1. Alle Helper-Funktionen funktionieren (`trans_db`, `trans_table`, `trans_column`, `trans_enum`)
2. Import/Export von Laravel-Files funktioniert
3. DB-Schema & Enumerations können gesynct werden
4. Cache wird automatisch bei Änderungen geleert
5. Super-Admin kann Übersetzungen über UI verwalten
6. Mindestens 3 Resources verwenden die Helper-Funktionen
7. Alle Commands funktionieren ohne Fehler
8. **Tenant-Admin kann Live-Modus aktivieren und Texte direkt im Frontend bearbeiten**
9. **Tenant-spezifische Übersetzungen überschreiben globale Übersetzungen korrekt**
10. **Visual Indicator zeigt Live-Modus-Status an**

## Optionale Erweiterungen (später)

- CSV/JSON Import/Export
- Translation-Review-Workflow
- Missing-Translation-Reports per E-Mail
- API-Endpoints für externe Übersetzungstools
- Versionierung von Übersetzungen
- Automatische Übersetzung mit DeepL/Google Translate API
