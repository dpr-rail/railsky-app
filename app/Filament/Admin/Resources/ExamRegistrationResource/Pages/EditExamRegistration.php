<?php

namespace App\Filament\Admin\Resources\ExamRegistrationResource\Pages;

use App\Filament\Admin\Resources\ExamRegistrationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditExamRegistration extends EditRecord
{
    protected static string $resource = ExamRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
