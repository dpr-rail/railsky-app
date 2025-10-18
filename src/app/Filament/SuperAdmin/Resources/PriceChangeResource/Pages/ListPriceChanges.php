<?php

namespace App\Filament\SuperAdmin\Resources\PriceChangeResource\Pages;

use App\Filament\SuperAdmin\Resources\PriceChangeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPriceChanges extends ListRecords
{
    protected static string $resource = PriceChangeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
