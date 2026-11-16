<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Resource Module Mappings
    |--------------------------------------------------------------------------
    |
    | Reference list of which module/feature each gated Filament resource
    | requires (mirrors what's actually declared via $requiredModule/
    | $requiredFeature + the HasModuleAccess trait on each class). This file
    | is documentation/reference — it is not read at runtime. Resources not
    | listed here (e.g. UserResource, RoleResource, OperatingUnitResource)
    | have no module requirement and are always available.
    |
    */

    'resources' => [
        // Regulation management (hidden package module: regulation_management)
        'RegulationResource' => ['module' => 'regulation_management', 'feature' => null],

        // Personnel Management (module: personal_management)
        'EmployeeResource' => ['module' => 'personal_management', 'feature' => null],
        'EmployeeFunctionResource' => ['module' => 'personal_management', 'feature' => null],
        'EmployeeFunctionAssignmentResource' => ['module' => 'personal_management', 'feature' => null],
        'DrivingLicenseResource' => ['module' => 'personal_management', 'feature' => null],
        'MedicalExaminationResource' => ['module' => 'personal_management', 'feature' => null],
        'QualificationResource' => ['module' => 'personal_management', 'feature' => null],
        'QualificationTypeResource' => ['module' => 'personal_management', 'feature' => null],
        'LanguageSkillResource' => ['module' => 'personal_management', 'feature' => null],
        'AdditionalCertificateResource' => ['module' => 'personal_management', 'feature' => null],
        'SecurityEventResource' => ['module' => 'personal_management', 'feature' => null],
        'EventTypeResource' => ['module' => 'personal_management', 'feature' => null],
        'EventFactorResource' => ['module' => 'personal_management', 'feature' => null],
        'SeverityLevelResource' => ['module' => 'personal_management', 'feature' => null],
        'EventStatusResource' => ['module' => 'personal_management', 'feature' => null],
        'EmployeeMonitoringResource' => ['module' => 'personal_management', 'feature' => null],
        'MonitoringCycleResource' => ['module' => 'personal_management', 'feature' => null],
        'MonitoringEventTypeResource' => ['module' => 'personal_management', 'feature' => null],
        'MonitoringEventResource' => ['module' => 'personal_management', 'feature' => null],
        'EmployeeMonitoringEventExecutionResource' => ['module' => 'personal_management', 'feature' => null],
        'EmployeeSuspensionResource' => ['module' => 'personal_management', 'feature' => null],
        'SuspensionReasonResource' => ['module' => 'personal_management', 'feature' => null],
        'EmployeeActionPlanResource' => ['module' => 'personal_management', 'feature' => null],
        'ActionPlanTaskTypeResource' => ['module' => 'personal_management', 'feature' => null],
        'EmployeeHierarchyResource' => ['module' => 'personal_management', 'feature' => null],
        'EmployeeFieldRequirementResource' => ['module' => 'personal_management', 'feature' => null],
        'FunctionMonitoringEventTypePermissions\\FunctionMonitoringEventTypePermissionResource' => ['module' => 'personal_management', 'feature' => null],

        // Behördenmeldungen (feature: personal_drivermanagement)
        'AuthorityReportResource' => ['module' => 'personal_management', 'feature' => 'personal_drivermanagement'],
        'AuthorityReportSettingResource' => ['module' => 'personal_management', 'feature' => 'personal_drivermanagement'],

        // Ausbildungsmanagement (feature: training_management)
        'ProfessionalExperienceTypeResource' => ['module' => 'personal_management', 'feature' => 'training_management'],
        'LearningUnitTypeResource' => ['module' => 'personal_management', 'feature' => 'training_management'],
        'TrainingContentTypeResource' => ['module' => 'personal_management', 'feature' => 'training_management'],
        'TrainingRouteResource' => ['module' => 'personal_management', 'feature' => 'training_management'],
        'TrainingLocationResource' => ['module' => 'personal_management', 'feature' => 'training_management'],
        'TrainingFeedbackFormResource' => ['module' => 'personal_management', 'feature' => 'training_management'],
        'TrainingManagerFunctionAssignmentResource' => ['module' => 'personal_management', 'feature' => 'training_management'],
        'TrainingAssignmentResource' => ['module' => 'personal_management', 'feature' => 'training_management'],

        // Prüfungsorganisation (feature: exam_organization)
        'ExamTypeResource' => ['module' => 'personal_management', 'feature' => 'exam_organization'],
        'ExamRegistrationResource' => ['module' => 'personal_management', 'feature' => 'exam_organization'],
        'ExamSessionResource' => ['module' => 'personal_management', 'feature' => 'exam_organization'],
        'ExamAssessmentResource' => ['module' => 'personal_management', 'feature' => 'exam_organization'],
        'ExamCertificateResource' => ['module' => 'personal_management', 'feature' => 'exam_organization'],

        // Infrastructure Management (module: infrastructure_module)
        'InfLineResource' => ['module' => 'infrastructure_module', 'feature' => null],
        'InfElementTypeResource' => ['module' => 'infrastructure_module', 'feature' => null],
        'InfElementResource' => ['module' => 'infrastructure_module', 'feature' => null],
        'InfSpeedRestrictionResource' => ['module' => 'infrastructure_module', 'feature' => null],
        'InfSpeedChartVersionResource' => ['module' => 'infrastructure_module', 'feature' => null],

        // Inspektionsmanagement (feature: inf_inspection_management)
        'InfInspectionCycleResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_inspection_management'],
        'InfInspectionExecutionResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_inspection_management'],
        'InfInspectionChecklistResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_inspection_management'],
        'InfDefectResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_inspection_management'],
        'InfDefectSeverityTypeResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_inspection_management'],

        // Fahrplanmanagement (feature: inf_timetable_management)
        'InfZuglaufmeldungTypeResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfStopTypeResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfRailwayOperatorResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfLineSectionResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfTravelTimeResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfTimetablePriceResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfServiceOrderResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfTariffResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfDiscountResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfChangeFeeRuleResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfDistanceTableResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfDistancePriceBandResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfIntegrationClientResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfTimetableLocationMessageResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfTimetableStopDefaultResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfTrainPathResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfTrainPathOrderResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfVehicleTypeResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],

        // Zugleitbetrieb (feature: inf_train_control)
        'ZlbConfigurationResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_train_control'],

        // BÜV NE – Bahnübergangs-Verwaltung (feature: inf_level_crossing)
        'InfLevelCrossingResource' => ['module' => 'infrastructure_module', 'feature' => 'inf_level_crossing'],

        // Global feature, no module requirement
        'ApiKeyResource' => ['module' => null, 'feature' => 'api_access'],
        'ReportScheduleResource' => ['module' => 'report_builder', 'feature' => null],
    ],

    /*
    |--------------------------------------------------------------------------
    | Page Module Mappings
    |--------------------------------------------------------------------------
    */

    'pages' => [
        'SsoSettings' => ['module' => null, 'feature' => 'sso'],
        // Ausbildungsmanagement Pages
        'TraineeDashboard' => ['module' => 'personal_management', 'feature' => 'training_management'],
        'TrainerDashboard' => ['module' => 'personal_management', 'feature' => 'training_management'],
        'TrainingManagerDashboard' => ['module' => 'personal_management', 'feature' => 'training_management'],

        // Prüfungsorganisation Pages
        'CandidateDashboard' => ['module' => 'personal_management', 'feature' => 'exam_organization'],
        'ExaminerDashboard' => ['module' => 'personal_management', 'feature' => 'exam_organization'],
        'ExamOrganizationManagerDashboard' => ['module' => 'personal_management', 'feature' => 'exam_organization'],

        // Infrastructure Management Pages
        'InfrastructureDashboard' => ['module' => 'infrastructure_module', 'feature' => null],
        'SpeedChartViewPage' => ['module' => 'infrastructure_module', 'feature' => null],
        'SymbolEditor' => ['module' => 'infrastructure_module', 'feature' => null],
        'InfInspectionDashboard' => ['module' => 'infrastructure_module', 'feature' => 'inf_inspection_management'],

        // Fahrplanmanagement Pages
        'TimetablePlannerPage' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'InfFahrzeitberechnungPage' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],
        'PriceSheetPage' => ['module' => 'infrastructure_module', 'feature' => 'inf_timetable_management'],

        // Zugleitbetrieb Pages
        'ZlbBookPage' => ['module' => 'infrastructure_module', 'feature' => 'inf_train_control'],
        'ZlbTelephoneBookPage' => ['module' => 'infrastructure_module', 'feature' => 'inf_train_control'],

        // BÜV NE Pages
        'InfLevelCrossingVerzeichnisPage' => ['module' => 'infrastructure_module', 'feature' => 'inf_level_crossing'],
        'InfBuVneRouteOptimizationPage' => ['module' => 'infrastructure_module', 'feature' => 'inf_level_crossing'],
        'InfBuVneWizardPage' => ['module' => 'infrastructure_module', 'feature' => 'inf_level_crossing'],

        // Global feature, no module requirement
        'ApiDocumentation' => ['module' => null, 'feature' => 'api_access'],
        'ReportBuilder' => ['module' => 'report_builder', 'feature' => null],
    ],
];
