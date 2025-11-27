<?php

namespace App\Filament\Admin\Resources\EventStatusResource\Pages;

use App\Filament\Admin\Resources\EventStatusResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEventStatus extends ViewRecord
{
    protected static string $resource = EventStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
