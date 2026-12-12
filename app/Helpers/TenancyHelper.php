<?php

use App\Models\Settings;
use App\Support\ModuleContexts;

if (! function_exists('current_module_context')) {
    /**
     * Returns the currently active module context: 'personnel' or 'infrastructure'.
     * Stored in session; defaults based on subscribed modules.
     */
    function current_module_context(): string
    {
        try {
            $stored = session('module_context');
            if ($stored && in_array($stored, ['personnel', 'infrastructure', 'reports', ...ModuleContexts::keys()])) {
                return $stored;
            }

            $settings = Settings::current();
            $hasPersonnel = $settings->hasModule('personal_management');
            $hasInfra = $settings->hasModule('infrastructure_module');

            // Default to infrastructure if only that is subscribed
            if ($hasInfra && ! $hasPersonnel) {
                return 'infrastructure';
            }

            // Reports-only installations land in the Reports module
            if (! $hasPersonnel && ! $hasInfra && $settings->hasModule('report_builder')) {
                return 'reports';
            }

            return 'personnel';
        } catch (Throwable $e) {
            return 'personnel';
        }
    }
}
