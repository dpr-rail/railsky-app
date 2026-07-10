<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Module/feature codes that gate at least one Filament Resource via
     * $requiredModule/$requiredFeature (see App\Filament\Concerns\HasModuleAccess).
     * Must stay in sync with database/seeders/InstalledModuleSeeder.php —
     * `mobile_app_access` is intentionally excluded, it gates the Flutter API
     * kill-switch, not any admin-panel Resource.
     */
    public const MODULE_CODES = [
        'personal_management',
        'training_management',
        'exam_organization',
        'personal_drivermanagement',
        'infrastructure_module',
        'inf_inspection_management',
        'inf_track_geometry',
        'inf_level_crossing',
        'inf_timetable_management',
        'inf_train_control',
        'api_access',
    ];

    public const CRUD_ACTIONS = ['view', 'create', 'update', 'delete'];

    public function run()
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $allPermissions = [];
        foreach (self::MODULE_CODES as $code) {
            foreach (self::CRUD_ACTIONS as $action) {
                $allPermissions[] = "{$action}_{$code}";
            }
        }

        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Tenant Admin - has all module/feature CRUD permissions
        $tenantAdmin = Role::firstOrCreate(['name' => 'tenant_admin', 'guard_name' => 'web']);
        $tenantAdmin->givePermissionTo($allPermissions);

        $this->command?->info('Roles and permissions seeded successfully!');
    }
}
