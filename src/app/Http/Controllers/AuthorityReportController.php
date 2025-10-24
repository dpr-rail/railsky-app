<?php

namespace App\Http\Controllers;

use App\Models\AuthorityReport;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        // Verify the report belongs to the current user's tenant
        if ($authorityReport->tenant_id !== Auth::user()->tenant_id) {
            abort(403, 'Unauthorized access to this report.');
        }

        // Check if PDF exists
        if (!$authorityReport->pdf_path || !Storage::exists($authorityReport->pdf_path)) {
            abort(404, 'PDF not found. The PDF may not have been generated yet.');
        }

        // Get the PDF file path
        $pdfPath = Storage::path($authorityReport->pdf_path);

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
