<?php

namespace App\Filament\Admin\Resources\InfTimetableStopDefaultResource\Pages;

use App\Filament\Admin\Resources\InfTimetableStopDefaultResource;
use App\Services\InfLineAccessService;
use Filament\Resources\Pages\CreateRecord;

class CreateInfTimetableStopDefault extends CreateRecord
{
    protected static string $resource = InfTimetableStopDefaultResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $line = app(InfLineAccessService::class)->getActiveLine();
        if ($line) {
            $data['line_id'] = $line->id;
        }

        return $data;
    }
}
