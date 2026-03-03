<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $tenant = \App\Models\Tenant::create([
            'name' => 'Demo Eisenbahnunternehmen',
            'slug' => 'demo',
            'database_name' => 'railsky_demo',
            'status' => 'active',
            'plan' => 'trial',
            'has_personnel_module' => true,
            'has_infrastructure_module' => true,
            'contact_name' => 'Demo Admin',
            'contact_email' => 'admin@example.com',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
        ]);

        User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'tenant_id' => $tenant->id,
            'user_type' => 'tenant_admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->call([
            ZlbBillableItemsSeeder::class,
        ]);
    }
}
