<?php

namespace App\Filament\Admin\Resources\MonitoringEventResource\Pages;

use App\Filament\Admin\Resources\MonitoringEventResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewMonitoringEvent extends ViewRecord
{
    protected static string $resource = MonitoringEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
