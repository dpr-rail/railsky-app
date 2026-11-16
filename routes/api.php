<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes (no authentication required)
Route::prefix('v1')->group(function () {
    // Auth endpoints — throttled to prevent brute-force, and gated behind the
    // 'mobile_app_access' master switch (Module Settings page)
    Route::post('/auth/login', [\App\Http\Controllers\Api\V1\AuthController::class, 'login'])
        ->middleware(['throttle:10,1', 'mobile.app.enabled']);
    Route::post('/auth/exchange-onboarding-token', [\App\Http\Controllers\Api\V1\AuthController::class, 'exchangeOnboardingToken'])
        ->middleware(['throttle:10,1', 'mobile.app.enabled']);

    // Public branding (installation name + admin logo) so the mobile app can show it
    // on the login screen before any token exists.
    Route::get('/branding', [\App\Http\Controllers\Api\V1\BrandingController::class, 'show'])
        ->middleware(['throttle:30,1', 'mobile.app.enabled']);
    Route::get('/branding/logo', [\App\Http\Controllers\Api\V1\BrandingController::class, 'logo'])
        ->middleware(['throttle:30,1', 'mobile.app.enabled']);

    // Reservail webhook receiver (authenticated via shared secret in ReservailWebhookMiddleware)
    Route::post('/reservail/webhook',
        [\App\Http\Controllers\Api\V1\ReservailWebhookController::class, 'receive'])
        ->middleware('reservail.webhook')
        ->name('api.reservail.webhook');

    // Occupancy reports of external systems (track sensors etc.), authenticated by integration token
    Route::middleware(['throttle:600,1', 'integration.client:occupancy:write'])
        ->post('/service-facilities/occupancy', [\App\Http\Controllers\Api\V1\OccupancyApiController::class, 'store'])
        ->name('api.occupancy.store');
    Route::middleware(['throttle:600,1', 'integration.client:occupancy:read'])
        ->get('/service-facilities/occupancy', [\App\Http\Controllers\Api\V1\OccupancyApiController::class, 'index'])
        ->name('api.occupancy.index');
});

// Protected routes (Sanctum authentication + Device Binding + Rate Limiting)
Route::prefix('v1')
    ->middleware([
        'auth:sanctum',
        'mobile.app.enabled',
        'device.binding',
        \App\Http\Middleware\ApiRateLimitMiddleware::class,
        \App\Http\Middleware\ApiRequestLoggerMiddleware::class,
    ])
    ->group(function () {
        // Auth endpoints
        Route::post('/auth/logout', [\App\Http\Controllers\Api\V1\AuthController::class, 'logout']);
        Route::post('/auth/logout-all', [\App\Http\Controllers\Api\V1\AuthController::class, 'logoutAll']);
        Route::post('/auth/refresh', [\App\Http\Controllers\Api\V1\AuthController::class, 'refresh']);
        Route::get('/auth/me', [\App\Http\Controllers\Api\V1\AuthController::class, 'me']);

        // User module list — Flutter module selector
        Route::get('/user/modules', [\App\Http\Controllers\Api\V1\AuthController::class, 'modules']);

        // Infrastructure Module API (Flutter App) — no api_access feature required, just module subscription
        Route::prefix('infrastructure')
            ->middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':infrastructure_module'])
            ->group(function () {
                Route::get('/sync/initial', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'syncInitial']);
                Route::get('/sync/delta', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'syncDelta']);

                Route::get('/lines', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'lines']);

                Route::get('/elements', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'elements']);
                Route::get('/elements/{id}', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'elementDetail'])
                    ->where('id', '[0-9]+');

                Route::get('/inspections', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'inspections']);
                Route::post('/inspections/{id}/execute', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'executeInspection'])
                    ->where('id', '[0-9]+');

                Route::get('/defects', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'defects']);
                Route::post('/defects', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'createDefect']);
                Route::patch('/defects/{id}', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'updateDefect'])
                    ->where('id', '[0-9]+');

                Route::get('/executions/{id}/checklist', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'executionChecklist'])
                    ->where('id', '[0-9]+');
                Route::post('/executions/{id}/checklist/results', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'saveChecklistResults'])
                    ->where('id', '[0-9]+');
                Route::post('/executions/{id}/complete', [\App\Http\Controllers\Api\V1\InfrastructureApiController::class, 'completeExecution'])
                    ->where('id', '[0-9]+');
            });

        // Ausbildungsmanagement (Flutter App) — requires personal_management module
        // AND the training_management feature to be enabled.
        Route::prefix('training')
            ->middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management,training_management'])
            ->group(function () {
                Route::get('/context', [\App\Http\Controllers\Api\V1\TrainingApiController::class, 'trainingContext']);

                Route::get('/sync/initial', [\App\Http\Controllers\Api\V1\TrainingApiController::class, 'syncInitial']);
                Route::get('/sync/delta', [\App\Http\Controllers\Api\V1\TrainingApiController::class, 'syncDelta']);

                Route::post('/content-records', [\App\Http\Controllers\Api\V1\TrainingApiController::class, 'createContentLearningRecord']);
                Route::post('/route-location-records', [\App\Http\Controllers\Api\V1\TrainingApiController::class, 'createRouteLocationLearningRecord']);

                Route::post('/{type}-records/{id}/confirm', [\App\Http\Controllers\Api\V1\TrainingApiController::class, 'confirmLearningRecord'])
                    ->where(['type' => 'content|route-location', 'id' => '[0-9]+']);
                Route::post('/{type}-records/{id}/reject', [\App\Http\Controllers\Api\V1\TrainingApiController::class, 'rejectLearningRecord'])
                    ->where(['type' => 'content|route-location', 'id' => '[0-9]+']);

                Route::get('/assignments/{id}/progress', [\App\Http\Controllers\Api\V1\TrainingApiController::class, 'assignmentProgress'])
                    ->where('id', '[0-9]+');
                Route::get('/trainer/overview', [\App\Http\Controllers\Api\V1\TrainingApiController::class, 'traineeProgressOverview']);
            });

        // Prüfungsmanagement (Flutter App) — requires personal_management module
        // AND the exam_organization feature to be enabled.
        Route::prefix('exams')
            ->middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management,exam_organization'])
            ->group(function () {
                Route::get('/context', [\App\Http\Controllers\Api\V1\ExamApiController::class, 'context']);
                Route::get('/sessions', [\App\Http\Controllers\Api\V1\ExamApiController::class, 'sessions']);

                Route::post('/sessions/{id}/start', [\App\Http\Controllers\Api\V1\ExamApiController::class, 'startSession'])
                    ->where('id', '[0-9]+');
                Route::put('/sessions/{id}/assessment', [\App\Http\Controllers\Api\V1\ExamApiController::class, 'saveAssessment'])
                    ->where('id', '[0-9]+');

                Route::post('/assessments/{id}/submit', [\App\Http\Controllers\Api\V1\ExamApiController::class, 'submitAssessment'])
                    ->where('id', '[0-9]+');

                Route::post('/approvals/{id}/approve', [\App\Http\Controllers\Api\V1\ExamApiController::class, 'approve'])
                    ->where('id', '[0-9]+');
                Route::post('/approvals/{id}/reject', [\App\Http\Controllers\Api\V1\ExamApiController::class, 'reject'])
                    ->where('id', '[0-9]+');
            });

        // Sync endpoints (Flutter App) - Require personnel_module, NO api_access feature needed
        Route::middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management'])
            ->group(function () {
                Route::get('/sync/initial', [\App\Http\Controllers\Api\V1\SyncController::class, 'initialSync']);
                Route::get('/sync/full', [\App\Http\Controllers\Api\V1\SyncController::class, 'fullSync']);
                Route::get('/sync/delta', [\App\Http\Controllers\Api\V1\SyncController::class, 'deltaSync']);
            });

        // Security Events endpoints - Require personnel_module
        Route::middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management'])
            ->group(function () {
                Route::get('/security-events', [\App\Http\Controllers\Api\V1\SecurityEventController::class, 'index']);
                Route::get('/security-events/{securityEvent}', [\App\Http\Controllers\Api\V1\SecurityEventController::class, 'show']);
                Route::post('/security-events', [\App\Http\Controllers\Api\V1\SecurityEventController::class, 'store']);
                Route::put('/security-events/{securityEvent}', [\App\Http\Controllers\Api\V1\SecurityEventController::class, 'update']);
            });

        // Personnel Management API - Require personnel_module + api_access feature
        Route::prefix('personnel')
            ->group(function () {
                // Employees endpoint - Full CRUD
                Route::middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management'])
                    ->group(function () {
                        // Employee CRUD by ID
                        Route::get('/employees', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'index']);
                        Route::post('/employees', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'store']);
                        Route::get('/employees/{id}', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'show'])
                            ->where('id', '[0-9]+');
                        Route::put('/employees/{id}', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'update'])
                            ->where('id', '[0-9]+');
                        Route::delete('/employees/{id}', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'destroy'])
                            ->where('id', '[0-9]+');

                        // Employee CRUD by Email
                        Route::get('/employees/by-email/{email}', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'showByEmail'])
                            ->where('email', '.*');
                        Route::put('/employees/by-email/{email}', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'updateByEmail'])
                            ->where('email', '.*');
                        Route::delete('/employees/by-email/{email}', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'destroyByEmail'])
                            ->where('email', '.*');

                        // Employee CRUD by Personnel Number
                        Route::get('/employees/by-personnel-number/{personnelNumber}', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'showByPersonnelNumber']);
                        Route::put('/employees/by-personnel-number/{personnelNumber}', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'updateByPersonnelNumber']);
                        Route::delete('/employees/by-personnel-number/{personnelNumber}', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'destroyByPersonnelNumber']);

                        // Nested resources by ID (e.g., /employees/1/qualifications/5)
                        Route::get('/employees/{employeeId}/{resourceType}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'index'])
                            ->where('employeeId', '[0-9]+');
                        Route::get('/employees/{employeeId}/{resourceType}/{id}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'show'])
                            ->where('employeeId', '[0-9]+')->where('id', '[0-9]+');
                        Route::post('/employees/{employeeId}/{resourceType}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'store'])
                            ->where('employeeId', '[0-9]+');
                        Route::put('/employees/{employeeId}/{resourceType}/{id}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'update'])
                            ->where('employeeId', '[0-9]+')->where('id', '[0-9]+');
                        Route::delete('/employees/{employeeId}/{resourceType}/{id}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'destroy'])
                            ->where('employeeId', '[0-9]+')->where('id', '[0-9]+');

                        // Nested resources by Email
                        Route::get('/employees/by-email/{email}/{resourceType}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'indexByEmail'])
                            ->where('email', '[^/]+');
                        Route::get('/employees/by-email/{email}/{resourceType}/{id}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'showByEmail'])
                            ->where('email', '[^/]+');
                        Route::post('/employees/by-email/{email}/{resourceType}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'storeByEmail'])
                            ->where('email', '[^/]+');
                        Route::put('/employees/by-email/{email}/{resourceType}/{id}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'updateByEmail'])
                            ->where('email', '[^/]+');
                        Route::delete('/employees/by-email/{email}/{resourceType}/{id}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'destroyByEmail'])
                            ->where('email', '[^/]+');

                        // Nested resources by Personnel Number
                        Route::get('/employees/by-personnel-number/{personnelNumber}/{resourceType}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'indexByPersonnelNumber']);
                        Route::get('/employees/by-personnel-number/{personnelNumber}/{resourceType}/{id}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'showByPersonnelNumber']);
                        Route::post('/employees/by-personnel-number/{personnelNumber}/{resourceType}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'storeByPersonnelNumber']);
                        Route::put('/employees/by-personnel-number/{personnelNumber}/{resourceType}/{id}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'updateByPersonnelNumber']);
                        Route::delete('/employees/by-personnel-number/{personnelNumber}/{resourceType}/{id}', [\App\Http\Controllers\Api\V1\EmployeeNestedResourceController::class, 'destroyByPersonnelNumber']);
                    });

                // Generic Personnel Resources (with individual table checks)
                $personnelRoutes = [
                    'employee-qualifications' => 'employee_qualifications',
                    'driving-licenses' => 'driving_licenses',
                    'language-skills' => 'language_skills',
                    'additional-certificates' => 'additional_certificates',
                    'medical-examinations' => 'medical_examinations',
                    'function-assignments' => 'employee_function_assignments',
                    'division-assignments' => 'employee_division_assignments',
                    'suspensions' => 'employee_suspensions',
                    'employee-monitorings' => 'employee_monitorings',
                    'monitoring-events' => 'employee_monitoring_event_executions',
                    'action-plans' => 'employee_action_plans',
                    'action-plan-tasks' => 'employee_action_plan_tasks',
                    'security-events' => 'security_events',
                    'security-event-involved-persons' => 'security_event_involved_persons',
                ];

                foreach ($personnelRoutes as $uri => $modelName) {
                    Route::middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management'])
                        ->group(function () use ($uri, $modelName) {
                            Route::get("/{$uri}", [\App\Http\Controllers\Api\V1\GenericPersonnelController::class, 'index'])
                                ->defaults('modelName', $modelName);
                            Route::get("/{$uri}/{id}", [\App\Http\Controllers\Api\V1\GenericPersonnelController::class, 'show'])
                                ->defaults('modelName', $modelName);
                            Route::post("/{$uri}", [\App\Http\Controllers\Api\V1\GenericPersonnelController::class, 'store'])
                                ->defaults('modelName', $modelName);
                            Route::put("/{$uri}/{id}", [\App\Http\Controllers\Api\V1\GenericPersonnelController::class, 'update'])
                                ->defaults('modelName', $modelName);
                            Route::delete("/{$uri}/{id}", [\App\Http\Controllers\Api\V1\GenericPersonnelController::class, 'destroy'])
                                ->defaults('modelName', $modelName);
                        });
                }

                // Monitoring event templates (for mobile app)
                Route::middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management'])
                    ->get('/monitoring-event-templates', [\App\Http\Controllers\Api\V1\MonitoringEventController::class, 'index']);

                // Monitoring event start
                Route::middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management'])
                    ->post('/monitoring-events/{id}/start', [\App\Http\Controllers\Api\V1\MonitoringEventController::class, 'start']);

                // Monitoring event draft update
                Route::middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management'])
                    ->patch('/monitoring-events/{id}/draft', [\App\Http\Controllers\Api\V1\MonitoringEventController::class, 'updateDraft']);

                // Monitoring event completion
                Route::middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management'])
                    ->post('/monitoring-events/{id}/complete', [\App\Http\Controllers\Api\V1\MonitoringEventController::class, 'complete']);

                // Monitoring event planning
                Route::prefix('monitoring')->middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management'])->group(function () {
                    Route::get('/plannable-employees', [\App\Http\Controllers\Api\V1\MonitoringEventPlanningController::class, 'getPlannableEmployees']);
                    Route::get('/plannable-events', [\App\Http\Controllers\Api\V1\MonitoringEventPlanningController::class, 'getPlannableEvents']);
                    Route::post('/plan-event', [\App\Http\Controllers\Api\V1\MonitoringEventPlanningController::class, 'planEvent']);
                    Route::get('/my-planned-events', [\App\Http\Controllers\Api\V1\MonitoringEventPlanningController::class, 'getMyPlannedEvents']);
                    Route::get('/unplanned-events', [\App\Http\Controllers\Api\V1\MonitoringEventPlanningController::class, 'getUnplannedEvents']);
                    Route::get('/suitable-executors/{id}', [\App\Http\Controllers\Api\V1\MonitoringEventPlanningController::class, 'getSuitableExecutors']);
                    Route::post('/schedule-event/{id}', [\App\Http\Controllers\Api\V1\MonitoringEventPlanningController::class, 'scheduleEvent']);
                    Route::post('/unschedule-event/{id}', [\App\Http\Controllers\Api\V1\MonitoringEventPlanningController::class, 'unscheduleEvent']);
                });

                // Action plan task progress update
                Route::middleware([\App\Http\Middleware\ApiModuleAccessMiddleware::class.':personal_management'])
                    ->post('/action-plan-tasks/{id}/update-progress', [\App\Http\Controllers\Api\V1\ActionPlanTaskController::class, 'updateProgress']);

                // Lookup/Master Data endpoints - Full CRUD (system-wide data)
                Route::prefix('lookup')->group(function () {
                    // Qualification Types
                    Route::get('/qualification-types', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'qualificationTypes']);
                    Route::post('/qualification-types', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'storeQualificationType']);
                    Route::put('/qualification-types/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'updateQualificationType']);
                    Route::delete('/qualification-types/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'destroyQualificationType']);

                    // Medical Examination Types
                    Route::get('/medical-examination-types', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'medicalExaminationTypes']);
                    Route::post('/medical-examination-types', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'storeMedicalExaminationType']);
                    Route::put('/medical-examination-types/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'updateMedicalExaminationType']);
                    Route::delete('/medical-examination-types/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'destroyMedicalExaminationType']);

                    // Monitoring Event Types
                    Route::get('/monitoring-event-types', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'monitoringEventTypes']);
                    Route::post('/monitoring-event-types', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'storeMonitoringEventType']);
                    Route::put('/monitoring-event-types/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'updateMonitoringEventType']);
                    Route::delete('/monitoring-event-types/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'destroyMonitoringEventType']);

                    // Event Types (CSM ASLP)
                    Route::get('/event-types', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'eventTypes']);
                    Route::post('/event-types', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'storeEventType']);
                    Route::put('/event-types/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'updateEventType']);
                    Route::delete('/event-types/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'destroyEventType']);

                    // Action Plan Task Types
                    Route::get('/action-plan-task-types', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'actionPlanTaskTypes']);
                    Route::post('/action-plan-task-types', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'storeActionPlanTaskType']);
                    Route::put('/action-plan-task-types/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'updateActionPlanTaskType']);
                    Route::delete('/action-plan-task-types/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'destroyActionPlanTaskType']);

                    // Nationalities
                    Route::get('/nationalities', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'nationalities']);
                    Route::post('/nationalities', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'storeNationality']);
                    Route::put('/nationalities/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'updateNationality']);
                    Route::delete('/nationalities/{id}', [\App\Http\Controllers\Api\V1\PersonnelLookupController::class, 'destroyNationality']);
                });
            });
    });
