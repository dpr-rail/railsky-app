<?php

declare(strict_types=1);

namespace App\Tenancy;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Contracts\TenantDatabaseManager;
use Stancl\Tenancy\Contracts\TenantWithDatabase;

/**
 * Custom PostgreSQL Database Manager that uses Landlord (Superuser) credentials
 * to create and delete tenant databases.
 *
 * This solves the issue where the regular DB user doesn't have CREATEDB permissions.
 */
class LandlordPostgreSQLDatabaseManager implements TenantDatabaseManager
{
    /** @var string */
    protected $connection = 'landlord';

    public function setConnection(string $connection): void
    {
        // We always use the landlord connection for DB creation/deletion
        $this->connection = 'landlord';
    }

    protected function ensureLandlordConnection(): void
    {
        // Check if landlord connection is already configured
        if (Config::get('database.connections.landlord')) {
            return;
        }

        // Use postgres superuser credentials for database creation/deletion
        $landlordConfig = [
            'driver' => 'pgsql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => 'postgres', // Connect to postgres DB for CREATE DATABASE
            'username' => 'postgres',
            'password' => env('POSTGRES_PASSWORD'),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ];

        Config::set('database.connections.landlord', $landlordConfig);
    }

    protected function database()
    {
        $this->ensureLandlordConnection();

        return DB::connection($this->connection);
    }

    protected function validateDatabaseName(string $dbName): void
    {
        if (! preg_match('/^[a-z0-9_]+$/', $dbName)) {
            throw new \InvalidArgumentException("Invalid database name: {$dbName}");
        }
    }

    public function createDatabase(TenantWithDatabase $tenant): bool
    {
        try {
            $dbName = $tenant->database()->getName();
            $this->validateDatabaseName($dbName);

            // Use direct SQL with postgres superuser connection
            $this->database()->statement("CREATE DATABASE \"{$dbName}\"");

            // Grant permissions to the railsky user
            $railskyUser = env('DB_USERNAME', 'railsky');
            if (! preg_match('/^[a-z0-9_]+$/', $railskyUser)) {
                throw new \InvalidArgumentException("Invalid DB username: {$railskyUser}");
            }

            // Connect to the new database to grant permissions
            $landlordConfig = Config::get('database.connections.landlord');
            $landlordConfig['database'] = $dbName;
            Config::set('database.connections.landlord_temp', $landlordConfig);

            $tempDb = DB::connection('landlord_temp');

            // Grant all privileges on the database
            $this->database()->statement("GRANT ALL PRIVILEGES ON DATABASE \"{$dbName}\" TO {$railskyUser}");

            // Grant usage on public schema
            $tempDb->statement("GRANT USAGE ON SCHEMA public TO {$railskyUser}");

            // Grant create on public schema
            $tempDb->statement("GRANT CREATE ON SCHEMA public TO {$railskyUser}");

            // Grant all on all tables in public schema (for future tables)
            $tempDb->statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO {$railskyUser}");

            // Grant all on all sequences in public schema (for future sequences)
            $tempDb->statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO {$railskyUser}");

            // Disconnect temporary connection
            DB::purge('landlord_temp');

            \Log::info('Created tenant database with permissions', [
                'database' => $dbName,
            ]);

            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to create tenant database', [
                'database' => $tenant->database()->getName(),
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function deleteDatabase(TenantWithDatabase $tenant): bool
    {
        try {
            $dbName = $tenant->database()->getName();
            $this->validateDatabaseName($dbName);

            // Terminate all connections to the database first (parameterized)
            $this->database()->statement(
                'SELECT pg_terminate_backend(pg_stat_activity.pid)
                 FROM pg_stat_activity
                 WHERE pg_stat_activity.datname = ?
                 AND pid <> pg_backend_pid()',
                [$dbName]
            );

            // Use direct SQL with postgres superuser connection
            $this->database()->statement("DROP DATABASE IF EXISTS \"{$dbName}\"");

            \Log::info('Deleted tenant database', [
                'database' => $dbName,
            ]);

            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to delete tenant database', [
                'database' => $tenant->database()->getName(),
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function databaseExists(string $name): bool
    {
        return (bool) $this->database()->select('SELECT datname FROM pg_database WHERE datname = ?', [$name]);
    }

    public function makeConnectionConfig(array $baseConfig, string $databaseName): array
    {
        $baseConfig['database'] = $databaseName;

        return $baseConfig;
    }
}
