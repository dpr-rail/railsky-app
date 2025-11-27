<?php

namespace App\Filament\Admin\Resources\OperationalDivisionResource\Pages;

use App\Filament\Admin\Resources\OperationalDivisionResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewOperationalDivision extends ViewRecord
{
    protected static string $resource = OperationalDivisionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
