<?php

namespace App\Filament\Admin\Resources\InfSpeedChartVersionResource\Pages;

use App\Filament\Admin\Resources\InfSpeedChartVersionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfSpeedChartVersions extends ListRecords
{
    protected static string $resource = InfSpeedChartVersionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
