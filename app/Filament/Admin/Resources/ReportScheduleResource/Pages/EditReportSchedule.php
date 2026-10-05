<?php

namespace App\Filament\Admin\Resources\ReportScheduleResource\Pages;

use App\Filament\Admin\Resources\ReportScheduleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditReportSchedule extends EditRecord
{
    protected static string $resource = ReportScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return ReportScheduleResource::normalize($data);
    }
}
