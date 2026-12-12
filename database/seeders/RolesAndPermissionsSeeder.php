<?php

namespace Database\Seeders;

use App\Filament\Admin\Pages\AboutSystem;
use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Pages\ModuleSettings;
use App\Filament\Admin\Pages\TwoFactorAuthentication;
use App\Filament\Admin\Pages\UserProfile;
use Filament\Facades\Filament;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public const CRUD_ACTIONS = ['view', 'create', 'update', 'delete'];

    /**
     * Pages that must remain accessible to any active panel user regardless
     * of permissions (see App\Filament\Concerns\HasModuleAccess and
     * App\Http\Middleware\EnsureSetupCompleted) — excluded from permission
     * generation entirely.
     */
    public const EXEMPT_PAGE_CLASSES = [
        Dashboard::class,
        UserProfile::class,
        ModuleSettings::class,
        AboutSystem::class,
        TwoFactorAuthentication::class,
    ];

    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $panel = Filament::getPanel('admin');
        $allPermissions = [];

        foreach ($panel->getResources() as $resourceClass) {
            $code = $resourceClass::getPermissionCode();
            foreach (self::CRUD_ACTIONS as $action) {
                $allPermissions[] = "{$action}_{$code}";
            }
        }

        foreach ($panel->getPages() as $pageClass) {
            if (in_array($pageClass, self::EXEMPT_PAGE_CLASSES, true)) {
                continue;
            }
            $allPermissions[] = 'view_'.$pageClass::getPermissionCode();
        }

        $allPermissions = array_unique($allPermissions);

        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Standalone permission, not tied to any Resource/Page CRUD set.
        // Intentionally not assigned to any role here — the admin grants it explicitly.
        Permission::firstOrCreate(['name' => 'impersonate_users', 'guard_name' => 'web']);

        // Tenant Admin - has every generated Resource/Page permission
        $tenantAdmin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $tenantAdmin->givePermissionTo($allPermissions);

        $this->command?->info('Roles and permissions seeded successfully!');
    }
}
