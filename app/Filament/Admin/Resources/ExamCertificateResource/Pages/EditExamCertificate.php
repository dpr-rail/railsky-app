<?php

namespace App\Filament\Admin\Resources\ExamCertificateResource\Pages;

use App\Filament\Admin\Resources\ExamCertificateResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditExamCertificate extends EditRecord
{
    protected static string $resource = ExamCertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
