<?php

namespace App\Filament\Admin\Resources\InfInspectionChecklistResource\Pages;

use App\Filament\Admin\Resources\InfInspectionChecklistResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfInspectionChecklists extends ListRecords
{
    protected static string $resource = InfInspectionChecklistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
