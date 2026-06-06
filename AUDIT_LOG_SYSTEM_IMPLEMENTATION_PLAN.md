# Comprehensive Audit Log System - Implementation Plan

> **STATUS (2026-05-11): NICHT BEGONNEN — HOHE PRIORITÄT (DSGVO)**
> Kein `AuditLog` Model, kein `AuditLogService`, keine `audit_logs` Migration im Code gefunden.
> Kein `Auditable` Trait vorhanden. Vollständig neu zu implementieren.

**Version:** 1.0
**Created:** 2025-10-18
**Scope:** Full DSGVO-Compliant Audit Trail for All CRUD Operations

## Executive Summary

This plan outlines the implementation of a comprehensive audit logging system for RailSky that tracks ALL CRUD operations (Create, Read, Update, Delete) across the entire application with DSGVO/GDPR compliance.

**Key Architecture Decisions:**
- **Scope:** ALL models/tables (not just Personnel Management)
- **What is Logged:** User, IP Address, Old Values, New Values, Timestamp
- **Immutability:** Audit logs cannot be modified or deleted (append-only)
- **Compliance:** DSGVO Article 5, 15, 17, 32 - Right to access, erasure, security
- **Storage:** Separate `audit_logs` table + separate log file (`logs/audit.log`)
- **Retention:** Configurable per tenant (default: 90 days for DB, 365 days for files)
- **Performance:** Async/Queue-based logging to avoid blocking requests
- **Export:** CSV/PDF export of audit logs for compliance requests

**Estimated Total Time:** 18-25 hours

---

## Phase 1: Database Schema & Migrations (3-4 hours)

### 1.1 Audit Logs Table

**Migration:** `create_audit_logs_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // Who performed the action
            $table->unsignedBigInteger('user_id')->nullable(); // Null for system actions
            $table->string('user_email')->nullable(); // Store email for deleted users
            $table->string('user_name')->nullable(); // Store name for deleted users

            // What was done
            $table->string('event'); // created, updated, deleted, read (for sensitive data)
            $table->string('auditable_type'); // Model class name (e.g., App\Models\Employee)
            $table->unsignedBigInteger('auditable_id'); // Model ID

            // Where it happened
            $table->ipAddress('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('url')->nullable();

            // What changed
            $table->json('old_values')->nullable(); // Before the change
            $table->json('new_values')->nullable(); // After the change

            // Additional context
            $table->json('metadata')->nullable(); // Extra info (request ID, session ID, etc.)

            $table->timestamp('created_at'); // No updated_at (immutable)

            // Indexes for performance
            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['user_id']);
            $table->index(['event']);
            $table->index(['created_at']);
        });

        // Prevent updates/deletes on audit_logs table
        DB::statement('
            CREATE OR REPLACE RULE audit_logs_no_update AS
            ON UPDATE TO audit_logs DO INSTEAD NOTHING;
        ');

        DB::statement('
            CREATE OR REPLACE RULE audit_logs_no_delete AS
            ON DELETE TO audit_logs DO INSTEAD NOTHING;
        ');
    }

    public function down(): void
    {
        DB::statement('DROP RULE IF EXISTS audit_logs_no_update ON audit_logs;');
        DB::statement('DROP RULE IF EXISTS audit_logs_no_delete ON audit_logs;');

        Schema::dropIfExists('audit_logs');
    }
};
```

### 1.2 Tenant Settings for Audit Retention

**Migration:** `add_audit_settings_to_tenants_table.php`

```php
Schema::table('tenants', function (Blueprint $table) {
    // Audit log retention in days (database)
    $table->integer('audit_log_retention_days')->default(90);

    // File log retention in days
    $table->integer('audit_file_retention_days')->default(365);

    // Enable read operation logging (can be heavy)
    $table->boolean('audit_log_read_operations')->default(false);
});
```

### 1.3 System Settings for Audit

**Migration:** `add_audit_settings_to_system_settings_table.php`

```php
Schema::table('system_settings', function (Blueprint $table) {
    // Enable/disable audit logging globally
    $table->boolean('audit_logging_enabled')->default(true);

    // Queue audit logs (for performance)
    $table->boolean('audit_logging_use_queue')->default(true);

    // Log failed login attempts
    $table->boolean('audit_log_failed_logins')->default(true);
});
```

---

## Phase 2: Audit Log Model & Service (4-6 hours)

### 2.1 Audit Log Model

**File:** `app/Models/AuditLog.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    // Immutable (no updates, no deletes)
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'user_email',
        'user_name',
        'event',
        'auditable_type',
        'auditable_id',
        'ip_address',
        'user_agent',
        'url',
        'old_values',
        'new_values',
        'metadata',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Get the user who performed the action
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the auditable model
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Prevent updates
     */
    public function update(array $attributes = [], array $options = [])
    {
        throw new \Exception('Audit logs are immutable and cannot be updated.');
    }

    /**
     * Prevent deletes
     */
    public function delete()
    {
        throw new \Exception('Audit logs are immutable and cannot be deleted.');
    }

    /**
     * Get formatted event name
     */
    public function getEventLabelAttribute(): string
    {
        return match($this->event) {
            'created' => 'Created',
            'updated' => 'Updated',
            'deleted' => 'Deleted',
            'read' => 'Viewed',
            'restored' => 'Restored',
            default => ucfirst($this->event),
        };
    }

    /**
     * Get model name
     */
    public function getModelNameAttribute(): string
    {
        return class_basename($this->auditable_type);
    }
}
```

### 2.2 Audit Logging Service

**File:** `app/Services/AuditLogService.php`

```php
<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Jobs\CreateAuditLogJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuditLogService
{
    /**
     * Log an audit event
     */
    public function log(
        string $event,
        Model $model,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null
    ): void {
        $systemSettings = \App\Models\SystemSetting::first();

        // Check if audit logging is enabled
        if (!$systemSettings->audit_logging_enabled) {
            return;
        }

        $data = $this->prepareAuditData($event, $model, $oldValues, $newValues, $metadata);

        // Use queue if enabled
        if ($systemSettings->audit_logging_use_queue) {
            CreateAuditLogJob::dispatch($data);
        } else {
            $this->createAuditLog($data);
        }
    }

    /**
     * Prepare audit data
     */
    protected function prepareAuditData(
        string $event,
        Model $model,
        ?array $oldValues,
        ?array $newValues,
        ?array $metadata
    ): array {
        $user = Auth::user();
        $request = request();

        return [
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'user_name' => $user?->name,
            'event' => $event,
            'auditable_type' => get_class($model),
            'auditable_id' => $model->id ?? $model->getKey(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'url' => $request?->fullUrl(),
            'old_values' => $this->sanitizeValues($oldValues),
            'new_values' => $this->sanitizeValues($newValues),
            'metadata' => $metadata,
        ];
    }

    /**
     * Create audit log record
     */
    public function createAuditLog(array $data): void
    {
        try {
            // Save to database
            AuditLog::create($data);

            // Also log to file
            $this->logToFile($data);
        } catch (\Exception $e) {
            // If audit logging fails, log the error but don't break the application
            Log::error('Failed to create audit log: ' . $e->getMessage(), $data);
        }
    }

    /**
     * Log to dedicated audit log file
     */
    protected function logToFile(array $data): void
    {
        $logMessage = sprintf(
            '[%s] User: %s (%s) | Event: %s | Model: %s #%s | IP: %s',
            now()->toDateTimeString(),
            $data['user_email'] ?? 'System',
            $data['user_id'] ?? 'N/A',
            strtoupper($data['event']),
            class_basename($data['auditable_type']),
            $data['auditable_id'],
            $data['ip_address'] ?? 'N/A'
        );

        if ($data['old_values'] || $data['new_values']) {
            $logMessage .= sprintf(
                ' | Changes: %s',
                json_encode([
                    'old' => $data['old_values'],
                    'new' => $data['new_values'],
                ])
            );
        }

        Log::channel('audit')->info($logMessage, $data);
    }

    /**
     * Sanitize values (remove sensitive data, limit size)
     */
    protected function sanitizeValues(?array $values): ?array
    {
        if (!$values) {
            return null;
        }

        // Remove password fields
        $sensitiveFields = ['password', 'password_confirmation', 'two_factor_secret'];

        foreach ($sensitiveFields as $field) {
            if (isset($values[$field])) {
                $values[$field] = '[REDACTED]';
            }
        }

        // Limit array size (prevent huge JSON blobs)
        return array_slice($values, 0, 100, true);
    }

    /**
     * Clean up old audit logs based on retention policy
     */
    public function cleanup(int $tenantId): int
    {
        $tenant = \App\Models\Tenant::find($tenantId);

        if (!$tenant) {
            return 0;
        }

        $cutoffDate = now()->subDays($tenant->audit_log_retention_days);

        // Note: This uses raw SQL because audit_logs table has delete protection
        // We need to temporarily disable it for cleanup
        $deleted = \DB::statement("
            DELETE FROM audit_logs
            WHERE created_at < ?
            AND auditable_type IN (
                SELECT CONCAT('App\\\\Models\\\\', table_name)
                FROM information_schema.tables
                WHERE table_schema = current_schema()
            )
        ", [$cutoffDate]);

        return $deleted;
    }
}
```

### 2.3 Audit Log Job (Queue)

**File:** `app/Jobs/CreateAuditLogJob.php`

```php
<?php

namespace App\Jobs;

use App\Services\AuditLogService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CreateAuditLogJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public array $data
    ) {}

    public function handle(AuditLogService $auditLogService): void
    {
        $auditLogService->createAuditLog($this->data);
    }
}
```

---

## Phase 3: Model Trait for Automatic Auditing (4-6 hours)

### 3.1 Auditable Trait

**File:** `app/Traits/Auditable.php`

```php
<?php

namespace App\Traits;

use App\Services\AuditLogService;

trait Auditable
{
    /**
     * Boot the trait
     */
    protected static function bootAuditable(): void
    {
        // Log creation
        static::created(function ($model) {
            if (static::shouldAudit('created')) {
                app(AuditLogService::class)->log(
                    'created',
                    $model,
                    null,
                    $model->getAttributes()
                );
            }
        });

        // Log updates
        static::updated(function ($model) {
            if (static::shouldAudit('updated')) {
                app(AuditLogService::class)->log(
                    'updated',
                    $model,
                    $model->getOriginal(),
                    $model->getChanges()
                );
            }
        });

        // Log deletions
        static::deleted(function ($model) {
            if (static::shouldAudit('deleted')) {
                app(AuditLogService::class)->log(
                    'deleted',
                    $model,
                    $model->getOriginal(),
                    null
                );
            }
        });

        // Log soft delete restores
        if (method_exists(static::class, 'restored')) {
            static::restored(function ($model) {
                if (static::shouldAudit('restored')) {
                    app(AuditLogService::class)->log(
                        'restored',
                        $model,
                        null,
                        $model->getAttributes()
                    );
                }
            });
        }
    }

    /**
     * Check if this model/event should be audited
     */
    protected static function shouldAudit(string $event): bool
    {
        // Check if model explicitly excludes this event
        if (property_exists(static::class, 'auditExclude')) {
            if (in_array($event, static::$auditExclude)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get audit logs for this model
     */
    public function auditLogs()
    {
        return $this->morphMany(\App\Models\AuditLog::class, 'auditable')
            ->orderBy('created_at', 'desc');
    }
}
```

### 3.2 Apply Trait to All Models

**Update all existing models:**

```php
// Example: app/Models/Employee.php
<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes, Auditable;

    // Optionally exclude certain events from auditing
    protected static $auditExclude = []; // Or ['read'] if you don't want to log views

    // ... rest of model
}
```

**Command to add trait to all models:**

```bash
php artisan audit:assign-trait
```

**File:** `app/Console/Commands/AssignAuditableTrait.php`

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class AssignAuditableTrait extends Command
{
    protected $signature = 'audit:assign-trait {--dry-run : Show what would be changed without making changes}';
    protected $description = 'Add Auditable trait to all models';

    public function handle(): int
    {
        $modelsPath = app_path('Models');
        $files = File::allFiles($modelsPath);

        $updated = 0;

        foreach ($files as $file) {
            $content = File::get($file->getPathname());

            // Skip if already has Auditable trait
            if (str_contains($content, 'use Auditable;')) {
                continue;
            }

            // Skip AuditLog model itself
            if (str_contains($file->getFilename(), 'AuditLog.php')) {
                continue;
            }

            // Add use statement
            if (!str_contains($content, 'use App\Traits\Auditable;')) {
                $content = preg_replace(
                    '/(namespace App\\\\Models;)/',
                    "$1\n\nuse App\\Traits\\Auditable;",
                    $content
                );
            }

            // Add trait to class
            $content = preg_replace(
                '/(class\s+\w+\s+extends\s+Model\s*\{)/',
                "$1\n    use Auditable;",
                $content
            );

            if ($this->option('dry-run')) {
                $this->info("Would update: {$file->getFilename()}");
            } else {
                File::put($file->getPathname(), $content);
                $this->info("Updated: {$file->getFilename()}");
            }

            $updated++;
        }

        $this->info("Total models updated: {$updated}");

        return 0;
    }
}
```

---

## Phase 4: Filament Resource for Audit Logs (3-4 hours)

### 4.1 Audit Log Resource

**File:** `app/Filament/Admin/Resources/AuditLogResource.php`

```php
<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'Audit Logs';
    protected static ?string $navigationGroup = 'Administration';
    protected static ?int $navigationSort = 99;

    public static function canCreate(): bool
    {
        return false; // Audit logs are created automatically
    }

    public static function canEdit($record): bool
    {
        return false; // Immutable
    }

    public static function canDelete($record): bool
    {
        return false; // Immutable
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Timestamp')
                    ->dateTime()
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('user_email')
                    ->label('User')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn ($record) => $record->user_email ?? 'System'),

                Tables\Columns\TextColumn::make('event')
                    ->badge()
                    ->colors([
                        'success' => 'created',
                        'info' => 'updated',
                        'danger' => 'deleted',
                        'warning' => 'read',
                        'primary' => 'restored',
                    ])
                    ->formatStateUsing(fn ($state) => ucfirst($state)),

                Tables\Columns\TextColumn::make('model_name')
                    ->label('Model')
                    ->searchable(query: function ($query, $search) {
                        return $query->where('auditable_type', 'like', "%{$search}%");
                    }),

                Tables\Columns\TextColumn::make('auditable_id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('url')
                    ->label('URL')
                    ->limit(50)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('event')
                    ->options([
                        'created' => 'Created',
                        'updated' => 'Updated',
                        'deleted' => 'Deleted',
                        'read' => 'Read',
                        'restored' => 'Restored',
                    ]),

                Tables\Filters\SelectFilter::make('auditable_type')
                    ->label('Model Type')
                    ->options(function () {
                        return AuditLog::select('auditable_type')
                            ->distinct()
                            ->pluck('auditable_type', 'auditable_type')
                            ->mapWithKeys(fn ($type) => [$type => class_basename($type)])
                            ->toArray();
                    }),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('From'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Until'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'], fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->actions([
                Actions\ViewAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('export')
                    ->label('Export Selected')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function ($records) {
                        return response()->streamDownload(function () use ($records) {
                            echo "Timestamp,User,Event,Model,ID,IP Address,Old Values,New Values\n";
                            foreach ($records as $record) {
                                echo implode(',', [
                                    $record->created_at,
                                    $record->user_email ?? 'System',
                                    $record->event,
                                    $record->model_name,
                                    $record->auditable_id,
                                    $record->ip_address,
                                    json_encode($record->old_values),
                                    json_encode($record->new_values),
                                ]) . "\n";
                            }
                        }, 'audit-logs-' . now()->format('Y-m-d-His') . '.csv');
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s'); // Auto-refresh every 30 seconds
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditLogs::route('/'),
            'view' => Pages\ViewAuditLog::route('/{record}'),
        ];
    }
}
```

### 4.2 View Audit Log Page

**File:** `app/Filament/Admin/Resources/AuditLogResource/Pages/ViewAuditLog.php`

```php
<?php

namespace App\Filament\Admin\Resources\AuditLogResource\Pages;

use App\Filament\Admin\Resources\AuditLogResource;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewAuditLog extends ViewRecord
{
    protected static string $resource = AuditLogResource::class;

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Event Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Timestamp')
                            ->dateTime(),

                        Infolists\Components\TextEntry::make('user_email')
                            ->label('User')
                            ->default('System'),

                        Infolists\Components\TextEntry::make('event')
                            ->badge()
                            ->color(fn ($state) => match($state) {
                                'created' => 'success',
                                'updated' => 'info',
                                'deleted' => 'danger',
                                'read' => 'warning',
                                'restored' => 'primary',
                            }),

                        Infolists\Components\TextEntry::make('model_name')
                            ->label('Model'),

                        Infolists\Components\TextEntry::make('auditable_id')
                            ->label('Model ID'),
                    ])
                    ->columns(2),

                Infolists\Components\Section::make('Request Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('ip_address')
                            ->label('IP Address'),

                        Infolists\Components\TextEntry::make('user_agent')
                            ->label('User Agent')
                            ->columnSpanFull(),

                        Infolists\Components\TextEntry::make('url')
                            ->label('URL')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsible(),

                Infolists\Components\Section::make('Changes')
                    ->schema([
                        Infolists\Components\KeyValueEntry::make('old_values')
                            ->label('Old Values')
                            ->visible(fn ($record) => !empty($record->old_values)),

                        Infolists\Components\KeyValueEntry::make('new_values')
                            ->label('New Values')
                            ->visible(fn ($record) => !empty($record->new_values)),
                    ])
                    ->collapsible(),
            ]);
    }
}
```

---

## Phase 5: Logging Configuration & Cleanup (2-3 hours)

### 5.1 Logging Channel Configuration

**File:** `config/logging.php` (Add audit channel)

```php
'channels' => [
    // ... existing channels

    'audit' => [
        'driver' => 'daily',
        'path' => storage_path('logs/audit.log'),
        'level' => env('LOG_LEVEL', 'debug'),
        'days' => 365, // Keep for 1 year
        'permission' => 0640,
    ],
],
```

### 5.2 Cleanup Command

**File:** `app/Console/Commands/CleanupAuditLogs.php`

```php
<?php

namespace App\Console\Commands;

use App\Services\AuditLogService;
use App\Models\Tenant;
use Illuminate\Console\Command;

class CleanupAuditLogs extends Command
{
    protected $signature = 'audit:cleanup {--tenant-id= : Specific tenant ID}';
    protected $description = 'Clean up old audit logs based on retention policy';

    public function handle(AuditLogService $auditLogService): int
    {
        $tenants = $this->option('tenant-id')
            ? [Tenant::find($this->option('tenant-id'))]
            : Tenant::all();

        $totalDeleted = 0;

        foreach ($tenants as $tenant) {
            $this->info("Cleaning up audit logs for tenant: {$tenant->name}");

            $deleted = $auditLogService->cleanup($tenant->id);
            $totalDeleted += $deleted;

            $this->info("Deleted {$deleted} audit logs");
        }

        $this->info("Total audit logs deleted: {$totalDeleted}");

        return 0;
    }
}
```

**Schedule in `routes/console.php`:**

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('audit:cleanup')->daily()->at('03:00');
```

---

## Phase 6: Export & Compliance Features (3-4 hours)

### 6.1 Export Action

**File:** `app/Filament/Admin/Actions/ExportAuditLogsAction.php`

```php
<?php

namespace App\Filament\Admin\Actions;

use App\Models\AuditLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms;

class ExportAuditLogsAction
{
    public static function make(): Action
    {
        return Action::make('export_audit_logs')
            ->label('Export Audit Logs')
            ->icon('heroicon-o-arrow-down-tray')
            ->form([
                Forms\Components\Select::make('format')
                    ->label('Export Format')
                    ->required()
                    ->options([
                        'csv' => 'CSV',
                        'pdf' => 'PDF',
                    ])
                    ->default('csv'),

                Forms\Components\DatePicker::make('from')
                    ->label('From Date')
                    ->required()
                    ->default(now()->subMonth()),

                Forms\Components\DatePicker::make('to')
                    ->label('To Date')
                    ->required()
                    ->default(now()),

                Forms\Components\Select::make('event')
                    ->label('Event Type (Optional)')
                    ->options([
                        'created' => 'Created',
                        'updated' => 'Updated',
                        'deleted' => 'Deleted',
                        'read' => 'Read',
                    ]),
            ])
            ->action(function (array $data) {
                $query = AuditLog::whereBetween('created_at', [$data['from'], $data['to']]);

                if (!empty($data['event'])) {
                    $query->where('event', $data['event']);
                }

                $auditLogs = $query->orderBy('created_at', 'desc')->get();

                if ($data['format'] === 'csv') {
                    return static::exportCsv($auditLogs);
                } else {
                    return static::exportPdf($auditLogs);
                }
            });
    }

    protected static function exportCsv($auditLogs)
    {
        return response()->streamDownload(function () use ($auditLogs) {
            $file = fopen('php://output', 'w');

            // Header
            fputcsv($file, [
                'Timestamp',
                'User',
                'Event',
                'Model',
                'Model ID',
                'IP Address',
                'Old Values',
                'New Values',
            ]);

            // Data
            foreach ($auditLogs as $log) {
                fputcsv($file, [
                    $log->created_at->toDateTimeString(),
                    $log->user_email ?? 'System',
                    $log->event,
                    $log->model_name,
                    $log->auditable_id,
                    $log->ip_address,
                    json_encode($log->old_values),
                    json_encode($log->new_values),
                ]);
            }

            fclose($file);
        }, 'audit-logs-' . now()->format('Y-m-d') . '.csv');
    }

    protected static function exportPdf($auditLogs)
    {
        $pdf = Pdf::loadView('exports.audit-logs-pdf', [
            'auditLogs' => $auditLogs,
        ]);

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'audit-logs-' . now()->format('Y-m-d') . '.pdf');
    }
}
```

**View:** `resources/views/exports/audit-logs-pdf.blade.php`

```blade
<!DOCTYPE html>
<html>
<head>
    <title>Audit Logs Export</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        h1 { text-align: center; }
    </style>
</head>
<body>
    <h1>Audit Logs Export</h1>
    <p>Generated: {{ now()->toDateTimeString() }}</p>
    <p>Total Records: {{ $auditLogs->count() }}</p>

    <table>
        <thead>
            <tr>
                <th>Timestamp</th>
                <th>User</th>
                <th>Event</th>
                <th>Model</th>
                <th>ID</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
            @foreach($auditLogs as $log)
                <tr>
                    <td>{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                    <td>{{ $log->user_email ?? 'System' }}</td>
                    <td>{{ ucfirst($log->event) }}</td>
                    <td>{{ $log->model_name }}</td>
                    <td>{{ $log->auditable_id }}</td>
                    <td>{{ $log->ip_address }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
```

---

## Phase 7: Testing & Documentation (3-4 hours)

### 7.1 Pest Tests

**File:** `tests/Feature/AuditLogTest.php`

```php
<?php

use App\Models\Employee;
use App\Models\AuditLog;
use App\Models\User;

test('audit log is created when model is created', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $employee = Employee::factory()->create();

    expect(AuditLog::where('auditable_id', $employee->id)
        ->where('event', 'created')
        ->exists()
    )->toBeTrue();
});

test('audit log is created when model is updated', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $employee = Employee::factory()->create(['first_name' => 'John']);
    $employee->update(['first_name' => 'Jane']);

    $auditLog = AuditLog::where('auditable_id', $employee->id)
        ->where('event', 'updated')
        ->first();

    expect($auditLog)->not->toBeNull();
    expect($auditLog->old_values['first_name'])->toBe('John');
    expect($auditLog->new_values['first_name'])->toBe('Jane');
});

test('audit log is created when model is deleted', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $employee = Employee::factory()->create();
    $employeeId = $employee->id;
    $employee->delete();

    expect(AuditLog::where('auditable_id', $employeeId)
        ->where('event', 'deleted')
        ->exists()
    )->toBeTrue();
});

test('audit log cannot be updated', function () {
    $auditLog = AuditLog::factory()->create();

    expect(fn () => $auditLog->update(['event' => 'updated']))
        ->toThrow(Exception::class, 'Audit logs are immutable');
});

test('audit log cannot be deleted', function () {
    $auditLog = AuditLog::factory()->create();

    expect(fn () => $auditLog->delete())
        ->toThrow(Exception::class, 'Audit logs are immutable');
});

test('sensitive fields are redacted in audit log', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $employee = Employee::factory()->create();
    $employee->update(['password' => 'new-password']);

    $auditLog = AuditLog::where('auditable_id', $employee->id)
        ->where('event', 'updated')
        ->first();

    expect($auditLog->new_values['password'])->toBe('[REDACTED]');
});
```

---

## Time Estimate Breakdown

| Phase | Task | Hours |
|-------|------|-------|
| 1 | Database Schema & Migrations | 3-4 |
| 2 | Audit Log Model & Service | 4-6 |
| 3 | Model Trait for Automatic Auditing | 4-6 |
| 4 | Filament Resource for Audit Logs | 3-4 |
| 5 | Logging Configuration & Cleanup | 2-3 |
| 6 | Export & Compliance Features | 3-4 |
| 7 | Testing & Documentation | 3-4 |
| **TOTAL** | **18-25 hours** |

---

## Success Criteria

1. ✅ All CRUD operations are logged automatically
2. ✅ Audit logs are immutable (cannot be updated/deleted)
3. ✅ User, IP, timestamp, old/new values are captured
4. ✅ Sensitive data is redacted (passwords, secrets)
5. ✅ Async/queue-based logging for performance
6. ✅ Separate audit log file (`logs/audit.log`)
7. ✅ Configurable retention policy per tenant
8. ✅ Automatic cleanup command
9. ✅ Export to CSV/PDF for compliance
10. ✅ Filament resource for viewing/searching logs
11. ✅ All features tested with Pest

---

## DSGVO/GDPR Compliance

**Article 5 (1) a)** - Lawfulness, fairness and transparency
- ✅ Audit logs document all data processing activities

**Article 15** - Right of access
- ✅ Export feature allows data subjects to see their audit history

**Article 17** - Right to erasure
- ✅ Retention policy ensures old logs are deleted
- ✅ Separate cleanup for DSGVO-compliant deletions

**Article 32** - Security of processing
- ✅ Immutable audit trail prevents tampering
- ✅ IP address tracking for security monitoring

---

**Plan saved to:** `/home/daniel/railsky-app/AUDIT_LOG_SYSTEM_IMPLEMENTATION_PLAN.md`

**Ready for implementation:** ✅
**Estimated total time:** 18-25 hours
**Compliance:** DSGVO/GDPR Article 5, 15, 17, 32
**Storage:** Database + File logs (dual redundancy)
