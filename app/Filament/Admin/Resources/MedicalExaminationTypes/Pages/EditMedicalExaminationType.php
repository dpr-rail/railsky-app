<?php

namespace App\Filament\Admin\Resources\MedicalExaminationTypes\Pages;

use App\Filament\Admin\Resources\MedicalExaminationTypes\MedicalExaminationTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMedicalExaminationType extends EditRecord
{
    protected static string $resource = MedicalExaminationTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
