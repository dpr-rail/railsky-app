<?php

namespace App\Services;

use App\Models\AdditionalCertificate;
use App\Models\Employee;
use Carbon\Carbon;
use TCPDF;

class AdditionalCertificateService
{
    /**
     * Generate additional certificate PDF for an employee
     */
    public function generateCertificate(Employee $employee): string
    {
        // Get the employee's additional certificate
        $certificate = $employee->additionalCertificates()->latest()->first();

        if (! $certificate) {
            throw new \Exception('No additional certificate found for employee: '.$employee->employee_number);
        }

        // Generate PDF using HTML template approach
        $outputPath = $this->generatePdfFromTemplate($certificate);

        return $outputPath;
    }

    /**
     * Generate PDF from HTML template
     */
    private function generatePdfFromTemplate(AdditionalCertificate $certificate): string
    {
        // Generate HTML content
        $html = $this->generateHtmlTemplate($certificate);

        // Create TCPDF instance - A4 Landscape for tri-fold layout
        $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);

        // Set document information
        $pdf->SetCreator('RailSky System');
        $pdf->SetAuthor('RailSky System');
        $pdf->SetTitle('Zusatzbescheinigung - '.$certificate->employee->employee_number);

        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // Set minimal margins for tri-fold layout
        $pdf->SetMargins(5, 5, 5);
        $pdf->SetAutoPageBreak(false);

        // Add first page
        $pdf->AddPage();

        // Set font
        $pdf->SetFont('helvetica', '', 7);

        // Write HTML content
        $pdf->writeHTML($html, true, false, true, false, '');

        // Generate filename and path
        $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
        $filename = "zusatzbescheinigung_{$certificate->employee->employee_number}_{$timestamp}.pdf";
        $outputPath = storage_path('app/certificates/'.$filename);

        // Ensure certificates directory exists
        $certDir = dirname($outputPath);
        if (! is_dir($certDir)) {
            mkdir($certDir, 0755, true);
        }

        // Output PDF to file
        $pdf->Output($outputPath, 'F');

        return $outputPath;
    }

    /**
     * Generate HTML template for the certificate
     */
    private function generateHtmlTemplate(AdditionalCertificate $certificate): string
    {
        $employee = $certificate->employee;

        // Get the employee's driving license for the Triebfahrzeugführerschein number
        $drivingLicense = $employee->drivingLicenses()->where('status', 'valid')->first();
        $licenseNumber = $drivingLicense ? $drivingLicense->license_number : $employee->employee_number;

        // Get qualifications for this employee that are for additional certificates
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

        // Format language skills from many-to-many relationship
        $languageSkills = $certificate->languageSkills->map(function ($skill) {
            return "{$skill->language}: {$skill->level}";
        })->join(', ') ?: 'Keine';

        // Spacing is explicit (block layout, fixed pt values): TCPDF 6 rendered the former
        // display:table/table-cell fields stacked, TCPDF 7 honours table-cell and would lay
        // them out side by side. These values reproduce the TCPDF 6 appearance.
        $html = '
        <style>
            @page { size: 10cm 21cm; margin: 0.5cm; }
            body { font-family: Arial, sans-serif; font-size: 8pt; line-height: 1.2; margin: 0; padding: 0; }
            .certificate { width: 100%; height: 100%; }
            .header { text-align: center; border: 2px solid #000; padding: 16.3pt 5pt 13.3pt 5pt; margin-bottom: 10pt; }
            .title { font-size: 10pt; font-weight: bold; margin: 0; }
            .subtitle { font-size: 7pt; margin: 8.75pt 0 0 0; }
            .eu-text { font-size: 6pt; margin: 8.75pt 0 2px 0; color: #666; }

            .section { margin: 5px 0; }
            .field-row { margin: 0 0 21.2pt 0; padding: 0; }
            .field-label { font-size: 7pt; padding-bottom: 8.75pt; }
            .field-value { border-bottom: 1px solid #000; font-size: 8pt; padding: 0 0 3pt 0; height: 11pt; }

            .classes-section { border: 1px solid #000; padding: 0; margin: 5px 0; }
            .class-header { font-size: 8pt; font-weight: bold; margin-bottom: 8.85pt; }
            .class-item { margin: 2px 0; padding-bottom: 7.25pt; font-size: 7pt; }
            .checkbox { display: inline-block; width: 8pt; height: 8pt; border: 1px solid #000; margin-right: 3px; text-align: center; font-size: 6pt; }
            .checked { background-color: #000; color: white; }

            .qualification-table { width: 100%; border-collapse: collapse; margin: 3px 0; font-size: 7pt; }
            .qualification-table th { border: 1px solid #000; padding: 2px; background-color: #f0f0f0; font-weight: bold; }
            .qualification-table td { border: 1px solid #000; padding: 2px; }

            .footer { position: absolute; bottom: 5mm; font-size: 6pt; text-align: center; width: 100%; color: #666; }
        </style>

        <div class="certificate">
            <div class="header">
                <div class="title">ZUSATZBESCHEINIGUNG</div>
                <div class="subtitle">ADDITIONAL CERTIFICATE</div>
                <div class="eu-text">Gemäß TfV Anlage 2 / According to TfV Annex 2</div>
            </div>

            <div class="field-row">
                <div class="field-label">1. Name / Name:</div>
                <div class="field-value">'.htmlspecialchars($employee->first_name.' '.$employee->last_name).'</div>
            </div>

            <div class="field-row">
                <div class="field-label">2. Geburtsdatum / Date of birth:</div>
                <div class="field-value">'.($employee->birth_date ? $employee->birth_date->format('d.m.Y') : '').'</div>
            </div>

            <div class="field-row">
                <div class="field-label">3. Geburtsort / Place of birth:</div>
                <div class="field-value">'.htmlspecialchars($employee->birth_place ?: '').'</div>
            </div>

            <div class="field-row">
                <div class="field-label">4. Staatsangehörigkeit / Nationality:</div>
                <div class="field-value">'.htmlspecialchars($employee->nationality?->code ?: 'DE').'</div>
            </div>

            <div class="field-row">
                <div class="field-label">5. Triebfahrzeugführerschein Nr. / Licence No.:</div>
                <div class="field-value">'.htmlspecialchars($licenseNumber).'</div>
            </div>

            <div class="field-row">
                <div class="field-label">6. Ausstellungsdatum / Date of issue:</div>
                <div class="field-value">'.$certificate->issue_date->format('d.m.Y').'</div>
            </div>

            <div class="field-row">
                <div class="field-label">7. Gültigkeitsdauer / Valid until:</div>
                <div class="field-value">'.($certificate->expiry_date ? $certificate->expiry_date->format('d.m.Y') : 'Unbegrenzt').'</div>
            </div>

            <div class="field-row">
                <div class="field-label">8. Ausstellende Organisation / Issuing organization:</div>
                <div class="field-value">'.htmlspecialchars($certificate->issuing_authority ?: 'RailSky System').'</div>
            </div>

            <div class="classes-section">
                <div class="class-header">9. Klassen / Classes:</div>
                <div class="class-item">
                    <span class="checkbox'.($certificate->has_class_a ? ' checked' : '').'">'.($certificate->has_class_a ? '✓' : '').'</span>
                    A - Rangierfahrten / Shunting operations
                </div>';

        if ($certificate->class_b_type) {
            $classText = AdditionalCertificate::CLASS_B_TYPES[$certificate->class_b_type] ?? $certificate->class_b_type;
            $html .= '<div class="class-item">
                <span class="checkbox checked">✓</span>
                '.htmlspecialchars($classText).' - Personen-/Güterverkehr / Passenger/freight operations
            </div>';
        } else {
            $html .= '<div class="class-item">
                <span class="checkbox"></span>
                B - Personen-/Güterverkehr / Passenger/freight operations
            </div>';
        }

        $html .= '</div>

            <div class="section">
                <div class="class-header">10. Berechtigte Fahrzeuge / Authorized vehicles:</div>
                <table class="qualification-table">
                    <thead><tr><th>Fahrzeug / Vehicle</th><th>Gültig bis / Valid until</th></tr></thead>
                    <tbody>';

        if ($vehicleQualifications->count() > 0) {
            foreach ($vehicleQualifications as $qualification) {
                // Calculate expiry date based on last_refresher_date + validity_months
                $expiryDate = null;
                if ($qualification->last_refresher_date && $qualification->competencyType->validity_months) {
                    $expiryDate = $qualification->last_refresher_date->addMonths($qualification->competencyType->validity_months);
                    $expiryText = $expiryDate->format('d.m.Y');
                } elseif ($qualification->expiry_date) {
                    $expiryText = $qualification->expiry_date->format('d.m.Y');
                } else {
                    $expiryText = 'Unbegrenzt';
                }

                $html .= '<tr>
                    <td>'.htmlspecialchars($qualification->competencyType->name_de).'</td>
                    <td>'.$expiryText.'</td>
                </tr>';
            }
        } else {
            $html .= '<tr><td colspan="2">Keine spezifischen Fahrzeugberechtigungen</td></tr>';
        }

        $html .= '</tbody></table>
            </div>

            <div class="section">
                <div class="class-header">11. Berechtigte Infrastruktur / Authorized infrastructure:</div>
                <table class="qualification-table">
                    <thead><tr><th>Infrastruktur / Infrastructure</th><th>Gültig bis / Valid until</th></tr></thead>
                    <tbody>';

        if ($infrastructureQualifications->count() > 0) {
            foreach ($infrastructureQualifications as $qualification) {
                // Calculate expiry date based on last_refresher_date + validity_months
                $expiryDate = null;
                if ($qualification->last_refresher_date && $qualification->competencyType->validity_months) {
                    $expiryDate = $qualification->last_refresher_date->addMonths($qualification->competencyType->validity_months);
                    $expiryText = $expiryDate->format('d.m.Y');
                } elseif ($qualification->expiry_date) {
                    $expiryText = $qualification->expiry_date->format('d.m.Y');
                } else {
                    $expiryText = 'Unbegrenzt';
                }

                $html .= '<tr>
                    <td>'.htmlspecialchars($qualification->competencyType->name_de).'</td>
                    <td>'.$expiryText.'</td>
                </tr>';
            }
        } else {
            $html .= '<tr><td colspan="2">Keine spezifischen Infrastrukturberechtigungen</td></tr>';
        }

        $html .= '</tbody></table>
            </div>

            <div class="field-row">
                <div class="field-label">12. Beschränkungen / Restrictions:</div>
                <div class="field-value" style="min-height: 15pt;">'.nl2br(htmlspecialchars($certificate->restrictions ?: 'Keine')).'</div>
            </div>

            <div style="margin-top: 20pt; border-top: 1px solid #666; padding-top: 10pt;">
                <div style="display: table; width: 100%;">
                    <div style="display: table-cell; width: 50%; vertical-align: top;">
                        <div style="font-size: 7pt; font-weight: bold; margin-bottom: 5pt;">Unterschrift / Signature:</div>
                        <div style="border-bottom: 1px solid #000; height: 20pt; margin-bottom: 3pt;"></div>
                        <div style="font-size: 6pt;">'.htmlspecialchars($certificate->issuing_authority ?: 'RailSky System').'</div>
                    </div>
                    <div style="display: table-cell; width: 50%; vertical-align: top; padding-left: 10pt;">
                        <div style="font-size: 7pt; font-weight: bold; margin-bottom: 5pt;">Stempel / Stamp:</div>
                        <div style="border: 1px solid #000; height: 20pt; margin-bottom: 3pt;"></div>
                        <div style="font-size: 6pt;">Offizieller Stempel der ausstellenden Behörde</div>
                    </div>
                </div>
            </div>

            <div class="footer">
                '.htmlspecialchars($certificate->issuing_authority ?: 'RailSky System').'
            </div>
        </div>';

        return $html;
    }

    /**
     * Get download filename for certificate
     */
    public function getDownloadFilename(Employee $employee): string
    {
        $timestamp = Carbon::now()->format('Y-m-d');

        return "Zusatzbescheinigung_{$employee->employee_number}_{$timestamp}.pdf";
    }

    /**
     * Check if employee has any additional certificates
     */
    public function hasAdditionalCertificates(Employee $employee): bool
    {
        return $employee->additionalCertificates()->where('status', 'valid')->exists();
    }
}
