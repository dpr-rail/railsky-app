<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Resource Subscription Mappings
    |--------------------------------------------------------------------------
    |
    | Define which modules/features are required for each Filament resource.
    | Format:
    | 'ResourceClassName' => [
    |     'module' => 'module_code',  // or null
    |     'feature' => 'feature_code', // or null
    | ],
    |
    */

    'resources' => [
        // Personnel Management Resources
        'EmployeeResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'EmployeeFunctionResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'EmployeeFunctionAssignmentResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'DrivingLicenseResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'MedicalExaminationResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'QualificationResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'QualificationTypeResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'LanguageSkillResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'AdditionalCertificateResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'SecurityEventResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'EventTypeResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'EventFactorResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'SeverityLevelResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'EventStatusResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'EmployeeMonitoringResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'MonitoringCycleResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'MonitoringEventTypeResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'MonitoringEventResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'EmployeeMonitoringEventExecutionResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'EmployeeSuspensionResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'SuspensionReasonResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'EmployeeActionPlanResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'ActionPlanTaskTypeResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],
        'EmployeeHierarchyResource' => [
            'module' => 'personnel_module',
            'feature' => null,
        ],

        // Infrastructure Management Resources
        // Add infrastructure resources here when ready
        // 'InfrastructureResource' => [
        //     'module' => 'infrastructure_module',
        //     'feature' => null,
        // ],

        // Feature-based Resources (require specific features)
        // Example for API documentation access
        // 'ApiDocumentationResource' => [
        //     'module' => null,
        //     'feature' => 'api_access',
        // ],

        // Operational Division and Deployment Location
        // These might be part of core or a specific module
        'OperationalDivisionResource' => [
            'module' => null, // Available in core
            'feature' => null,
        ],
        'DeploymentLocationResource' => [
            'module' => null, // Available in core
            'feature' => null,
        ],
        'OperatingUnitResource' => [
            'module' => null, // Available in core
            'feature' => null,
        ],

        // System Resources - no subscription required
        'TenantUserResource' => [
            'module' => null,
            'feature' => null,
        ],
        'DesignThemeResource' => [
            'module' => null,
            'feature' => null,
        ],
        'InvoiceResource' => [
            'module' => null,
            'feature' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Page Subscription Mappings
    |--------------------------------------------------------------------------
    |
    | Define which modules/features are required for each Filament page.
    |
    */

    'pages' => [
        // Example pages
        // 'TrainingManagement' => [
        //     'module' => 'personnel_module',
        //     'feature' => 'training_management',
        // ],
        // 'ExamOrganization' => [
        //     'module' => 'personnel_module',
        //     'feature' => 'exam_organization',
        // ],
    ],
];
