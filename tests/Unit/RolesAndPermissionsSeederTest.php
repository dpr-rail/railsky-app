<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('seeds one CRUD permission set per registered Resource and one view permission per non-exempt Page', function () {
    (new RolesAndPermissionsSeeder)->run();

    $panel = \Filament\Facades\Filament::getPanel('admin');
    $expectedCount = 4 * count($panel->getResources());
    foreach ($panel->getPages() as $pageClass) {
        if (! in_array($pageClass, RolesAndPermissionsSeeder::EXEMPT_PAGE_CLASSES, true)) {
            $expectedCount++;
        }
    }
    $expectedCount++; // impersonate_users

    expect(Permission::count())->toBe($expectedCount);

    foreach (['view_employee', 'create_employee', 'update_employee', 'delete_employee', 'view_role', 'view_bulk_permission_management'] as $name) {
        expect(Permission::where('name', $name)->exists())->toBeTrue("Expected permission {$name} to exist");
    }

    foreach (['view_dashboard', 'view_module_settings', 'view_user_profile'] as $name) {
        expect(Permission::where('name', $name)->exists())->toBeFalse("Expected exempt page permission {$name} to NOT exist");
    }
});

it('grants tenant_admin every generated permission', function () {
    (new RolesAndPermissionsSeeder)->run();

    $tenantAdmin = Role::where('name', 'tenant_admin')->firstOrFail();
    $allPermissionNames = Permission::where('name', '!=', 'impersonate_users')->pluck('name');

    foreach ($allPermissionNames as $name) {
        expect($tenantAdmin->hasPermissionTo($name))->toBeTrue("Expected tenant_admin to have {$name}");
    }

    expect($tenantAdmin->hasPermissionTo('impersonate_users'))->toBeFalse();
});
