<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExamAssessment;
use App\Models\ExamAssessmentApproval;
use App\Models\ExamAssessmentForm;
use App\Models\ExamSession;
use App\Models\ExamSessionExaminer;
use App\Models\User;
use App\Services\ExamAssessmentIncompleteException;
use App\Services\ExamAssessmentService;
use App\Services\ExamSessionService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Exam management for the Flutter app (examiners).
 *
 * Requires the personal_management module AND the exam_organization feature.
 * The business rules live in ExamSessionService / ExamAssessmentService, the
 * same services the web admin uses, so both channels behave identically.
 *
 * Area: Personnel (exam_organization)
 */
class ExamApiController extends Controller
{
    /** Completed sessions stay visible in the app for this many days. */
    private const COMPLETED_VISIBLE_DAYS = 90;

    // ─────────────────────────────────────────────────────────────────────────
    // Context & sessions
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * GET /exams/context
     */
    public function context(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'employee_id' => $user->employee_id,
            'is_admin' => $this->isAdmin($user),
            'is_examiner' => $user->employee_id
                && ExamSessionExaminer::where('examiner_employee_id', $user->employee_id)->exists(),
        ]);
    }

    /**
     * GET /exams/sessions
     *
     * Sessions the user takes part in as examiner (scheduled, in progress,
     * recently completed) plus sessions where the user has to decide an
     * approval step (e.g. the exam organization manager).
     */
    public function sessions(Request $request): JsonResponse
    {
        $user = $request->user();
        $employeeId = $user->employee_id;

        $sessions = ExamSession::query()
            ->where(function ($query) use ($employeeId, $user) {
                $query->whereHas('examiners', fn ($q) => $q->where('examiner_employee_id', $employeeId ?? 0))
                    ->orWhereHas('assessment.approvals', fn ($q) => $q->where('approver_user_id', $user->id));
            })
            ->where(function ($query) {
                $query->whereIn('status', ['scheduled', 'in_progress'])
                    ->orWhere(function ($q) {
                        $q->where('status', 'completed')
                            ->where('updated_at', '>=', now()->subDays(self::COMPLETED_VISIBLE_DAYS));
                    });
            })
            ->with($this->sessionRelations())
            ->orderBy('scheduled_date')
            ->get();

        return response()->json([
            'data' => $sessions->map(fn (ExamSession $s) => $this->serializeSession($s, $user))->values(),
            'sync_timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * POST /exams/sessions/{id}/start
     */
    public function startSession(Request $request, int $id): JsonResponse
    {
        $session = ExamSession::findOrFail($id);
        $this->authorizeExaminer($request->user(), $session);

        return $this->guarded(function () use ($session, $request) {
            app(ExamSessionService::class)->startSession($session);

            return $this->sessionResponse($session, $request->user());
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Assessment (Niederschrift)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * PUT /exams/sessions/{id}/assessment
     *
     * Creates or updates the draft assessment. Only the lead examiner writes
     * the result; co-examiners confirm it afterwards. The result is derived
     * from the form's passing criteria on the server.
     */
    public function saveAssessment(Request $request, int $id): JsonResponse
    {
        $session = ExamSession::with('assessment')->findOrFail($id);
        $user = $request->user();
        $this->authorizeLead($user, $session);

        $validated = $request->validate([
            'form_id' => 'nullable|integer|exists:exam_assessment_forms,id',
            'assessment_data' => 'required|array',
        ]);

        return $this->guarded(function () use ($session, $user, $validated) {
            $service = app(ExamAssessmentService::class);
            $assessment = $session->assessment;

            $form = $this->resolveForm($session, $assessment, $validated['form_id'] ?? null);
            $result = $form->evaluateResult($validated['assessment_data']);

            if ($assessment) {
                $service->updateAssessment($assessment, $validated['assessment_data'], $result);
            } else {
                $service->createAssessment($session, $form->id, $validated['assessment_data'], $result, $user->id);
            }

            return $this->sessionResponse($session, $user);
        });
    }

    /**
     * POST /exams/assessments/{id}/submit
     *
     * Submits the assessment: the workflow steps are created and the lead
     * examiner's own step is confirmed by this action. Co-examiners (if the
     * form requires it) and the manager (if required) decide afterwards.
     */
    public function submitAssessment(Request $request, int $id): JsonResponse
    {
        $assessment = ExamAssessment::with(['examSession', 'assessmentForm'])->findOrFail($id);
        $user = $request->user();
        $session = $assessment->examSession;
        $this->authorizeLead($user, $session);

        return $this->guarded(function () use ($assessment, $session, $user) {
            try {
                // Recomputes the result server-side, so a stale client cannot submit a wrong one.
                app(ExamAssessmentService::class)->submitAsLead($assessment, $user);
            } catch (ExamAssessmentIncompleteException $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return $this->sessionResponse($session->fresh(), $user);
        });
    }

    /**
     * POST /exams/approvals/{id}/approve
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(['comments' => 'nullable|string|max:2000']);
        $approval = ExamAssessmentApproval::with('examAssessment.examSession')->findOrFail($id);
        $user = $request->user();
        $this->authorizeDecision($user, $approval);

        return $this->guarded(function () use ($approval, $user, $validated) {
            app(ExamAssessmentService::class)->approveStep($approval, $user->id, $validated['comments'] ?? null);

            return $this->sessionResponse($approval->examAssessment->examSession->fresh(), $user);
        });
    }

    /**
     * POST /exams/approvals/{id}/reject  (a reason is required)
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(['comments' => 'required|string|max:2000']);
        $approval = ExamAssessmentApproval::with('examAssessment.examSession')->findOrFail($id);
        $user = $request->user();
        $this->authorizeDecision($user, $approval);

        return $this->guarded(function () use ($approval, $user, $validated) {
            app(ExamAssessmentService::class)->rejectStep($approval, $user->id, $validated['comments']);

            return $this->sessionResponse($approval->examAssessment->examSession->fresh(), $user);
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Authorization
    // ─────────────────────────────────────────────────────────────────────────

    protected function isAdmin(User $user): bool
    {
        return $user->hasRole('admin') || $user->user_type === 'admin';
    }

    protected function examinerRecord(User $user, ExamSession $session): ?ExamSessionExaminer
    {
        if (! $user->employee_id) {
            return null;
        }

        return $session->examiners()->where('examiner_employee_id', $user->employee_id)->first();
    }

    protected function authorizeExaminer(User $user, ExamSession $session): void
    {
        if (! $this->isAdmin($user) && ! $this->examinerRecord($user, $session)) {
            abort(403, 'You are not an examiner of this exam session.');
        }
    }

    protected function authorizeLead(User $user, ExamSession $session): void
    {
        $record = $this->examinerRecord($user, $session);

        if (! $this->isAdmin($user) && ! ($record && $record->isLead())) {
            abort(403, 'Only the lead examiner can record the assessment.');
        }
    }

    protected function authorizeDecision(User $user, ExamAssessmentApproval $approval): void
    {
        if (! app(ExamAssessmentService::class)->canUserDecide($user, $approval)) {
            abort(403, 'You cannot decide this approval step.');
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Runs a state-changing action; business-rule violations thrown by the
     * services (wrong status, wrong order, ...) become a 409 response.
     */
    protected function guarded(callable $action): JsonResponse
    {
        try {
            return $action();
        } catch (HttpResponseException|HttpException|ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }
    }

    protected function resolveForm(ExamSession $session, ?ExamAssessment $assessment, ?int $formId): ExamAssessmentForm
    {
        if ($assessment) {
            return $assessment->assessmentForm;
        }

        $examTypeId = $session->examRegistration->exam_type_id;
        $query = ExamAssessmentForm::active()->where('exam_type_id', $examTypeId);

        $form = $formId ? (clone $query)->whereKey($formId)->first() : $query->orderBy('id')->first();

        if (! $form) {
            abort(422, 'No active assessment form is available for this exam type.');
        }

        return $form;
    }

    /** @return array<int, string> */
    protected function sessionRelations(): array
    {
        return [
            'examRegistration.employee',
            'examRegistration.examType.assessmentForms' => fn ($q) => $q->active()->with('competencyMappings.qualificationType'),
            'examiners.examiner',
            'assessment.assessmentForm',
            'assessment.approvals' => fn ($q) => $q->orderBy('approval_order'),
            'assessment.approvals.approverEmployee',
        ];
    }

    protected function sessionResponse(ExamSession $session, User $user): JsonResponse
    {
        $session->load($this->sessionRelations());

        return response()->json(['data' => $this->serializeSession($session, $user)]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function serializeSession(ExamSession $session, User $user): array
    {
        $registration = $session->examRegistration;
        $candidate = $registration?->employee;
        $record = $this->examinerRecord($user, $session);
        $isAdmin = $this->isAdmin($user);
        $assessment = $session->assessment;
        $service = app(ExamAssessmentService::class);
        $pendingStep = $assessment ? $service->pendingStepFor($user, $assessment) : null;

        $isLead = $record?->isLead() ?? false;
        $canWrite = ($isLead || $isAdmin)
            && $session->status === 'in_progress'
            && (! $assessment || $assessment->isEditable());

        return [
            'id' => $session->id,
            'status' => $session->status,
            'scheduled_date' => $session->scheduled_date?->toIso8601String(),
            'location' => $session->location,
            'notes' => $session->notes,
            'updated_at' => $session->updated_at?->toIso8601String(),
            'exam_type' => [
                'id' => $registration?->exam_type_id,
                'name' => $registration?->examType?->name,
            ],
            'candidate' => [
                'id' => $candidate?->id,
                'first_name' => $candidate?->first_name,
                'last_name' => $candidate?->last_name,
                'employee_number' => $candidate?->employee_number,
            ],
            'examiners' => $session->examiners->map(fn (ExamSessionExaminer $e) => [
                'id' => $e->id,
                'employee_id' => $e->examiner_employee_id,
                'name' => $e->examiner?->full_name,
                'role' => $e->role,
                'has_conflict' => (bool) $e->has_conflict,
                'conflict_notes' => $e->conflict_notes,
            ])->values(),
            'my_role' => $record?->role,
            'can_start' => $session->status === 'scheduled' && ($record !== null || $isAdmin),
            'can_write_assessment' => $canWrite,
            'can_submit' => $canWrite && $assessment !== null,
            'my_pending_approval_id' => $pendingStep?->id,
            'assessment_forms' => $registration?->examType?->assessmentForms
                ->map(fn (ExamAssessmentForm $form) => $this->serializeForm($form))->values() ?? [],
            'assessment' => $assessment ? [
                'id' => $assessment->id,
                'form_id' => $assessment->exam_assessment_form_id,
                'status' => $assessment->status,
                'result' => $assessment->result,
                'assessment_data' => $assessment->assessment_data ?? new \stdClass,
                'updated_at' => $assessment->updated_at?->toIso8601String(),
                'approvals' => $assessment->approvals->map(fn (ExamAssessmentApproval $a) => [
                    'id' => $a->id,
                    'approver_type' => $a->approver_type,
                    'approval_order' => $a->approval_order,
                    'approver_employee_id' => $a->approver_employee_id,
                    'approver_name' => $a->approverEmployee?->full_name,
                    'status' => $a->status,
                    'comments' => $a->comments,
                    'approved_at' => $a->approved_at?->toIso8601String(),
                ])->values(),
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function serializeForm(ExamAssessmentForm $form): array
    {
        return [
            'id' => $form->id,
            'name' => $form->name,
            'description' => $form->description,
            'schema' => $form->schema ?? [],
            'requires_all_examiners_approval' => (bool) $form->requires_all_examiners_approval,
            'requires_manager_approval' => (bool) $form->requires_manager_approval,
            'competencies' => $form->competencyMappings->map(fn ($m) => [
                'qualification_type_id' => $m->qualification_type_id,
                'name' => $m->qualificationType?->name,
                'schema_field_key' => $m->schema_field_key,
                'assessment_criteria' => $m->assessment_criteria,
            ])->values(),
        ];
    }
}
