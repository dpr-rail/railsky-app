<?php

namespace App\Filament\Admin\Resources\EventFactorResource\Pages;

use App\Filament\Admin\Resources\EventFactorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEventFactors extends ListRecords
{
    protected static string $resource = EventFactorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
