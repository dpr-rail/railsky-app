<?php

namespace App\Filament\Admin\Resources\ExamSessionResource\Pages;

use App\Filament\Admin\Resources\ExamSessionResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewExamSession extends ViewRecord
{
    protected static string $resource = ExamSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
