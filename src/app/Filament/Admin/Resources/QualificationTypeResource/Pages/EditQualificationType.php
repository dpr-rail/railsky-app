<?php

namespace App\Filament\Admin\Resources\QualificationTypeResource\Pages;

use App\Filament\Admin\Resources\QualificationTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditQualificationType extends EditRecord
{
    protected static string $resource = QualificationTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
