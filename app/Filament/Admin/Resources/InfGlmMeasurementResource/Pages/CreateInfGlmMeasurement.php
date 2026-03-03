<?php

namespace App\Filament\Admin\Resources\InfGlmMeasurementResource\Pages;

use App\Filament\Admin\Resources\InfGlmMeasurementResource;
use App\Filament\Concerns\InjectsActiveLine;
use Filament\Resources\Pages\CreateRecord;

class CreateInfGlmMeasurement extends CreateRecord
{
    use InjectsActiveLine;

    protected static string $resource = InfGlmMeasurementResource::class;
}
