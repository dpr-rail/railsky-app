<?php

namespace App\Filament\Admin\Resources\MedicalExaminationResource\Pages;

use App\Filament\Admin\Resources\MedicalExaminationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMedicalExaminations extends ListRecords
{
    protected static string $resource = MedicalExaminationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}