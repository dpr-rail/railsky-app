<?php

namespace App\Filament\Admin\Resources\InfGlmMeasurementResource\Pages;

use App\Filament\Admin\Resources\InfGlmMeasurementResource;
use App\Filament\Concerns\InjectsActiveLine;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfGlmMeasurement extends EditRecord
{
    use InjectsActiveLine;

    protected static string $resource = InfGlmMeasurementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
