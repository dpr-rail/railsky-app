<?php

namespace App\Filament\Admin\Resources\SeverityLevelResource\Pages;

use App\Filament\Admin\Resources\SeverityLevelResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSeverityLevel extends EditRecord
{
    protected static string $resource = SeverityLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
