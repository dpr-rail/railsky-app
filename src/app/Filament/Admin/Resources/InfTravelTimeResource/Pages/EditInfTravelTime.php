<?php

namespace App\Filament\Admin\Resources\InfTravelTimeResource\Pages;

use App\Filament\Admin\Resources\InfTravelTimeResource;
use App\Filament\Concerns\InjectsActiveLine;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfTravelTime extends EditRecord
{
    use InjectsActiveLine;

    protected static string $resource = InfTravelTimeResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
