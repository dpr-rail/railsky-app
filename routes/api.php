<?php

use App\Http\Controllers\Api\V1\ActionPlanTaskController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BrandingController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\EmployeeNestedResourceController;
use App\Http\Controllers\Api\V1\ExamApiController;
use App\Http\Controllers\Api\V1\GenericPersonnelController;
use App\Http\Controllers\Api\V1\InfrastructureApiController;
use App\Http\Controllers\Api\V1\MonitoringEventController;
use App\Http\Controllers\Api\V1\MonitoringEventPlanningController;
use App\Http\Controllers\Api\V1\OccupancyApiController;
use App\Http\Controllers\Api\V1\PersonnelLookupController;
use App\Http\Controllers\Api\V1\ReservailWebhookController;
use App\Http\Controllers\Api\V1\SecurityEventController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Api\V1\TrainingApiController;
use App\Http\Middleware\ApiModuleAccessMiddleware;
use App\Http\Middleware\ApiRateLimitMiddleware;
use App\Http\Middleware\ApiRequestLoggerMiddleware;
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
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware(['throttle:10,1', 'mobile.app.enabled']);
    Route::post('/auth/exchange-onboarding-token', [AuthController::class, 'exchangeOnboardingToken'])
        ->middleware(['throttle:10,1', 'mobile.app.enabled']);

    // Public branding (installation name + admin logo) so the mobile app can show it
    // on the login screen before any token exists.
    Route::get('/branding', [BrandingController::class, 'show'])
        ->middleware(['throttle:30,1', 'mobile.app.enabled']);
    Route::get('/branding/logo', [BrandingController::class, 'logo'])
        ->middleware(['throttle:30,1', 'mobile.app.enabled']);

    // Reservail webhook receiver (authenticated via shared secret in ReservailWebhookMiddleware)
    Route::post('/reservail/webhook',
        [ReservailWebhookController::class, 'receive'])
        ->middleware('reservail.webhook')
        ->name('api.reservail.webhook');

    // Occupancy reports of external systems (track sensors etc.), authenticated by integration token
    Route::middleware(['throttle:600,1', 'integration.client:occupancy:write'])
        ->post('/service-facilities/occupancy', [OccupancyApiController::class, 'store'])
        ->name('api.occupancy.store');
    Route::middleware(['throttle:600,1', 'integration.client:occupancy:read'])
        ->get('/service-facilities/occupancy', [OccupancyApiController::class, 'index'])
        ->name('api.occupancy.index');
});

// Protected routes (Sanctum authentication + Device Binding + Rate Limiting)
Route::prefix('v1')
    ->middleware([
        'auth:sanctum',
        'mobile.app.enabled',
        'device.binding',
        ApiRateLimitMiddleware::class,
        ApiRequestLoggerMiddleware::class,
    ])
    ->group(function () {
        // Auth endpoints
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);
        Route::post('/auth/refresh', [AuthController::class, 'refresh']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        // User module list — Flutter module selector
        Route::get('/user/modules', [AuthController::class, 'modules']);

        // Infrastructure Module API (Flutter App) — no api_access feature required, just module subscription
        Route::prefix('infrastructure')
            ->middleware([ApiModuleAccessMiddleware::class.':infrastructure_module'])
            ->group(function () {
                Route::get('/sync/initial', [InfrastructureApiController::class, 'syncInitial']);
                Route::get('/sync/delta', [InfrastructureApiController::class, 'syncDelta']);

                Route::get('/lines', [InfrastructureApiController::class, 'lines']);

                Route::get('/elements', [InfrastructureApiController::class, 'elements']);
                Route::get('/elements/{id}', [InfrastructureApiController::class, 'elementDetail'])
                    ->where('id', '[0-9]+');

                Route::get('/inspections', [InfrastructureApiController::class, 'inspections']);
                Route::post('/inspections/{id}/execute', [InfrastructureApiController::class, 'executeInspection'])
                    ->where('id', '[0-9]+');

                Route::get('/defects', [InfrastructureApiController::class, 'defects']);
                Route::post('/defects', [InfrastructureApiController::class, 'createDefect']);
                Route::patch('/defects/{id}', [InfrastructureApiController::class, 'updateDefect'])
                    ->where('id', '[0-9]+');

                Route::get('/executions/{id}/checklist', [InfrastructureApiController::class, 'executionChecklist'])
                    ->where('id', '[0-9]+');
                Route::post('/executions/{id}/checklist/results', [InfrastructureApiController::class, 'saveChecklistResults'])
                    ->where('id', '[0-9]+');
                Route::post('/executions/{id}/complete', [InfrastructureApiController::class, 'completeExecution'])
                    ->where('id', '[0-9]+');
            });

        // Ausbildungsmanagement (Flutter App) — requires personal_management module
        // AND the training_management feature to be enabled.
        Route::prefix('training')
            ->middleware([ApiModuleAccessMiddleware::class.':personal_management,training_management'])
            ->group(function () {
                Route::get('/context', [TrainingApiController::class, 'trainingContext']);

                Route::get('/sync/initial', [TrainingApiController::class, 'syncInitial']);
                Route::get('/sync/delta', [TrainingApiController::class, 'syncDelta']);

                Route::post('/content-records', [TrainingApiController::class, 'createContentLearningRecord']);
                Route::post('/route-location-records', [TrainingApiController::class, 'createRouteLocationLearningRecord']);

                Route::post('/{type}-records/{id}/confirm', [TrainingApiController::class, 'confirmLearningRecord'])
                    ->where(['type' => 'content|route-location', 'id' => '[0-9]+']);
                Route::post('/{type}-records/{id}/reject', [TrainingApiController::class, 'rejectLearningRecord'])
                    ->where(['type' => 'content|route-location', 'id' => '[0-9]+']);

                Route::get('/assignments/{id}/progress', [TrainingApiController::class, 'assignmentProgress'])
                    ->where('id', '[0-9]+');
                Route::get('/trainer/overview', [TrainingApiController::class, 'traineeProgressOverview']);
            });

        // Prüfungsmanagement (Flutter App) — requires personal_management module
        // AND the exam_organization feature to be enabled.
        Route::prefix('exams')
            ->middleware([ApiModuleAccessMiddleware::class.':personal_management,exam_organization'])
            ->group(function () {
                Route::get('/context', [ExamApiController::class, 'context']);
                Route::get('/sessions', [ExamApiController::class, 'sessions']);

                Route::post('/sessions/{id}/start', [ExamApiController::class, 'startSession'])
                    ->where('id', '[0-9]+');
                Route::put('/sessions/{id}/assessment', [ExamApiController::class, 'saveAssessment'])
                    ->where('id', '[0-9]+');

                Route::post('/assessments/{id}/submit', [ExamApiController::class, 'submitAssessment'])
                    ->where('id', '[0-9]+');

                Route::post('/approvals/{id}/approve', [ExamApiController::class, 'approve'])
                    ->where('id', '[0-9]+');
                Route::post('/approvals/{id}/reject', [ExamApiController::class, 'reject'])
                    ->where('id', '[0-9]+');
            });

        // Sync endpoints (Flutter App) - Require personnel_module, NO api_access feature needed
        Route::middleware([ApiModuleAccessMiddleware::class.':personal_management'])
            ->group(function () {
                Route::get('/sync/initial', [SyncController::class, 'initialSync']);
                Route::get('/sync/full', [SyncController::class, 'fullSync']);
                Route::get('/sync/delta', [SyncController::class, 'deltaSync']);
            });

        // Security Events endpoints - Require personnel_module
        Route::middleware([ApiModuleAccessMiddleware::class.':personal_management'])
            ->group(function () {
                Route::get('/security-events', [SecurityEventController::class, 'index']);
                Route::get('/security-events/{securityEvent}', [SecurityEventController::class, 'show']);
                Route::post('/security-events', [SecurityEventController::class, 'store']);
                Route::put('/security-events/{securityEvent}', [SecurityEventController::class, 'update']);
            });

        // Personnel Management API - Require personnel_module + api_access feature
        Route::prefix('personnel')
            ->group(function () {
                // Employees endpoint - Full CRUD
                Route::middleware([ApiModuleAccessMiddleware::class.':personal_management'])
                    ->group(function () {
                        // Employee CRUD by ID
                        Route::get('/employees', [EmployeeController::class, 'index']);
                        Route::post('/employees', [EmployeeController::class, 'store']);
                        Route::get('/employees/{id}', [EmployeeController::class, 'show'])
                            ->where('id', '[0-9]+');
                        Route::put('/employees/{id}', [EmployeeController::class, 'update'])
                            ->where('id', '[0-9]+');
                        Route::delete('/employees/{id}', [EmployeeController::class, 'destroy'])
                            ->where('id', '[0-9]+');

                        // Employee CRUD by Email
                        Route::get('/employees/by-email/{email}', [EmployeeController::class, 'showByEmail'])
                            ->where('email', '.*');
                        Route::put('/employees/by-email/{email}', [EmployeeController::class, 'updateByEmail'])
                            ->where('email', '.*');
                        Route::delete('/employees/by-email/{email}', [EmployeeController::class, 'destroyByEmail'])
                            ->where('email', '.*');

                        // Employee CRUD by Personnel Number
                        Route::get('/employees/by-personnel-number/{personnelNumber}', [EmployeeController::class, 'showByPersonnelNumber']);
                        Route::put('/employees/by-personnel-number/{personnelNumber}', [EmployeeController::class, 'updateByPersonnelNumber']);
                        Route::delete('/employees/by-personnel-number/{personnelNumber}', [EmployeeController::class, 'destroyByPersonnelNumber']);

                        // Nested resources by ID (e.g., /employees/1/qualifications/5)
                        Route::get('/employees/{employeeId}/{resourceType}', [EmployeeNestedResourceController::class, 'index'])
                            ->where('employeeId', '[0-9]+');
                        Route::get('/employees/{employeeId}/{resourceType}/{id}', [EmployeeNestedResourceController::class, 'show'])
                            ->where('employeeId', '[0-9]+')->where('id', '[0-9]+');
                        Route::post('/employees/{employeeId}/{resourceType}', [EmployeeNestedResourceController::class, 'store'])
                            ->where('employeeId', '[0-9]+');
                        Route::put('/employees/{employeeId}/{resourceType}/{id}', [EmployeeNestedResourceController::class, 'update'])
                            ->where('employeeId', '[0-9]+')->where('id', '[0-9]+');
                        Route::delete('/employees/{employeeId}/{resourceType}/{id}', [EmployeeNestedResourceController::class, 'destroy'])
                            ->where('employeeId', '[0-9]+')->where('id', '[0-9]+');

                        // Nested resources by Email
                        Route::get('/employees/by-email/{email}/{resourceType}', [EmployeeNestedResourceController::class, 'indexByEmail'])
                            ->where('email', '[^/]+');
                        Route::get('/employees/by-email/{email}/{resourceType}/{id}', [EmployeeNestedResourceController::class, 'showByEmail'])
                            ->where('email', '[^/]+');
                        Route::post('/employees/by-email/{email}/{resourceType}', [EmployeeNestedResourceController::class, 'storeByEmail'])
                            ->where('email', '[^/]+');
                        Route::put('/employees/by-email/{email}/{resourceType}/{id}', [EmployeeNestedResourceController::class, 'updateByEmail'])
                            ->where('email', '[^/]+');
                        Route::delete('/employees/by-email/{email}/{resourceType}/{id}', [EmployeeNestedResourceController::class, 'destroyByEmail'])
                            ->where('email', '[^/]+');

                        // Nested resources by Personnel Number
                        Route::get('/employees/by-personnel-number/{personnelNumber}/{resourceType}', [EmployeeNestedResourceController::class, 'indexByPersonnelNumber']);
                        Route::get('/employees/by-personnel-number/{personnelNumber}/{resourceType}/{id}', [EmployeeNestedResourceController::class, 'showByPersonnelNumber']);
                        Route::post('/employees/by-personnel-number/{personnelNumber}/{resourceType}', [EmployeeNestedResourceController::class, 'storeByPersonnelNumber']);
                        Route::put('/employees/by-personnel-number/{personnelNumber}/{resourceType}/{id}', [EmployeeNestedResourceController::class, 'updateByPersonnelNumber']);
                        Route::delete('/employees/by-personnel-number/{personnelNumber}/{resourceType}/{id}', [EmployeeNestedResourceController::class, 'destroyByPersonnelNumber']);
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
                    Route::middleware([ApiModuleAccessMiddleware::class.':personal_management'])
                        ->group(function () use ($uri, $modelName) {
                            Route::get("/{$uri}", [GenericPersonnelController::class, 'index'])
                                ->defaults('modelName', $modelName);
                            Route::get("/{$uri}/{id}", [GenericPersonnelController::class, 'show'])
                                ->defaults('modelName', $modelName);
                            Route::post("/{$uri}", [GenericPersonnelController::class, 'store'])
                                ->defaults('modelName', $modelName);
                            Route::put("/{$uri}/{id}", [GenericPersonnelController::class, 'update'])
                                ->defaults('modelName', $modelName);
                            Route::delete("/{$uri}/{id}", [GenericPersonnelController::class, 'destroy'])
                                ->defaults('modelName', $modelName);
                        });
                }

                // Monitoring event templates (for mobile app)
                Route::middleware([ApiModuleAccessMiddleware::class.':personal_management'])
                    ->get('/monitoring-event-templates', [MonitoringEventController::class, 'index']);

                // Monitoring event start
                Route::middleware([ApiModuleAccessMiddleware::class.':personal_management'])
                    ->post('/monitoring-events/{id}/start', [MonitoringEventController::class, 'start']);

                // Monitoring event draft update
                Route::middleware([ApiModuleAccessMiddleware::class.':personal_management'])
                    ->patch('/monitoring-events/{id}/draft', [MonitoringEventController::class, 'updateDraft']);

                // Monitoring event completion
                Route::middleware([ApiModuleAccessMiddleware::class.':personal_management'])
                    ->post('/monitoring-events/{id}/complete', [MonitoringEventController::class, 'complete']);

                // Monitoring event planning
                Route::prefix('monitoring')->middleware([ApiModuleAccessMiddleware::class.':personal_management'])->group(function () {
                    Route::get('/plannable-employees', [MonitoringEventPlanningController::class, 'getPlannableEmployees']);
                    Route::get('/plannable-events', [MonitoringEventPlanningController::class, 'getPlannableEvents']);
                    Route::post('/plan-event', [MonitoringEventPlanningController::class, 'planEvent']);
                    Route::get('/my-planned-events', [MonitoringEventPlanningController::class, 'getMyPlannedEvents']);
                    Route::get('/unplanned-events', [MonitoringEventPlanningController::class, 'getUnplannedEvents']);
                    Route::get('/suitable-executors/{id}', [MonitoringEventPlanningController::class, 'getSuitableExecutors']);
                    Route::post('/schedule-event/{id}', [MonitoringEventPlanningController::class, 'scheduleEvent']);
                    Route::post('/unschedule-event/{id}', [MonitoringEventPlanningController::class, 'unscheduleEvent']);
                });

                // Action plan task progress update
                Route::middleware([ApiModuleAccessMiddleware::class.':personal_management'])
                    ->post('/action-plan-tasks/{id}/update-progress', [ActionPlanTaskController::class, 'updateProgress']);

                // Lookup/Master Data endpoints - Full CRUD (system-wide data)
                Route::prefix('lookup')->group(function () {
                    // Qualification Types
                    Route::get('/qualification-types', [PersonnelLookupController::class, 'qualificationTypes']);
                    Route::post('/qualification-types', [PersonnelLookupController::class, 'storeQualificationType']);
                    Route::put('/qualification-types/{id}', [PersonnelLookupController::class, 'updateQualificationType']);
                    Route::delete('/qualification-types/{id}', [PersonnelLookupController::class, 'destroyQualificationType']);

                    // Medical Examination Types
                    Route::get('/medical-examination-types', [PersonnelLookupController::class, 'medicalExaminationTypes']);
                    Route::post('/medical-examination-types', [PersonnelLookupController::class, 'storeMedicalExaminationType']);
                    Route::put('/medical-examination-types/{id}', [PersonnelLookupController::class, 'updateMedicalExaminationType']);
                    Route::delete('/medical-examination-types/{id}', [PersonnelLookupController::class, 'destroyMedicalExaminationType']);

                    // Monitoring Event Types
                    Route::get('/monitoring-event-types', [PersonnelLookupController::class, 'monitoringEventTypes']);
                    Route::post('/monitoring-event-types', [PersonnelLookupController::class, 'storeMonitoringEventType']);
                    Route::put('/monitoring-event-types/{id}', [PersonnelLookupController::class, 'updateMonitoringEventType']);
                    Route::delete('/monitoring-event-types/{id}', [PersonnelLookupController::class, 'destroyMonitoringEventType']);

                    // Event Types (CSM ASLP)
                    Route::get('/event-types', [PersonnelLookupController::class, 'eventTypes']);
                    Route::post('/event-types', [PersonnelLookupController::class, 'storeEventType']);
                    Route::put('/event-types/{id}', [PersonnelLookupController::class, 'updateEventType']);
                    Route::delete('/event-types/{id}', [PersonnelLookupController::class, 'destroyEventType']);

                    // Action Plan Task Types
                    Route::get('/action-plan-task-types', [PersonnelLookupController::class, 'actionPlanTaskTypes']);
                    Route::post('/action-plan-task-types', [PersonnelLookupController::class, 'storeActionPlanTaskType']);
                    Route::put('/action-plan-task-types/{id}', [PersonnelLookupController::class, 'updateActionPlanTaskType']);
                    Route::delete('/action-plan-task-types/{id}', [PersonnelLookupController::class, 'destroyActionPlanTaskType']);

                    // Nationalities
                    Route::get('/nationalities', [PersonnelLookupController::class, 'nationalities']);
                    Route::post('/nationalities', [PersonnelLookupController::class, 'storeNationality']);
                    Route::put('/nationalities/{id}', [PersonnelLookupController::class, 'updateNationality']);
                    Route::delete('/nationalities/{id}', [PersonnelLookupController::class, 'destroyNationality']);
                });
            });
    });
