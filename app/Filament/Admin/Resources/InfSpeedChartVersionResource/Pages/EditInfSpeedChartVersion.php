<?php

namespace App\Filament\Admin\Resources\InfSpeedChartVersionResource\Pages;

use App\Filament\Admin\Resources\InfSpeedChartVersionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfSpeedChartVersion extends EditRecord
{
    protected static string $resource = InfSpeedChartVersionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
