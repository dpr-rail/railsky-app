<?php

namespace App\Filament\Admin\Resources\ExamAssessmentResource\Pages;

use App\Filament\Admin\Resources\ExamAssessmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditExamAssessment extends EditRecord
{
    protected static string $resource = ExamAssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * The result always follows the form's passing criteria.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return ExamAssessmentResource::withDerivedResult($data);
    }
}
