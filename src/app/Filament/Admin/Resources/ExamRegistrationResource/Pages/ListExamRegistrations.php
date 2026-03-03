<?php

namespace App\Filament\Admin\Resources\ExamRegistrationResource\Pages;

use App\Filament\Admin\Resources\ExamRegistrationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListExamRegistrations extends ListRecords
{
    protected static string $resource = ExamRegistrationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
