<?php

namespace App\Http\Controllers;

use App\Filament\Admin\Pages\ReportBuilder;
use App\Models\SavedReport;
use App\Reporting\DatasetRegistry;
use App\Reporting\ReportExportService;
use App\Reporting\ReportRunner;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * File exports of reports (CSV, XLSX, PDF). Same rules as the designer: the report is run for the
 * current user with their own permissions, so an export never contains more than they can see.
 */
class ReportExportController extends Controller
{
    public function __construct(
        private readonly ReportRunner $runner,
        private readonly ReportExportService $exports,
        private readonly DatasetRegistry $datasets,
        private readonly AuditLogService $audit,
    ) {}

    /** POST: export the report currently open in the designer (not necessarily saved). */
    public function download(Request $request): Response
    {
        abort_unless(ReportBuilder::canAccess(), 403);

        $data = $request->validate([
            'format' => ['required', 'in:'.implode(',', ReportExportService::FORMATS)],
            'dataset' => ['required', 'string', 'max:100'],
            'definition' => ['required', 'array'],
            'name' => ['nullable', 'string', 'max:255'],
            'chart_png' => ['nullable', 'string'],
        ]);

        return $this->respond($data['dataset'], $data['definition'], $data['format'], $data['name'] ?? '', null, $data['chart_png'] ?? null);
    }

    /** GET: export a saved report the user may see. */
    public function downloadSaved(SavedReport $report, string $format): Response
    {
        abort_unless(ReportBuilder::canAccess(), 403);
        abort_unless(in_array($format, ReportExportService::FORMATS, true), 404);
        abort_unless(SavedReport::query()->visibleTo(auth()->user())->whereKey($report->id)->exists(), 404);

        return $this->respond($report->dataset, $report->definition ?? [], $format, $report->name, $report->id, null);
    }

    private function respond(string $datasetKey, array $definition, string $format, string $name, ?int $reportId, ?string $chartDataUrl): Response|JsonResponse
    {
        $run = $this->runner->run($datasetKey, $definition);

        if (isset($run['error'])) {
            return response()->json(['error' => $run['error']], 422);
        }

        $result = $run['result'];
        $name = trim($name) !== '' ? trim($name) : (string) __('railsky.pages.report_builder.title');
        $table = $this->exports->table($result);
        $dataset = $this->datasets->find($datasetKey);

        $content = match ($format) {
            'csv' => $this->exports->csv($table),
            'xlsx' => $this->exports->xlsx($table, $name),
            'pdf' => $this->exports->pdf($table, [
                'title' => $name,
                'dataset' => $dataset?->label,
                'mode' => $definition['mode'] ?? 'pivot',
                'user' => auth()->user()?->name,
                'generated_at' => now()->isoFormat('L LT'),
            ], $this->exports->chartImage($chartDataUrl)),
        };

        $this->audit->logReportExport($format, $datasetKey, $name, count($table['rows']), $reportId);

        return response($content, 200, [
            'Content-Type' => ReportExportService::MIME[$format],
            'Content-Disposition' => 'attachment; filename="'.$this->exports->filename($name, $format).'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
