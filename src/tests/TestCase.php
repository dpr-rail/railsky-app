<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Stancl\Tenancy\Contracts\TenantDatabaseManager;
use Stancl\Tenancy\Contracts\TenantWithDatabase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Make all named connections ('central', 'pgsql', 'tenant', etc.) reuse the same PDO
        // as the default test connection so every model that declares a specific
        // $connection still reads/writes the same in-memory SQLite database.

        $testPdo = \Illuminate\Support\Facades\DB::connection()->getPdo();

        // Remap named connections (central, pgsql) to the test PDO.
        foreach (['central', 'pgsql'] as $conn) {
            if (in_array($conn, array_keys(config('database.connections', [])))) {
                \Illuminate\Support\Facades\DB::purge($conn);
                \Illuminate\Support\Facades\DB::connection($conn)->setPdo($testPdo);
            }
        }

        // Register 'tenant' connection in config so models with $connection = 'tenant'
        // work without Stancl tenancy being initialized.
        // Use app('config') directly to ensure the change is applied to the bound instance.
        $defaultConnName = config('database.default');
        $defaultConnConfig = config('database.connections.'.$defaultConnName, []);
        app('config')->set('database.connections.tenant', $defaultConnConfig);

        // Now remap it to the test PDO (same in-memory database).
        \Illuminate\Support\Facades\DB::purge('tenant');
        \Illuminate\Support\Facades\DB::connection('tenant')->setPdo($testPdo);

        // After Stancl initializes tenancy it creates a dynamic 'tenant' connection.
        // Remap that connection to the same test PDO so tenant-DB queries hit the
        // same in-memory SQLite database that already has all the tables.
        \Illuminate\Support\Facades\Event::listen(
            \Stancl\Tenancy\Events\TenancyInitialized::class,
            function () use ($testPdo) {
                $tenantConn = config('tenancy.database.prefix', 'tenant');
                $allConns = array_keys(config('database.connections', []));
                // Also try the tenant prefix connection name
                foreach ([$tenantConn, 'tenant'] as $conn) {
                    try {
                        \Illuminate\Support\Facades\DB::purge($conn);
                        \Illuminate\Support\Facades\DB::connection($conn)->setPdo($testPdo);
                    } catch (\Throwable) {
                        // Connection might not exist yet – that's fine
                    }
                }
            }
        );

        // Replace the real database manager with a no-op so Stancl does not
        // try to open a PostgreSQL/SQLite connection when tenants are created in tests.
        $this->app->bind(TenantDatabaseManager::class, NoOpTenantDatabaseManager::class);

        // Rebind all driver-based resolvers that Stancl resolves via app($class).
        foreach ([
            \Stancl\Tenancy\TenantDatabaseManagers\SQLiteDatabaseManager::class,
            \Stancl\Tenancy\TenantDatabaseManagers\PostgreSQLDatabaseManager::class,
            \App\Tenancy\LandlordPostgreSQLDatabaseManager::class,
        ] as $class) {
            if (class_exists($class)) {
                $this->app->bind($class, NoOpTenantDatabaseManager::class);
            }
        }
    }
}

/**
 * No-op database manager used during testing.
 * Prevents Stancl from opening real database connections when creating tenants.
 */
class NoOpTenantDatabaseManager implements TenantDatabaseManager
{
    public function createDatabase(TenantWithDatabase $tenant): bool
    {
        return true;
    }

    public function deleteDatabase(TenantWithDatabase $tenant): bool
    {
        return true;
    }

    public function databaseExists(string $name): bool
    {
        return false;
    }

    public function makeConnectionConfig(array $baseConfig, string $databaseName): array
    {
        return $baseConfig;
    }

    public function setConnection(string $connection): void {}
}
