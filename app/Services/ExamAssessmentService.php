<?php

namespace App\Services;

use App\Models\ExamAssessment;
use App\Models\ExamAssessmentApproval;
use App\Models\ExamAssessmentForm;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ExamAssessmentService
{
    /**
     * Create assessment (Niederschrift) for exam session
     */
    public function createAssessment(
        ExamSession $session,
        int $formId,
        array $assessmentData,
        string $result,
        int $createdByUserId
    ): ExamAssessment {
        if ($session->status !== 'in_progress') {
            throw new \Exception('Can only create assessment for in-progress sessions');
        }

        // Check if assessment already exists
        if ($session->assessment) {
            throw new \Exception('Assessment already exists for this session');
        }

        DB::beginTransaction();

        try {
            $form = ExamAssessmentForm::findOrFail($formId);

            $assessment = ExamAssessment::create([
                'exam_session_id' => $session->id,
                'exam_assessment_form_id' => $formId,
                'assessment_data' => $assessmentData,
                'result' => $result,
                'status' => 'draft',
                'created_by_user_id' => $createdByUserId,
            ]);

            DB::commit();

            return $assessment;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Submit assessment for approval workflow
     */
    public function submitAssessment(ExamAssessment $assessment): void
    {
        if (! $assessment->isEditable()) {
            throw new \Exception('Assessment cannot be edited in current status');
        }

        DB::beginTransaction();

        try {
            $form = $assessment->assessmentForm;
            $session = $assessment->examSession;

            // Create approval workflow
            $approvalOrder = 1;

            // 1. Lead examiner approval (always required)
            $leadExaminer = $session->leadExaminer;

            if (! $leadExaminer) {
                throw new \Exception('No lead examiner assigned to session');
            }

            ExamAssessmentApproval::create([
                'exam_assessment_id' => $assessment->id,
                'approver_user_id' => $leadExaminer->examiner->user_id ?? null,
                'approver_employee_id' => $leadExaminer->examiner_employee_id,
                'approver_type' => 'examiner',
                'approval_order' => $approvalOrder++,
                'status' => 'pending',
            ]);

            // 2. Co-examiner approvals (if required)
            if ($form->requires_all_examiners_approval) {
                foreach ($session->coExaminers as $coExaminer) {
                    ExamAssessmentApproval::create([
                        'exam_assessment_id' => $assessment->id,
                        'approver_user_id' => $coExaminer->examiner->user_id ?? null,
                        'approver_employee_id' => $coExaminer->examiner_employee_id,
                        'approver_type' => 'examiner',
                        'approval_order' => $approvalOrder++,
                        'status' => 'pending',
                    ]);
                }
            }

            // 3. Manager approval (if required)
            if ($form->requires_manager_approval) {
                // TODO: Determine exam organization manager
                // For now, we'll create a placeholder that needs to be assigned
                ExamAssessmentApproval::create([
                    'exam_assessment_id' => $assessment->id,
                    'approver_user_id' => null, // To be assigned
                    'approver_employee_id' => null,
                    'approver_type' => 'manager',
                    'approval_order' => $approvalOrder,
                    'status' => 'pending',
                ]);
            }

            // Update assessment status
            $assessment->status = 'pending_examiner_approval';
            $assessment->save();

            DB::commit();

            // TODO: Send notification to lead examiner
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Approve assessment step
     */
    public function approveStep(
        ExamAssessmentApproval $approval,
        int $approverId,
        ?string $notes = null
    ): void {
        if (! $approval->isPending()) {
            throw new \Exception('This approval step has already been completed');
        }

        // Verify approver
        $user = User::findOrFail($approverId);

        if ($approval->approver_user_id && $approval->approver_user_id !== $approverId) {
            throw new \Exception('You are not authorized to approve this step');
        }

        DB::beginTransaction();

        try {
            // Approve this step
            $approval->approve($notes);

            // If approver_user_id was null (manager approval), assign it now
            if (! $approval->approver_user_id) {
                $approval->approver_user_id = $approverId;
                $approval->save();
            }

            // Check if this was the last required approval
            $assessment = $approval->examAssessment;

            if ($assessment->hasAllApprovals()) {
                // All approvals complete
                $assessment->status = 'approved';
                $assessment->save();

                // Complete the exam session
                app(ExamSessionService::class)->completeSession($assessment->examSession);

                // TODO: Send notification to candidate and exam organization manager
            } else {
                // Move to next approval stage
                $nextApproval = $assessment->approvals()
                    ->where('approval_order', '>', $approval->approval_order)
                    ->where('status', 'pending')
                    ->ordered()
                    ->first();

                if ($nextApproval) {
                    if ($nextApproval->approver_type === 'manager') {
                        $assessment->status = 'pending_manager_approval';
                    } else {
                        $assessment->status = 'pending_examiner_approval';
                    }
                    $assessment->save();

                    // TODO: Send notification to next approver
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Reject assessment step
     */
    public function rejectStep(
        ExamAssessmentApproval $approval,
        int $approverId,
        string $notes
    ): void {
        if (! $approval->isPending()) {
            throw new \Exception('This approval step has already been completed');
        }

        // Verify approver
        $user = User::findOrFail($approverId);

        if ($approval->approver_user_id && $approval->approver_user_id !== $approverId) {
            throw new \Exception('You are not authorized to reject this step');
        }

        DB::beginTransaction();

        try {
            // Reject this step
            $approval->reject($notes);

            // If approver_user_id was null (manager approval), assign it now
            if (! $approval->approver_user_id) {
                $approval->approver_user_id = $approverId;
                $approval->save();
            }

            // Reject entire assessment
            $assessment = $approval->examAssessment;
            $assessment->status = 'rejected';
            $assessment->save();

            DB::commit();

            // TODO: Send notification to lead examiner to revise
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update assessment data
     */
    public function updateAssessment(
        ExamAssessment $assessment,
        array $assessmentData,
        string $result
    ): void {
        if (! $assessment->isEditable()) {
            throw new \Exception('Assessment cannot be edited in current status');
        }

        $assessment->assessment_data = $assessmentData;
        $assessment->result = $result;
        $assessment->save();
    }

    /**
     * Get pending approvals for user
     */
    public function getPendingApprovalsForUser(int $userId): \Illuminate\Support\Collection
    {
        return ExamAssessmentApproval::where('approver_user_id', $userId)
            ->orWhereHas('approverEmployee', function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->pending()
            ->with(['examAssessment.examSession.examRegistration.employee'])
            ->get()
            ->filter(function ($approval) {
                // Only show if it's this user's turn
                $assessment = $approval->examAssessment;
                $nextOrder = $assessment->getNextApprovalOrder();

                return $approval->approval_order === $nextOrder;
            });
    }

    /**
     * Get assessments awaiting approval (for exam organization manager)
     */
    public function getAssessmentsAwaitingApproval(): \Illuminate\Support\Collection
    {
        return ExamAssessment::pending()
            ->with([
                'examSession.examRegistration.employee',
                'examSession.examiners.examiner',
                'approvals' => function ($query) {
                    $query->ordered();
                },
            ])
            ->get();
    }

    /**
     * Assign manager to manager approval step
     */
    public function assignManagerApproval(ExamAssessmentApproval $approval, int $managerId): void
    {
        if ($approval->approver_type !== 'manager') {
            throw new \Exception('This is not a manager approval step');
        }

        if ($approval->approver_user_id) {
            throw new \Exception('Manager has already been assigned to this approval');
        }

        $approval->approver_user_id = $managerId;
        $approval->save();

        // TODO: Send notification to assigned manager
    }
}
