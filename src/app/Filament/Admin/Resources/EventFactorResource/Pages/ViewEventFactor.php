<?php

namespace App\Filament\Admin\Resources\EventFactorResource\Pages;

use App\Filament\Admin\Resources\EventFactorResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEventFactor extends ViewRecord
{
    protected static string $resource = EventFactorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
