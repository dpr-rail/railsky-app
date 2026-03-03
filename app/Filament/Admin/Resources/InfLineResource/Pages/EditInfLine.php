<?php

namespace App\Filament\Admin\Resources\InfLineResource\Pages;

use App\Filament\Admin\Resources\InfLineResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInfLine extends EditRecord
{
    protected static string $resource = InfLineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
