<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    /**
     * Seed the initial admin user for this installation.
     */
    public function run(): void
    {
        $adminRole = Role::firstOrCreate(
            ['name' => 'tenant_admin', 'guard_name' => 'web']
        );

        // Use ADMIN_EMAIL/ADMIN_PASSWORD env vars; generate a random password if not set
        $email = env('ADMIN_EMAIL', 'admin@railsky.app');
        $envPassword = env('ADMIN_PASSWORD');
        $isGenerated = empty($envPassword);
        $password = $isGenerated ? \Illuminate\Support\Str::password(20) : $envPassword;

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrator',
                'password' => Hash::make($password),
                'user_type' => 'tenant_admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if (! $admin->hasRole('tenant_admin')) {
            $admin->assignRole($adminRole);
        }

        // This seeder re-runs on every container boot (see docker/entrypoint.sh), so only
        // print credentials when the account was actually just created — otherwise a restart
        // would print a freshly generated password that was never applied to the existing user.
        if (! $admin->wasRecentlyCreated) {
            return;
        }

        $this->command->info('Admin user created successfully');
        $this->command->info('   Email: '.$email);
        if ($isGenerated) {
            $this->command->warn('   Password (generated — save this now!): '.$password);
            $this->command->warn('   Set ADMIN_PASSWORD in .env to use a fixed password.');
        } else {
            $this->command->info('   Password: from ADMIN_PASSWORD env variable');
        }
    }
}
