<?php

use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use App\Models\InstalledModule;
use App\Models\Settings;
use App\Models\User;
use App\Services\ModuleAccessService;
use Database\Seeders\InstalledModuleSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Role;

/**
 * Verifies User::canAccessPanel() lets any active user log in (not just
 * user_type = 'admin') — required for impersonating a non-admin
 * account to work at all, since HasModuleAccess/RolesAndPermissionsSeeder
 * now handle what such a user can actually see/do once inside the panel.
 */
beforeEach(function () {
    (new InstalledModuleSeeder)->run();
    InstalledModule::query()->update(['is_enabled' => true]);
    app(ModuleAccessService::class)->clearCache();
    Settings::current()->update(['setup_completed' => true]);
});

it('lets an active non-admin user into the panel, but not a gated resource without permission', function () {
    $user = User::factory()->create(['user_type' => 'user', 'is_active' => true]);
    $this->actingAs($user);

    $this->get('/')->assertOk();
    $this->get('/employees')->assertForbidden();
});

it('lets an active non-admin user reach a resource once granted the matching permission', function () {
    (new RolesAndPermissionsSeeder)->run();

    $role = Role::firstOrCreate(['name' => 'employee_viewer', 'guard_name' => 'web']);
    $role->syncPermissions(['view_employee']);

    $user = User::factory()->create(['user_type' => 'user', 'is_active' => true]);
    $user->assignRole($role);
    $this->actingAs($user);

    $this->get('/employees')->assertOk();
});

it('still blocks an inactive user of any user_type', function () {
    $admin = User::factory()->create(['user_type' => 'admin', 'is_active' => false]);
    $this->actingAs($admin);

    $this->get('/')->assertForbidden();
});

it('hides a gated resource from navigation when the user lacks its permission, and shows it once granted', function () {
    (new RolesAndPermissionsSeeder)->run();

    $user = User::factory()->create(['user_type' => 'user', 'is_active' => true]);
    $this->actingAs($user);

    expect(EmployeeMonitoringResource::shouldRegisterNavigation())->toBeFalse();

    $user->givePermissionTo('view_employee_monitoring');

    expect(EmployeeMonitoringResource::shouldRegisterNavigation())->toBeTrue();
});
