<?php

namespace App\Filament\Admin\Resources\InfGlmImportModelResource\Pages;

use App\Filament\Admin\Resources\InfGlmImportModelResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfGlmImportModels extends ListRecords
{
    protected static string $resource = InfGlmImportModelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
