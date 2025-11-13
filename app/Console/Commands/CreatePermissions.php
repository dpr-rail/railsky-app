<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;

class CreatePermissions extends Command
{
    protected $signature = 'permissions:create';

    protected $description = 'Create comprehensive CRUD permissions system';

    public function handle()
    {
        $this->info('Creating comprehensive permission system...');

        // Core Resources with CRUD operations
        $resources = [
            // User Management
            'users' => 'User Management',
            'roles' => 'Role Management',
            'permissions' => 'Permission Management',

            // Tenant Management (Super Admin only)
            'tenants' => 'Tenant Management',
            'tenant_subscriptions' => 'Tenant Subscription Management',
            'tenant_billing' => 'Tenant Billing Management',

            // Employee Management
            'employees' => 'Employee Management',
            'employee_documents' => 'Employee Document Management',
            'employee_qualifications' => 'Employee Qualification Management',
            'employee_suspensions' => 'Employee Suspension Management',
            'employee_notes' => 'Employee Notes Management',
            'employee_monitoring' => 'Employee Monitoring Management',

            // Medical/Psychological Management
            'medical_examinations' => 'Medical Examination Management',
            'psychological_examinations' => 'Psychological Examination Management',
            'medical_examination_types' => 'Medical Examination Type Management',

            // Competency Management
            'competency_types' => 'Competency Type Management',
            'competencies' => 'Competency Management',
            'additional_certificates' => 'Additional Certificate Management',

            // Infrastructure Management
            'tracks' => 'Track Management',
            'stations' => 'Station Management',
            'signals' => 'Signal Management',
            'routes' => 'Route Management',
            'operational_points' => 'Operational Point Management',

            // Rolling Stock Management
            'vehicles' => 'Vehicle Management',
            'vehicle_types' => 'Vehicle Type Management',
            'formations' => 'Formation Management',

            // Timetable Management
            'timetables' => 'Timetable Management',
            'train_parts' => 'Train Part Management',
            'operating_periods' => 'Operating Period Management',

            // System Management
            'translations' => 'Translation Management',
            'audit_logs' => 'Audit Log Management',
            'notifications' => 'Notification Management',
            'settings' => 'System Settings Management',

            // Reporting
            'reports' => 'Report Management',
            'exports' => 'Export Management',
            'imports' => 'Import Management',
        ];

        $operations = [
            'view' => 'View/Read access',
            'create' => 'Create new records',
            'edit' => 'Edit existing records',
            'delete' => 'Delete records',
            'manage' => 'Full management access',
        ];

        $created = 0;
        $existing = 0;

        foreach ($resources as $resource => $description) {
            foreach ($operations as $operation => $operationDesc) {
                $permissionName = "{$resource}.{$operation}";

                if (! Permission::where('name', $permissionName)->exists()) {
                    Permission::create([
                        'name' => $permissionName,
                        'guard_name' => 'web',
                        'description' => "{$operationDesc} for {$description}",
                    ]);
                    $created++;
                    $this->line("Created: {$permissionName}");
                } else {
                    $existing++;
                }
            }
        }

        // Special permissions for super admin
        $superAdminPermissions = [
            'system.manage' => 'Full system management access',
            'tenants.impersonate' => 'Impersonate tenant users',
            'system.settings' => 'Manage system-wide settings',
            'api.documentation' => 'Access API documentation',
        ];

        foreach ($superAdminPermissions as $permission => $description) {
            if (! Permission::where('name', $permission)->exists()) {
                Permission::create([
                    'name' => $permission,
                    'guard_name' => 'web',
                    'description' => $description,
                ]);
                $created++;
                $this->line("Created: {$permission}");
            } else {
                $existing++;
            }
        }

        $this->info('Permission creation completed!');
        $this->info("Created: {$created} permissions");
        $this->info("Already existing: {$existing} permissions");
        $this->info('Total permissions in system: '.Permission::count());

        return 0;
    }
}
