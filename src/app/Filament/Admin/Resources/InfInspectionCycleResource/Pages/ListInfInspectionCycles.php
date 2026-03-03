<?php

namespace App\Filament\Admin\Resources\InfInspectionCycleResource\Pages;

use App\Filament\Admin\Resources\InfInspectionCycleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfInspectionCycles extends ListRecords
{
    protected static string $resource = InfInspectionCycleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
