<?php

use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\DeploymentLocation;
use App\Models\DesignTheme;
use App\Models\EmailLog;
use App\Models\Employee;
use App\Models\InstalledModule;
use App\Models\OperationalDivision;
use App\Models\SecurityEvent;
use App\Models\Translation;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Report builder (feature code `report_builder`).
 *
 * Datasets are derived automatically from the Filament panel resources
 * (see App\Reporting\DatasetRegistry); this file only holds limits and the
 * curated overrides: blocked fields and the belongsTo relations that may be
 * joined into a dataset.
 */
return [
    // Hard limits for a single report run.
    'max_rows' => 10000,
    'max_pivot_columns' => 50,
    'max_cells' => 10000,

    // Rows in a detail list and points on a time-series axis.
    'max_detail_rows' => 1000,
    'max_time_points' => 1000,

    // CSV: delimiter (";" is what German Excel expects) and decimal separator (default: "," for German, otherwise ".").
    'csv_delimiter' => ';',
    // 'csv_decimal' => ',',   // uncomment to force a separator instead of following the language

    // Most distinct values the category picker of the designer lists (more are reachable via search).
    'max_picker_values' => 200,

    // How many belongsTo levels of related tables are joined into a dataset automatically.
    'max_join_depth' => 2,

    // Never selectable in any dataset (exact names or fnmatch patterns).
    'blocked_columns' => [
        'password',
        'remember_token',
        '*_secret',
        '*_token',
        'two_factor_*',
        'api_key',
        'deleted_at',
    ],

    // Models that are never offered as dataset (FQCN).
    'blocked_models' => [
        User::class,
        InstalledModule::class,
        Translation::class,
        // Security- and system-internal data: never useful for ad-hoc analysis, risky to expose.
        ApiKey::class,
        AuditLog::class,
        EmailLog::class,
        SecurityEvent::class,
        DesignTheme::class,
        Permission::class,
        Role::class,
    ],

    // Related models that may be joined into a report even if the user lacks the permission to open
    // them as a dataset themselves. Only reference data that is not sensitive on its own (names/codes
    // of organisational units); everything else needs the user's own view permission.
    'joinable_without_permission' => [
        OperationalDivision::class,
        DeploymentLocation::class,
    ],

    // Per-model overrides, keyed by FQCN.
    //   blocked   => extra blocked columns for this model
    //   relations => optional: pin the joinable belongsTo relation methods of this
    //                model (default: all belongsTo relations are discovered)
    'datasets' => [
        Employee::class => [
            'blocked' => [
                'birth_date', 'birth_place', 'emergency_contact', 'emergency_phone',
                'bank_name', 'iban', 'bic', 'social_security_number', 'tax_id', 'tax_class',
                'health_insurance', 'pension_insurance_number', 'passport_photo', 'notes', 'metadata',
            ],
        ],
    ],
];
