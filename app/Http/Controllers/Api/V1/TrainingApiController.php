<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LearningUnitType;
use App\Models\TrainingAssignment;
use App\Models\TrainingContentLearningRecord;
use App\Models\TrainingContentType;
use App\Models\TrainingFeedbackForm;
use App\Models\TrainingLocation;
use App\Models\TrainingRoute;
use App\Models\TrainingRouteLocationLearningRecord;
use App\Services\LearningRecordService;
use App\Services\TrainingProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrainingApiController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // Role/context
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Tells the mobile app which training dashboard(s) to show for the current user.
     * Mirrors TraineeDashboard::canAccess() / TrainerDashboard::canAccess() exactly.
     */
    public function trainingContext(Request $request): JsonResponse
    {
        $user = $request->user();
        $employeeId = $user->employee_id;

        $isTenantAdmin = $user->hasRole('tenant_admin') || $user->user_type === 'tenant_admin';

        $isTrainee = $isTenantAdmin || $user->hasRole('Trainee');

        $isTrainer = $isTenantAdmin
            || $user->hasRole('Trainer')
            || $user->hasRole('TrainingManager')
            || $user->can('confirm_learning_record')
            || $user->can('manage_training_assignments');

        $assignmentIds = $employeeId
            ? TrainingAssignment::where('employee_id', $employeeId)->pluck('id')
            : collect();

        return response()->json([
            'employee_id' => $employeeId,
            'is_trainee' => $isTrainee,
            'is_trainer' => $isTrainer,
            'training_assignment_ids' => $assignmentIds,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Sync
    // ─────────────────────────────────────────────────────────────────────────

    public function syncInitial(Request $request): JsonResponse
    {
        return response()->json($this->buildSyncPayload($request));
    }

    public function syncDelta(Request $request): JsonResponse
    {
        $request->validate(['since' => 'required|date']);

        return response()->json($this->buildSyncPayload($request, $request->input('since')));
    }

    protected function buildSyncPayload(Request $request, ?string $since = null): array
    {
        $user = $request->user();
        $employeeId = $user->employee_id;

        $assignmentsQuery = TrainingAssignment::where('employee_id', $employeeId)
            ->with([
                'targetFunction',
                'trainingManager',
                'contentItems.trainingContentType',
                'routeLocationItems.trainingRoute',
                'routeLocationItems.trainingRouteSection',
                'routeLocationItems.trainingLocation',
                'routeLocationItems.learningUnitType',
            ]);

        $pending = app(LearningRecordService::class)->getPendingRecordsForTrainer($employeeId ?? 0);

        $contentTypesQuery = TrainingContentType::active();
        $learningUnitTypesQuery = LearningUnitType::active();
        $routesQuery = TrainingRoute::active()->with('sections');
        $locationsQuery = TrainingLocation::active();
        $feedbackFormsQuery = TrainingFeedbackForm::active();
        $employeesQuery = Employee::query();

        if ($since) {
            $assignmentsQuery->where('updated_at', '>=', $since);
            $contentTypesQuery->where('updated_at', '>=', $since);
            $learningUnitTypesQuery->where('updated_at', '>=', $since);
            $routesQuery->where('updated_at', '>=', $since);
            $locationsQuery->where('updated_at', '>=', $since);
            $feedbackFormsQuery->where('updated_at', '>=', $since);
        }

        return [
            'assignments' => $assignmentsQuery->get(),
            'trainer_pending_content_records' => $pending['content_records'],
            'trainer_pending_route_location_records' => $pending['route_location_records'],
            'training_content_types' => $contentTypesQuery->get(),
            'learning_unit_types' => $learningUnitTypesQuery->get(),
            'training_routes' => $routesQuery->get(),
            'training_locations' => $locationsQuery->get(),
            'feedback_forms' => $feedbackFormsQuery->get(),
            'employees' => $employeesQuery->get(['id', 'first_name', 'last_name']),
            'sync_timestamp' => now()->toIso8601String(),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Learning records — create
    // ─────────────────────────────────────────────────────────────────────────

    public function createContentLearningRecord(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'training_assignment_id' => 'required|integer|exists:training_assignments,id',
            'training_assignment_content_item_id' => 'required|integer|exists:training_assignment_content_items,id',
            'completed_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'shift_name' => 'nullable|string|max:255',
            'duration_value' => 'nullable|numeric',
            'use_alternative_ratio' => 'nullable|boolean',
            'trainer_employee_id' => 'nullable|integer|exists:employees,id',
            'external_trainer_name' => 'nullable|string|max:255',
            'external_trainer_company' => 'nullable|string|max:255',
            'external_trainer_signature' => 'nullable|string',
            'trainee_notes' => 'nullable|string',
            'feedback_responses' => 'nullable|array',
            'feedback_responses.*.training_feedback_form_id' => 'required_with:feedback_responses|integer',
            'feedback_responses.*.responses' => 'required_with:feedback_responses|array',
        ]);

        $this->authorizeOwnAssignment($request, $validated['training_assignment_id']);
        $validated['trainee_employee_id'] = $request->user()->employee_id;

        $record = app(LearningRecordService::class)->createContentLearningRecord($validated);

        return response()->json(['data' => $record->fresh(['trainer'])], 201);
    }

    public function createRouteLocationLearningRecord(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'training_assignment_id' => 'required|integer|exists:training_assignments,id',
            'completed_date' => 'required|date',
            'trainer_employee_id' => 'nullable|integer|exists:employees,id',
            'external_trainer_name' => 'nullable|string|max:255',
            'external_trainer_company' => 'nullable|string|max:255',
            'external_trainer_signature' => 'nullable|string',
            'trainee_notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.training_assignment_route_location_item_id' => 'required|integer|exists:training_assignment_route_location_items,id',
            'items.*.training_route_section_id' => 'nullable|integer|exists:training_route_sections,id',
            'items.*.is_return_trip' => 'nullable|boolean',
            'items.*.train_number' => 'nullable|string|max:255',
        ]);

        $this->authorizeOwnAssignment($request, $validated['training_assignment_id']);
        $traineeEmployeeId = $request->user()->employee_id;

        $service = app(LearningRecordService::class);

        $records = DB::transaction(function () use ($service, $validated, $traineeEmployeeId) {
            $created = [];
            foreach ($validated['items'] as $item) {
                $created[] = $service->createRouteLocationLearningRecord([
                    'training_assignment_id' => $validated['training_assignment_id'],
                    'training_assignment_route_location_item_id' => $item['training_assignment_route_location_item_id'],
                    'training_route_section_id' => $item['training_route_section_id'] ?? null,
                    'trainee_employee_id' => $traineeEmployeeId,
                    'completed_date' => $validated['completed_date'],
                    'is_return_trip' => $item['is_return_trip'] ?? false,
                    'train_number' => $item['train_number'] ?? null,
                    'trainer_employee_id' => $validated['trainer_employee_id'] ?? null,
                    'external_trainer_name' => $validated['external_trainer_name'] ?? null,
                    'external_trainer_company' => $validated['external_trainer_company'] ?? null,
                    'external_trainer_signature' => $validated['external_trainer_signature'] ?? null,
                    'trainee_notes' => $validated['trainee_notes'] ?? null,
                ]);
            }

            return $created;
        });

        return response()->json(['data' => $records], 201);
    }

    /**
     * Verifies the authenticated user's employee owns the given training assignment (as trainee).
     */
    protected function authorizeOwnAssignment(Request $request, int $assignmentId): void
    {
        $employeeId = $request->user()->employee_id;

        $isOwner = $employeeId && TrainingAssignment::where('id', $assignmentId)
            ->where('employee_id', $employeeId)
            ->exists();

        if (! $isOwner) {
            abort(403, 'This training assignment does not belong to you.');
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Learning records — confirm/reject
    // ─────────────────────────────────────────────────────────────────────────

    public function confirmLearningRecord(Request $request, string $type, int $id): JsonResponse
    {
        $record = $this->resolveRecordAsTrainer($request, $type, $id);

        app(LearningRecordService::class)->confirmLearningRecord($record, $request->user()->id);

        return response()->json(['data' => $record->fresh()]);
    }

    public function rejectLearningRecord(Request $request, string $type, int $id): JsonResponse
    {
        $validated = $request->validate(['reason' => 'required|string|max:2000']);

        $record = $this->resolveRecordAsTrainer($request, $type, $id);

        app(LearningRecordService::class)->rejectLearningRecord($record, $request->user()->id, $validated['reason']);

        return response()->json(['data' => $record->fresh()]);
    }

    /**
     * Resolves a content/route-location learning record by type+id and verifies the authenticated
     * user is the trainer on record (or a tenant admin).
     */
    protected function resolveRecordAsTrainer(Request $request, string $type, int $id)
    {
        $modelClass = match ($type) {
            'content' => TrainingContentLearningRecord::class,
            'route-location' => TrainingRouteLocationLearningRecord::class,
            default => abort(404, "Unknown learning record type '{$type}'."),
        };

        $record = $modelClass::findOrFail($id);
        $user = $request->user();

        $isTenantAdmin = $user->hasRole('tenant_admin') || $user->user_type === 'tenant_admin';
        $isAssignedTrainer = $record->trainer_employee_id && $record->trainer_employee_id === $user->employee_id;

        if (! $isTenantAdmin && ! $isAssignedTrainer) {
            abort(403, 'You are not the trainer for this learning record.');
        }

        return $record;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Progress
    // ─────────────────────────────────────────────────────────────────────────

    public function assignmentProgress(Request $request, int $assignmentId): JsonResponse
    {
        $assignment = TrainingAssignment::findOrFail($assignmentId);
        $user = $request->user();

        $isTenantAdmin = $user->hasRole('tenant_admin') || $user->user_type === 'tenant_admin';
        $isOwner = $assignment->employee_id === $user->employee_id;
        $isTrainer = TrainingContentLearningRecord::where('training_assignment_id', $assignmentId)
            ->where('trainer_employee_id', $user->employee_id)
            ->exists()
            || TrainingRouteLocationLearningRecord::where('training_assignment_id', $assignmentId)
                ->where('trainer_employee_id', $user->employee_id)
                ->exists();

        if (! $isTenantAdmin && ! $isOwner && ! $isTrainer) {
            abort(403, 'You do not have access to this training assignment.');
        }

        $progressService = app(TrainingProgressService::class);
        $progress = $progressService->calculateAssignmentProgress($assignment);
        $progress['route_location_matrix'] = $progressService->buildRouteLocationMatrix($assignment);

        return response()->json(['data' => $progress]);
    }

    public function traineeProgressOverview(Request $request): JsonResponse
    {
        $trainerEmployeeId = $request->user()->employee_id;

        $assignmentIds = TrainingContentLearningRecord::where('trainer_employee_id', $trainerEmployeeId)
            ->pluck('training_assignment_id')
            ->merge(
                TrainingRouteLocationLearningRecord::where('trainer_employee_id', $trainerEmployeeId)
                    ->pluck('training_assignment_id')
            )
            ->unique();

        $progressService = app(TrainingProgressService::class);

        $overview = TrainingAssignment::whereIn('id', $assignmentIds)
            ->with('employee')
            ->get()
            ->map(function (TrainingAssignment $assignment) use ($progressService) {
                $progress = $progressService->calculateAssignmentProgress($assignment);

                return [
                    'training_assignment_id' => $assignment->id,
                    'employee_id' => $assignment->employee_id,
                    'employee_name' => $assignment->employee->full_name ?? null,
                    'status' => $assignment->status,
                    'overall_percentage' => $progress['overall_percentage'],
                ];
            });

        return response()->json(['data' => $overview->values()]);
    }
}
