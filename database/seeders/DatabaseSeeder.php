<?php

namespace Database\Seeders;

use App\Models\Settings;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Settings::current()->update([
            'name' => 'Demo Eisenbahnunternehmen',
            'timezone' => 'Europe/Berlin',
            'locale' => 'de',
        ]);

        $this->call([
            RolesAndPermissionsSeeder::class,
            TrainingManagementRolesAndPermissionsSeeder::class,
            InstalledModuleSeeder::class,
            AdminSeeder::class,
            InfVehicleTypeSeeder::class,
            ReferenceDataSeeder::class,
        ]);
    }
}
