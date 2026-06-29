<?php

namespace App\Filament\Admin\Resources\InfVehicleTypeResource\Pages;

use App\Filament\Admin\Resources\InfVehicleTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfVehicleTypes extends ListRecords
{
    protected static string $resource = InfVehicleTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
