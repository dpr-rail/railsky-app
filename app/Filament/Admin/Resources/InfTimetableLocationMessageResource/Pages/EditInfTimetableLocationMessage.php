<?php

namespace App\Filament\Admin\Resources\InfTimetableLocationMessageResource\Pages;

use App\Filament\Admin\Resources\InfTimetableLocationMessageResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfTimetableLocationMessage extends EditRecord
{
    protected static string $resource = InfTimetableLocationMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
