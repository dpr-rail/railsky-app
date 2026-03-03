<?php

namespace App\Filament\Admin\Resources\InfTimetableLocationMessageResource\Pages;

use App\Filament\Admin\Resources\InfTimetableLocationMessageResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfTimetableLocationMessages extends ListRecords
{
    protected static string $resource = InfTimetableLocationMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
