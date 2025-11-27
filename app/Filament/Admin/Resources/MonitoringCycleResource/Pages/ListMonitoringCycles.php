<?php

namespace App\Filament\Admin\Resources\MonitoringCycleResource\Pages;

use App\Filament\Admin\Resources\MonitoringCycleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMonitoringCycles extends ListRecords
{
    protected static string $resource = MonitoringCycleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
