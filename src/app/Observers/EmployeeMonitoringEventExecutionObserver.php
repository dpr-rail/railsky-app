<?php

namespace App\Observers;

use App\Models\EmployeeMonitoringEventExecution;
use App\Models\AuthorityReport;
use App\Models\MonitoringEventType;
use App\Services\AuthorityReportService;
use Illuminate\Support\Facades\Log;

class EmployeeMonitoringEventExecutionObserver
{
    public function __construct(
        protected AuthorityReportService $authorityReportService
    ) {}

    /**
     * Handle the EmployeeMonitoringEventExecution "updated" event.
     *
     * Automatically creates a competence check authority report when:
     * - Status changes to 'completed'
     * - The monitoring event type has send_authority_email enabled
     * - No report has been created for this execution yet
     */
    public function updated(EmployeeMonitoringEventExecution $execution): void
    {
        // Only proceed if status just changed to completed
        if (!$execution->isDirty('status') || $execution->status !== 'completed') {
            return;
        }

        // Load the monitoring event to check if it should trigger an authority email
        $monitoringEvent = $execution->monitoringEvent;
        if (!$monitoringEvent) {
            return;
        }

        $eventType = $monitoringEvent->monitoringEventType;
        if (!$eventType) {
            return;
        }

        // Check if this event type should send authority email
        $shouldSendEmail = $eventType->send_authority_email ?? false;

        if (!$shouldSendEmail) {
            return;
        }

        // Check if an authority report already exists for this execution
        $existingReport = AuthorityReport::where('employee_monitoring_event_execution_id', $execution->id)
            ->exists();

        if ($existingReport) {
            Log::info('Authority report already exists for monitoring event execution', [
                'execution_id' => $execution->id,
                'employee_id' => $execution->employeeMonitoring->employee_id ?? null,
            ]);
            return;
        }

        // Get the employee
        $employee = $execution->employeeMonitoring->employee ?? null;
        if (!$employee) {
            Log::warning('Cannot create authority report: Employee not found', [
                'execution_id' => $execution->id,
            ]);
            return;
        }

        try {
            // Create the competence check report draft
            $report = $this->authorityReportService->createCompetenceCheckDraft(
                $employee,
                $execution
            );

            Log::info('Authority report created for completed monitoring event', [
                'report_id' => $report->id,
                'execution_id' => $execution->id,
                'employee_id' => $employee->id,
                'employee_name' => $employee->full_name,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to create authority report for monitoring event', [
                'execution_id' => $execution->id,
                'employee_id' => $employee->id ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
