<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\AdditionalCertificateServiceNew;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class AdditionalCertificateController extends Controller
{
    public function __construct(
        private AdditionalCertificateServiceNew $certificateService
    ) {}

    /**
     * Generate and download additional certificate PDF (final version)
     */
    public function generate(Employee $employee)
    {
        try {
            // Get the latest certificate
            $certificate = $employee->additionalCertificates()->latest()->first();

            if (!$certificate) {
                return back()->with('error', 'Dieser Mitarbeiter hat keine Zusatzbescheinigungen.');
            }

            // Generate the certificate (final version without watermark)
            $pdfPath = $this->certificateService->generateCertificate($employee, false);

            // Update certificate status to valid if not already
            if ($certificate->status !== 'valid') {
                $certificate->update(['status' => 'valid']);
            }

            // Get download filename
            $filename = $this->certificateService->getDownloadFilename($employee);

            // Return PDF for inline viewing (opens in browser)
            return response()->file($pdfPath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);

        } catch (\Exception $e) {
            \Log::error('Error generating certificate: ' . $e->getMessage());
            return back()->with('error', 'Fehler beim Generieren der Zusatzbescheinigung: ' . $e->getMessage());
        }
    }

    /**
     * Generate preview PDF with watermark
     */
    public function generatePreview(Employee $employee)
    {
        try {
            // Get the latest certificate
            $certificate = $employee->additionalCertificates()->latest()->first();

            if (!$certificate) {
                return back()->with('error', 'Dieser Mitarbeiter hat keine Zusatzbescheinigungen.');
            }

            // Generate the certificate (preview version with watermark based on status)
            $pdfPath = $this->certificateService->generateCertificate($employee, true);

            // Update certificate status to in_progress only if it has no status yet
            if (!$certificate->status) {
                $certificate->update(['status' => 'in_progress']);
            }

            // Get download filename
            $filename = 'preview_' . $this->certificateService->getDownloadFilename($employee);

            // Return PDF for inline viewing (opens in browser)
            return response()->file($pdfPath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);

        } catch (\Exception $e) {
            \Log::error('Error generating preview: ' . $e->getMessage());
            return back()->with('error', 'Fehler beim Generieren der Vorschau: ' . $e->getMessage());
        }
    }

    /**
     * Generate certificate for printing (opens in new tab)
     */
    public function print(Employee $employee)
    {
        try {
            // Check if employee has additional certificates
            if (!$this->certificateService->hasAdditionalCertificates($employee)) {
                abort(404, 'Keine gültigen Zusatzbescheinigungen gefunden.');
            }

            // Get certificate to check status
            $certificate = $employee->additionalCertificates()->latest()->first();

            // Generate the certificate (with watermark if status is not valid)
            $isPreview = $certificate && $certificate->status !== 'valid';
            $pdfPath = $this->certificateService->generateCertificate($employee, $isPreview);

            // Return PDF for inline viewing/printing
            $headers = [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $this->certificateService->getDownloadFilename($employee) . '"',
            ];

            return response()->file($pdfPath, $headers);

        } catch (\Exception $e) {
            abort(500, 'Fehler beim Generieren der Zusatzbescheinigung: ' . $e->getMessage());
        }
    }

    /**
     * Preview certificate data (for debugging/testing)
     */
    public function preview(Employee $employee)
    {
        $vehicleQualifications = $employee->qualifications()
            ->whereHas('competencyType', function ($query) {
                $query->where('category', 'additional_certificate')
                      ->where('additional_certificate_section', 'vehicles');
            })
            ->where('status', 'valid')
            ->with('competencyType')
            ->get();

        $infrastructureQualifications = $employee->qualifications()
            ->whereHas('competencyType', function ($query) {
                $query->where('category', 'additional_certificate')
                      ->where('additional_certificate_section', 'infrastructure');
            })
            ->where('status', 'valid')
            ->with('competencyType')
            ->get();

        return view('certificates.preview', compact(
            'employee',
            'vehicleQualifications',
            'infrastructureQualifications'
        ));
    }
}