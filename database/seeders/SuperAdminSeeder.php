<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SuperAdminSeeder extends Seeder
{
    /**
     * Seed the SuperAdmin user for system administration
     */
    public function run(): void
    {
        // Create SuperAdmin role if it doesn't exist
        $superAdminRole = Role::firstOrCreate(
            ['name' => 'super-admin', 'guard_name' => 'web']
        );

        // Use SUPER_ADMIN_PASSWORD env var; generate a random password if not set
        $envPassword = env('SUPER_ADMIN_PASSWORD');
        $isGenerated = empty($envPassword);
        $password = $isGenerated ? \Illuminate\Support\Str::password(20) : $envPassword;

        // Create SuperAdmin user (no tenant association)
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@railsky.app'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make($password),
                'user_type' => 'super_admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Assign super-admin role
        if (! $superAdmin->hasRole('super-admin')) {
            $superAdmin->assignRole($superAdminRole);
        }

        $this->command->info('SuperAdmin created successfully');
        $this->command->info('   Email: superadmin@railsky.app');
        if ($isGenerated) {
            $this->command->warn('   Password (generated — save this now!): '.$password);
            $this->command->warn('   Set SUPER_ADMIN_PASSWORD in .env to use a fixed password.');
        } else {
            $this->command->info('   Password: from SUPER_ADMIN_PASSWORD env variable');
        }
    }
}
