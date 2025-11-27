<?php

namespace App\Filament\SuperAdmin\Resources\CombinationDiscountResource\Pages;

use App\Filament\SuperAdmin\Resources\CombinationDiscountResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCombinationDiscounts extends ListRecords
{
    protected static string $resource = CombinationDiscountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
