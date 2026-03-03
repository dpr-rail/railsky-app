<?php

namespace App\Filament\Admin\Resources\ExamAssessmentResource\Pages;

use App\Filament\Admin\Resources\ExamAssessmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListExamAssessments extends ListRecords
{
    protected static string $resource = ExamAssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
