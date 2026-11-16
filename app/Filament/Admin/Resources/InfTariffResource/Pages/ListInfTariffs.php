<?php

namespace App\Filament\Admin\Resources\InfTariffResource\Pages;

use App\Filament\Admin\Resources\InfTariffResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfTariffs extends ListRecords
{
    protected static string $resource = InfTariffResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
