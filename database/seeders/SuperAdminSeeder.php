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

        // Create SuperAdmin user (tenant_id = null for super admins)
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@railsky.app'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('SuperSecure123!'), // Change in production!
                'tenant_id' => null, // No tenant for super admin
                'user_type' => 'super_admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Assign super-admin role
        if (! $superAdmin->hasRole('super-admin')) {
            $superAdmin->assignRole($superAdminRole);
        }

        $this->command->info('✅ SuperAdmin created successfully');
        $this->command->info('   Email: superadmin@railsky.app');
        $this->command->info('   Password: SuperSecure123!');
        $this->command->warn('   ⚠️  IMPORTANT: Change this password in production!');
    }
}
