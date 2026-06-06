<?php

if (! function_exists('current_tenant_id')) {
    /**
     * Get the current tenant ID from tenancy context.
     *
     * @return int|string|null
     */
    function current_tenant_id()
    {
        return tenancy()->tenant?->id;
    }
}

if (! function_exists('current_tenant')) {
    /**
     * Get the current tenant from tenancy context.
     *
     * @return \App\Models\Tenant|null
     */
    function current_tenant()
    {
        return tenancy()->tenant;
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
            if ($stored && in_array($stored, ['personnel', 'infrastructure'])) {
                return $stored;
            }

            $tenant = current_tenant();
            if (! $tenant) {
                return 'personnel';
            }

            $hasPersonnel = $tenant->hasModule('personal_management');
            $hasInfra = $tenant->hasModule('infrastructure_module');

            // Default to infrastructure if only that is subscribed
            if ($hasInfra && ! $hasPersonnel) {
                return 'infrastructure';
            }

            return 'personnel';
        } catch (\Throwable $e) {
            return 'personnel';
        }
    }
}
