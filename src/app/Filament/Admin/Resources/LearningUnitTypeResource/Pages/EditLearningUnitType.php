<?php

namespace App\Filament\Admin\Resources\LearningUnitTypeResource\Pages;

use App\Filament\Admin\Resources\LearningUnitTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLearningUnitType extends EditRecord
{
    protected static string $resource = LearningUnitTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
