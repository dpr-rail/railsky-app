<?php

namespace App\Http\Controllers;

use App\Models\AuthorityReport;
use App\Models\AuthorityReportSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Process\Process;

class AuthorityReportController extends Controller
{
    /**
     * Download the PDF for an authority report.
     *
     * @param AuthorityReport $authorityReport
     * @return Response|StreamedResponse
     */
    public function downloadPdf(AuthorityReport $authorityReport)
    {
        // In multi-database tenancy, the report is already in the tenant's database
        // so no need to check tenant_id - it's automatically scoped by tenancy

        // Check if PDF exists
        if (!$authorityReport->pdf_path) {
            abort(404, 'PDF not found. The PDF may not have been generated yet.');
        }

        // Get the full path to the PDF file
        $pdfPath = storage_path('app/' . $authorityReport->pdf_path);

        // Check if file actually exists on disk
        if (!file_exists($pdfPath)) {
            abort(404, 'PDF file not found on disk: ' . $authorityReport->pdf_path);
        }

        // Generate a user-friendly filename
        $filename = $this->generateFilename($authorityReport);

        // Stream the PDF to the browser
        return response()->download(
            $pdfPath,
            $filename,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]
        );
    }

    /**
     * Generate a preview image of the PDF template.
     *
     * @param int $settingId
     * @param string $reportType
     * @param Request $request
     * @return Response
     */
    public function templatePreview(int $settingId, string $reportType, Request $request)
    {
        $setting = AuthorityReportSetting::findOrFail($settingId);

        // Get template path based on report type
        $templateField = $reportType . '_template';
        $templatePath = $setting->$templateField;

        if (!$templatePath) {
            abort(404, 'Template not found');
        }

        $fullPath = storage_path('app/private/' . $templatePath);

        if (!file_exists($fullPath)) {
            abort(404, 'Template file not found');
        }

        // Check if requesting metadata (page count and field positions)
        if ($request->has('metadata')) {
            return $this->getTemplateMetadata($fullPath, $settingId, $reportType);
        }

        // Get requested page (default: 1)
        $page = (int) $request->get('page', 1);

        // Check if overlays are requested (default: true)
        $withOverlays = $request->get('overlays', 'true') === 'true';

        // Get total page count
        $pageCountProcess = new Process(['pdfinfo', $fullPath]);
        $pageCountProcess->run();

        if (!$pageCountProcess->isSuccessful()) {
            abort(500, 'Failed to read PDF info');
        }

        preg_match('/Pages:\s+(\d+)/', $pageCountProcess->getOutput(), $matches);
        $totalPages = isset($matches[1]) ? (int) $matches[1] : 1;

        // Validate page number
        if ($page < 1 || $page > $totalPages) {
            abort(404, 'Invalid page number');
        }

        // Generate cache key for this specific page (include overlays in key)
        $cacheKeySuffix = $withOverlays ? '_overlays' : '';
        $cacheKey = 'pdf_preview_' . md5($fullPath . filemtime($fullPath)) . '_page_' . $page . $cacheKeySuffix;
        $cacheDir = storage_path('app/cache/pdf-previews');
        $cachedImagePath = $cacheDir . '/' . $cacheKey . '.png';

        // Check if cached version exists
        if (!file_exists($cachedImagePath)) {
            // Create cache directory if it doesn't exist
            if (!is_dir($cacheDir)) {
                mkdir($cacheDir, 0755, true);
            }

            if ($withOverlays) {
                // Use Python script to generate image with overlays
                $pythonBin = '/tmp/pdf_env/bin/python3';
                $scriptPath = base_path('scripts/add_field_overlays.py');

                if (file_exists($pythonBin) && file_exists($scriptPath)) {
                    $process = new Process([
                        $pythonBin,
                        $scriptPath,
                        $fullPath,
                        (string) $page,
                        $cachedImagePath
                    ]);

                    $process->run();

                    if (!$process->isSuccessful()) {
                        \Log::warning('Failed to generate preview with overlays, falling back to plain preview');
                        $withOverlays = false; // Fallback to plain preview
                    }
                }
            }

            // If overlays failed or not requested, use pdftoppm
            if (!$withOverlays) {
                $outputPrefix = $cacheDir . '/' . $cacheKey;

                $process = new Process([
                    'pdftoppm',
                    '-png',
                    '-f', (string) $page,
                    '-l', (string) $page,
                    '-scale-to-x', '1600',
                    '-scale-to-y', '-1',
                    $fullPath,
                    $outputPrefix
                ]);

                $process->run();

                if (!$process->isSuccessful()) {
                    abort(500, 'Failed to generate PDF preview: ' . $process->getErrorOutput());
                }

                // pdftoppm adds page number suffix
                $generatedFile = $outputPrefix . '-' . $page . '.png';

                if (file_exists($generatedFile)) {
                    rename($generatedFile, $cachedImagePath);
                } else {
                    abort(500, 'PDF preview file was not generated');
                }
            }
        }

        // Return the image
        return response()->file($cachedImagePath, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Get metadata about the PDF template (page count and field positions).
     *
     * @param string $fullPath
     * @param int $settingId
     * @param string $reportType
     * @return \Illuminate\Http\JsonResponse
     */
    private function getTemplateMetadata(string $fullPath, int $settingId, string $reportType)
    {
        // Get page count
        $pageCountProcess = new Process(['pdfinfo', $fullPath]);
        $pageCountProcess->run();

        if (!$pageCountProcess->isSuccessful()) {
            return response()->json(['error' => 'Failed to read PDF info'], 500);
        }

        preg_match('/Pages:\s+(\d+)/', $pageCountProcess->getOutput(), $matches);
        $totalPages = isset($matches[1]) ? (int) $matches[1] : 1;

        // Get page dimensions
        preg_match('/Page size:\s+([\d.]+) x ([\d.]+)/', $pageCountProcess->getOutput(), $sizeMatches);
        $pageWidth = isset($sizeMatches[1]) ? (float) $sizeMatches[1] : 612;
        $pageHeight = isset($sizeMatches[2]) ? (float) $sizeMatches[2] : 792;

        // Extract field positions using pdftk
        $extractor = app(\App\Services\PdfFormFieldExtractorService::class);
        $fieldPositions = $extractor->extractFieldPositions($fullPath);

        return response()->json([
            'totalPages' => $totalPages,
            'pageWidth' => $pageWidth,
            'pageHeight' => $pageHeight,
            'fields' => $fieldPositions,
        ]);
    }

    /**
     * Serve the raw PDF template for PDF.js rendering.
     *
     * @param int $settingId
     * @param string $reportType
     * @return Response
     */
    public function templatePdf(int $settingId, string $reportType)
    {
        $setting = AuthorityReportSetting::findOrFail($settingId);

        // Get template path based on report type
        $templateField = $reportType . '_template';
        $templatePath = $setting->$templateField;

        if (!$templatePath) {
            abort(404, 'Template not found');
        }

        $fullPath = storage_path('app/private/' . $templatePath);

        if (!file_exists($fullPath)) {
            abort(404, 'Template file not found');
        }

        // Return the PDF file with proper headers for PDF.js
        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Generate a user-friendly filename for the PDF.
     *
     * @param AuthorityReport $report
     * @return string
     */
    private function generateFilename(AuthorityReport $report): string
    {
        $employee = $report->employee;
        $employeeName = $employee
            ? str_replace(' ', '_', $employee->full_name)
            : 'Unknown';

        $reportType = match ($report->report_type) {
            AuthorityReport::TYPE_EMPLOYMENT_START => 'Beschaeftigungsaufnahme',
            AuthorityReport::TYPE_EMPLOYMENT_END => 'Beschaeftigungsende',
            AuthorityReport::TYPE_COMPETENCE_CHECK => 'Ueberpruefung_Fachkenntnisse',
            default => 'Behoerdenmeldung',
        };

        $date = $report->sent_at
            ? $report->sent_at->format('Y-m-d')
            : $report->created_at->format('Y-m-d');

        return sprintf(
            '%s_%s_%s.pdf',
            $reportType,
            $employeeName,
            $date
        );
    }
}
