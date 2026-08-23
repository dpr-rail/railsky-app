<?php

namespace App\Services;

use App\Jobs\SendAuthorityReportEmail;
use App\Models\AdditionalCertificate;
use App\Models\AuthorityReport;
use App\Models\AuthorityReportSetting;
use App\Models\Employee;
use App\Models\EmployeeFunctionAssignment;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\User;

class AuthorityReportService
{
    public function __construct(
        private AuthorityReportPdfService $pdfService
    ) {}

    /**
     * Create employment start report draft
     *
     * @throws \Exception if certificate is invalid or no active Tf-function
     */
    public function createEmploymentStartDraft(
        Employee $employee,
        AdditionalCertificate $certificate
    ): AuthorityReport {
        // Validate certificate status
        if (! in_array($certificate->status, ['valid', 'in_progress'])) {
            throw new \Exception('Certificate must be valid or in progress to create employment start report');
        }

        // Validate Tf-function exists
        $tfFunction = $employee->functionAssignments()
            ->whereHas('employeeFunction', function ($query) {
                $query->where('is_driver_function', true);
            })
            ->where('is_active', true)
            ->first();

        if (! $tfFunction) {
            throw new \Exception('Employee must have an active Tf-function to create employment start report');
        }

        $setting = $this->getAuthoritySettings();

        return AuthorityReport::create([
            'employee_id' => $employee->id,
            'additional_certificate_id' => $certificate->id,
            'employee_function_assignment_id' => $tfFunction->id,
            'report_type' => AuthorityReport::TYPE_EMPLOYMENT_START,
            'status' => AuthorityReport::STATUS_DRAFT,
            'direction' => AuthorityReport::DIRECTION_OUTGOING,
            'subject' => $this->generateSubject(AuthorityReport::TYPE_EMPLOYMENT_START, $employee),
            'email_to' => $setting->authority_email,
            'email_from' => config('mail.from.address'),
        ]);
    }

    /**
     * Create employment end report draft
     *
     * @throws \Exception if function assignment is invalid
     */
    public function createEmploymentEndDraft(
        EmployeeFunctionAssignment $assignment
    ): AuthorityReport {
        // Validate it's a Tf-function
        if (! $assignment->employeeFunction->is_driver_function) {
            throw new \Exception('Function assignment must be a Tf-function');
        }

        // Validate end date is set
        if (! $assignment->valid_until || ! $assignment->valid_until->isPast()) {
            throw new \Exception('Function must have ended (valid_until in the past)');
        }

        $setting = $this->getAuthoritySettings();

        // Get the certificate used during this employment period
        $certificate = $assignment->employee->additionalCertificates()
            ->where('issue_date', '<=', $assignment->valid_until)
            ->orderBy('issue_date', 'desc')
            ->first();

        return AuthorityReport::create([
            'employee_id' => $assignment->employee_id,
            'additional_certificate_id' => $certificate?->id,
            'employee_function_assignment_id' => $assignment->id,
            'report_type' => AuthorityReport::TYPE_EMPLOYMENT_END,
            'status' => AuthorityReport::STATUS_DRAFT,
            'direction' => AuthorityReport::DIRECTION_OUTGOING,
            'subject' => $this->generateSubject(AuthorityReport::TYPE_EMPLOYMENT_END, $assignment->employee),
            'email_to' => $setting->authority_email,
            'email_from' => config('mail.from.address'),
        ]);
    }

    /**
     * Create competence check report draft from monitoring event execution
     *
     * @throws \Exception if execution is invalid
     */
    public function createCompetenceCheckDraft(
        EmployeeMonitoringEventExecution $execution
    ): AuthorityReport {
        // Validate execution is completed
        if ($execution->status !== 'completed') {
            throw new \Exception('Monitoring event execution must be completed');
        }

        // Validate employee has active Tf-function
        $tfFunction = $execution->employeeMonitoring->employee->functionAssignments()
            ->whereHas('employeeFunction', function ($query) {
                $query->where('is_driver_function', true);
            })
            ->where('is_active', true)
            ->first();

        if (! $tfFunction) {
            throw new \Exception('Employee must have an active Tf-function');
        }

        // Get active certificate
        $certificate = $execution->employeeMonitoring->employee->additionalCertificates()
            ->where('status', 'valid')
            ->first();

        if (! $certificate) {
            throw new \Exception('Employee must have a valid certificate');
        }

        $setting = $this->getAuthoritySettings();

        return AuthorityReport::create([
            'employee_id' => $execution->employeeMonitoring->employee_id,
            'additional_certificate_id' => $certificate->id,
            'employee_function_assignment_id' => $tfFunction->id,
            'employee_monitoring_event_execution_id' => $execution->id,
            'report_type' => AuthorityReport::TYPE_COMPETENCE_CHECK,
            'status' => AuthorityReport::STATUS_DRAFT,
            'direction' => AuthorityReport::DIRECTION_OUTGOING,
            'subject' => $this->generateSubject(AuthorityReport::TYPE_COMPETENCE_CHECK, $execution->employeeMonitoring->employee),
            'email_to' => $setting->authority_email,
            'email_from' => config('mail.from.address'),
        ]);
    }

    /**
     * Create informal correspondence draft
     */
    public function createInformalCorrespondenceDraft(
        Employee $employee,
        string $subject,
        string $body,
        array $timelineEvents = [],
        array $attachments = []
    ): AuthorityReport {
        return $this->createInformalDraft($employee, $subject, $body, $timelineEvents, $attachments);
    }

    public function createInformalDraft(
        Employee $employee,
        string $subject,
        string $body,
        array $timelineEvents = [],
        array $attachments = []
    ): AuthorityReport {
        // Get active certificate (optional for informal correspondence)
        $certificate = $employee->additionalCertificates()
            ->where('status', 'valid')
            ->first();

        $setting = $this->getAuthoritySettings();

        return AuthorityReport::create([
            'employee_id' => $employee->id,
            'additional_certificate_id' => $certificate?->id,
            'report_type' => AuthorityReport::TYPE_INFORMAL,
            'status' => AuthorityReport::STATUS_DRAFT,
            'direction' => AuthorityReport::DIRECTION_OUTGOING,
            'subject' => $subject,
            'body' => $body,
            'timeline_data' => $timelineEvents,
            'attachments' => $attachments,
            'email_to' => $setting->authority_email,
            'email_from' => config('mail.from.address'),
        ]);
    }

    /**
     * Update draft report
     */
    public function updateDraft(AuthorityReport $report, array $data): void
    {
        if (! in_array($report->status, [AuthorityReport::STATUS_DRAFT, AuthorityReport::STATUS_PENDING_REVIEW])) {
            throw new \Exception('Can only update draft or pending review reports');
        }

        $report->update($data);
    }

    /**
     * Queue report for sending
     */
    public function queueReport(AuthorityReport $report, User $user): void
    {
        if (! $report->canSend()) {
            throw new \Exception('Report cannot be sent in current status: '.$report->status);
        }

        // Generate PDF for formal reports
        if ($report->is_formal) {
            $pdfPath = $this->pdfService->generatePdf($report, $user);
            $report->update(['pdf_path' => $pdfPath]);
        }

        // Update status and user
        $report->update([
            'status' => AuthorityReport::STATUS_QUEUED,
            'signature_user_id' => $user->id,
            'sent_by_user_id' => $user->id,
        ]);

        // Dispatch email job
        SendAuthorityReportEmail::dispatch($report);
    }

    /**
     * Check if employee can create competence check report
     */
    public function canCreateCompetenceCheck(Employee $employee): bool
    {
        // Check if employee has active Tf-function
        $hasTfFunction = $employee->functionAssignments()
            ->whereHas('employeeFunction', function ($query) {
                $query->where('is_driver_function', true);
            })
            ->where('is_active', true)
            ->exists();

        if (! $hasTfFunction) {
            return false;
        }

        // Check if employment start report was sent
        $hasEmploymentStart = AuthorityReport::where('employee_id', $employee->id)
            ->where('report_type', AuthorityReport::TYPE_EMPLOYMENT_START)
            ->where('status', AuthorityReport::STATUS_SENT)
            ->exists();

        if (! $hasEmploymentStart) {
            return false;
        }

        // Check if employment end report was sent (blocking further competence checks)
        $hasEmploymentEnd = AuthorityReport::where('employee_id', $employee->id)
            ->where('report_type', AuthorityReport::TYPE_EMPLOYMENT_END)
            ->where('status', AuthorityReport::STATUS_SENT)
            ->whereHas('functionAssignment', function ($query) {
                $query->where('is_active', false);
            })
            ->exists();

        if ($hasEmploymentEnd) {
            return false;
        }

        // Check minimum interval since last competence check
        $setting = $this->getAuthoritySettings();
        $lastCheck = AuthorityReport::where('employee_id', $employee->id)
            ->where('report_type', AuthorityReport::TYPE_COMPETENCE_CHECK)
            ->where('status', AuthorityReport::STATUS_SENT)
            ->orderBy('sent_at', 'desc')
            ->first();

        if ($lastCheck) {
            $intervalMonths = $setting->competence_check_interval_months;
            $nextAllowedDate = $lastCheck->sent_at->addMonths($intervalMonths);

            return now()->gte($nextAllowedDate);
        }

        return true;
    }

    /**
     * Compose the report subject from Meldungsart + Mitarbeitername + Führerscheinnummer (the
     * employee's current Triebfahrzeugführerschein number, if one exists) — public so the
     * AuthorityReportResource form can recompute it live as the admin picks employee/report type,
     * not just the three service methods above that already call it on auto-generated drafts.
     */
    public function generateSubject(string $reportType, Employee $employee): string
    {
        $typeName = match ($reportType) {
            AuthorityReport::TYPE_EMPLOYMENT_START => 'Aufnahme einer Beschäftigung',
            AuthorityReport::TYPE_EMPLOYMENT_END => 'Beendigung einer Beschäftigung',
            AuthorityReport::TYPE_COMPETENCE_CHECK => 'Überprüfung der Fachkenntnisse',
            AuthorityReport::TYPE_INFORMAL => 'Informelle Korrespondenz',
            default => 'Behördenmeldung',
        };

        $licenseNumber = $employee->drivingLicenses()->where('status', 'valid')->latest('issue_date')->value('license_number')
            ?? $employee->drivingLicenses()->latest('issue_date')->value('license_number');

        return implode(' - ', array_filter([
            $typeName,
            $employee->full_name,
            $licenseNumber,
        ]));
    }

    /**
     * Get authority settings for tenant
     */
    private function getAuthoritySettings(): AuthorityReportSetting
    {
        $setting = AuthorityReportSetting::first();

        if (! $setting) {
            throw new \Exception('Authority report settings not configured for this tenant');
        }

        return $setting;
    }
}
