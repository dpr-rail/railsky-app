<?php

namespace App\Filament\Admin\Resources\InfTimetableStopDefaultResource\Pages;

use App\Filament\Admin\Resources\InfTimetableStopDefaultResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfTimetableStopDefaults extends ListRecords
{
    protected static string $resource = InfTimetableStopDefaultResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
