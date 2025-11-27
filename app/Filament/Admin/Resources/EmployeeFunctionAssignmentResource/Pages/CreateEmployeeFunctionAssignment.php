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

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = current_tenant_id();

        return $data;
    }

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
                ->title('Zusatzbescheinigung fehlt')
                ->body("Der Mitarbeiter {$employee->full_name} benötigt eine gültige Zusatzbescheinigung, bevor eine Behördenmeldung erstellt werden kann.")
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
                ->title('Behördenmeldung bereits vorhanden')
                ->body("Für {$employee->full_name} existiert bereits eine Beschäftigungsaufnahme-Meldung.")
                ->send();

            return;
        }

        // Suggest creating the report
        Notification::make()
            ->success()
            ->title('Triebfahrzeugführer-Funktion zugewiesen')
            ->body("Möchten Sie jetzt eine Beschäftigungsaufnahme-Meldung für {$employee->full_name} erstellen?")
            ->actions([
                NotificationAction::make('create_report')
                    ->label('Meldung erstellen')
                    ->url(AuthorityReportResource::getUrl('create', [
                        'employee_id' => $employee->id,
                        'additional_certificate_id' => $certificate->id,
                        'report_type' => AuthorityReport::TYPE_EMPLOYMENT_START,
                    ]))
                    ->button()
                    ->markAsRead(),
                NotificationAction::make('dismiss')
                    ->label('Später')
                    ->close()
                    ->markAsRead(),
            ])
            ->persistent()
            ->send();
    }
}
