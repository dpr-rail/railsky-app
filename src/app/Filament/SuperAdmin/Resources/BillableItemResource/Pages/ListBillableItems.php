<?php

namespace App\Filament\SuperAdmin\Resources\BillableItemResource\Pages;

use App\Filament\SuperAdmin\Resources\BillableItemResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;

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
