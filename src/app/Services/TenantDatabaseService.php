<?php

namespace App\Services;

use App\Models\Tenant;
use App\Mail\TenantAdminCreated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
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

            // Step 5: Create initial admin user (if not already created)
            // Note: This is skipped if called from CreateTenant page (which creates the admin itself)
            // Only used when setting up database manually or from other contexts
            if (!$this->tenantHasAdminUser($tenant)) {
                $steps[] = $this->createInitialAdminUser($tenant);
            } else {
                $steps[] = "✓ Admin user already exists, skipping creation";
            }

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

            // 1. ALWAYS: Seed roles and permissions for tenant
            Artisan::call('db:seed', [
                '--database' => 'tenant',
                '--class' => 'RolesAndPermissionsSeeder',
                '--force' => true
            ]);

            // 2. ALWAYS: Seed ALL lookup tables regardless of module
            // This ensures data is available when modules are added later

            // Personal Management lookup data (for all tenants)
            // Medical examination types
            Artisan::call('db:seed', [
                '--database' => 'tenant',
                '--class' => 'MedicalExaminationTypesSeeder',
                '--force' => true
            ]);

            // Event types (CSM ASLP categories A, B, C)
            Artisan::call('db:seed', [
                '--database' => 'tenant',
                '--class' => 'EventTypeSeeder',
                '--force' => true
            ]);

            // Event factors
            Artisan::call('db:seed', [
                '--database' => 'tenant',
                '--class' => 'EventFactorSeeder',
                '--force' => true
            ]);

            // CSM ASLP configuration
            Artisan::call('db:seed', [
                '--database' => 'tenant',
                '--class' => 'CSMASLPSeeder',
                '--force' => true
            ]);

            // Event management configuration
            Artisan::call('db:seed', [
                '--database' => 'tenant',
                '--class' => 'EventManagementSeeder',
                '--force' => true
            ]);

            // Authority monitoring event types
            Artisan::call('db:seed', [
                '--database' => 'tenant',
                '--class' => 'AuthorityMonitoringEventTypeSeeder',
                '--force' => true
            ]);

            // Infrastructure lookup data (for all tenants)
            $this->seedOperationalPointTypes($tenantConnection);
            $this->seedTrackTypes($tenantConnection);

            return "✓ All lookup data seeded for tenant: {$tenant->name}";

        } catch (Exception $e) {
            throw new Exception("Seeding failed: " . $e->getMessage());
        }
    }

    private function seedOperationalPointTypes($connection): void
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

    private function seedTrackTypes($connection): void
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

    /**
     * Check if tenant already has an admin user
     */
    private function tenantHasAdminUser(Tenant $tenant): bool
    {
        try {
            $this->configureTenantConnection($tenant->database_name);
            $tenantConnection = DB::connection('tenant');

            $userCount = $tenantConnection->table('users')->count();
            return $userCount > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function createInitialAdminUser(Tenant $tenant): string
    {
        try {
            // Generate simple password for tenant admin (without special characters)
            $password = $this->generateSimplePassword();

            // Switch to tenant database
            $tenantConnection = DB::connection('tenant');

            // Create initial tenant admin user
            // Note: No tenant_id column in tenant database - each tenant has its own database
            $userId = $tenantConnection->table('users')->insertGetId([
                'name' => $tenant->contact_name ?? 'Tenant Administrator',
                'email' => $tenant->contact_email,
                'password' => bcrypt($password),
                'user_type' => 'tenant_admin',
                'is_active' => true,
                'email_verified_at' => now(),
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

            // Generate login URL based on tenant domain or slug
            $loginUrl = $this->generateTenantLoginUrl($tenant);

            // Send welcome email with credentials
            Mail::to($tenant->contact_email)->send(
                new TenantAdminCreated(
                    tenant: $tenant,
                    email: $tenant->contact_email,
                    password: $password,
                    loginUrl: $loginUrl
                )
            );

            return "✓ Created admin user and sent credentials to: {$tenant->contact_email}";

        } catch (Exception $e) {
            throw new Exception("User creation failed: " . $e->getMessage());
        }
    }

    /**
     * Generate a simple random password (no special characters)
     */
    private function generateSimplePassword(int $length = 12): string
    {
        // Generate a password with only uppercase, lowercase, and numbers (no special characters)
        $uppercase = 'ABCDEFGHJKLMNPQRSTUVWXYZ'; // Removed I, O
        $lowercase = 'abcdefghjkmnpqrstuvwxyz'; // Removed i, l, o
        $numbers = '23456789'; // Removed 0, 1

        $password = '';
        // Ensure at least one of each type
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];

        // Fill the rest with random characters from all types
        $allChars = $uppercase . $lowercase . $numbers;
        for ($i = 3; $i < $length; $i++) {
            $password .= $allChars[random_int(0, strlen($allChars) - 1)];
        }

        // Shuffle the password to make it more random
        return str_shuffle($password);
    }

    /**
     * Generate the login URL for the tenant
     */
    private function generateTenantLoginUrl(Tenant $tenant): string
    {
        // Check if tenant has a custom domain
        if ($tenant->domain) {
            $domain = $tenant->domain;
            // If it's a localhost domain, use http, otherwise https
            $protocol = str_contains($domain, 'localhost') ? 'http' : 'https';
            return "{$protocol}://{$domain}/admin/login";
        }

        // Fallback to slug-based subdomain
        $baseUrl = config('app.url');
        $domain = str_replace(['http://', 'https://'], '', $baseUrl);
        $protocol = str_contains($baseUrl, 'https') ? 'https' : 'http';

        return "{$protocol}://{$tenant->slug}.{$domain}/admin/login";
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