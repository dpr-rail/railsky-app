<?php

namespace App\Filament\Admin\Resources\MonitoringEventResource\Pages;

use App\Filament\Admin\Resources\MonitoringEventResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMonitoringEvents extends ListRecords
{
    protected static string $resource = MonitoringEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
