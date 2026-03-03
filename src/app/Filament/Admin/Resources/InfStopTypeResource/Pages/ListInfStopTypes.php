<?php

namespace App\Filament\Admin\Resources\InfStopTypeResource\Pages;

use App\Filament\Admin\Resources\InfStopTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfStopTypes extends ListRecords
{
    protected static string $resource = InfStopTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
