<?php

namespace App\Filament\Admin\Resources\InfSpeedChartVersionResource\Pages;

use App\Filament\Admin\Resources\InfSpeedChartVersionResource;
use App\Models\InfSpeedChartVersion;
use Filament\Resources\Pages\CreateRecord;

class CreateInfSpeedChartVersion extends CreateRecord
{
    protected static string $resource = InfSpeedChartVersionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = InfSpeedChartVersion::STATUS_DRAFT;

        return $data;
    }
}
