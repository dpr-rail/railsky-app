<?php

namespace App\Filament\Admin\Resources\MedicalExaminationTypes\Pages;

use App\Filament\Admin\Resources\MedicalExaminationTypes\MedicalExaminationTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMedicalExaminationTypes extends ListRecords
{
    protected static string $resource = MedicalExaminationTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
