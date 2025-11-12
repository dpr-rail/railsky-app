<?php

use Illuminate\Http\Request;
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
    // Auth endpoints
    Route::post('/auth/login', [\App\Http\Controllers\Api\V1\AuthController::class, 'login']);
    Route::post('/auth/exchange-onboarding-token', [\App\Http\Controllers\Api\V1\AuthController::class, 'exchangeOnboardingToken']);
});

// Protected routes (Sanctum authentication + Device Binding validation)
Route::prefix('v1')->middleware(['auth:sanctum', 'device.binding'])->group(function () {
    // Auth endpoints
    Route::post('/auth/logout', [\App\Http\Controllers\Api\V1\AuthController::class, 'logout']);
    Route::post('/auth/logout-all', [\App\Http\Controllers\Api\V1\AuthController::class, 'logoutAll']);
    Route::post('/auth/refresh', [\App\Http\Controllers\Api\V1\AuthController::class, 'refresh']);
    Route::get('/auth/me', [\App\Http\Controllers\Api\V1\AuthController::class, 'me']);

    // Sync endpoints
    Route::get('/sync/initial', [\App\Http\Controllers\Api\V1\SyncController::class, 'initialSync']);
    Route::get('/sync/full', [\App\Http\Controllers\Api\V1\SyncController::class, 'fullSync']);
    Route::get('/sync/delta', [\App\Http\Controllers\Api\V1\SyncController::class, 'deltaSync']);

    // Security Events endpoints
    Route::get('/security-events', [\App\Http\Controllers\Api\V1\SecurityEventController::class, 'index']);
    Route::get('/security-events/{securityEvent}', [\App\Http\Controllers\Api\V1\SecurityEventController::class, 'show']);
    Route::post('/security-events', [\App\Http\Controllers\Api\V1\SecurityEventController::class, 'store']);
    Route::put('/security-events/{securityEvent}', [\App\Http\Controllers\Api\V1\SecurityEventController::class, 'update']);

    // Employee endpoints will be added here
    Route::get('/personnel/employees', [\App\Http\Controllers\Api\V1\EmployeeController::class, 'index']);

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
        Route::get("/personnel/{$uri}", [\App\Http\Controllers\Api\V1\GenericPersonnelController::class, 'index'])->defaults('modelName', $modelName);
    }

    Route::post('/personnel/monitoring-events/{id}/complete', [\App\Http\Controllers\Api\V1\MonitoringEventController::class, 'complete']);
    Route::post('/personnel/action-plan-tasks/{id}/update-progress', [\App\Http\Controllers\Api\V1\ActionPlanTaskController::class, 'updateProgress']);

    // Monitoring event endpoints will be added here
});
