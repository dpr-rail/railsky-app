<?php

namespace App\Filament\Admin\Resources\InfDiscountResource\Pages;

use App\Filament\Admin\Resources\InfDiscountResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfDiscount extends EditRecord
{
    protected static string $resource = InfDiscountResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
