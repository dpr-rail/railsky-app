<?php

namespace App\Filament\Admin\Resources\InfDefectSeverityTypeResource\Pages;

use App\Filament\Admin\Resources\InfDefectSeverityTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfDefectSeverityTypes extends ListRecords
{
    protected static string $resource = InfDefectSeverityTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
