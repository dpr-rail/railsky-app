<?php

namespace App\Services;

use App\Models\AdditionalCertificate;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

class AdditionalCertificateServiceNew
{
    /**
     * Generate additional certificate PDF for an employee
     */
    public function generateCertificate(Employee $employee, bool $isPreview = false): string
    {
        // Get the employee's additional certificate
        $certificate = $employee->additionalCertificates()->latest()->first();

        if (! $certificate) {
            throw new \Exception('No additional certificate found for employee: '.$employee->employee_number);
        }

        // Generate PDF using HTML template approach
        $outputPath = $this->generatePdfFromTemplate($certificate, $isPreview);

        return $outputPath;
    }

    /**
     * Generate PDF from HTML template
     */
    private function generatePdfFromTemplate(AdditionalCertificate $certificate, bool $isPreview = false): string
    {
        // Load the HTML template
        $templatePath = resource_path('pdf-templates/zb-vorderseite.html');

        if (! file_exists($templatePath)) {
            throw new \Exception('HTML template not found: '.$templatePath);
        }

        $htmlContent = file_get_contents($templatePath);

        // Replace placeholder variables with actual data
        $replacedData = $this->replacePlaceholders($htmlContent, $certificate);
        $html = $this->processTemplate($replacedData['html'], $replacedData['data']);

        // Generate the complete HTML with front and back pages
        $fullHtml = $this->generateCompleteHtml($html, $certificate, $isPreview);

        // Generate filename and path
        $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
        $prefix = $isPreview ? 'preview_' : '';
        $filename = "{$prefix}zusatzbescheinigung_{$certificate->employee->employee_number}_{$timestamp}.pdf";
        $outputPath = storage_path('app/certificates/'.$filename);

        // Ensure certificates directory exists
        $certDir = dirname($outputPath);
        if (! is_dir($certDir)) {
            mkdir($certDir, 0755, true);
        }

        // Create PDF using Browsershot with Puppeteer (best CSS support)
        // Force landscape mode: width=210mm, height=100mm (must swap values for landscape)
        $browsershot = Browsershot::html($fullHtml)
            ->paperSize(100, 210, 'mm') // Swapped: height=100mm, width=210mm for landscape
            ->landscape(true)
            ->margins(0, 0, 0, 0)
            ->emulateMedia('print')
            ->waitUntilNetworkIdle()
            ->addChromiumArguments([
                '--disable-web-security',
                '--disable-features=VizDisplayCompositor',
                '--print-to-pdf-no-header',
                '--run-all-compositor-stages-before-draw',
            ])
            ->scale(0.95); // Scale down to fit content on 2 pages

        if (config('services.browsershot.no_sandbox')) {
            $browsershot->noSandbox();
        }

        if ($chromePath = env('PUPPETEER_EXECUTABLE_PATH')) {
            $browsershot->setChromePath($chromePath);
        }

        $browsershot->save($outputPath);

        return $outputPath;
    }

    /**
     * Replace placeholder variables in HTML template with actual data
     */
    private function replacePlaceholders(string $htmlContent, AdditionalCertificate $certificate): array
    {
        $employee = $certificate->employee;

        // Get qualifications for checkboxes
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

        // Get language skills from employee
        $languages = $employee->languageSkills;

        // Get driving license for license number
        $drivingLicense = $employee->drivingLicenses()->where('status', 'valid')->first();
        $licenseNumber = $drivingLicense ? $drivingLicense->license_number : $employee->employee_number;

        // Prepare replacements array
        $replacements = [
            // Class checkboxes (A1-A6, B1-B3)
            // If class_a is active, only first box shows 'A', rest empty
            // If class_b is set (B, B1, or B2), value always goes in first B box
            '{{ $klasse_a1 }}' => $certificate->has_class_a ? 'A' : '',
            '{{ $klasse_a2 }}' => '',
            '{{ $klasse_a3 }}' => '',
            '{{ $klasse_a4 }}' => '',
            '{{ $klasse_a5 }}' => '',
            '{{ $klasse_a6 }}' => '',
            '{{ $klasse_b1 }}' => $certificate->class_b_type ?? '',
            '{{ $klasse_b2 }}' => '',
            '{{ $klasse_b3 }}' => '',
            '{{ $klasse_hinweise }}' => '',

            // Additional information
            '{{ $zusaetzliche_angaben_1 }}' => $certificate->additional_information ?: '',
            '{{ $zusaetzliche_angaben_2 }}' => '',

            // Language skills
            '{{ $sprache_1_datum }}' => $languages->get(0) ? $languages->get(0)->acquisition_date?->format('Y-m-d') ?? $certificate->issue_date->format('Y-m-d') : '',
            '{{ $sprache_1_name }}' => $languages->get(0) ? $languages->get(0)->language : '',
            '{{ $sprache_1_hinweise }}' => $languages->get(0) ? $languages->get(0)->level : '',
            '{{ $sprache_2_datum }}' => $languages->get(1) ? $languages->get(1)->acquisition_date?->format('Y-m-d') ?? $certificate->issue_date->format('Y-m-d') : '',
            '{{ $sprache_2_name }}' => $languages->get(1) ? $languages->get(1)->language : '',
            '{{ $sprache_2_hinweise }}' => $languages->get(1) ? $languages->get(1)->level : '',

            // Restrictions
            '{{ $einschraenkungen_1 }}' => $certificate->restrictions ?: '',
            '{{ $einschraenkungen_2 }}' => '',

            // Employer information (Tenant and Operational Division / Betriebsteil)
            // Note: Labels in template are BELOW the fields!
            '{{ $arbeitgeber_name }}' => \App\Models\Settings::current()->name ?? '',  // Label below: "Name des Unternehmens"
            '{{ $ist_verkehrsunternehmen }}' => ($employee->operationalDivision && $employee->operationalDivision->type === 'evu') ? 'X' : '',
            '{{ $ist_infrastrukturunternehmen }}' => ($employee->operationalDivision && $employee->operationalDivision->type === 'eiu') ? 'X' : '',
            '{{ $unternehmen_name }}' => $employee->operationalDivision->name ?? '',  // Label below: "Arbeitsort"
            '{{ $arbeitsort }}' => trim(($employee->operationalDivision->street ?? '').' '.($employee->operationalDivision->house_number ?? '')),  // Label below: "Postanschrift"
            '{{ $arbeitgeber_postanschrift }}' => trim(($employee->operationalDivision->postal_code ? $employee->operationalDivision->postal_code.' ' : '').($employee->operationalDivision->city ?? '').($employee->operationalDivision->country ? ', '.$employee->operationalDivision->country : '')),  // Label below: "Ort/Land"
            '{{ $arbeitgeber_ort_land }}' => '',  // Not used in current template structure

            // Employee information
            '{{ $geburtsort }}' => $employee->birth_place ?: '',
            '{{ $geburtsdatum }}' => $employee->birth_date ? $employee->birth_date->format('Y-m-d') : '',
            '{{ $staatsangehoerigkeit }}' => $employee->nationality ? $employee->nationality->name : ($employee->nationality ?: ''),

            // License and dates
            '{{ $fuehrerschein_nummer }}' => $licenseNumber,
            '{{ $name }}' => $employee->last_name,
            '{{ $vorname }}' => $employee->first_name,
            '{{ $ausstellungsdatum }}' => now()->format('Y-m-d'), // Today's date
            '{{ $ablauf_gueltigkeit }}' => $certificate->expiry_date ? $certificate->expiry_date->format('Y-m-d') : '',
            '{{ $ausstellende_org }}' => \App\Models\Settings::current()->name ?? '',
            '{{ $org_postanschrift }}' => $this->getTenantAddress($employee),

            // Image placeholders
            '{{ $passfoto }}' => $this->getPassportPhotoDataUrl($employee),
            '{{ $firmenlogo }}' => $this->getTenantLogoDataUrl($employee),
        ];

        // Process HTML with replacements
        $processedHtml = $htmlContent;
        foreach ($replacements as $placeholder => $value) {
            $processedHtml = str_replace($placeholder, $value, $processedHtml);
        }

        // Return both the replacements data and the processed HTML
        return [
            'data' => $replacements,
            'html' => $processedHtml,
            'employee' => $employee,
            'certificate' => $certificate,
            'languages' => $languages,
            'vehicleQualifications' => $vehicleQualifications,
            'infrastructureQualifications' => $infrastructureQualifications,
        ];
    }

    /**
     * Get passport photo as data URL for embedding in HTML
     */
    private function getPassportPhotoDataUrl(Employee $employee): string
    {
        if (! $employee->passport_photo) {
            return '';
        }

        $photoPath = storage_path('app/public/'.$employee->passport_photo);

        // Try different storage paths
        if (! file_exists($photoPath)) {
            $photoPath = storage_path('app/'.$employee->passport_photo);
        }

        if (! file_exists($photoPath)) {
            $photoPath = storage_path('app/private/'.$employee->passport_photo);
        }

        if (! file_exists($photoPath)) {
            return '';
        }

        $extension = strtolower(pathinfo($photoPath, PATHINFO_EXTENSION));

        if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
            $imageData = file_get_contents($photoPath);
            $mimeType = $extension === 'png' ? 'image/png' : 'image/jpeg';

            return 'data:'.$mimeType.';base64,'.base64_encode($imageData);
        }

        return '';
    }

    /**
     * Get tenant logo as data URL for embedding in HTML
     */
    private function getTenantLogoDataUrl(Employee $employee): string
    {
        $tenant = \App\Models\Settings::current();

        if (! $tenant || ! $tenant->logo) {
            return '';
        }

        $logoPath = storage_path('app/public/'.$tenant->logo);

        if (! file_exists($logoPath)) {
            return '';
        }

        $extension = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'svg', 'gif'])) {
            $imageData = file_get_contents($logoPath);

            // Determine MIME type
            $mimeTypes = [
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'svg' => 'image/svg+xml',
                'gif' => 'image/gif',
            ];

            $mimeType = $mimeTypes[$extension] ?? 'image/jpeg';

            return 'data:'.$mimeType.';base64,'.base64_encode($imageData);
        }

        return '';
    }

    /**
     * Get tenant address as formatted string
     */
    private function getTenantAddress(Employee $employee): string
    {
        $tenant = \App\Models\Settings::current();

        if (! $tenant) {
            return '';
        }

        $addressParts = [];

        // Add street and postal address
        if ($tenant->address) {
            $addressParts[] = $tenant->address;
        }

        // Add postal code, city and country on new line
        $locationParts = [];
        if ($tenant->postal_code) {
            $locationParts[] = $tenant->postal_code;
        }
        if ($tenant->city) {
            $locationParts[] = $tenant->city;
        }
        if ($tenant->country) {
            $locationParts[] = $tenant->country;
        }

        if (! empty($locationParts)) {
            $addressParts[] = implode(' ', $locationParts);
        }

        return implode(', ', $addressParts);
    }

    /**
     * Generate back page HTML for tri-fold certificate
     */
    private function generateBackPageHtml(AdditionalCertificate $certificate): string
    {
        $employee = $certificate->employee;

        // Get vehicle qualifications
        $vehicleQualifications = $employee->qualifications()
            ->whereHas('competencyType', function ($query) {
                $query->where('category', 'additional_certificate')
                    ->where('additional_certificate_section', 'vehicles');
            })
            ->where('status', 'valid')
            ->with('competencyType')
            ->get();

        // Get infrastructure qualifications
        $infrastructureQualifications = $employee->qualifications()
            ->whereHas('competencyType', function ($query) {
                $query->where('category', 'additional_certificate')
                    ->where('additional_certificate_section', 'infrastructure');
            })
            ->where('status', 'valid')
            ->with('competencyType')
            ->get();

        $html = '
        <!DOCTYPE html>
        <html lang="de">
        <head>
            <meta charset="UTF-8">
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 20px;
                    background: white;
                }

                .document-container {
                    display: flex;
                    gap: 0;
                    width: 210mm;
                    height: 100mm;
                }

                .panel {
                    width: 70mm;
                    height: 100mm;
                    padding: 2px;
                    background: white;
                    box-sizing: border-box;
                    overflow: hidden;
                    font-size: 5.5pt;
                }

                .fold-line {
                    width: 1px;
                    background: repeating-linear-gradient(
                        to bottom,
                        #999 0px,
                        #999 5px,
                        transparent 5px,
                        transparent 10px
                    );
                    flex-shrink: 0;
                }

                .header {
                    text-align: center;
                    font-weight: bold;
                    color: #2d5016;
                    font-size: 6pt;
                    margin-bottom: 2px;
                    padding-bottom: 1px;
                    border-bottom: 1px solid #333;
                }

                .section-title {
                    font-weight: bold;
                    color: #2d5016;
                    font-size: 6pt;
                    margin: 2px 0 1px 0;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 2px 0;
                }

                table td, table th {
                    border: 1px solid #333;
                    padding: 1px;
                    font-size: 6pt; /* Increased from 4.5pt */
                    height: 4mm; /* Decreased from 7mm */
                    vertical-align: top;
                    line-height: 1.1;
                }

                table th {
                    font-weight: bold;
                    background-color: #f0f0f0;
                }
            </style>
        </head>
        <body>

        <div class="document-container">

            <!-- Left Panel (Vehicles) -->
            <div class="panel">
                <div class="header">Zusatzbescheinigung für Triebfahrzeugführer</div>

                <div class="section-title">7. Fahrzeuge, die der Triebfahrzeugführer führen darf</div>

                <table>
                    <tr>
                        <th style="width: 25%;">Datum</th>
                        <th style="width: 50%;">Beschreibung</th>
                        <th style="width: 25%;">Hinweise</th>
                    </tr>';

        // Add vehicle qualifications
        for ($i = 0; $i < 18; $i++) { // Reduced from 19 to 18 rows
            $vehicle = $vehicleQualifications->get($i);
            $acquisitionDate = '';

            if ($vehicle) {
                if ($vehicle->last_refresher_date) {
                    $acquisitionDate = $vehicle->last_refresher_date->format('Y-m-d');
                } elseif ($vehicle->issue_date) {
                    $acquisitionDate = $vehicle->issue_date->format('Y-m-d');
                }
            }

            $html .= '<tr>
                <td>'.$acquisitionDate.'</td>
                <td>'.($vehicle ? $vehicle->competencyType->name_de : '').'</td>
                <td></td>
            </tr>';
        }

        $html .= '</table>
            </div>

            <!-- Fold line -->
            <div class="fold-line"></div>

            <!-- Middle Panel (Infrastructure part 1) -->
            <div class="panel">
                <div class="header">Zusatzbescheinigung für Triebfahrzeugführer</div>
                <div class="section-title">8. Infrastruktur, auf der der Triebfahrzeugführer fahren darf</div>

                <table>
                    <tr>
                        <th style="width: 25%;">Datum</th>
                        <th style="width: 50%;">Ausweitung</th>
                        <th style="width: 25%;">Hinweise</th>
                    </tr>';

        // Add infrastructure qualifications (first 18)
        for ($i = 0; $i < 18; $i++) { // Reduced from 19 to 18 rows
            $infrastructure = $infrastructureQualifications->get($i);
            $acquisitionDate = '';

            if ($infrastructure) {
                if ($infrastructure->last_refresher_date) {
                    $acquisitionDate = $infrastructure->last_refresher_date->format('Y-m-d');
                } elseif ($infrastructure->issue_date) {
                    $acquisitionDate = $infrastructure->issue_date->format('Y-m-d');
                }
            }

            $html .= '<tr>
                <td>'.$acquisitionDate.'</td>
                <td>'.($infrastructure ? $infrastructure->competencyType->name_de : '').'</td>
                <td></td>
            </tr>';
        }

        $html .= '</table>
            </div>

            <!-- Fold line -->
            <div class="fold-line"></div>

            <!-- Right Panel (Infrastructure part 2) -->
            <div class="panel">
                <div class="header">Zusatzbescheinigung für Triebfahrzeugführer</div>

                <div class="section-title">8. Infrastruktur, auf der der Triebfahrzeugführer fahren darf (Fortsetzung)</div>

                <table>
                    <tr>
                        <th style="width: 25%;">Datum</th>
                        <th style="width: 50%;">Ausweitung</th>
                        <th style="width: 25%;">Hinweise</th>
                    </tr>';

        // Add infrastructure qualifications (remaining 17)
        for ($i = 12; $i < 29; $i++) { // Reduced from 12-30 to 12-29 rows
            $infrastructure = $infrastructureQualifications->get($i);
            $acquisitionDate = '';

            if ($infrastructure) {
                if ($infrastructure->last_refresher_date) {
                    $acquisitionDate = $infrastructure->last_refresher_date->format('Y-m-d');
                } elseif ($infrastructure->issue_date) {
                    $acquisitionDate = $infrastructure->issue_date->format('Y-m-d');
                }
            }

            $html .= '<tr>
                <td>'.$acquisitionDate.'</td>
                <td>'.($infrastructure ? $infrastructure->competencyType->name_de : '').'</td>
                <td></td>
            </tr>';
        }

        $html .= '</table>
            </div>

        </div>

        </body>
        </html>';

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

    /**
     * Get left column HTML for PDF (sections 3-6)
     */
    private function getLeftColumnHtmlForPdf(array $data): string
    {
        $replacements = $data['data'];
        $employee = $data['employee'];

        $html = '
        <style>
            body { font-family: Arial, sans-serif; font-size: 5.5pt; margin: 0; padding: 2px; }
            .header { text-align: center; font-weight: bold; color: #2d5016; font-size: 6pt; margin-bottom: 2px; padding-bottom: 1px; border-bottom: 1px solid #333; }
            .section-title { font-weight: bold; color: #2d5016; font-size: 6pt; margin: 2px 0 1px 0; }
            .field-label { font-size: 3.0pt; margin-bottom: 1px; color: #333; }
            .input-line { border-bottom: 1px dotted #666; min-height: 8px; margin-bottom: 3px; font-size: 6pt; padding-left: 2px; }
            .checkbox-row { margin: 2px 0; }
            .checkbox { width: 38px; height: 14px; border: 1px solid #2d5016; display: inline-block; margin-right: 2px; text-align: center; font-size: 7pt; font-weight: bold; }
            .hinweise-box { border: 1px solid #333; min-height: 22px; padding: 2px; font-size: 4.5pt; }
            table { width: 100%; border-collapse: collapse; margin: 2px 0; }
            table td { border-bottom: 1px dotted #666; padding: 1px; font-size: 4.5pt; }
        </style>

        <div class="header">Zusatzbescheinigung für Triebfahrzeugführer</div>

        <div class="section-title">3. Klasse</div>
        <div style="font-size: 4.5pt; margin-bottom: 2px; line-height: 1.1;">
            Felder ausfüllen bzw. Felder, die nicht vergeben werden,<br>
            mit einem Strich versehen.
        </div>

        <div class="checkbox-row">
            <div class="checkbox">'.$replacements['{{ $klasse_a1 }}'].'</div>
            <div class="checkbox">'.$replacements['{{ $klasse_a2 }}'].'</div>
            <div class="checkbox">'.$replacements['{{ $klasse_a3 }}'].'</div>
            <div class="checkbox">'.$replacements['{{ $klasse_a4 }}'].'</div>
            <div class="checkbox">'.$replacements['{{ $klasse_a5 }}'].'</div>
            <div class="checkbox">'.$replacements['{{ $klasse_a6 }}'].'</div>
        </div>

        <div class="checkbox-row">
            <div class="checkbox">'.$replacements['{{ $klasse_b1 }}'].'</div>
            <div class="checkbox">'.$replacements['{{ $klasse_b2 }}'].'</div>
            <div class="checkbox">'.$replacements['{{ $klasse_b3 }}'].'</div>
        </div>

        <div class="hinweise-box">'.$replacements['{{ $klasse_hinweise }}'].'</div>

        <div class="section-title">4. Zusätzliche Angaben</div>
        <div class="input-line" style="min-height: 15px; margin-bottom: 5px;">'.$replacements['{{ $zusaetzliche_angaben_1 }}'].'</div>
        <div class="input-line" style="min-height: 15px; margin-bottom: 5px;">'.$replacements['{{ $zusaetzliche_angaben_2 }}'].'</div>

        <div class="section-title">5. Sprachkenntnisse</div>
        <div style="font-size: 4.5pt; margin-bottom: 2px; line-height: 1.1;">
            Sprachen, die für den Betrieb auf der Infrastruktur nötig<br>
            sind und in denen der Inhaber Kenntnisse besitzt.
        </div>

        <table>
            <tr>
                <td style="width: 30%;">Datum</td>
                <td style="width: 40%;">Sprache</td>
                <td style="width: 30%;">Hinweise</td>
            </tr>
            <tr>
                <td>'.$replacements['{{ $sprache_1_datum }}'].'</td>
                <td>'.$replacements['{{ $sprache_1_name }}'].'</td>
                <td>'.$replacements['{{ $sprache_1_hinweise }}'].'</td>
            </tr>
            <tr>
                <td>'.$replacements['{{ $sprache_2_datum }}'].'</td>
                <td>'.$replacements['{{ $sprache_2_name }}'].'</td>
                <td>'.$replacements['{{ $sprache_2_hinweise }}'].'</td>
            </tr>
        </table>

        <div class="section-title">6. Einschränkungen</div>
        <div class="input-line" style="min-height: 15px; margin-bottom: 5px;">'.$replacements['{{ $einschraenkungen_1 }}'].'</div>
        <div class="input-line" style="min-height: 15px; margin-bottom: 5px;">'.$replacements['{{ $einschraenkungen_2 }}'].'</div>';

        return $html;
    }

    /**
     * Get middle column HTML for PDF (sections 1-2)
     */
    private function getMiddleColumnHtmlForPdf(array $data): string
    {
        $replacements = $data['data'];
        $employee = $data['employee'];

        $html = '
        <style>
            body { font-family: Arial, sans-serif; font-size: 5.5pt; margin: 0; padding: 2px; }
            .header { text-align: center; font-weight: bold; color: #2d5016; font-size: 6pt; margin-bottom: 2px; padding-bottom: 1px; border-bottom: 1px solid #333; }
            .section-title { font-weight: bold; color: #2d5016; font-size: 6pt; margin: 2px 0 1px 0; }
            .field-label { font-size: 3.0pt; margin-bottom: 1px; color: #333; }
            .input-line { border-bottom: 1px dotted #666; min-height: 8px; margin-bottom: 3px; font-size: 6pt; padding-left: 2px; }
            .checkbox-group { margin: 2px 0; font-size: 4.5pt; }
            .checkbox { width: 38px; height: 14px; border: 1px solid #2d5016; display: inline-block; text-align: center; font-size: 7pt; font-weight: bold; margin: 0 2px; }
            .date-boxes { margin-top: 1px; }
            .date-box { width: 10px; height: 12px; border: 1px solid #333; display: inline-block; text-align: center; font-size: 6pt; margin-right: 1px; }
            .photo-signature-area { margin-top: 10px; }
            .photo-box { border: 1px solid #333; width: 25mm; height: 31mm; margin-bottom: 2px; }
            .signature-box { border: 1px solid #333; width: 25mm; height: 15mm; position: relative; }
            .signature-box::after { content: "Unterschrift"; position: absolute; bottom: 1px; left: 50%; font-size: 3.5pt; }
        </style>

        <div class="header">Zusatzbescheinigung für Triebfahrzeugführer</div>

        <div class="section-title">1. Angaben zum<br>Arbeitgeber/Auftraggeber I</div>

        <div class="input-line">'.$replacements['{{ $arbeitgeber_name }}'].'</div>
        <div class="field-label">Name des Unternehmens</div>

        <div class="checkbox-group">
            <span>Verkehrsunternehmen/Halter</span>
            <span class="checkbox">'.$replacements['{{ $ist_verkehrsunternehmen }}'].'</span>
            <span>Infrastrukturunternehmen</span>
            <span class="checkbox">'.$replacements['{{ $ist_infrastrukturunternehmen }}'].'</span>
        </div>

        <div class="input-line">'.$replacements['{{ $unternehmen_name }}'].'</div>
        <div class="field-label">Arbeitsort</div>
        <div class="input-line">'.$replacements['{{ $arbeitsort }}'].'</div>
        <div class="field-label">Postanschrift</div>
        <div class="input-line">'.$replacements['{{ $arbeitgeber_postanschrift }}'].'</div>
        <div class="field-label">Ort/Land</div>
        <div class="input-line">'.$replacements['{{ $arbeitgeber_ort_land }}'].'</div>

        <div class="section-title">2. Angaben zum Inhaber</div>

        <div class="input-line">'.$replacements['{{ $geburtsort }}'].'</div>
        <div class="field-label">Geburtsort</div>

        <div style="margin-bottom: 2px;">
            <span class="field-label">Geburtsdatum</span>
            <div class="date-boxes">';

        // Birth date boxes
        $birthDate = $replacements['{{ $geburtsdatum }}'];
        $birthDigits = str_split(str_pad($birthDate, 8, ' '));
        for ($i = 0; $i < 2; $i++) {
            $html .= '<span class="date-box">'.($birthDigits[$i] ?? ' ').'</span>';
        }
        for ($i = 2; $i < 4; $i++) {
            $html .= '<span class="date-box">'.($birthDigits[$i] ?? ' ').'</span>';
        }
        $html .= '<span style="margin: 0 1px;">-</span>';
        for ($i = 4; $i < 6; $i++) {
            $html .= '<span class="date-box">'.($birthDigits[$i] ?? ' ').'</span>';
        }
        $html .= '<span style="margin: 0 1px;">-</span>';
        for ($i = 6; $i < 8; $i++) {
            $html .= '<span class="date-box">'.($birthDigits[$i] ?? ' ').'</span>';
        }

        $html .= '</div>
        </div>

        <div class="input-line">'.$replacements['{{ $staatsangehoerigkeit }}'].'</div>
        <div class="field-label">Staatsangehörigkeit</div>

        <div class="photo-signature-area">
            <div class="signature-box"></div>
            <div class="photo-box"></div>
        </div>';

        return $html;
    }

    /**
     * Get right column HTML for PDF (EU flag, license info)
     */
    private function getRightColumnHtmlForPdf(array $data): string
    {
        $replacements = $data['data'];
        $employee = $data['employee'];

        $html = '
        <style>
            body { font-family: Arial, sans-serif; font-size: 5.5pt; margin: 0; padding: 2px; }
            .field-label { font-size: 3.0pt; margin-bottom: 1px; color: #333; }
            .input-line { border-bottom: 1px dotted #666; min-height: 8px; margin-bottom: 3px; font-size: 6pt; padding-left: 2px; }
            .license-number-boxes { margin-top: 1px; text-align: right; }
            .license-box { width: 11px; height: 15px; border: 1px solid #333; display: inline-block; text-align: center; font-size: 6pt; margin-right: 1px; }
            .date-boxes { margin-top: 1px; }
            .date-box { width: 10px; height: 12px; border: 1px solid #333; display: inline-block; text-align: center; font-size: 6pt; margin-right: 1px; }
            .title-box { border: 1px solid #2d5016; padding: 2px; margin: 2px 0; background: #f9f9f9; }
            .title-text { color: #2d5016; font-weight: bold; font-size: 3pt; text-align: center; line-height: 1.1; }
            .eu-flag { width: 30px; height: 20px; background: #003399; margin-bottom: 2px; float: right; }
            .eu-text { text-align: center; font-size: 3.5pt; margin-bottom: 2px; }
            .stamp-signature-area { margin-top: 10px; }
            .stamp-box { border: 1px solid #333; width: 100%; height: 15mm; position: relative; }
            .stamp-box::after { content: "Stempel"; position: absolute; bottom: 1px; right: 1px; font-size: 3.5pt; }
            .signature-box-right { border: 1px solid #333; width: 100%; height: 15mm; position: relative; margin-top: 2px; }
            .signature-box-right::after { content: "Unterschrift"; position: absolute; bottom: 1px; left: 50%; font-size: 3.5pt; }
        </style>

        <div style="text-align: right; margin-bottom: 3px;">
            <div class="eu-flag"></div>
            <div class="eu-text">Europäisches<br>Modell</div>
        </div>

        <div class="field-label">Nummer des<br>Triebfahrzeugführerscheins</div>
        <div class="license-number-boxes">';

        // License number boxes
        $licenseNumber = $replacements['{{ $fuehrerschein_nummer }}'];
        $licenseDigits = str_split(str_pad($licenseNumber, 12, ' '));
        for ($i = 0; $i < 12; $i++) {
            $html .= '<span class="license-box">'.($licenseDigits[$i] ?? ' ').'</span>';
        }

        $html .= '</div>

        <div class="title-box">
            <div class="title-text">
                Zusatzbescheinigung
            </div>
            <div style="font-size: 1.6pt; text-align: justify; margin-top: 1px; line-height: 1.0;">
                für die Infrastruktur, auf der der Triebfahrzeugführer fahren darf, und für die Fahrzeuge, die der Triebfahrzeugführer führen darf, nach der Richtlinie 2007/59/EG und der Triebfahrzeugführerscheinverordnung
            </div>
        </div>

        <div class="input-line" style="margin-top: 6px;">'.$replacements['{{ $name }}'].'</div>
        <div class="field-label">Name</div>

        <div class="input-line">'.$replacements['{{ $vorname }}'].'</div>
        <div class="field-label">Vorname</div>

        <div style="margin: 3px 0;">
            <span class="field-label">Ausstellungsdatum</span>
            <div class="date-boxes">';

        // Issue date boxes
        $issueDate = $replacements['{{ $ausstellungsdatum }}'];
        $issueDateDigits = str_split(str_pad($issueDate, 8, ' '));
        for ($i = 0; $i < 2; $i++) {
            $html .= '<span class="date-box">'.($issueDateDigits[$i] ?? ' ').'</span>';
        }
        for ($i = 2; $i < 4; $i++) {
            $html .= '<span class="date-box">'.($issueDateDigits[$i] ?? ' ').'</span>';
        }
        $html .= '<span style="margin: 0 1px;">-</span>';
        for ($i = 4; $i < 6; $i++) {
            $html .= '<span class="date-box">'.($issueDateDigits[$i] ?? ' ').'</span>';
        }
        $html .= '<span style="margin: 0 1px;">-</span>';
        for ($i = 6; $i < 8; $i++) {
            $html .= '<span class="date-box">'.($issueDateDigits[$i] ?? ' ').'</span>';
        }

        $html .= '</div>
        </div>

        <div style="margin-bottom: 3px;">
            <span class="field-label">Ablauf der Gültigkeit</span>
            <div class="date-boxes">';

        // Expiry date boxes
        $expiryDate = $replacements['{{ $ablauf_gueltigkeit }}'];
        $expiryDigits = str_split(str_pad($expiryDate, 8, ' '));
        for ($i = 0; $i < 2; $i++) {
            $html .= '<span class="date-box">'.($expiryDigits[$i] ?? ' ').'</span>';
        }
        for ($i = 2; $i < 4; $i++) {
            $html .= '<span class="date-box">'.($expiryDigits[$i] ?? ' ').'</span>';
        }
        $html .= '<span style="margin: 0 1px;">-</span>';
        for ($i = 4; $i < 6; $i++) {
            $html .= '<span class="date-box">'.($expiryDigits[$i] ?? ' ').'</span>';
        }
        $html .= '<span style="margin: 0 1px;">-</span>';
        for ($i = 6; $i < 8; $i++) {
            $html .= '<span class="date-box">'.($expiryDigits[$i] ?? ' ').'</span>';
        }

        $html .= '</div>
        </div>

        <div class="input-line">'.$replacements['{{ $ausstellende_org }}'].'</div>
        <div class="field-label">Ausstellende Organisationseinheit</div>

        <div class="input-line">'.$replacements['{{ $org_postanschrift }}'].'</div>
        <div class="field-label">Postanschrift</div>

        <div class="stamp-signature-area">
            <div class="signature-box-right"></div>
            <div class="stamp-box"></div>
        </div>';

        return $html;
    }

    /**
     * Process HTML template with replacements
     */
    private function processTemplate(string $htmlContent, array $replacements): string
    {
        // Replace all placeholder variables
        foreach ($replacements as $placeholder => $value) {
            $htmlContent = str_replace($placeholder, (string) $value, $htmlContent);
        }

        // Process PHP-like functions (substr, etc.)
        $htmlContent = $this->processPhpFunctions($htmlContent, $replacements);

        return $htmlContent;
    }

    /**
     * Process PHP-like functions in templates
     */
    private function processPhpFunctions(string $htmlContent, array $replacements): string
    {
        // Process substr() functions
        $htmlContent = preg_replace_callback(
            '/\{\{\s*substr\(\$([^,]+),\s*(\d+),\s*(\d+)\)\s*\}\}/',
            function ($matches) use ($replacements) {
                $varName = $matches[1];
                $start = (int) $matches[2];
                $length = (int) $matches[3];

                // Find the variable value in replacements
                $placeholder = '{{ $'.$varName.' }}';
                $value = $replacements[$placeholder] ?? '';

                // Apply substr
                return substr($value, $start, $length);
            },
            $htmlContent
        );

        return $htmlContent;
    }

    /**
     * Generate complete HTML with front and back pages
     */
    private function generateCompleteHtml(string $frontPageHtml, AdditionalCertificate $certificate, bool $isPreview = false): string
    {
        $backPageHtml = $this->generateBackPageHtml($certificate);

        // Watermark styles and text based on status or preview mode
        $watermarkStyles = '';
        $watermarkHtml = '';

        // Determine watermark text based on status
        $watermarkText = '';
        $watermarkColor = 'rgba(255, 0, 0, 0.15)'; // Default red

        if ($certificate->status === 'suspended') {
            $watermarkText = 'AUSGESETZT / SUSPENDED';
            $watermarkColor = 'rgba(255, 165, 0, 0.15)'; // Orange
        } elseif ($certificate->status === 'revoked') {
            $watermarkText = 'WIDERRUFEN / REVOKED';
            $watermarkColor = 'rgba(255, 0, 0, 0.2)'; // Stronger red
        } elseif ($certificate->status === 'expired') {
            $watermarkText = 'ABGELAUFEN / EXPIRED';
            $watermarkColor = 'rgba(128, 128, 128, 0.15)'; // Gray
        } elseif ($isPreview) {
            $watermarkText = 'VORSCHAU / PREVIEW';
            $watermarkColor = 'rgba(255, 0, 0, 0.15)'; // Red
        }

        if ($watermarkText) {
            $watermarkStyles = '
                .watermark {
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%) rotate(-45deg);
                    font-size: 48pt;
                    font-weight: bold;
                    color: '.$watermarkColor.';
                    z-index: 9999;
                    pointer-events: none;
                    white-space: nowrap;
                }
            ';
            $watermarkHtml = '<div class="watermark">'.$watermarkText.'</div>';
        }

        return '
        <!DOCTYPE html>
        <html lang="de">
        <head>
            <meta charset="UTF-8">
            <style>
                @page {
                    size: 210mm 100mm landscape;
                    margin: 0;
                }
                body {
                    margin: 0;
                    padding: 0;
                    font-family: Arial, sans-serif;
                }
                .page {
                    width: 210mm;
                    height: 100mm;
                    page-break-after: always;
                    page-break-inside: avoid;
                    position: relative;
                    overflow: hidden;
                    box-sizing: border-box;
                }
                .page:last-child {
                    page-break-after: avoid;
                }
                * {
                    page-break-inside: avoid !important;
                }
                '.$watermarkStyles.'
            </style>
        </head>
        <body>
            <div class="page">
                '.$watermarkHtml.'
                '.$frontPageHtml.'
            </div>
            <div class="page">
                '.$watermarkHtml.'
                '.$backPageHtml.'
            </div>
        </body>
        </html>';
    }
}
