<?php

namespace App\Filament\Admin\Resources\QualificationTypeResource\Pages;

use App\Filament\Admin\Resources\QualificationTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewQualificationType extends ViewRecord
{
    protected static string $resource = QualificationTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
