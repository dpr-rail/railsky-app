<?php

namespace App\Filament\Admin\Resources\ExamCertificateResource\Pages;

use App\Filament\Admin\Resources\ExamCertificateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListExamCertificates extends ListRecords
{
    protected static string $resource = ExamCertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
