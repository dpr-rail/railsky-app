<?php

namespace App\Filament\Admin\Resources\ExamAssessmentResource\Pages;

use App\Filament\Admin\Resources\ExamAssessmentResource;
use App\Models\ExamSession;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateExamAssessment extends CreateRecord
{
    protected static string $resource = ExamAssessmentResource::class;

    /**
     * The assessment is written by the lead examiner of the session; the user
     * who recorded it is stored as well. The result is derived from the form.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $session = ExamSession::with('leadExaminer')->findOrFail($data['exam_session_id']);

        $examinerId = $session->leadExaminer?->examiner_employee_id ?? auth()->user()->employee_id;

        if ($examinerId === null) {
            Notification::make()
                ->title('No lead examiner is assigned to this exam session.')
                ->danger()
                ->send();

            $this->halt();
        }

        $data['created_by_user_id'] = auth()->id();
        $data['created_by_examiner_id'] = $examinerId;
        $data['status'] = 'draft';

        return ExamAssessmentResource::withDerivedResult($data);
    }
}
