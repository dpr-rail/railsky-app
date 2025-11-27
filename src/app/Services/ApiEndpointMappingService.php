<?php

namespace App\Services;

/**
 * API Endpoint Mapping Service
 *
 * Maps API endpoints to database tables for subscription access control.
 * This allows the Permission Matrix (ResourcePermission) to control API access.
 */
class ApiEndpointMappingService
{
    /**
     * Map API endpoint patterns to database table names
     *
     * Pattern format: endpoint path => table name
     */
    protected array $endpointToTableMap = [
        // Personnel Management API
        'personnel/employees' => 'employees',
        'personnel/employee-qualifications' => 'employee_qualifications',
        'personnel/driving-licenses' => 'driving_licenses',
        'personnel/language-skills' => 'language_skills',
        'personnel/additional-certificates' => 'additional_certificates',
        'personnel/medical-examinations' => 'medical_examinations',
        'personnel/function-assignments' => 'employee_function_assignments',
        'personnel/division-assignments' => 'employee_division_assignments',
        'personnel/suspensions' => 'employee_suspensions',
        'personnel/employee-monitorings' => 'employee_monitorings',
        'personnel/monitoring-events' => 'employee_monitoring_event_executions',
        'personnel/action-plans' => 'employee_action_plans',
        'personnel/action-plan-tasks' => 'employee_action_plan_tasks',
        'personnel/security-events' => 'security_events',
        'personnel/security-event-involved-persons' => 'security_event_involved_persons',

        // Security Events (dedicated endpoints)
        'security-events' => 'security_events',

        // Sync endpoints (all personnel tables)
        'sync/initial' => 'employees', // Main table - if you have access to employees, you have personnel module
        'sync/full' => 'employees',
        'sync/delta' => 'employees',

        // Infrastructure Management API (when implemented)
        // 'infrastructure/networks' => 'railml_infrastructure_networks',
        // 'infrastructure/lines' => 'railml_infrastructure_lines',
        // etc.
    ];

    /**
     * Get table name from API endpoint path
     */
    public function getTableFromEndpoint(string $path): ?string
    {
        // Remove leading/trailing slashes and 'api/v1/' prefix
        $path = trim($path, '/');
        $path = preg_replace('#^api/v\d+/#', '', $path);

        // Remove ID parameters (e.g., /employees/123 => /employees)
        $path = preg_replace('#/\d+(/|$)#', '', $path);

        // Check exact matches
        if (isset($this->endpointToTableMap[$path])) {
            return $this->endpointToTableMap[$path];
        }

        // Check partial matches (for nested endpoints)
        foreach ($this->endpointToTableMap as $pattern => $table) {
            if (str_starts_with($path, $pattern)) {
                return $table;
            }
        }

        return null;
    }

    /**
     * Get module code from API endpoint path
     *
     * Determines which module this endpoint belongs to
     */
    public function getModuleFromEndpoint(string $path): ?string
    {
        $path = trim($path, '/');
        $path = preg_replace('#^api/v\d+/#', '', $path);

        if (str_starts_with($path, 'personnel/') || str_starts_with($path, 'sync/')) {
            return 'personnel_management';
        }

        if (str_starts_with($path, 'infrastructure/')) {
            return 'infrastructure_management';
        }

        // Auth endpoints don't require module
        if (str_starts_with($path, 'auth/')) {
            return null;
        }

        // Security events are part of personnel module
        if (str_starts_with($path, 'security-events')) {
            return 'personnel_management';
        }

        return null;
    }

    /**
     * Check if endpoint requires API access feature
     *
     * Most API endpoints require the api_access feature to be purchased.
     * Only sync endpoints (for Flutter app) and auth endpoints are exempt.
     */
    public function requiresApiAccessFeature(string $path): bool
    {
        $path = trim($path, '/');
        $path = preg_replace('#^api/v\d+/#', '', $path);

        // Sync endpoints for Flutter app don't require api_access feature
        if (str_starts_with($path, 'sync/')) {
            return false;
        }

        // Auth endpoints don't require api_access feature
        if (str_starts_with($path, 'auth/')) {
            return false;
        }

        // All other API endpoints require api_access feature
        return true;
    }

    /**
     * Get all tables for a specific module
     */
    public function getTablesForModule(string $moduleCode): array
    {
        $tables = [];

        foreach ($this->endpointToTableMap as $endpoint => $table) {
            if ($this->getModuleFromEndpoint($endpoint) === $moduleCode) {
                $tables[] = $table;
            }
        }

        return array_unique($tables);
    }

    /**
     * Check if endpoint is for creating Operating Units
     */
    public function isOperatingUnitCreateEndpoint(string $path, string $method): bool
    {
        if ($method !== 'POST') {
            return false;
        }

        $path = trim($path, '/');
        $path = preg_replace('#^api/v\d+/#', '', $path);

        // Check for operating unit creation endpoints
        $operatingUnitEndpoints = [
            'personnel/operational-divisions',
            'personnel/operating-units',
            'infrastructure/operating-units',
        ];

        foreach ($operatingUnitEndpoints as $endpoint) {
            if (str_starts_with($path, $endpoint)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get operating unit code from endpoint
     */
    public function getOperatingUnitCode(string $path): ?string
    {
        $path = trim($path, '/');
        $path = preg_replace('#^api/v\d+/#', '', $path);

        if (str_starts_with($path, 'personnel/')) {
            return 'personnel_operating_unit';
        }

        if (str_starts_with($path, 'infrastructure/')) {
            return 'infrastructure_operating_unit';
        }

        return null;
    }
}
