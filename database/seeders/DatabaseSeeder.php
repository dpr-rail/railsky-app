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
        $settings = \App\Models\Settings::current();
        $settings->update([
            'name' => 'Demo Eisenbahnunternehmen',
            'contact_name' => 'Demo Admin',
            'contact_email' => 'admin@example.com',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
        ]);

        User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'user_type' => 'tenant_admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }
}
