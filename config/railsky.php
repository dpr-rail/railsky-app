<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Railsky version
    |--------------------------------------------------------------------------
    |
    | Bumped manually on each release, kept in sync with the corresponding
    | GitHub git tag (e.g. v0.1.0). Not derived at runtime (git describe),
    | since self-hosted deployments may not ship a .git directory.
    |
    */
    'version' => '0.1.0',

    /*
    |--------------------------------------------------------------------------
    | GitHub repository (owner/repo) used for the update checker
    |--------------------------------------------------------------------------
    */
    'github_repo' => 'dpr-rail/railsky-app',

    /*
    |--------------------------------------------------------------------------
    | Pricing
    |--------------------------------------------------------------------------
    |
    | When enabled, train path prices are calculated by the tariff engine
    | (inf_tariffs) instead of the legacy price per km (inf_timetable_prices).
    | Migrated tariffs reproduce the legacy price exactly.
    |
    */
    'pricing' => [
        'train_paths_use_tariff_engine' => (bool) env('RAILSKY_TARIFF_ENGINE_TRAIN_PATHS', false),
    ],
];
