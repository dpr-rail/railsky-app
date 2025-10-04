<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Exception;

class TenantDatabaseService
{
    public function setupTenantDatabase(Tenant $tenant): array
    {
        try {
            $steps = [];

            // Step 1: Create the database
            $steps[] = $this->createDatabase($tenant->database_name);

            // Step 2: Configure connection for the new database
            $this->configureTenantConnection($tenant->database_name);

            // Step 3: Run migrations
            $steps[] = $this->runMigrations($tenant->database_name);

            // Step 4: Seed basic data
            $steps[] = $this->seedBasicData($tenant);

            // Step 5: Create initial admin user
            $steps[] = $this->createInitialAdminUser($tenant);

            return [
                'success' => true,
                'message' => 'Tenant database setup completed successfully',
                'steps' => $steps
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to setup tenant database: ' . $e->getMessage(),
                'steps' => $steps ?? []
            ];
        }
    }

    private function createDatabase(string $databaseName): string
    {
        // Create database using PostgreSQL
        $adminConnection = DB::connection('pgsql');

        // Check if database already exists
        $exists = $adminConnection->select(
            "SELECT 1 FROM pg_database WHERE datname = ?",
            [$databaseName]
        );

        if (empty($exists)) {
            $adminConnection->statement("CREATE DATABASE \"{$databaseName}\"");
            return "✓ Created database: {$databaseName}";
        }

        return "✓ Database already exists: {$databaseName}";
    }

    private function configureTenantConnection(string $databaseName): void
    {
        // Add tenant database configuration
        Config::set("database.connections.tenant", [
            'driver' => 'pgsql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => $databaseName,
            'username' => env('DB_USERNAME', 'railsky'),
            'password' => env('DB_PASSWORD', 'railsky'),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'schema' => 'public',
            'sslmode' => 'prefer',
        ]);

        // Clear the connection cache
        DB::purge('tenant');
    }

    private function runMigrations(string $databaseName): string
    {
        try {
            // Run migrations on the tenant database
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--force' => true
            ]);

            return "✓ Migrations completed for: {$databaseName}";

        } catch (Exception $e) {
            throw new Exception("Migration failed: " . $e->getMessage());
        }
    }

    private function seedBasicData(Tenant $tenant): string
    {
        try {
            // Switch to tenant database connection
            $tenantConnection = DB::connection('tenant');

            // Seed roles and permissions for tenant
            Artisan::call('db:seed', [
                '--database' => 'tenant',
                '--class' => 'RolesAndPermissionsSeeder',
                '--force' => true
            ]);

            // Create basic operational point types lookup
            $this->seedOperationalPointTypes($tenantConnection);

            // Create basic track types lookup
            $this->seedTrackTypes($tenantConnection);

            return "✓ Basic data seeded for tenant: {$tenant->name}";

        } catch (Exception $e) {
            throw new Exception("Seeding failed: " . $e->getMessage());
        }
    }

    private function seedOperationalPointTypes(DB $connection): void
    {
        $types = [
            ['code' => 'passenger_station', 'name_de' => 'Personenbahnhof', 'name_en' => 'Passenger Station'],
            ['code' => 'freight_station', 'name_de' => 'Güterbahnhof', 'name_en' => 'Freight Station'],
            ['code' => 'junction', 'name_de' => 'Knotenpunkt', 'name_en' => 'Junction'],
            ['code' => 'depot', 'name_de' => 'Depot', 'name_en' => 'Depot'],
            ['code' => 'maintenance_facility', 'name_de' => 'Wartungseinrichtung', 'name_en' => 'Maintenance Facility'],
            ['code' => 'border_point', 'name_de' => 'Grenzpunkt', 'name_en' => 'Border Point'],
        ];

        if (Schema::hasTable('operational_point_types')) {
            foreach ($types as $type) {
                DB::table('operational_point_types')->insertOrIgnore($type);
            }
        }
    }

    private function seedTrackTypes(DB $connection): void
    {
        $types = [
            ['code' => 'main_line', 'name_de' => 'Hauptstrecke', 'name_en' => 'Main Line'],
            ['code' => 'branch_line', 'name_de' => 'Nebenstrecke', 'name_en' => 'Branch Line'],
            ['code' => 'siding', 'name_de' => 'Anschlussgleis', 'name_en' => 'Siding'],
            ['code' => 'yard_track', 'name_de' => 'Rangiergleis', 'name_en' => 'Yard Track'],
            ['code' => 'platform_track', 'name_de' => 'Bahnsteiggleis', 'name_en' => 'Platform Track'],
            ['code' => 'service_track', 'name_de' => 'Servicegleis', 'name_en' => 'Service Track'],
        ];

        if (Schema::hasTable('track_types')) {
            foreach ($types as $type) {
                DB::table('track_types')->insertOrIgnore($type);
            }
        }
    }

    private function createInitialAdminUser(Tenant $tenant): string
    {
        try {
            // Switch to tenant database
            $tenantConnection = DB::connection('tenant');

            // Create initial tenant admin user
            $userId = $tenantConnection->table('users')->insertGetId([
                'name' => 'Tenant Administrator',
                'email' => $tenant->contact_email,
                'password' => bcrypt('admin123'),
                'email_verified_at' => now(),
                'user_type' => 'tenant_admin',
                'tenant_id' => $tenant->id,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Assign tenant_admin role
            $roleId = $tenantConnection->table('roles')->where('name', 'tenant_admin')->value('id');
            if ($roleId) {
                $tenantConnection->table('model_has_roles')->insert([
                    'role_id' => $roleId,
                    'model_type' => 'App\\Models\\User',
                    'model_id' => $userId,
                ]);
            }

            return "✓ Created initial admin user: {$tenant->contact_email}";

        } catch (Exception $e) {
            throw new Exception("User creation failed: " . $e->getMessage());
        }
    }

    public function deleteTenantDatabase(Tenant $tenant): array
    {
        try {
            $adminConnection = DB::connection('pgsql');

            // Terminate all connections to the database
            $adminConnection->statement("
                SELECT pg_terminate_backend(pid)
                FROM pg_stat_activity
                WHERE datname = ? AND pid <> pg_backend_pid()
            ", [$tenant->database_name]);

            // Drop the database
            $adminConnection->statement("DROP DATABASE IF EXISTS \"{$tenant->database_name}\"");

            return [
                'success' => true,
                'message' => "Database {$tenant->database_name} deleted successfully"
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to delete database: ' . $e->getMessage()
            ];
        }
    }

    public function checkTenantDatabaseStatus(Tenant $tenant): array
    {
        try {
            $adminConnection = DB::connection('pgsql');

            // Check if database exists
            $exists = $adminConnection->select(
                "SELECT 1 FROM pg_database WHERE datname = ?",
                [$tenant->database_name]
            );

            if (empty($exists)) {
                return [
                    'exists' => false,
                    'message' => 'Database does not exist'
                ];
            }

            // Try to connect and check if it's set up
            $this->configureTenantConnection($tenant->database_name);
            $tenantConnection = DB::connection('tenant');

            // Check if migrations have been run
            $tables = $tenantConnection->select("
                SELECT table_name
                FROM information_schema.tables
                WHERE table_schema = 'public'
                AND table_type = 'BASE TABLE'
            ");

            $hasUsers = collect($tables)->contains(fn($t) => $t->table_name === 'users');
            $hasRoles = collect($tables)->contains(fn($t) => $t->table_name === 'roles');

            return [
                'exists' => true,
                'setup' => $hasUsers && $hasRoles,
                'tables_count' => count($tables),
                'message' => $hasUsers && $hasRoles ? 'Database is fully set up' : 'Database exists but is not set up'
            ];

        } catch (Exception $e) {
            return [
                'exists' => false,
                'setup' => false,
                'message' => 'Error checking database: ' . $e->getMessage()
            ];
        }
    }
}