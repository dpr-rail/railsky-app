<?php

namespace App\Filament\Admin\Resources\InfDefectResource\Pages;

use App\Filament\Admin\Resources\InfDefectResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfDefects extends ListRecords
{
    protected static string $resource = InfDefectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
