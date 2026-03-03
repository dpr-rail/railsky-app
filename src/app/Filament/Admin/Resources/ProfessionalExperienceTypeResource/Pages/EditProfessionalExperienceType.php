<?php

namespace App\Filament\Admin\Resources\ProfessionalExperienceTypeResource\Pages;

use App\Filament\Admin\Resources\ProfessionalExperienceTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProfessionalExperienceType extends EditRecord
{
    protected static string $resource = ProfessionalExperienceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
