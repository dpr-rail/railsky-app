<?php

namespace App\Filament\SuperAdmin\Resources\BillableItemResource\Pages;

use App\Filament\SuperAdmin\Resources\BillableItemResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewBillableItem extends ViewRecord
{
    protected static string $resource = BillableItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
