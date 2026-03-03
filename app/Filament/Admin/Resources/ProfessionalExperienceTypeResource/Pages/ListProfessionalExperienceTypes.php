<?php

namespace App\Filament\Admin\Resources\ProfessionalExperienceTypeResource\Pages;

use App\Filament\Admin\Resources\ProfessionalExperienceTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProfessionalExperienceTypes extends ListRecords
{
    protected static string $resource = ProfessionalExperienceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
