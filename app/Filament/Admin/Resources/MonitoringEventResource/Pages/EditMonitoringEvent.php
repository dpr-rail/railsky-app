<?php

namespace App\Filament\Admin\Resources\MonitoringEventResource\Pages;

use App\Filament\Admin\Resources\MonitoringEventResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMonitoringEvent extends EditRecord
{
    protected static string $resource = MonitoringEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}