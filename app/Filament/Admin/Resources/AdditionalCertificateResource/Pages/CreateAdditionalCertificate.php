<?php

namespace App\Filament\Admin\Resources\AdditionalCertificateResource\Pages;

use App\Filament\Admin\Resources\AdditionalCertificateResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAdditionalCertificate extends CreateRecord
{
    protected static string $resource = AdditionalCertificateResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Always set status to 'in_progress' when creating
        $data['status'] = 'in_progress';

        return $data;
    }
}
