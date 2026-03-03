<?php

use App\Http\Controllers\AdditionalCertificateController;
use App\Http\Controllers\Admin\EmployeeHierarchyController;
use App\Http\Controllers\AuthorityReportController;
use App\Http\Controllers\PhotoCropController;
use App\Http\Controllers\ZlbPublicCommandController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ============================================================
// ZLB-Befehl — Public Triebfahrzeugführer access (no auth)
// Fixed URL: /zlb/befehl — Tf can bookmark this
// SMS contains only PIN (no URL token)
// ============================================================
Route::prefix('zlb/befehl')->name('zlb.command.')->group(function () {
    Route::get('/', [ZlbPublicCommandController::class, 'show'])->name('show');
    Route::post('/verify', [ZlbPublicCommandController::class, 'verifyPin'])->name('verify');
    Route::post('/location', [ZlbPublicCommandController::class, 'submitLocation'])->name('location');
    Route::post('/complete', [ZlbPublicCommandController::class, 'complete'])->name('complete');
    Route::get('/pdf', [ZlbPublicCommandController::class, 'pdf'])->name('pdf');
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

// Exam Certificate routes
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/exam-certificates/{certificate}/download', [\App\Http\Controllers\ExamCertificateController::class, 'downloadPdf'])
        ->name('filament.admin.resources.exam-certificates.download');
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

// Timetable Management: Buchfahrplan PDF Export
Route::middleware(['auth'])->group(function () {
    // Single train (direct link, e.g. from train-path detail view)
    Route::get('/admin/train-paths/{trainPath}/buchfahrplan.pdf', function (
        \App\Models\InfTrainPath $trainPath,
        \Illuminate\Http\Request $request,
    ) {
        return app(\App\Services\InfBuchfahrplanPdfService::class)
            ->generate($trainPath, $request->query('date'));
    })->name('timetable.buchfahrplan.pdf');

    // Order summary — kept for direct-route access
    Route::get('/admin/train-path-orders/{order}/buchfahrplan.pdf', function (\App\Models\InfTrainPathOrder $order) {
        return app(\App\Services\InfBuchfahrplanPdfService::class)->generateForOrder($order);
    })->name('timetable.buchfahrplan.order.pdf');

    // Combined Buchfahrplan — selected train IDs, optional date filter, optional overview page
    // Optional: ?bildfahrplan=1&line_id=X embeds the Bildfahrplan as the first page.
    Route::get('/admin/train-paths/combined-buchfahrplan.pdf', function (\Illuminate\Http\Request $request) {
        $ids = array_filter(array_map('intval', explode(',', $request->query('trains', ''))));
        $date = $request->query('date');
        $overview = (bool) $request->query('overview', false);

        $diagramData = null;
        if ($request->boolean('bildfahrplan') && $request->query('line_id') && $date) {
            $line = \App\Models\InfLine::find((int) $request->query('line_id'));
            if ($line) {
                $svc = app(\App\Services\InfBildfahrplanPdfService::class);
                $diagramData = array_merge($svc->getDiagramData($line, $date), ['date' => $date]);
            }
        }

        return app(\App\Services\InfBuchfahrplanPdfService::class)->generateCombined($ids, $date, $overview, $diagramData);
    })->name('timetable.buchfahrplan.trains.pdf');

    // Bildfahrplan (graphic timetable / space-time diagram) PDF for a line and date
    Route::get('/admin/bildfahrplan/{lineId}/{date}.pdf', function (
        int $lineId,
        string $date,
        \App\Services\InfBildfahrplanPdfService $service,
    ) {
        $line = \App\Models\InfLine::findOrFail($lineId);

        return $service->generatePdf($line, $date);
    })->middleware([])->name('timetable.bildfahrplan.pdf');
});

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
