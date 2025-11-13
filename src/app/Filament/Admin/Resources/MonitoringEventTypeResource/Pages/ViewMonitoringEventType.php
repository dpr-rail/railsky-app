<?php

namespace App\Filament\Admin\Resources\MonitoringEventTypeResource\Pages;

use App\Filament\Admin\Resources\MonitoringEventTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewMonitoringEventType extends ViewRecord
{
    protected static string $resource = MonitoringEventTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
