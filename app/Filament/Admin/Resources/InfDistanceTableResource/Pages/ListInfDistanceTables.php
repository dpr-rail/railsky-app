<?php

namespace App\Filament\Admin\Resources\InfDistanceTableResource\Pages;

use App\Filament\Admin\Resources\InfDistanceTableResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfDistanceTables extends ListRecords
{
    protected static string $resource = InfDistanceTableResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
