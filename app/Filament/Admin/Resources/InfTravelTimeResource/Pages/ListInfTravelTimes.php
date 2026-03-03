<?php

namespace App\Filament\Admin\Resources\InfTravelTimeResource\Pages;

use App\Filament\Admin\Resources\InfTravelTimeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfTravelTimes extends ListRecords
{
    protected static string $resource = InfTravelTimeResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
