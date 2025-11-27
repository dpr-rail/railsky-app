<?php

namespace App\Filament\SuperAdmin\Resources\BillableItemResource\Pages;

use App\Filament\SuperAdmin\Resources\BillableItemResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBillableItems extends ListRecords
{
    protected static string $resource = BillableItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
