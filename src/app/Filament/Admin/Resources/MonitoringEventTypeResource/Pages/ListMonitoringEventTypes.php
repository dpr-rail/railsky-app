<?php

namespace App\Filament\Admin\Resources\MonitoringEventTypeResource\Pages;

use App\Filament\Admin\Resources\MonitoringEventTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMonitoringEventTypes extends ListRecords
{
    protected static string $resource = MonitoringEventTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
