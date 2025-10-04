<?php

namespace App\Filament\Admin\Resources\MonitoringEventTypeResource\Pages;

use App\Filament\Admin\Resources\MonitoringEventTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMonitoringEventType extends EditRecord
{
    protected static string $resource = MonitoringEventTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
