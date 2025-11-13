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
