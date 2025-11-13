<?php

namespace App\Filament\Admin\Resources\SeverityLevelResource\Pages;

use App\Filament\Admin\Resources\SeverityLevelResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewSeverityLevel extends ViewRecord
{
    protected static string $resource = SeverityLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
