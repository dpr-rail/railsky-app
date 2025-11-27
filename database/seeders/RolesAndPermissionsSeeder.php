<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run()
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Infrastructure Module Permissions (EIU)
        $infrastructurePermissions = [
            'view_infrastructure',
            'create_infrastructure',
            'update_infrastructure',
            'delete_infrastructure',
            'manage_tracks',
            'manage_stations',
            'manage_signals',
            'manage_switches',
            'manage_level_crossings',
            'manage_tunnels',
            'manage_bridges',
            'manage_platforms',
            'manage_operational_points',
            'view_infrastructure_reports',
            'export_infrastructure_data',
        ];

        // Personnel Module Permissions (EVU)
        $personnelPermissions = [
            'view_personnel',
            'create_personnel',
            'update_personnel',
            'delete_personnel',
            'manage_drivers',
            'manage_conductors',
            'manage_dispatchers',
            'manage_maintenance_staff',
            'manage_shifts',
            'manage_qualifications',
            'manage_certifications',
            'manage_training',
            'view_personnel_reports',
            'export_personnel_data',
        ];

        // Rolling Stock Permissions
        $rollingStockPermissions = [
            'view_rolling_stock',
            'create_rolling_stock',
            'update_rolling_stock',
            'delete_rolling_stock',
            'manage_locomotives',
            'manage_wagons',
            'manage_passenger_cars',
            'manage_maintenance_schedules',
            'view_rolling_stock_reports',
        ];

        // Timetable Permissions
        $timetablePermissions = [
            'view_timetables',
            'create_timetables',
            'update_timetables',
            'delete_timetables',
            'manage_train_paths',
            'manage_service_calendars',
            'manage_operating_periods',
            'publish_timetables',
            'view_timetable_reports',
        ];

        // System Administration Permissions
        $systemPermissions = [
            'view_users',
            'create_users',
            'update_users',
            'delete_users',
            'manage_roles',
            'manage_permissions',
            'view_audit_logs',
            'manage_settings',
            'manage_api_keys',
            'view_system_reports',
        ];

        // Tenant Management Permissions (Super Admin only)
        $tenantPermissions = [
            'view_tenants',
            'create_tenants',
            'update_tenants',
            'delete_tenants',
            'manage_tenant_subscriptions',
            'manage_tenant_modules',
            'setup_tenant_database',
            'view_tenant_reports',
        ];

        // Create all permissions
        $allPermissions = array_merge(
            $infrastructurePermissions,
            $personnelPermissions,
            $rollingStockPermissions,
            $timetablePermissions,
            $systemPermissions,
            $tenantPermissions
        );

        foreach ($allPermissions as $permission) {
            Permission::create(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create roles and assign permissions

        // Super Admin - has all permissions
        $superAdmin = Role::create(['name' => 'super_admin', 'guard_name' => 'web']);
        $superAdmin->givePermissionTo(Permission::all());

        // Tenant Admin - has all permissions except tenant management
        $tenantAdmin = Role::create(['name' => 'tenant_admin', 'guard_name' => 'web']);
        $tenantAdmin->givePermissionTo(array_merge(
            $infrastructurePermissions,
            $personnelPermissions,
            $rollingStockPermissions,
            $timetablePermissions,
            $systemPermissions
        ));

        // Infrastructure Manager (EIU)
        $infrastructureManager = Role::create(['name' => 'infrastructure_manager', 'guard_name' => 'web']);
        $infrastructureManager->givePermissionTo(array_merge(
            $infrastructurePermissions,
            array_filter($timetablePermissions, fn ($p) => str_contains($p, 'view'))
        ));

        // Infrastructure Operator (EIU)
        $infrastructureOperator = Role::create(['name' => 'infrastructure_operator', 'guard_name' => 'web']);
        $infrastructureOperator->givePermissionTo([
            'view_infrastructure',
            'update_infrastructure',
            'manage_tracks',
            'manage_stations',
            'manage_signals',
            'manage_switches',
            'view_infrastructure_reports',
        ]);

        // Personnel Manager (EVU)
        $personnelManager = Role::create(['name' => 'personnel_manager', 'guard_name' => 'web']);
        $personnelManager->givePermissionTo($personnelPermissions);

        // Train Driver (EVU)
        $trainDriver = Role::create(['name' => 'train_driver', 'guard_name' => 'web']);
        $trainDriver->givePermissionTo([
            'view_personnel',
            'view_rolling_stock',
            'view_timetables',
        ]);

        // Dispatcher (EVU/EIU)
        $dispatcher = Role::create(['name' => 'dispatcher', 'guard_name' => 'web']);
        $dispatcher->givePermissionTo([
            'view_infrastructure',
            'view_rolling_stock',
            'view_timetables',
            'update_timetables',
            'manage_train_paths',
            'view_infrastructure_reports',
            'view_timetable_reports',
        ]);

        // Maintenance Staff
        $maintenanceStaff = Role::create(['name' => 'maintenance_staff', 'guard_name' => 'web']);
        $maintenanceStaff->givePermissionTo([
            'view_infrastructure',
            'update_infrastructure',
            'view_rolling_stock',
            'update_rolling_stock',
            'manage_maintenance_schedules',
        ]);

        // Read-only User
        $viewer = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->givePermissionTo(
            array_filter($allPermissions, fn ($p) => str_starts_with($p, 'view_'))
        );

        $this->command->info('Roles and permissions seeded successfully!');
    }
}
