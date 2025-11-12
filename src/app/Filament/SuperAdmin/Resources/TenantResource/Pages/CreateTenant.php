<?php

namespace App\Filament\SuperAdmin\Resources\TenantResource\Pages;

use App\Filament\SuperAdmin\Resources\TenantResource;
use App\Mail\TenantAdminCreated;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Stancl\Tenancy\Database\Models\Domain;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Auto-generate slug from name if not provided
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        // Auto-generate database_name from slug if not provided
        // Format: railsky_[slug-without-hyphens]
        // Example: "EVU Lummerland" → slug: "evu-lummerland" → db: "railsky_evulummerland"
        if (empty($data['database_name'])) {
            $data['database_name'] = 'railsky_' . str_replace('-', '', $data['slug']);
        }

        // Set default trial period if not specified
        $data['trial_ends_at'] = $data['trial_ends_at'] ?? now()->addDays(30);

        // Set module access based on selected plan
        // This ensures the module flags are correctly set even if disabled fields don't dehydrate properly
        if (!empty($data['plan'])) {
            switch ($data['plan']) {
                case 'infrastructure_only':
                    $data['has_infrastructure_module'] = true;
                    $data['has_personnel_module'] = false;
                    $data['has_api_access'] = false;
                    break;
                case 'personnel_only':
                    $data['has_infrastructure_module'] = false;
                    $data['has_personnel_module'] = true;
                    $data['has_api_access'] = false;
                    break;
                case 'infrastructure_personnel':
                    $data['has_infrastructure_module'] = true;
                    $data['has_personnel_module'] = true;
                    $data['has_api_access'] = false;
                    break;
                case 'infrastructure_api':
                    $data['has_infrastructure_module'] = true;
                    $data['has_personnel_module'] = false;
                    $data['has_api_access'] = true;
                    break;
                case 'personnel_api':
                    $data['has_infrastructure_module'] = false;
                    $data['has_personnel_module'] = true;
                    $data['has_api_access'] = true;
                    break;
                case 'full_suite':
                    $data['has_infrastructure_module'] = true;
                    $data['has_personnel_module'] = true;
                    $data['has_api_access'] = true;
                    break;
                default:
                    // Default: no modules
                    $data['has_infrastructure_module'] = false;
                    $data['has_personnel_module'] = false;
                    $data['has_api_access'] = false;
            }
        }

        // Remove admin fields from tenant data (they're not part of tenants table)
        unset($data['admin_first_name'], $data['admin_last_name'], $data['admin_email']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $tenant = $this->record;
        $formData = $this->form->getState();

        // Note: Database is created automatically by TenancyServiceProvider via TenantCreated event
        // But we need to run migrations manually here to ensure they complete before creating admin user

        // Wait for database to be created
        $maxAttempts = 10;
        $attempt = 0;
        $dbExists = false;

        while ($attempt < $maxAttempts && !$dbExists) {
            try {
                $exists = DB::connection('pgsql')->select(
                    'SELECT 1 FROM pg_database WHERE datname = ?',
                    [$tenant->database_name]
                );

                if (!empty($exists)) {
                    $dbExists = true;
                } else {
                    sleep(1);
                    $attempt++;
                }
            } catch (\Exception $e) {
                sleep(1);
                $attempt++;
            }
        }

        if (!$dbExists) {
            throw new \Exception('Timeout waiting for tenant database to be created');
        }

        // Now run migrations on tenant database
        $tenant->run(function () {
            \Artisan::call('migrate', ['--force' => true]);
        });

        // Create first Operating Units based on subscribed modules
        $this->createInitialOperatingUnits($tenant);

        // 1. Create domain entry for subdomain access
        Domain::create([
            'domain' => $tenant->slug . '.localhost',
            'tenant_id' => $tenant->id,
        ]);

        // 2. Generate simple password for tenant admin (without special characters)
        $password = $this->generateSimplePassword();

        // 3. Create tenant admin user in tenant database
        config(['database.connections.tenant_temp' => [
            'driver' => 'pgsql',
            'host' => env('DB_HOST'),
            'port' => env('DB_PORT'),
            'database' => $tenant->database_name,
            'username' => env('DB_USERNAME'),
            'password' => env('DB_PASSWORD'),
            'charset' => 'utf8',
            'prefix' => '',
            'schema' => 'public',
            'sslmode' => 'prefer',
        ]]);

        DB::connection('tenant_temp')->table('users')->insert([
            'name' => $formData['admin_first_name'] . ' ' . $formData['admin_last_name'],
            'email' => $formData['admin_email'],
            'password' => Hash::make($password),
            'user_type' => 'tenant_admin',
            'is_active' => true,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::purge('tenant_temp');

        // 4. Send welcome email with login credentials
        $loginUrl = 'http://' . $tenant->slug . '.localhost:8000/admin/login';

        Mail::to($formData['admin_email'])->send(
            new TenantAdminCreated(
                tenant: $tenant,
                email: $formData['admin_email'],
                password: $password,
                loginUrl: $loginUrl
            )
        );
    }

    /**
     * Create initial Operating Units for subscribed modules
     * First Operating Unit per Core Module is included in the module price
     */
    private function createInitialOperatingUnits(\App\Models\Tenant $tenant): void
    {
        // Get active subscriptions for this tenant
        $subscriptions = \App\Models\SubscriptionItem::where('tenant_id', $tenant->id)
            ->where('status', \App\Models\SubscriptionItem::STATUS_ACTIVE)
            ->whereHas('billableItem', function ($query) {
                $query->where('item_type', \App\Models\BillableItem::TYPE_MODULE);
            })
            ->with('billableItem')
            ->get();

        // Create temp connection to tenant database
        config(['database.connections.tenant_temp' => [
            'driver' => 'pgsql',
            'host' => env('DB_HOST'),
            'port' => env('DB_PORT'),
            'database' => $tenant->database_name,
            'username' => env('DB_USERNAME'),
            'password' => env('DB_PASSWORD'),
            'charset' => 'utf8',
            'prefix' => '',
            'schema' => 'public',
            'sslmode' => 'prefer',
        ]]);

        foreach ($subscriptions as $subscription) {
            $moduleCode = $subscription->billableItem->code;

            // Create Operating Unit based on module type
            if ($moduleCode === 'personal_management') {
                DB::connection('tenant_temp')->table('operational_divisions')->insert([
                    'name' => 'Hauptbetriebsteil',
                    'code' => 'MAIN-EVU',
                    'type' => 'evu',
                    'description' => 'Erster Betriebsteil (im Modulpreis enthalten)',
                    'is_primary' => true,
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } elseif ($moduleCode === 'infrastructure_management') {
                DB::connection('tenant_temp')->table('operational_divisions')->insert([
                    'name' => 'Hauptstrecke',
                    'code' => 'MAIN-EIU',
                    'type' => 'eiu',
                    'description' => 'Erste Strecke (im Modulpreis enthalten)',
                    'is_primary' => true,
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::purge('tenant_temp');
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

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}