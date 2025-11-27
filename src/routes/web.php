<?php

use App\Http\Controllers\AdditionalCertificateController;
use App\Http\Controllers\Admin\EmployeeHierarchyController;
use App\Http\Controllers\AuthorityReportController;
use App\Http\Controllers\PhotoCropController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Additional Certificate routes
Route::middleware(['auth'])->group(function () {
    Route::get('/additional-certificate/generate/{employee}', [AdditionalCertificateController::class, 'generate'])
        ->name('additional-certificate.generate');
    Route::get('/additional-certificate/generate-preview/{employee}', [AdditionalCertificateController::class, 'generatePreview'])
        ->name('additional-certificate.generate-preview');
    Route::get('/additional-certificate/print/{employee}', [AdditionalCertificateController::class, 'print'])
        ->name('additional-certificate.print');
    Route::get('/additional-certificate/preview/{employee}', [AdditionalCertificateController::class, 'preview'])
        ->name('additional-certificate.preview');
});

// Photo crop routes
Route::middleware(['auth'])->group(function () {
    Route::post('/admin/upload-cropped-photo', [PhotoCropController::class, 'uploadCroppedPhoto'])
        ->name('admin.upload-cropped-photo');
    Route::post('/admin/remove-passport-photo', [PhotoCropController::class, 'removePassportPhoto'])
        ->name('admin.remove-passport-photo');
});

// Employee Hierarchy API
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/api/employee-hierarchy', [EmployeeHierarchyController::class, 'getHierarchyData'])
        ->name('admin.api.employee-hierarchy');
});

// Authority Report routes
Route::middleware(['auth'])->group(function () {
    Route::get('/authority-report/{authorityReport}/download-pdf', [AuthorityReportController::class, 'downloadPdf'])
        ->name('authority-report.download-pdf');
    Route::get('/authority-report/template-preview/{settingId}/{reportType}', [AuthorityReportController::class, 'templatePreview'])
        ->name('authority-report.template-preview');
    Route::get('/authority-report/template-pdf/{settingId}/{reportType}', [AuthorityReportController::class, 'templatePdf'])
        ->name('authority-report.template-pdf');
});

// Health Check Endpoint (für CI/CD und Monitoring)
Route::get('/health', function () {
    $checks = [
        'database' => 'ok',
        'redis' => 'ok',
        'disk_space' => 'ok',
    ];

    try {
        \DB::connection()->getPdo();
    } catch (\Exception $e) {
        $checks['database'] = 'fail';
    }

    try {
        \Cache::put('health-check', true, 5);
        if (! \Cache::has('health-check')) {
            $checks['redis'] = 'fail';
        }
    } catch (\Exception $e) {
        $checks['redis'] = 'fail';
    }

    if (disk_free_space('/') < 1000000000) { // < 1GB
        $checks['disk_space'] = 'fail';
    }

    $status = in_array('fail', $checks) ? 'fail' : 'ok';

    return response()->json([
        'status' => $status,
        'timestamp' => now()->toIso8601String(),
        'checks' => $checks,
    ], $status === 'ok' ? 200 : 500);
})->name('health-check');

// DEBUG: Test tenancy initialization
Route::get('/debug-tenancy', function () {
    return response()->json([
        'tenant_initialized' => tenancy()->initialized,
        'tenant_id' => tenancy()->tenant?->id ?? null,
        'tenant_name' => tenancy()->tenant?->name ?? null,
        'current_db' => DB::connection()->getDatabaseName(),
        'users_count' => DB::table('users')->count(),
        'users' => DB::table('users')->select('email', 'user_type')->get(),
    ]);
});
