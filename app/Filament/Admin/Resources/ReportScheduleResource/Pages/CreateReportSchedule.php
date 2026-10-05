<?php

namespace App\Filament\Admin\Resources\ReportScheduleResource\Pages;

use App\Filament\Admin\Resources\ReportScheduleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateReportSchedule extends CreateRecord
{
    protected static string $resource = ReportScheduleResource::class;

    public function mount(): void
    {
        parent::mount();

        // Opened from "Schedule" next to a saved report: that report is preselected, you are the first recipient.
        $this->form->fill([
            'saved_report_id' => request()->integer('report') ?: null,
            'frequency' => 'weekly',
            'weekday' => 1,
            'time_of_day' => '08:00',
            'format' => 'pdf',
            'recipient_user_ids' => [auth()->id()],
            'recipient_roles' => [],
            'is_active' => true,
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return ReportScheduleResource::normalize($data);
    }
}
