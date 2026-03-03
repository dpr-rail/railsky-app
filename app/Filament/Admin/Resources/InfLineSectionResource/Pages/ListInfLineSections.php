<?php

namespace App\Filament\Admin\Resources\InfLineSectionResource\Pages;

use App\Filament\Admin\Resources\InfLineSectionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfLineSections extends ListRecords
{
    protected static string $resource = InfLineSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
