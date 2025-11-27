<?php

namespace App\Filament\SuperAdmin\Resources\BillableItemResource\Pages;

use App\Filament\SuperAdmin\Resources\BillableItemResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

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
