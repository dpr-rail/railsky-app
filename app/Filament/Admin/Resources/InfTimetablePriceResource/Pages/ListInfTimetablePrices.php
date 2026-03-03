<?php

namespace App\Filament\Admin\Resources\InfTimetablePriceResource\Pages;

use App\Filament\Admin\Resources\InfTimetablePriceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfTimetablePrices extends ListRecords
{
    protected static string $resource = InfTimetablePriceResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
