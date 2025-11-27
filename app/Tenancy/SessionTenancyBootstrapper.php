<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\Config;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

/**
 * Ensures sessions are always stored in the central database,
 * not in tenant databases.
 *
 * CRITICAL: This bootstrapper does NOT purge the session manager,
 * it only sets the config. The connection is set BEFORE the session
 * manager is created for the first time.
 */
class SessionTenancyBootstrapper implements TenancyBootstrapper
{
    public function bootstrap(Tenant $tenant)
    {
        // Force session driver to use central database connection
        // This MUST be set before the session manager is instantiated
        Config::set('session.connection', 'pgsql');
    }

    public function revert()
    {
        // On revert (back to central context), keep pgsql connection
        Config::set('session.connection', 'pgsql');
    }
}
