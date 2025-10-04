<?php

namespace App\Filament\Admin\Resources\SuspensionReasonResource\Pages;

use App\Filament\Admin\Resources\SuspensionReasonResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSuspensionReason extends CreateRecord
{
    protected static string $resource = SuspensionReasonResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = auth()->user()->tenant_id;

        return $data;
    }
}