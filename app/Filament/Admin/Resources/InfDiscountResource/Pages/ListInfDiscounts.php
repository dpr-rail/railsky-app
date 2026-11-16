<?php

namespace App\Filament\Admin\Resources\InfDiscountResource\Pages;

use App\Filament\Admin\Resources\InfDiscountResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInfDiscounts extends ListRecords
{
    protected static string $resource = InfDiscountResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
