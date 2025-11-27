<?php

namespace App\Filament\Admin\Resources\EventStatusResource\Pages;

use App\Filament\Admin\Resources\EventStatusResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEventStatus extends EditRecord
{
    protected static string $resource = EventStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
