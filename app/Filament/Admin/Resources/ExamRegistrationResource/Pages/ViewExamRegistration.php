<?php

namespace App\Filament\Admin\Resources\ExamRegistrationResource\Pages;

use App\Filament\Admin\Resources\ExamRegistrationResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewExamRegistration extends ViewRecord
{
    protected static string $resource = ExamRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
