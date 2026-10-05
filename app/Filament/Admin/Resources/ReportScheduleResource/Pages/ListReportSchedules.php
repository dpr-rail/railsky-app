<?php

namespace App\Filament\Admin\Resources\ReportScheduleResource\Pages;

use App\Filament\Admin\Resources\ReportScheduleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReportSchedules extends ListRecords
{
    protected static string $resource = ReportScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
