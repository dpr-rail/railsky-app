<?php

namespace App\Filament\Admin\Resources\InfTravelTimeResource\Pages;

use App\Filament\Admin\Resources\InfTravelTimeResource;
use App\Filament\Concerns\InjectsActiveLine;
use Filament\Resources\Pages\CreateRecord;

class CreateInfTravelTime extends CreateRecord
{
    use InjectsActiveLine;

    protected static string $resource = InfTravelTimeResource::class;
}
