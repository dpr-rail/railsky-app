<?php

namespace App\Services;

use App\Models\TrainingAssignment;
use App\Models\TrainingAssignmentContentItem;
use App\Models\TrainingAssignmentRouteLocationItem;
use App\Models\TrainingContentLearningRecord;
use App\Models\TrainingFeedbackForm;
use App\Models\TrainingFeedbackResponse;
use App\Models\TrainingManagerFunctionAssignment;
use App\Models\TrainingRouteLocationLearningRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class LearningRecordService
{
    protected TrainingProgressService $progressService;

    public function __construct(TrainingProgressService $progressService)
    {
        $this->progressService = $progressService;
    }

    /**
     * Create a training content learning record.
     *
     * Expected $data keys: training_assignment_id, training_assignment_content_item_id,
     * trainee_employee_id, completed_date, start_time?, end_time?, shift_name?, duration_value?,
     * use_alternative_ratio?, trainer_employee_id? | external_trainer_name?+external_trainer_company?,
     * external_trainer_signature?, trainee_notes?, feedback_responses? (array of
     * ['training_feedback_form_id' => int, 'responses' => array]).
     */
    public function createContentLearningRecord(array $data): TrainingContentLearningRecord
    {
        return DB::transaction(function () use ($data) {
            $item = TrainingAssignmentContentItem::findOrFail($data['training_assignment_content_item_id']);
            $contentType = $item->trainingContentType;

            $durationValue = $data['duration_value'] ?? null;
            $useAlternativeRatio = (bool) ($data['use_alternative_ratio'] ?? false);
            $creditedDuration = $durationValue;

            if ($useAlternativeRatio && $contentType?->has_alternative_ratio && $contentType->alternative_ratio_value) {
                $creditedDuration = $durationValue * $contentType->alternative_ratio_value;
            }

            $isInternal = ! empty($data['trainer_employee_id']);

            $record = TrainingContentLearningRecord::create([
                'training_assignment_id' => $data['training_assignment_id'],
                'training_assignment_content_item_id' => $item->id,
                'trainee_employee_id' => $data['trainee_employee_id'],
                'trainer_employee_id' => $isInternal ? $data['trainer_employee_id'] : null,
                'external_trainer_name' => $isInternal ? null : ($data['external_trainer_name'] ?? null),
                'external_trainer_company' => $isInternal ? null : ($data['external_trainer_company'] ?? null),
                'external_trainer_signature' => $isInternal ? null : ($data['external_trainer_signature'] ?? null),
                'completed_date' => $data['completed_date'],
                'start_time' => $data['start_time'] ?? null,
                'end_time' => $data['end_time'] ?? null,
                'shift_name' => $data['shift_name'] ?? null,
                'duration_value' => $durationValue,
                'duration_unit' => $contentType?->measurement_unit,
                'used_alternative_ratio' => $useAlternativeRatio,
                'credited_duration' => $creditedDuration,
                'trainee_notes' => $data['trainee_notes'] ?? null,
                'status' => $isInternal ? 'pending_confirmation' : 'confirmed',
                'confirmed_at' => $isInternal ? null : now(),
            ]);

            $this->saveFeedbackResponses($record, $data['feedback_responses'] ?? [], 'training_content_learning_record_id');

            if ($isInternal) {
                $this->notifyTrainerForConfirmation($record);
            } else {
                // External trainer signed off directly — run the shared confirm bookkeeping
                // (completion increment, auto-complete check) even though status is already set.
                $this->confirmLearningRecord($record, null);
            }

            return $record;
        });
    }

    /**
     * Create a training route/location learning record.
     *
     * Expected $data keys: training_assignment_id, training_assignment_route_location_item_id,
     * training_route_section_id?, trainee_employee_id, completed_date, is_return_trip?, train_number?,
     * trainer_employee_id? | external_trainer_name?+external_trainer_company?,
     * external_trainer_signature?, trainee_notes?.
     */
    public function createRouteLocationLearningRecord(array $data): TrainingRouteLocationLearningRecord
    {
        return DB::transaction(function () use ($data) {
            $item = TrainingAssignmentRouteLocationItem::findOrFail($data['training_assignment_route_location_item_id']);

            $isInternal = ! empty($data['trainer_employee_id']);

            $record = TrainingRouteLocationLearningRecord::create([
                'training_assignment_id' => $data['training_assignment_id'],
                'training_assignment_route_location_item_id' => $item->id,
                'training_route_section_id' => $data['training_route_section_id'] ?? $item->training_route_section_id,
                'trainee_employee_id' => $data['trainee_employee_id'],
                'trainer_employee_id' => $isInternal ? $data['trainer_employee_id'] : null,
                'external_trainer_name' => $isInternal ? null : ($data['external_trainer_name'] ?? null),
                'external_trainer_company' => $isInternal ? null : ($data['external_trainer_company'] ?? null),
                'external_trainer_signature' => $isInternal ? null : ($data['external_trainer_signature'] ?? null),
                'completed_date' => $data['completed_date'],
                'is_return_trip' => (bool) ($data['is_return_trip'] ?? false),
                'train_number' => $data['train_number'] ?? null,
                'trainee_notes' => $data['trainee_notes'] ?? null,
                'status' => $isInternal ? 'pending_confirmation' : 'confirmed',
                'confirmed_at' => $isInternal ? null : now(),
            ]);

            if ($isInternal) {
                $this->notifyTrainerForConfirmation($record);
            } else {
                // External trainer signed off directly — run the shared confirm bookkeeping
                // (completion increment, auto-complete check) even though status is already set.
                $this->confirmLearningRecord($record, null);
            }

            return $record;
        });
    }

    /**
     * Persist feedback responses submitted alongside a learning record.
     *
     * @param  array<int, array{training_feedback_form_id: int, responses: array}>  $feedbackResponses
     */
    protected function saveFeedbackResponses($record, array $feedbackResponses, string $recordForeignKey): void
    {
        foreach ($feedbackResponses as $entry) {
            $form = TrainingFeedbackForm::find($entry['training_feedback_form_id'] ?? null);
            $responses = $entry['responses'] ?? [];

            if (! $form || empty($responses)) {
                continue;
            }

            $badResults = $form->identifyBadResults($responses);

            TrainingFeedbackResponse::create([
                $recordForeignKey => $record->id,
                'training_feedback_form_id' => $form->id,
                'submitted_by_employee_id' => $record->trainee_employee_id,
                'responder_type' => 'trainee',
                'responses' => $responses,
                'has_bad_results' => ! empty($badResults),
                'bad_result_fields' => $badResults,
                'status' => 'submitted',
                'submitted_at' => now(),
            ]);
        }
    }

    /**
     * Confirm a learning record
     */
    public function confirmLearningRecord($record, ?int $confirmingUserId): void
    {
        // If confirming user provided, verify they are the trainer
        if ($confirmingUserId !== null) {
            if (! $record->trainer || $record->trainer->user_id !== $confirmingUserId) {
                throw new AuthorizationException('You are not authorized to confirm this learning record.');
            }
        }

        $record->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);

        // Increment completion count in assignment item
        if ($record instanceof TrainingContentLearningRecord) {
            $item = $record->assignmentContentItem;
            $this->progressService->incrementContentItemCompletion($item);
        } elseif ($record instanceof TrainingRouteLocationLearningRecord) {
            $item = $record->assignmentRouteLocationItem;
            $this->progressService->incrementRouteLocationItemCompletion($item, (bool) $record->is_return_trip);
        }
    }

    /**
     * Reject a learning record
     */
    public function rejectLearningRecord($record, int $rejectingUserId, string $reason): void
    {
        // Verify rejecting user is the trainer
        if (! $record->trainer || $record->trainer->user_id !== $rejectingUserId) {
            throw new AuthorizationException('You are not authorized to reject this learning record.');
        }

        $record->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
        ]);

        // Notify trainee
        $trainee = $record->trainee;
        if ($trainee && $trainee->user) {
            // TODO: Create LearningRecordRejected notification
            // $trainee->user->notify(new LearningRecordRejected($record));
        }
    }

    /**
     * Get pending learning records for a trainer
     */
    public function getPendingRecordsForTrainer(int $trainerId): array
    {
        $contentRecords = TrainingContentLearningRecord::where('trainer_employee_id', $trainerId)
            ->where('status', 'pending_confirmation')
            ->with(['assignmentContentItem.trainingAssignment.employee'])
            ->get();

        $routeLocationRecords = TrainingRouteLocationLearningRecord::where('trainer_employee_id', $trainerId)
            ->where('status', 'pending_confirmation')
            ->with(['assignmentRouteLocationItem.trainingAssignment.employee'])
            ->get();

        return [
            'content_records' => $contentRecords,
            'route_location_records' => $routeLocationRecords,
        ];
    }

    /**
     * Get learning records for a trainee's assignment
     */
    public function getRecordsForAssignment(int $assignmentId): array
    {
        $contentRecords = TrainingContentLearningRecord::whereHas('assignmentContentItem', function ($query) use ($assignmentId) {
            $query->where('training_assignment_id', $assignmentId);
        })->with(['assignmentContentItem', 'trainer'])->get();

        $routeLocationRecords = TrainingRouteLocationLearningRecord::whereHas('assignmentRouteLocationItem', function ($query) use ($assignmentId) {
            $query->where('training_assignment_id', $assignmentId);
        })->with(['assignmentRouteLocationItem', 'trainer'])->get();

        return [
            'content_records' => $contentRecords,
            'route_location_records' => $routeLocationRecords,
        ];
    }

    /**
     * Notify trainer for confirmation
     */
    protected function notifyTrainerForConfirmation($record): void
    {
        if ($record->trainer && $record->trainer->user) {
            // TODO: Create LearningRecordNeedsConfirmation notification
            // $record->trainer->user->notify(new LearningRecordNeedsConfirmation($record));
        }
    }

    /**
     * Get learning records with bad results for a training manager
     */
    public function getRecordsWithBadResultsForManager(int $managerId): array
    {
        // Get function IDs for this manager
        $functionIds = TrainingManagerFunctionAssignment::where('user_id', $managerId)
            ->pluck('employee_function_id')
            ->toArray();

        if (empty($functionIds)) {
            return [
                'content_records' => collect(),
                'route_location_records' => collect(),
            ];
        }

        // Get assignments for these functions
        $assignmentIds = TrainingAssignment::whereIn('target_function_id', $functionIds)
            ->pluck('id')
            ->toArray();

        // Get content learning records with bad feedback
        $contentRecords = TrainingContentLearningRecord::whereHas('assignmentContentItem', function ($query) use ($assignmentIds) {
            $query->whereIn('training_assignment_id', $assignmentIds);
        })->whereHas('feedbackResponses', function ($query) {
            $query->where('has_bad_results', true);
        })->with(['assignmentContentItem.trainingAssignment.employee', 'feedbackResponses' => function ($query) {
            $query->where('has_bad_results', true);
        }])->get();

        // Get route/location learning records with bad feedback
        $routeLocationRecords = TrainingRouteLocationLearningRecord::whereHas('assignmentRouteLocationItem', function ($query) use ($assignmentIds) {
            $query->whereIn('training_assignment_id', $assignmentIds);
        })->whereHas('feedbackResponses', function ($query) {
            $query->where('has_bad_results', true);
        })->with(['assignmentRouteLocationItem.trainingAssignment.employee', 'feedbackResponses' => function ($query) {
            $query->where('has_bad_results', true);
        }])->get();

        return [
            'content_records' => $contentRecords,
            'route_location_records' => $routeLocationRecords,
        ];
    }

    /**
     * Bulk confirm multiple learning records (by trainer)
     */
    public function bulkConfirmRecords(array $recordIds, string $recordType, int $confirmingUserId): void
    {
        DB::transaction(function () use ($recordIds, $recordType, $confirmingUserId) {
            $modelClass = $recordType === 'content'
                ? TrainingContentLearningRecord::class
                : TrainingRouteLocationLearningRecord::class;

            $records = $modelClass::whereIn('id', $recordIds)
                ->where('trainer_employee_id', function ($query) use ($confirmingUserId) {
                    $query->select('id')
                        ->from('employees')
                        ->where('user_id', $confirmingUserId);
                })
                ->where('status', 'pending_confirmation')
                ->get();

            foreach ($records as $record) {
                $this->confirmLearningRecord($record, $confirmingUserId);
            }
        });
    }
}
