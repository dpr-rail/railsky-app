<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TrainingManagementRolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Training Management Permissions
        $permissions = [
            // Trainee Permissions
            'view_own_training_assignment',
            'record_own_learning_unit',
            'submit_trainee_feedback',
            'view_own_training_progress',

            // Trainer Permissions (Internal Employee with TF function)
            'view_assigned_trainees',
            'confirm_learning_record',
            'reject_learning_record',
            'submit_trainer_feedback',

            // Training Manager Permissions
            'manage_training_content_types',
            'manage_professional_experience_types',
            'manage_learning_unit_types',
            'manage_training_routes',
            'manage_training_locations',
            'manage_training_requirements',
            'create_training_assignment',
            'modify_training_assignment',
            'view_all_training_assignments',
            'view_training_progress_reports',
            'manage_feedback_forms',

            // Configuration (Tenant Admin)
            'configure_training_management_settings',
            'assign_training_managers_to_functions',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create Training Manager Role
        $trainingManagerRole = Role::firstOrCreate(['name' => 'TrainingManager']);
        $trainingManagerRole->givePermissionTo([
            'manage_training_content_types',
            'manage_professional_experience_types',
            'manage_learning_unit_types',
            'manage_training_routes',
            'manage_training_locations',
            'manage_training_requirements',
            'create_training_assignment',
            'modify_training_assignment',
            'view_all_training_assignments',
            'view_training_progress_reports',
            'manage_feedback_forms',
        ]);

        // Create Trainee Role (or update existing if it already exists from Personnel Management)
        $traineeRole = Role::firstOrCreate(['name' => 'Trainee']);
        $traineeRole->givePermissionTo([
            'view_own_training_assignment',
            'record_own_learning_unit',
            'submit_trainee_feedback',
            'view_own_training_progress',
        ]);

        // Note: Trainer permissions are assigned via EmployeeFunctionAssignmentObserver
        // when an employee is assigned a function with is_driver_function = true
        // The following permissions will be granted dynamically:
        // - view_assigned_trainees
        // - confirm_learning_record
        // - reject_learning_record
        // - submit_trainer_feedback
    }
}
