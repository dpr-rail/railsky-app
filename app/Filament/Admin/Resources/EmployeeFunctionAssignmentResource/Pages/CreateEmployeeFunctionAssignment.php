<?php

namespace App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource\Pages;

use App\Filament\Admin\Resources\AuthorityReportResource;
use App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource;
use App\Models\AdditionalCertificate;
use App\Models\AuthorityReport;
use App\Models\Employee;
use App\Models\EmployeeFunction;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployeeFunctionAssignment extends CreateRecord
{
    protected static string $resource = EmployeeFunctionAssignmentResource::class;

    protected function afterCreate(): void
    {
        // Check if this is a driver function (Tf-Funktion)
        $employeeFunction = EmployeeFunction::find($this->record->employee_function_id);

        if ($employeeFunction && $employeeFunction->is_driver_function) {
            $this->suggestEmploymentStartReport();
        }
    }

    /**
     * Suggest creating an employment start report for new Tf assignments
     */
    protected function suggestEmploymentStartReport(): void
    {
        $employee = Employee::find($this->record->employee_id);

        if (! $employee) {
            return;
        }

        // Check if employee has a valid or in-progress additional certificate
        $certificate = AdditionalCertificate::where('employee_id', $employee->id)
            ->whereIn('status', ['valid', 'in_progress'])
            ->orderBy('created_at', 'desc')
            ->first();

        if (! $certificate) {
            // No certificate - warn user
            Notification::make()
                ->warning()
                ->title(__('railsky.notifications.additional_certificate_missing'))
                ->body(__('railsky.messages.additional_certificate_required_for_authority_report', ['employee' => $employee->full_name]))
                ->persistent()
                ->send();

            return;
        }

        // Check if an employment start report already exists for this employee
        $existingReport = AuthorityReport::where('employee_id', $employee->id)
            ->where('report_type', AuthorityReport::TYPE_EMPLOYMENT_START)
            ->whereNotIn('status', [AuthorityReport::STATUS_FAILED])
            ->exists();

        if ($existingReport) {
            // Report already exists - just notify
            Notification::make()
                ->info()
                ->title(__('railsky.notifications.authority_report_already_exists'))
                ->body(__('railsky.messages.employment_start_report_already_exists', ['employee' => $employee->full_name]))
                ->send();

            return;
        }

        // Suggest creating the report
        Notification::make()
            ->success()
            ->title(__('railsky.notifications.driver_function_assigned'))
            ->body(__('railsky.messages.create_employment_start_report_prompt', ['employee' => $employee->full_name]))
            ->recordActions([
                NotificationAction::make('create_report')
                    ->label(__('railsky.actions.create_report'))
                    ->url(AuthorityReportResource::getUrl('create', [
                        'employee_id' => $employee->id,
                        'additional_certificate_id' => $certificate->id,
                        'report_type' => AuthorityReport::TYPE_EMPLOYMENT_START,
                    ]))
                    ->button()
                    ->markAsRead(),
                NotificationAction::make('dismiss')
                    ->label(__('railsky.actions.later'))
                    ->close()
                    ->markAsRead(),
            ])
            ->persistent()
            ->send();
    }
}
