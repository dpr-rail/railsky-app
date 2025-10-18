<?php

namespace App\Filament\SuperAdmin\Resources\PriceChangeResource\Pages;

use App\Filament\SuperAdmin\Resources\PriceChangeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPriceChange extends EditRecord
{
    protected static string $resource = PriceChangeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
