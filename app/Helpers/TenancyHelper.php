<?php

if (! function_exists('current_tenant_id')) {
    /**
     * Get the id of the single installation-settings row.
     * Kept for backward compatibility with existing call sites; always
     * resolves to the one Settings row now that there is no multi-tenancy.
     *
     * @return int|string|null
     */
    function current_tenant_id()
    {
        return current_tenant()?->id;
    }
}

if (! function_exists('current_tenant')) {
    /**
     * Get this installation's settings singleton.
     * Kept for backward compatibility with existing call sites that used
     * to fetch the active Stancl tenant.
     */
    function current_tenant(): \App\Models\Settings
    {
        return \App\Models\Settings::current();
    }
}

if (! function_exists('current_module_context')) {
    /**
     * Returns the currently active module context: 'personnel' or 'infrastructure'.
     * Stored in session; defaults based on subscribed modules.
     */
    function current_module_context(): string
    {
        try {
            $stored = session('module_context');
            if ($stored && in_array($stored, ['personnel', 'infrastructure', 'reports'])) {
                return $stored;
            }

            $tenant = current_tenant();
            $hasPersonnel = $tenant->hasModule('personal_management');
            $hasInfra = $tenant->hasModule('infrastructure_module');

            // Default to infrastructure if only that is subscribed
            if ($hasInfra && ! $hasPersonnel) {
                return 'infrastructure';
            }

            // Reports-only installations land in the Reports module
            if (! $hasPersonnel && ! $hasInfra && $tenant->hasModule('report_builder')) {
                return 'reports';
            }

            return 'personnel';
        } catch (\Throwable $e) {
            return 'personnel';
        }
    }
}
