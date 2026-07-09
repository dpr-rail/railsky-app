<?php

namespace App\Services;

use App\Models\TrainingContentLearningRecord;
use App\Models\TrainingRouteLocationLearningRecord;
use Illuminate\Support\Facades\DB;

class LearningRecordService
{
    protected TrainingProgressService $progressService;

    public function __construct(TrainingProgressService $progressService)
    {
        $this->progressService = $progressService;
    }

    /**
     * Create a training content learning record
     */
    public function createContentLearningRecord(array $data): TrainingContentLearningRecord
    {
        return DB::transaction(function () use ($data) {
            $record = TrainingContentLearningRecord::create([
                'training_assignment_content_item_id' => $data['assignment_content_item_id'],
                'learning_date' => $data['learning_date'],
                'duration' => $data['duration'] ?? null,
                'trainer_employee_id' => $data['trainer_employee_id'] ?? null,
                'external_trainer_name' => $data['external_trainer_name'] ?? null,
                'external_trainer_company' => $data['external_trainer_company'] ?? null,
                'external_trainer_signature' => $data['external_trainer_signature'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'pending_confirmation',
            ]);

            // If internal trainer, send confirmation notification
            if ($record->hasInternalTrainer()) {
                $this->notifyTrainerForConfirmation($record);
            } else {
                // External trainer signed, auto-confirm
                $this->confirmLearningRecord($record, null);
            }

            return $record;
        });
    }

    /**
     * Create a training route/location learning record
     */
    public function createRouteLocationLearningRecord(array $data): TrainingRouteLocationLearningRecord
    {
        return DB::transaction(function () use ($data) {
            $record = TrainingRouteLocationLearningRecord::create([
                'training_assignment_route_location_item_id' => $data['assignment_route_location_item_id'],
                'learning_date' => $data['learning_date'],
                'direction' => $data['direction'] ?? 'forward',
                'route_section_id' => $data['route_section_id'] ?? null,
                'trainer_employee_id' => $data['trainer_employee_id'] ?? null,
                'external_trainer_name' => $data['external_trainer_name'] ?? null,
                'external_trainer_company' => $data['external_trainer_company'] ?? null,
                'external_trainer_signature' => $data['external_trainer_signature'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'pending_confirmation',
            ]);

            // If internal trainer, send confirmation notification
            if ($record->hasInternalTrainer()) {
                $this->notifyTrainerForConfirmation($record);
            } else {
                // External trainer signed, auto-confirm
                $this->confirmLearningRecord($record, null);
            }

            return $record;
        });
    }

    /**
     * Confirm a learning record
     */
    public function confirmLearningRecord($record, ?int $confirmingUserId): void
    {
        // If confirming user provided, verify they are the trainer
        if ($confirmingUserId !== null) {
            if (! $record->trainer || $record->trainer->user_id !== $confirmingUserId) {
                throw new \Exception('You are not authorized to confirm this learning record.');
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
            $this->progressService->incrementRouteLocationItemCompletion($item);
        }
    }

    /**
     * Reject a learning record
     */
    public function rejectLearningRecord($record, int $rejectingUserId, string $reason): void
    {
        // Verify rejecting user is the trainer
        if (! $record->trainer || $record->trainer->user_id !== $rejectingUserId) {
            throw new \Exception('You are not authorized to reject this learning record.');
        }

        $record->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
        ]);

        // Notify trainee
        $trainee = $record->assignment->employee;
        if ($trainee->user) {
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
        $functionIds = \App\Models\TrainingManagerFunctionAssignment::where('user_id', $managerId)
            ->pluck('employee_function_id')
            ->toArray();

        if (empty($functionIds)) {
            return [
                'content_records' => collect(),
                'route_location_records' => collect(),
            ];
        }

        // Get assignments for these functions
        $assignmentIds = \App\Models\TrainingAssignment::whereIn('target_function_id', $functionIds)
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
