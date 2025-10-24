<?php

namespace App\Filament\Admin\Resources\AuthorityReportResource\Pages;

use App\Filament\Admin\Resources\AuthorityReportResource;
use App\Models\AuthorityReport;
use App\Services\AuthorityReportService;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class CreateAuthorityReport extends CreateRecord
{
    protected static string $resource = AuthorityReportResource::class;

    /**
     * Mount the page and pre-fill form from URL parameters
     */
    public function mount(): void
    {
        parent::mount();

        // Pre-fill from URL parameters
        $employeeId = request()->query('employee_id');
        $certificateId = request()->query('additional_certificate_id');
        $reportType = request()->query('report_type');

        $formData = [];

        if ($employeeId) {
            $formData['employee_id'] = $employeeId;
        }

        if ($certificateId) {
            $formData['additional_certificate_id'] = $certificateId;
        }

        if ($reportType) {
            $formData['report_type'] = $reportType;
        }

        if (!empty($formData)) {
            $this->form->fill($formData);
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = Auth::user()->tenant_id;
        $data['created_by_user_id'] = Auth::id();
        $data['status'] = AuthorityReport::STATUS_DRAFT;

        // Generate email addresses from settings
        $settings = Auth::user()->tenant->authorityReportSettings;
        if ($settings) {
            $data['email_to'] = $settings->authority_email;
            $data['email_from'] = Auth::user()->email;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        Notification::make()
            ->success()
            ->title('Meldung erstellt')
            ->body('Die Behördenmeldung wurde als Entwurf gespeichert. Sie können sie nun überprüfen und absenden.')
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
