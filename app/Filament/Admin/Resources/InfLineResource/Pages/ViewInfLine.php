<?php

namespace App\Filament\Admin\Resources\InfLineResource\Pages;

use App\Filament\Admin\Resources\InfLineResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewInfLine extends ViewRecord
{
    protected static string $resource = InfLineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
