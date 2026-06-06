<?php

namespace App\Filament\Admin\Resources\InfLevelCrossingResource\Pages;

use App\Filament\Admin\Resources\InfLevelCrossingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInfLevelCrossing extends CreateRecord
{
    protected static string $resource = InfLevelCrossingResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data;
    }
}
