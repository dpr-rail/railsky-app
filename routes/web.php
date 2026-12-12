<?php

use App\Http\Controllers\AdditionalCertificateController;
use App\Http\Controllers\Admin\EmployeeHierarchyController;
use App\Http\Controllers\AuthorityReportController;
use App\Http\Controllers\ExamCertificateController;
use App\Http\Controllers\InfBuVneOptimizationPdfController;
use App\Http\Controllers\PhotoCropController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\SsoController;
use App\Models\InfLevelCrossing;
use App\Models\InfLine;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOrder;
use App\Models\OperationalDivision;
use App\Models\Settings;
use App\Services\InfBildfahrplanPdfService;
use App\Services\InfBuchfahrplanPdfService;
use App\Services\InfBuVnePdfService;
use App\Services\InfLineAccessService;
use App\Services\OperationalDivisionAccessService;
use App\Support\ModuleContexts;
use App\Support\ModuleLanding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// User impersonation (lab404/laravel-impersonate)
Route::middleware(['auth'])->group(function () {
    Route::impersonate();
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
    Route::get('/admin/exam-certificates/{certificate}/download', [ExamCertificateController::class, 'downloadPdf'])
        ->name('filament.admin.resources.exam-certificates.download');
});

// BÜV NE Streckenoptimierung PDF
Route::middleware(['auth'])->get(
    '/admin/buvne-optimierung/pdf',
    [InfBuVneOptimizationPdfController::class, 'download']
)->name('buvne.optimization.pdf');

// Public legal notice (Impressum) — content is set by the installing admin via
// Settings; no login required since instances may be externally reachable
// (mobile app, trainee access) and German Impressumspflicht may apply.
Route::get('/legal/imprint', function () {
    return view('legal.imprint', [
        'imprintText' => Settings::current()->imprint_text,
        'installationName' => Settings::current()->name,
    ]);
})->name('legal.imprint');

// Health Check Endpoint (für CI/CD und Monitoring)
Route::get('/health', function () {
    $checks = [
        'database' => 'ok',
        'redis' => 'ok',
        'disk_space' => 'ok',
    ];

    try {
        DB::connection()->getPdo();
    } catch (Exception $e) {
        $checks['database'] = 'fail';
    }

    try {
        Cache::put('health-check', true, 5);
        if (! Cache::has('health-check')) {
            $checks['redis'] = 'fail';
        }
    } catch (Exception $e) {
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
        InfTrainPath $trainPath,
        Request $request,
    ) {
        return app(InfBuchfahrplanPdfService::class)
            ->generate($trainPath, $request->query('date'));
    })->name('timetable.buchfahrplan.pdf');

    // Order summary — kept for direct-route access
    Route::get('/admin/train-path-orders/{order}/buchfahrplan.pdf', function (InfTrainPathOrder $order) {
        return app(InfBuchfahrplanPdfService::class)->generateForOrder($order);
    })->name('timetable.buchfahrplan.order.pdf');

    // Combined Buchfahrplan — selected train IDs, optional date filter, optional overview page
    // Optional: ?bildfahrplan=1&line_id=X embeds the Bildfahrplan as the first page.
    Route::get('/admin/train-paths/combined-buchfahrplan.pdf', function (Request $request) {
        $ids = array_filter(array_map('intval', explode(',', $request->query('trains', ''))));
        $date = $request->query('date');
        $overview = $request->boolean('overview');
        $fdlTable = $request->boolean('fdl_table');

        $diagramData = null;
        if ($request->boolean('bildfahrplan') && $request->query('line_id') && $date) {
            $line = InfLine::find((int) $request->query('line_id'));
            if ($line) {
                $svc = app(InfBildfahrplanPdfService::class);
                $diagramData = array_merge($svc->getDiagramData($line, $date), ['date' => $date]);
            }
        }

        return app(InfBuchfahrplanPdfService::class)->generateCombined($ids, $date, $overview, $diagramData, $fdlTable);
    })->name('timetable.buchfahrplan.trains.pdf');

    // Bildfahrplan (graphic timetable / space-time diagram) PDF for a line and date
    Route::get('/admin/bildfahrplan/{lineId}/{date}.pdf', function (
        int $lineId,
        string $date,
        InfBildfahrplanPdfService $service,
    ) {
        $line = InfLine::findOrFail($lineId);

        return $service->generatePdf($line, $date);
    })->middleware([])->name('timetable.bildfahrplan.pdf');
});

// BÜV NE: Verzeichnis PDF + BÜ-Pass PDF
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/buvne/verzeichnis.pdf', function () {
        $service = app(InfLineAccessService::class);
        $activeLine = $service->getActiveLine();

        $query = InfLevelCrossing::with(['line', 'element', 'sightMeasurements', 'sightResults', 'signs'])
            ->where('is_active', true);

        if ($activeLine) {
            $query->where('inf_line_id', $activeLine->id);
        } else {
            $query->whereIn('inf_line_id', $service->getAccessibleLines()->pluck('id'));
        }

        $crossings = $query->orderBy('km_position')->get();

        return app(InfBuVnePdfService::class)->exportVerzeichnis($crossings);
    })->name('buvne.verzeichnis.pdf');

    Route::get('/admin/buvne/{crossing}/pass.pdf', function (InfLevelCrossing $crossing) {
        return app(InfBuVnePdfService::class)->exportPass($crossing);
    })->name('buvne.pass.pdf');

    Route::get('/admin/buvne/{crossing}/ermittlungsblatt.pdf', function (InfLevelCrossing $crossing) {
        return app(InfBuVnePdfService::class)->exportErmittlungsblatt($crossing);
    })->name('buvne.ermittlungsblatt.pdf');
});

// Topbar badge: select active infrastructure line
Route::get('/admin/select-active-line/{line}', function (InfLine $line) {
    app(InfLineAccessService::class)->setActiveLine($line);

    return back();
})->middleware(['web', 'auth'])->name('admin.select-active-line');

// Topbar badge: select active operational division
Route::get('/admin/select-active-division/{division}', function (OperationalDivision $division) {
    app(OperationalDivisionAccessService::class)->setActiveDivision($division);

    return back();
})->middleware(['web', 'auth'])->name('admin.select-active-division');

// Topbar badge: lift the division scope, showing all accessible divisions
Route::get('/admin/select-all-divisions', function () {
    app(OperationalDivisionAccessService::class)->selectAllDivisions();

    return back();
})->middleware(['web', 'auth'])->name('admin.select-all-divisions');

// Module context switcher (stores 'personnel', 'infrastructure' or 'reports' in session)
Route::post('/admin/switch-module', function (Request $request) {
    $module = $request->input('module');
    if (in_array($module, ['personnel', 'infrastructure', 'reports', ...ModuleContexts::keys()], true)) {
        $previous = current_module_context();
        session(['module_context' => $module]);

        // Switching to another module lands on its last viewed page or its dashboard;
        // clicking the already active module keeps the current page.
        if ($module !== $previous) {
            $target = ModuleLanding::urlFor($request, $module);
            if ($target !== null) {
                return redirect($target);
            }
        }
    }

    return redirect()->intended($request->input('redirect', '/'));
})->middleware(['web', 'auth'])->name('admin.switch-module');

// Dismiss the "update available" topbar badge for this version (session-based)
Route::post('/admin/dismiss-update-notice', function (Request $request) {
    session(['dismissed_update_version' => $request->input('version')]);

    return redirect()->intended($request->input('redirect', '/'));
})->middleware(['web', 'auth'])->name('admin.dismiss-update-notice');

// Report builder: file exports (CSV, XLSX, PDF). Access is checked again in the controller
// (module + permission), and every report runs with the requesting user's own rights.
Route::middleware(['web', 'auth', 'throttle:30,1'])->prefix('report-builder')->group(function () {
    Route::post('/export', [ReportExportController::class, 'download'])->name('report-builder.export');
    Route::get('/reports/{report}/export/{format}', [ReportExportController::class, 'downloadSaved'])
        ->whereNumber('report')->whereIn('format', ['csv', 'xlsx', 'pdf'])->name('report-builder.export-saved');
});

Route::middleware(['web', 'throttle:20,1'])->prefix('auth/sso')->group(function () {
    Route::get('/redirect', [SsoController::class, 'redirect'])->name('sso.redirect');
    Route::get('/callback', [SsoController::class, 'callback'])->name('sso.callback');
});
