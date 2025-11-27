<?php

namespace App\Filament\Resources\MonitoringEvents\Pages;

use App\Filament\Resources\MonitoringEvents\MonitoringEventResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditMonitoringEvent extends EditRecord
{
    protected static string $resource = MonitoringEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
