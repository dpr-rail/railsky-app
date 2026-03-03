<?php

namespace App\Filament\Admin\Resources\ExamCertificateResource\Pages;

use App\Filament\Admin\Resources\ExamCertificateResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewExamCertificate extends ViewRecord
{
    protected static string $resource = ExamCertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
