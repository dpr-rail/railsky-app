<?php

use App\Models\InstalledModule;
use App\Models\Settings;
use App\Models\User;
use App\Services\ModuleAccessService;
use Database\Seeders\InstalledModuleSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

/**
 * Verifies that HasModuleAccess's canViewAny/canCreate/canEdit/canDelete
 * overrides actually enforce the {action}_{resourceCode} permissions
 * (per-Resource, not per-module), not just avoid 500s (the broader
 * SmokeAllRoutesTest doesn't distinguish 200 from 403).
 */
beforeEach(function () {
    (new InstalledModuleSeeder)->run();
    InstalledModule::query()->update(['is_enabled' => true]);
    app(ModuleAccessService::class)->clearCache();
    Settings::current()->update(['setup_completed' => true]);
});

it('lets a tenant_admin with full module permissions reach a gated resource', function () {
    $admin = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    $this->actingAs($admin);

    $this->get('/employees')->assertOk();
});

it('blocks a user without the matching module permission from a gated resource', function () {
    // user_type must stay 'tenant_admin' here so this isolates the new
    // module-permission check rather than tripping over the separate,
    // pre-existing User::canAccessPanel() gate (see below) — the factory
    // auto-grants the tenant_admin role's permissions, so strip roles
    // (not just direct permissions) to leave the user with none.
    $user = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    $user->syncRoles([]);
    $this->actingAs($user);

    $this->get('/employees')->assertForbidden();
});

it('lets a role scoped to a single resource through, but not other resources', function () {
    (new RolesAndPermissionsSeeder)->run();

    $scopedRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'inf_line_only', 'guard_name' => 'web']);
    $scopedRole->syncPermissions([
        'view_inf_line',
        'create_inf_line',
        'update_inf_line',
        'delete_inf_line',
    ]);

    $user = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    $user->syncRoles([$scopedRole]);
    $this->actingAs($user);

    $this->get('/inf-lines')->assertOk();
    $this->get('/employees')->assertForbidden();
});

it('grants only the exact permission given, not sibling CRUD actions on the same resource', function () {
    (new RolesAndPermissionsSeeder)->run();

    $viewOnlyRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'employee_viewer', 'guard_name' => 'web']);
    $viewOnlyRole->syncPermissions(['view_employee']);

    $user = User::factory()->create(['user_type' => 'tenant_admin', 'is_active' => true]);
    $user->syncRoles([$viewOnlyRole]);
    $this->actingAs($user);

    $this->get('/employees')->assertOk();
    $this->get('/employees/create')->assertForbidden();
});
