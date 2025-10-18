<?php

namespace App\Filament\SuperAdmin\Resources\BillableItemResource\Pages;

use App\Filament\SuperAdmin\Resources\BillableItemResource;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions;

class EditBillableItem extends EditRecord
{
    protected static string $resource = BillableItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
