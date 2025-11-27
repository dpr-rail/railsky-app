<?php

namespace App\Filament\SuperAdmin\Resources\PriceChangeResource\Pages;

use App\Filament\SuperAdmin\Resources\PriceChangeResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewPriceChange extends ViewRecord
{
    protected static string $resource = PriceChangeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
