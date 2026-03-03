<?php

namespace App\Filament\Admin\Resources\InfElementTypeResource\Pages;

use App\Filament\Admin\Resources\InfElementTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewInfElementType extends ViewRecord
{
    protected static string $resource = InfElementTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
