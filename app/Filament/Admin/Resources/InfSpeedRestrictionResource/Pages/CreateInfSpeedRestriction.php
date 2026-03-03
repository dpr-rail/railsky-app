<?php

namespace App\Filament\Admin\Resources\InfSpeedRestrictionResource\Pages;

use App\Filament\Admin\Resources\InfSpeedRestrictionResource;
use App\Models\InfSpeedRestriction;
use Filament\Resources\Pages\CreateRecord;

class CreateInfSpeedRestriction extends CreateRecord
{
    protected static string $resource = InfSpeedRestrictionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = InfSpeedRestriction::STATUS_DRAFT;
        $data['created_by_id'] = auth()->id();

        return $data;
    }
}
