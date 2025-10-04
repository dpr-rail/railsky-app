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
     * Generate and download additional certificate PDF
     */
    public function generate(Employee $employee)
    {
        try {
            // Check if employee has additional certificates
            if (!$this->certificateService->hasAdditionalCertificates($employee)) {
                return back()->with('error', 'Dieser Mitarbeiter hat keine gültigen Zusatzbescheinigungen.');
            }

            // Generate the certificate
            $pdfPath = $this->certificateService->generateCertificate($employee);

            // Get download filename
            $filename = $this->certificateService->getDownloadFilename($employee);

            // Return PDF download response
            return response()->download($pdfPath, $filename, [
                'Content-Type' => 'application/pdf',
            ])->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            return back()->with('error', 'Fehler beim Generieren der Zusatzbescheinigung: ' . $e->getMessage());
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

            // Generate the certificate
            $pdfPath = $this->certificateService->generateCertificate($employee);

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