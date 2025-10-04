<?php

namespace App\Filament\Resources\MonitoringEvents\Pages;

use App\Filament\Resources\MonitoringEvents\MonitoringEventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMonitoringEvents extends ListRecords
{
    protected static string $resource = MonitoringEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
