<?php

namespace App\Services;

use App\Models\AuthorityReport;
use App\Models\AuthorityReportSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AuthorityReportPdfService
{
    /**
     * Generate PDF for authority report using AcroForms template
     */
    public function generatePdf(AuthorityReport $report, User $user): string
    {
        Log::info('generatePdf called for report type: '.$report->report_type);

        // Get settings with template configuration
        $settings = AuthorityReportSetting::first();

        if (! $settings) {
            throw new \Exception('Authority report settings not configured');
        }

        // Get template path and field mapping based on report type
        $templateInfo = $this->getTemplateInfo($report->report_type, $settings);

        if (! $templateInfo) {
            throw new \Exception('No template configured for report type: '.$report->report_type);
        }

        // Generate PDF using AcroForms template
        return $this->fillAcroFormTemplate(
            $templateInfo['template_path'],
            $templateInfo['field_mapping'],
            $report,
            $user
        );
    }

    /**
     * Get template path and field mapping for report type
     */
    private function getTemplateInfo(string $reportType, AuthorityReportSetting $settings): ?array
    {
        return match ($reportType) {
            AuthorityReport::TYPE_EMPLOYMENT_START,
            AuthorityReport::TYPE_EMPLOYMENT_END => [
                'template_path' => $settings->employment_declaration_template,
                'field_mapping' => $settings->employment_declaration_field_mapping ?? [],
            ],
            AuthorityReport::TYPE_COMPETENCE_CHECK => [
                'template_path' => $settings->competence_check_template,
                'field_mapping' => $settings->competence_check_field_mapping ?? [],
            ],
            'certificate_proof' => [
                'template_path' => $settings->certificate_proof_template,
                'field_mapping' => $settings->certificate_proof_field_mapping ?? [],
            ],
            default => null,
        };
    }

    /**
     * Fill AcroForm template with data
     */
    private function fillAcroFormTemplate(
        ?string $templatePath,
        array $fieldMapping,
        AuthorityReport $report,
        User $user
    ): string {
        if (! $templatePath || ! file_exists(storage_path('app/private/'.$templatePath))) {
            Log::warning('Template not found, falling back to HTML generation');

            return $this->fallbackToHtmlGeneration($report, $user);
        }

        // Try to use pdftk for true form filling
        $pdftk = app(\App\Services\PdftkFormFillerService::class);

        if ($pdftk->isPdftkInstalled()) {
            return $this->fillWithPdftk($templatePath, $fieldMapping, $report, $user);
        }

        // Fallback to HTML generation if pdftk not available
        Log::warning('pdftk not installed, falling back to HTML generation');

        return $this->fallbackToHtmlGeneration($report, $user);
    }

    /**
     * Fill PDF form using pdftk
     */
    private function fillWithPdftk(
        string $templatePath,
        array $fieldMapping,
        AuthorityReport $report,
        User $user
    ): string {
        try {
            $pdftk = app(\App\Services\PdftkFormFillerService::class);

            // Prepare data context
            $context = $this->prepareDataContext($report, $user);

            // Generate output path
            $outputPath = $this->generateOutputPath($report);

            // Fill PDF form
            $fullTemplatePath = storage_path('app/private/'.$templatePath);
            $success = $pdftk->fillPdfForm($fullTemplatePath, $fieldMapping, $context, $outputPath);

            if ($success && file_exists($outputPath)) {
                Log::info('PDF generated successfully with pdftk: '.$outputPath);

                return str_replace(storage_path('app/'), '', $outputPath);
            } else {
                throw new \Exception('pdftk failed to generate PDF');
            }

        } catch (\Exception $e) {
            Log::error('Error filling PDF with pdftk: '.$e->getMessage());
            Log::error('Stack trace: '.$e->getTraceAsString());
            // Don't fallback - throw the error so user can see what's wrong
            throw new \Exception('Fehler beim Ausfüllen des PDF-Formulars: '.$e->getMessage());
        }
    }

    /**
     * Prepare data context for placeholder resolution
     */
    private function prepareDataContext(AuthorityReport $report, User $user): array
    {
        $employee = $report->employee;
        $tenant = \App\Models\Settings::current();
        $drivingLicense = $employee->drivingLicenses()->where('status', 'valid')->first();
        $additionalCertificate = $employee->additionalCertificates()->where('status', 'valid')->first();

        // Get function assignment
        $functionAssignment = $employee->functionAssignments()
            ->active()
            ->whereHas('employeeFunction', function ($query) {
                $query->where('name', 'LIKE', '%Triebfahrzeugführer%')
                    ->orWhere('name', 'LIKE', '%locomotive driver%')
                    ->orWhere('name', 'LIKE', '%driver%');
            })
            ->latest()
            ->first();

        // Get operating unit from function assignment
        $operatingUnit = $functionAssignment?->operatingUnit;

        // Get qualifications - separated by category (Fahrzeuge vs Infrastruktur)
        $qualifications = $employee->qualifications()
            ->with('competencyType')
            ->where('status', 'valid')
            ->get();

        // Filter qualifications by additional_certificate_section
        $vehicleQualifications = $qualifications->filter(function ($q) {
            return $q->competencyType?->additional_certificate_section === 'Fahrzeuge';
        });

        $infrastructureQualifications = $qualifications->filter(function ($q) {
            return $q->competencyType?->additional_certificate_section === 'Infrastruktur';
        });

        // Format vehicle qualifications with line breaks
        $vehicleQualsList = $vehicleQualifications->map(function ($q) {
            return $q->competencyType?->name;
        })->filter()->implode("\n");

        $vehicleQualsWithLastCheck = $vehicleQualifications->map(function ($q) {
            $lastCheck = $q->last_refresher_date ? $q->last_refresher_date->format('d.m.Y') : 'N/A';

            return $q->competencyType?->name.' (Letzte: '.$lastCheck.')';
        })->filter()->implode("\n");

        $vehicleQualsWithNextCheck = $vehicleQualifications->map(function ($q) {
            $nextCheck = $q->next_refresher_date ? $q->next_refresher_date->format('d.m.Y') : 'N/A';

            return $q->competencyType?->name.' (Nächste: '.$nextCheck.')';
        })->filter()->implode("\n");

        $vehicleQualsFull = $vehicleQualifications->map(function ($q) {
            $lastCheck = $q->last_refresher_date ? $q->last_refresher_date->format('d.m.Y') : 'N/A';
            $nextCheck = $q->next_refresher_date ? $q->next_refresher_date->format('d.m.Y') : 'N/A';

            return $q->competencyType?->name.' | '.$lastCheck.' | '.$nextCheck;
        })->filter()->implode("\n");

        // Format infrastructure qualifications with line breaks
        $infraQualsList = $infrastructureQualifications->map(function ($q) {
            return $q->competencyType?->name;
        })->filter()->implode("\n");

        $infraQualsWithLastCheck = $infrastructureQualifications->map(function ($q) {
            $lastCheck = $q->last_refresher_date ? $q->last_refresher_date->format('d.m.Y') : 'N/A';

            return $q->competencyType?->name.' (Letzte: '.$lastCheck.')';
        })->filter()->implode("\n");

        $infraQualsWithNextCheck = $infrastructureQualifications->map(function ($q) {
            $nextCheck = $q->next_refresher_date ? $q->next_refresher_date->format('d.m.Y') : 'N/A';

            return $q->competencyType?->name.' (Nächste: '.$nextCheck.')';
        })->filter()->implode("\n");

        $infraQualsFull = $infrastructureQualifications->map(function ($q) {
            $lastCheck = $q->last_refresher_date ? $q->last_refresher_date->format('d.m.Y') : 'N/A';
            $nextCheck = $q->next_refresher_date ? $q->next_refresher_date->format('d.m.Y') : 'N/A';

            return $q->competencyType?->name.' | '.$lastCheck.' | '.$nextCheck;
        })->filter()->implode("\n");

        // Determine company type (EVU/EIU) from the installation's active modules.
        // personal_management covers Triebfahrzeugführer-Personal (EVU-side), infrastructure_module
        // covers Strecken (EIU-side). Both can be active at once for a combined EVU+EIU installation.
        $companyType = $this->determineCompanyType($tenant);

        $contactPerson = \App\Models\User::first() ?? $user;

        return [
            // Legacy 'employee' category for backward compatibility
            'employee' => [
                'full_name' => $employee->first_name.' '.$employee->last_name,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'employee_number' => $employee->employee_number,
                'birth_date' => $employee->birth_date?->format('d.m.Y'),
                'birth_place' => $employee->birth_place,
                'nationality_code' => $employee->nationality_code,
                'photo_path' => $employee->passport_photo ? storage_path('app/'.$employee->passport_photo) : null,
            ],
            // New granular employee categories matching field configuration
            'employee_basic' => [
                'full_name' => $employee->first_name.' '.$employee->last_name,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'employee_number' => $employee->employee_number,
                'birth_date' => $employee->birth_date?->format('d.m.Y'),
                'birth_place' => $employee->birth_place,
                'nationality_code' => $employee->nationality_code,
            ],
            'employee_address' => [
                'street' => $employee->street,
                'house_number' => $employee->house_number,
                'postal_code' => $employee->postal_code,
                'city' => $employee->city,
                'country' => $employee->country,
            ],
            'employee_employment' => [
                'entry_date' => $employee->entry_date?->format('d.m.Y'),
                'exit_date' => $employee->exit_date?->format('d.m.Y'),
            ],
            'tenant' => [
                'name' => $tenant?->name,
                'company_type' => $companyType,
                'address' => $tenant?->address,
                'postal_code' => $tenant?->postal_code,
                'city' => $tenant?->city,
                'country' => $tenant?->country,
            ],
            'operating_unit' => [
                'name' => $operatingUnit?->name,
                'address' => $operatingUnit?->address,
                'code' => $operatingUnit?->code,
            ],
            'driving_license' => [
                'license_number' => $drivingLicense?->license_number,
                'issue_date' => $drivingLicense?->issue_date?->format('d.m.Y'),
                'expiry_date' => $drivingLicense?->expiry_date?->format('d.m.Y'),
                'issuing_authority' => $drivingLicense?->issuing_authority,
            ],
            'additional_certificate' => [
                'certificate_number' => $additionalCertificate?->certificate_number,
                'issue_date' => $additionalCertificate?->issue_date?->format('d.m.Y'),
                'expiry_date' => $additionalCertificate?->expiry_date?->format('d.m.Y'),
                'class_a' => $additionalCertificate?->class_a ? 'Ja' : 'Nein',
                'class_b' => $additionalCertificate?->class_b_variant ?? '',
                'restrictions' => $additionalCertificate?->restrictions ?? '',
            ],
            'qualifications_vehicles' => [
                'list' => $vehicleQualsList,
                'list_with_dates' => $vehicleQualsWithLastCheck,
                'list_with_next_check' => $vehicleQualsWithNextCheck,
                'list_full' => $vehicleQualsFull,
            ],
            'qualifications_infrastructure' => [
                'list' => $infraQualsList,
                'list_with_dates' => $infraQualsWithLastCheck,
                'list_with_next_check' => $infraQualsWithNextCheck,
                'list_full' => $infraQualsFull,
            ],
            'report' => [
                'created_at' => $report->created_at->format('d.m.Y H:i'),
                'subject' => $report->subject,
                'message' => $report->message,
            ],
            'function_assignment' => [
                'start_date' => $functionAssignment?->start_date?->format('d.m.Y'),
                'end_date' => $functionAssignment?->end_date?->format('d.m.Y'),
            ],
            'execution' => [
                'planned_date' => $report->monitoringEventExecution?->planned_date?->format('d.m.Y'),
                'actual_date' => $report->monitoringEventExecution?->actual_date?->format('d.m.Y'),
            ],
            'submitter' => [
                'name' => $user->name,
                'email' => $user->email,
                'signature_path' => $user->signature_path ? storage_path('app/'.$user->signature_path) : null,
            ],
            'contact_person' => [
                'name' => $contactPerson->name,
                'full_name' => $contactPerson->name,
                'first_name' => explode(' ', $contactPerson->name)[0] ?? '',
                'last_name' => implode(' ', array_slice(explode(' ', $contactPerson->name), 1)) ?? '',
                'email' => $contactPerson->email,
                'phone' => $contactPerson->phone ?? '',
                'mobile' => $contactPerson->mobile ?? '',
                'fax' => $contactPerson->fax ?? '',
            ],
            'conditional' => [
                // Beschäftigungsstatus: "Beginn" (kein Austrittsdatum), "Ende" (hat Austrittsdatum)
                'employment_status' => $employee->exit_date ? 'Ende' : 'Beginn',
                'has_exit_date' => $employee->exit_date ? 'Ja' : 'Nein',
            ],
        ];
    }

    /**
     * Determine whether the installation acts as EVU (Eisenbahnverkehrsunternehmen),
     * EIU (Eisenbahninfrastrukturunternehmen), or both, based on the active modules.
     */
    private function determineCompanyType(\App\Models\Settings $tenant): string
    {
        $hasPersonnel = $tenant->hasModule('personal_management');
        $hasInfrastructure = $tenant->hasModule('infrastructure_module');

        return match (true) {
            $hasPersonnel && $hasInfrastructure => 'EVU/EIU',
            $hasInfrastructure => 'EIU',
            default => 'EVU',
        };
    }

    /**
     * Resolve placeholder from context (e.g., "{{employee.full_name}}")
     */
    private function resolvePlaceholder(string $placeholder, array $context): ?string
    {
        // Remove {{ and }} markers
        $placeholder = trim($placeholder, '{}');
        $placeholder = trim($placeholder);

        // Split by dot notation (e.g., "employee.full_name" -> ["employee", "full_name"])
        $parts = explode('.', $placeholder);

        $value = $context;
        foreach ($parts as $part) {
            if (is_array($value) && isset($value[$part])) {
                $value = $value[$part];
            } else {
                return null;
            }
        }

        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * Generate output path for PDF file
     */
    private function generateOutputPath(AuthorityReport $report): string
    {
        $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
        $reportTypeSlug = str_replace('_', '-', $report->report_type);
        $filename = "{$reportTypeSlug}_{$report->employee->employee_number}_{$timestamp}.pdf";

        $tenant = \App\Models\Settings::current();
        $tenantId = $tenant ? $tenant->id : 'default';
        $directory = storage_path("app/authority-reports/{$tenantId}");

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        return "{$directory}/{$filename}";
    }

    /**
     * Fallback to HTML generation if AcroForms template is not available
     */
    private function fallbackToHtmlGeneration(AuthorityReport $report, User $user): string
    {
        Log::info('Using fallback HTML generation for report type: '.$report->report_type);

        try {
            $html = match ($report->report_type) {
                AuthorityReport::TYPE_EMPLOYMENT_START,
                AuthorityReport::TYPE_EMPLOYMENT_END => $this->generateEmploymentDeclarationHtml($report, $user),
                AuthorityReport::TYPE_COMPETENCE_CHECK => $this->generateCompetenceCheckDeclarationHtml($report, $user),
                default => throw new \Exception('PDF generation not supported for report type: '.$report->report_type),
            };
        } catch (\Exception $e) {
            Log::error('Error generating HTML: '.$e->getMessage());
            throw $e;
        }

        // Create TCPDF instance
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('RailSky System');
        $pdf->SetAuthor($user->name);
        $pdf->SetTitle($report->subject);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(5, 5, 5);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();
        $pdf->SetFont('helvetica', '', 10);
        $pdf->writeHTML($html, true, false, true, false, '');

        $outputPath = $this->generateOutputPath($report);
        $pdf->Output($outputPath, 'F');

        return str_replace(storage_path('app/'), '', $outputPath);
    }

    /**
     * Generate HTML for employment declaration (fallback)
     */
    private function generateEmploymentDeclarationHtml(AuthorityReport $report, User $user): string
    {
        $employee = $report->employee;
        $reportType = $report->report_type;
        $tenant = \App\Models\Settings::current();
        $drivingLicense = $employee->drivingLicenses()->where('status', 'valid')->first();
        $submitter = $user;

        $functionAssignment = $employee->functionAssignments()
            ->active()
            ->whereHas('employeeFunction', function ($query) {
                $query->where('name', 'LIKE', '%Triebfahrzeugführer%')
                    ->orWhere('name', 'LIKE', '%locomotive driver%')
                    ->orWhere('name', 'LIKE', '%driver%');
            })
            ->latest()
            ->first();

        $contactPerson = \App\Models\User::first() ?? $submitter;

        return view('pdf.employment-declaration', compact(
            'employee',
            'reportType',
            'tenant',
            'drivingLicense',
            'submitter',
            'report',
            'functionAssignment',
            'contactPerson'
        ))->render();
    }

    /**
     * Generate HTML for competence check declaration (fallback)
     */
    private function generateCompetenceCheckDeclarationHtml(AuthorityReport $report, User $user): string
    {
        $employee = $report->employee;
        $drivingLicense = $employee->drivingLicenses()->first();
        $execution = $report->monitoringEventExecution;
        $tenant = \App\Models\Settings::current();
        $submitter = $user;

        return view('pdf.competence-check-declaration', compact(
            'employee',
            'drivingLicense',
            'execution',
            'tenant',
            'submitter'
        ))->render();
    }
}
