<?php

namespace App\Filament\Admin\Resources\InfSectionKeyResource\Pages;

use App\Filament\Admin\Resources\InfSectionKeyResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfSectionKeys extends ListRecords
{
    protected static string $resource = InfSectionKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
