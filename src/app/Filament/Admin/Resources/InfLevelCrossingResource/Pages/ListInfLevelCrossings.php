<?php

namespace App\Filament\Admin\Resources\InfLevelCrossingResource\Pages;

use App\Filament\Admin\Resources\InfLevelCrossingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfLevelCrossings extends ListRecords
{
    protected static string $resource = InfLevelCrossingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
