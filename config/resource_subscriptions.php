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
            'module' => 'personal_management',
            'feature' => null,
        ],
        'EmployeeFunctionResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'EmployeeFunctionAssignmentResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'DrivingLicenseResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'MedicalExaminationResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'QualificationResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'QualificationTypeResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'LanguageSkillResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'AdditionalCertificateResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'SecurityEventResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'EventTypeResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'EventFactorResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'SeverityLevelResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'EventStatusResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'EmployeeMonitoringResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'MonitoringCycleResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'MonitoringEventTypeResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'MonitoringEventResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'EmployeeMonitoringEventExecutionResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'EmployeeSuspensionResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'SuspensionReasonResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'EmployeeActionPlanResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'ActionPlanTaskTypeResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],
        'EmployeeHierarchyResource' => [
            'module' => 'personal_management',
            'feature' => null,
        ],

        // Training Management Resources (Feature: training_management)
        'ProfessionalExperienceTypeResource' => [
            'module' => 'personal_management',
            'feature' => 'training_management',
        ],
        'LearningUnitTypeResource' => [
            'module' => 'personal_management',
            'feature' => 'training_management',
        ],
        'TrainingContentTypeResource' => [
            'module' => 'personal_management',
            'feature' => 'training_management',
        ],
        'TrainingRouteResource' => [
            'module' => 'personal_management',
            'feature' => 'training_management',
        ],
        'TrainingLocationResource' => [
            'module' => 'personal_management',
            'feature' => 'training_management',
        ],
        'TrainingFeedbackFormResource' => [
            'module' => 'personal_management',
            'feature' => 'training_management',
        ],
        'TrainingManagerFunctionAssignmentResource' => [
            'module' => 'personal_management',
            'feature' => 'training_management',
        ],
        'TrainingAssignmentResource' => [
            'module' => 'personal_management',
            'feature' => 'training_management',
        ],

        // Exam Organization Resources (Feature: exam_organization)
        'ExamTypeResource' => [
            'module' => 'personal_management',
            'feature' => 'exam_organization',
        ],
        'ExamRegistrationResource' => [
            'module' => 'personal_management',
            'feature' => 'exam_organization',
        ],
        'ExamSessionResource' => [
            'module' => 'personal_management',
            'feature' => 'exam_organization',
        ],
        'ExamAssessmentResource' => [
            'module' => 'personal_management',
            'feature' => 'exam_organization',
        ],
        'ExamCertificateResource' => [
            'module' => 'personal_management',
            'feature' => 'exam_organization',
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

        // Infrastructure Management Resources
        'InfLineResource' => [
            'module' => 'infrastructure_module',
            'feature' => null,
        ],
        'InfElementTypeResource' => [
            'module' => 'infrastructure_module',
            'feature' => null,
        ],
        'InfElementResource' => [
            'module' => 'infrastructure_module',
            'feature' => null,
        ],
        'InfSpeedRestrictionResource' => [
            'module' => 'infrastructure_module',
            'feature' => null,
        ],
        'InfSpeedChartVersionResource' => [
            'module' => 'infrastructure_module',
            'feature' => null,
        ],

        // Infrastructure Inspection Management (Feature: inf_inspection_management)
        'InfInspectionCycleResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_inspection_management',
        ],
        'InfInspectionExecutionResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_inspection_management',
        ],
        'InfDefectResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_inspection_management',
        ],
        'InfDefectSeverityTypeResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_inspection_management',
        ],

        // Timetable Management Resources
        'InfZuglaufmeldungTypeResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfStopTypeResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfRailwayOperatorResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfLineSectionResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfSectionKeyResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfTravelTimeResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfTimetablePriceResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfTimetableLocationMessageResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfTimetableStopDefaultResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfTrainPathResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfTrainPathOrderResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfVehicleTypeResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],

        // Track Geometry Measurement (GLM) — Feature: inf_track_geometry
        'InfGlmImportModelResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_track_geometry',
        ],
        'InfGlmMeasurementResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_track_geometry',
        ],

        // Zugleitbetrieb (Train Control) — Feature: inf_train_control
        'ZlbConfigurationResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_train_control',
        ],

        // BÜV NE – Bahnübergangs-Verwaltung — Feature: inf_level_crossing
        'InfLevelCrossingResource' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_level_crossing',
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
        // Training Management Pages
        'TraineeDashboard' => [
            'module' => 'personal_management',
            'feature' => 'training_management',
        ],
        'TrainerDashboard' => [
            'module' => 'personal_management',
            'feature' => 'training_management',
        ],
        'TrainingManagerDashboard' => [
            'module' => 'personal_management',
            'feature' => 'training_management',
        ],

        // Exam Organization Pages
        'CandidateDashboard' => [
            'module' => 'personal_management',
            'feature' => 'exam_organization',
        ],
        'ExaminerDashboard' => [
            'module' => 'personal_management',
            'feature' => 'exam_organization',
        ],
        'ExamOrganizationManagerDashboard' => [
            'module' => 'personal_management',
            'feature' => 'exam_organization',
        ],

        // Infrastructure Management Pages
        'SpeedChartViewPage' => [
            'module' => 'infrastructure_module',
            'feature' => null,
        ],
        'InfInspectionDashboard' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_inspection_management',
        ],

        // Timetable Management Pages
        'TimetablePlannerPage' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],
        'InfFahrzeitberechnungPage' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_timetable_management',
        ],

        // Track Geometry Measurement Pages
        'InfGlmVisualizationPage' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_track_geometry',
        ],

        // Zugleitbetrieb (Train Control) Pages — Feature: inf_train_control
        'ZlbBookPage' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_train_control',
        ],
        'ZlbTelephoneBookPage' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_train_control',
        ],

        // BÜV NE Pages — Feature: inf_level_crossing
        'InfLevelCrossingVerzeichnisPage' => [
            'module' => 'infrastructure_module',
            'feature' => 'inf_level_crossing',
        ],
    ],
];
