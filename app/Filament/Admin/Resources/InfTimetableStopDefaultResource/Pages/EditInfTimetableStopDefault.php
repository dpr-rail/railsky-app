<?php

namespace App\Filament\Admin\Resources\InfTimetableStopDefaultResource\Pages;

use App\Filament\Admin\Resources\InfTimetableStopDefaultResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfTimetableStopDefault extends EditRecord
{
    protected static string $resource = InfTimetableStopDefaultResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
