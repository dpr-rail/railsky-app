<?php

/**
 * API Permissions Configuration
 *
 * Maps API endpoints/resources to required billable items (modules, features, operating units)
 */

return [
    /**
     * Personnel Management API - Requires 'personnel_api' feature
     */
    'personnel_management' => [
        'module' => 'personnel_management',
        'api_feature' => 'personnel_api',

        'endpoints' => [
            // Core Personnel Resources (included in module)
            'employees' => [
                'feature' => null,
                'operating_unit' => 'personnel_operating_unit',
            ],
            
            // Event/Monitoring Management - Requires additional feature
            'employee_monitorings' => [
                'feature' => 'monitoring_management',
                'operating_unit' => 'personnel_operating_unit',
            ],
            'monitoring_events' => [
                'feature' => 'monitoring_management',
                'operating_unit' => 'personnel_operating_unit',
            ],
            
            // Training Management - Billable feature
            'training_plans' => [
                'feature' => 'training_management',
                'operating_unit' => 'personnel_operating_unit',
            ],
            
            // Exam Organization - Billable feature
            'exams' => [
                'feature' => 'exam_organization',
                'operating_unit' => 'personnel_operating_unit',
            ],
        ],
    ],

    /**
     * Sync API - Flutter App (no API feature required)
     */
    'sync' => [
        'endpoints' => [
            'sync/full' => [
                'module' => 'personnel_management',
                'feature' => null,
                'api_feature' => null,
            ],
        ],
    ],
];
