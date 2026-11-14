<?php

namespace App\Filament\Admin\Resources\ExamAssessmentResource\Pages;

use App\Filament\Admin\Resources\ExamAssessmentResource;
use App\Models\ExamAssessmentApproval;
use App\Services\ExamAssessmentService;
use Filament\Actions;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

/**
 * Assessment (Niederschrift) of an exam session.
 *
 * The same workflow as in the mobile app: the lead examiner submits the
 * assessment, the other examiners (and optionally the exam organization
 * manager) confirm or reject it, one step after the other.
 */
class ViewExamAssessment extends ViewRecord
{
    protected static string $resource = ExamAssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn () => $this->record->isEditable()),

            Actions\Action::make('submit')
                ->label(__('railsky.training.actions.submit_assessment'))
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->requiresConfirmation()
                ->modalDescription(__('railsky.training.actions.submit_assessment_confirm'))
                ->visible(fn () => $this->canSubmit())
                ->action(fn () => $this->runStep(
                    fn () => app(ExamAssessmentService::class)->submitAsLead($this->record, auth()->user()),
                    'assessment_submitted'
                )),

            Actions\Action::make('approve')
                ->label(__('railsky.training.actions.approve_assessment'))
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->form([
                    Textarea::make('comments')
                        ->label(__('railsky.training.actions.assessment_comments'))
                        ->maxLength(2000),
                ])
                ->visible(fn () => $this->pendingStep() !== null)
                ->action(fn (array $data) => $this->runStep(
                    fn () => app(ExamAssessmentService::class)->approveStep(
                        $this->pendingStep(),
                        auth()->id(),
                        $data['comments'] ?? null
                    ),
                    'assessment_approved'
                )),

            Actions\Action::make('reject')
                ->label(__('railsky.training.actions.reject_assessment'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->form([
                    Textarea::make('comments')
                        ->label(__('railsky.training.actions.assessment_rejection_reason'))
                        ->required()
                        ->maxLength(2000),
                ])
                ->visible(fn () => $this->pendingStep() !== null)
                ->action(fn (array $data) => $this->runStep(
                    fn () => app(ExamAssessmentService::class)->rejectStep(
                        $this->pendingStep(),
                        auth()->id(),
                        $data['comments']
                    ),
                    'assessment_rejected'
                )),
        ];
    }

    /**
     * The approval step the current user has to decide next, if any.
     */
    protected function pendingStep(): ?ExamAssessmentApproval
    {
        return app(ExamAssessmentService::class)->pendingStepFor(auth()->user(), $this->record);
    }

    /**
     * Only the lead examiner (or an admin) submits an editable assessment.
     */
    protected function canSubmit(): bool
    {
        if (! $this->record->isEditable()) {
            return false;
        }

        $user = auth()->user();

        if ($user->hasRole('admin') || $user->user_type === 'admin') {
            return true;
        }

        $lead = $this->record->examSession->leadExaminer;

        return $lead !== null
            && $user->employee_id !== null
            && $lead->examiner_employee_id === $user->employee_id;
    }

    /**
     * Runs a workflow step, reports business-rule violations as a notification
     * and reloads the page afterwards.
     */
    protected function runStep(callable $step, string $successKey): void
    {
        try {
            $step();
        } catch (\Exception $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        Notification::make()
            ->title(__("railsky.training.actions.{$successKey}"))
            ->success()
            ->send();

        $this->redirect(static::getResource()::getUrl('view', ['record' => $this->record]));
    }
}
