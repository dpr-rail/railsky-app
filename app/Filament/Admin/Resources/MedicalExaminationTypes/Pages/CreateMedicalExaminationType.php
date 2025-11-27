<?php

namespace App\Filament\Admin\Resources\MedicalExaminationTypes\Pages;

use App\Filament\Admin\Resources\MedicalExaminationTypes\MedicalExaminationTypeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMedicalExaminationType extends CreateRecord
{
    protected static string $resource = MedicalExaminationTypeResource::class;
}
