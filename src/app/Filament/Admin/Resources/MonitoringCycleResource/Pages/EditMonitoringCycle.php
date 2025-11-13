<?php

namespace App\Filament\Admin\Resources\MonitoringCycleResource\Pages;

use App\Filament\Admin\Resources\MonitoringCycleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMonitoringCycle extends EditRecord
{
    protected static string $resource = MonitoringCycleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
