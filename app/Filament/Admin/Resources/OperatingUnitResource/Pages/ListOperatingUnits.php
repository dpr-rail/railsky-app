<?php

namespace App\Filament\Admin\Resources\OperatingUnitResource\Pages;

use App\Filament\Admin\Resources\OperatingUnitResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOperatingUnits extends ListRecords
{
    protected static string $resource = OperatingUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Betriebsteil/Strecke erstellen'),
        ];
    }
}
