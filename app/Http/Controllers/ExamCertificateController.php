<?php

namespace App\Http\Controllers;

use App\Models\ExamCertificate;
use App\Services\ExamCertificateService;
use Illuminate\Http\Response;

class ExamCertificateController extends Controller
{
    public function __construct(
        protected ExamCertificateService $certificateService
    ) {}

    /**
     * Download certificate PDF
     */
    public function downloadPdf(ExamCertificate $certificate): Response
    {
        // Check if user is authorized
        $this->authorize('view', $certificate);

        if (! $certificate->pdf_path) {
            abort(404, 'Certificate PDF has not been generated yet.');
        }

        try {
            $pdfPath = $this->certificateService->downloadCertificatePDF($certificate);

            return response()->download(
                $pdfPath,
                $certificate->certificate_number.'.pdf',
                [
                    'Content-Type' => 'application/pdf',
                ]
            );
        } catch (\Exception $e) {
            abort(404, 'Certificate PDF file not found.');
        }
    }
}
