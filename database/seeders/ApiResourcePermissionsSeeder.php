<?php

namespace Database\Seeders;

use App\Models\BillableItem;
use App\Models\ModuleFeatureResourceAccess;
use App\Models\ResourcePermission;
use Illuminate\Database\Seeder;

class ApiResourcePermissionsSeeder extends Seeder
{
    /**
     * Seed the Permission Matrix for API access control
     *
     * This registers all API-accessible database tables and Filament Resources
     * in the Permission Matrix, allowing Super-Admin to control which modules/features
     * can access which API endpoints.
     */
    public function run(): void
    {
        $this->command->info('Seeding API Resource Permissions...');

        // Register database tables for API access
        $this->registerDatabaseTables();

        // Register Filament Resources for API access
        $this->registerFilamentResources();

        // Grant default access to modules
        $this->grantDefaultAccess();

        $this->command->info('✅ API Resource Permissions seeded successfully!');
    }

    /**
     * Register all API-accessible database tables in Permission Matrix
     */
    protected function registerDatabaseTables(): void
    {
        $this->command->info('  - Registering database tables...');

        $personnelTables = [
            // Core Personnel Tables
            ['table' => 'employees', 'name' => 'Employees', 'group' => 'Personnel Management'],
            ['table' => 'employee_qualifications', 'name' => 'Employee Qualifications', 'group' => 'Personnel Management'],
            ['table' => 'driving_licenses', 'name' => 'Driving Licenses', 'group' => 'Personnel Management'],
            ['table' => 'language_skills', 'name' => 'Language Skills', 'group' => 'Personnel Management'],
            ['table' => 'additional_certificates', 'name' => 'Additional Certificates', 'group' => 'Personnel Management'],
            ['table' => 'medical_examinations', 'name' => 'Medical Examinations', 'group' => 'Personnel Management'],
            ['table' => 'employee_function_assignments', 'name' => 'Function Assignments', 'group' => 'Personnel Management'],
            ['table' => 'employee_division_assignments', 'name' => 'Division Assignments', 'group' => 'Personnel Management'],
            ['table' => 'employee_suspensions', 'name' => 'Employee Suspensions', 'group' => 'Personnel Management'],
            ['table' => 'employee_monitorings', 'name' => 'Employee Monitorings', 'group' => 'Personnel Management'],
            ['table' => 'employee_monitoring_event_executions', 'name' => 'Monitoring Event Executions', 'group' => 'Personnel Management'],
            ['table' => 'employee_action_plans', 'name' => 'Action Plans', 'group' => 'Personnel Management'],
            ['table' => 'employee_action_plan_tasks', 'name' => 'Action Plan Tasks', 'group' => 'Personnel Management'],
            ['table' => 'security_events', 'name' => 'Security Events', 'group' => 'Personnel Management'],
            ['table' => 'security_event_involved_persons', 'name' => 'Security Event Involved Persons', 'group' => 'Personnel Management'],
        ];

        foreach ($personnelTables as $tableData) {
            ResourcePermission::updateOrCreate(
                [
                    'resource_type' => ResourcePermission::TYPE_TABLE,
                    'resource_class' => $tableData['table'],
                ],
                [
                    'resource_name' => $tableData['name'],
                    'resource_group' => $tableData['group'],
                    'is_system_resource' => false,
                    'description' => "API access to {$tableData['name']} table",
                ]
            );
        }

        $this->command->info("    ✓ Registered " . count($personnelTables) . " personnel tables");
    }

    /**
     * Register Filament Resources and Pages for API access
     */
    protected function registerFilamentResources(): void
    {
        $this->command->info('  - Registering Filament Resources & Pages...');

        // Register ApiKeyResource as requiring api_access feature
        $apiKeyResource = ResourcePermission::updateOrCreate(
            [
                'resource_type' => ResourcePermission::TYPE_RESOURCE,
                'resource_class' => 'App\\Filament\\Admin\\Resources\\ApiKeyResource',
            ],
            [
                'resource_name' => 'API Keys',
                'resource_group' => 'System',
                'is_system_resource' => false, // Requires api_access feature
                'description' => 'Manage API keys for third-party integrations',
            ]
        );

        // Register ApiDocumentation Page as requiring personnel_module OR infrastructure_module
        $apiDocPage = ResourcePermission::updateOrCreate(
            [
                'resource_type' => ResourcePermission::TYPE_PAGE,
                'resource_class' => 'App\\Filament\\Admin\\Pages\\ApiDocumentation',
            ],
            [
                'resource_name' => 'API Documentation',
                'resource_group' => 'System',
                'is_system_resource' => false, // Requires at least one module
                'description' => 'View API documentation (Swagger/OpenAPI) for subscribed modules',
            ]
        );

        $this->command->info("    ✓ Registered ApiKeyResource and ApiDocumentation Page");
    }

    /**
     * Grant default access to modules
     *
     * By default, all personnel_module subscribers get access to personnel tables
     */
    protected function grantDefaultAccess(): void
    {
        $this->command->info('  - Granting default access...');

        // Get personnel_module
        $personnelModule = BillableItem::where('code', 'personnel_module')->first();

        if (!$personnelModule) {
            $this->command->warn('    ⚠ personnel_module not found in billable_items. Skipping default access grants.');
            return;
        }

        // Get all personnel tables
        $personnelTableResources = ResourcePermission::where('resource_type', ResourcePermission::TYPE_TABLE)
            ->where('resource_group', 'Personnel Management')
            ->get();

        foreach ($personnelTableResources as $resource) {
            ModuleFeatureResourceAccess::updateOrCreate(
                [
                    'billable_item_code' => $personnelModule->code,
                    'resource_permission_id' => $resource->id,
                ],
                [
                    'can_access' => true,
                ]
            );
        }

        $this->command->info("    ✓ Granted personnel_module access to " . $personnelTableResources->count() . " tables");

        // Grant api_access feature to ApiKeyResource
        $apiAccessFeature = BillableItem::where('code', 'api_access')->first();
        $apiKeyResource = ResourcePermission::where('resource_class', 'App\\Filament\\Admin\\Resources\\ApiKeyResource')->first();

        if ($apiAccessFeature && $apiKeyResource) {
            ModuleFeatureResourceAccess::updateOrCreate(
                [
                    'billable_item_code' => $apiAccessFeature->code,
                    'resource_permission_id' => $apiKeyResource->id,
                ],
                [
                    'can_access' => true,
                ]
            );

            $this->command->info("    ✓ Granted api_access feature to ApiKeyResource");
        }

        // Grant personnel_module access to ApiDocumentation Page
        $apiDocPage = ResourcePermission::where('resource_class', 'App\\Filament\\Admin\\Pages\\ApiDocumentation')->first();

        if ($personnelModule && $apiDocPage) {
            ModuleFeatureResourceAccess::updateOrCreate(
                [
                    'billable_item_code' => $personnelModule->code,
                    'resource_permission_id' => $apiDocPage->id,
                ],
                [
                    'can_access' => true,
                ]
            );

            $this->command->info("    ✓ Granted personnel_module access to ApiDocumentation Page");
        }
    }
}
