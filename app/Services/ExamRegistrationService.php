<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\ExamEligibilityCriterion;
use App\Models\ExamRegistration;
use App\Models\ExamTypeSequence;
use App\Models\TrainingAssignmentContentItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExamRegistrationService
{
    /**
     * Check if employee is eligible for exam sequence
     */
    public function checkEligibility(Employee $employee, ExamTypeSequence $sequence): array
    {
        $result = [
            'eligible' => true,
            'missing_criteria' => [],
            'met_criteria' => [],
        ];

        $criteria = ExamEligibilityCriterion::where(function ($query) use ($sequence) {
            $query->where('exam_type_sequence_id', $sequence->id)
                ->orWhere('exam_type_id', $sequence->exam_type_id);
        })
            ->active()
            ->with(['trainingContentType', 'trainingRoute', 'trainingLocation', 'prerequisiteExamType'])
            ->get();

        foreach ($criteria as $criterion) {
            $met = $this->checkCriterion($employee, $criterion);

            if ($met) {
                $result['met_criteria'][] = [
                    'criterion' => $criterion,
                    'actual_completions' => $this->getActualCompletions($employee, $criterion),
                ];
            } else {
                $result['eligible'] = false;
                $result['missing_criteria'][] = [
                    'criterion' => $criterion,
                    'required' => $criterion->minimum_completions,
                    'actual' => $this->getActualCompletions($employee, $criterion),
                ];
            }
        }

        // Check prerequisite sequence
        if ($sequence->prerequisite_sequence_id) {
            $prerequisiteMet = $this->checkPrerequisiteSequence($employee, $sequence);

            if (! $prerequisiteMet) {
                $result['eligible'] = false;
                $result['missing_criteria'][] = [
                    'type' => 'prerequisite_sequence',
                    'sequence' => $sequence->prerequisiteSequence,
                    'message' => 'Prerequisite sequence not completed with required result',
                ];
            }
        }

        return $result;
    }

    /**
     * Check individual criterion
     */
    protected function checkCriterion(Employee $employee, ExamEligibilityCriterion $criterion): bool
    {
        $actualCompletions = $this->getActualCompletions($employee, $criterion);

        return $actualCompletions >= $criterion->minimum_completions;
    }

    /**
     * Get actual completions for criterion
     */
    protected function getActualCompletions(Employee $employee, ExamEligibilityCriterion $criterion): int
    {
        return match ($criterion->criterion_type) {
            'training_content' => $this->getTrainingContentCompletions($employee, $criterion->criterion_reference_id),
            'training_route' => $this->getTrainingRouteCompletions($employee, $criterion->criterion_reference_id),
            'training_location' => $this->getTrainingLocationCompletions($employee, $criterion->criterion_reference_id),
            'previous_exam' => $this->getPreviousExamCompletions($employee, $criterion->criterion_reference_id),
            default => 0,
        };
    }

    /**
     * Get training content completions
     */
    protected function getTrainingContentCompletions(Employee $employee, int $contentId): int
    {
        return TrainingAssignmentContentItem::whereHas('trainingAssignment', function ($query) use ($employee) {
            $query->where('employee_id', $employee->id);
        })
            ->where('training_content_type_id', $contentId)
            ->whereColumn('completed_repetitions', '>=', 'required_repetitions')
            ->count();
    }

    /**
     * Get training route completions
     */
    protected function getTrainingRouteCompletions(Employee $employee, int $routeId): int
    {
        return DB::table('training_assignment_route_records')
            ->join('training_assignment_routes', 'training_assignment_route_records.training_assignment_route_id', '=', 'training_assignment_routes.id')
            ->join('training_assignments', 'training_assignment_routes.training_assignment_id', '=', 'training_assignments.id')
            ->where('training_assignments.employee_id', $employee->id)
            ->where('training_assignment_routes.training_route_id', $routeId)
            ->where('training_assignment_route_records.status', 'confirmed')
            ->count();
    }

    /**
     * Get training location completions
     */
    protected function getTrainingLocationCompletions(Employee $employee, int $locationId): int
    {
        return DB::table('training_assignment_location_records')
            ->join('training_assignment_locations', 'training_assignment_location_records.training_assignment_location_id', '=', 'training_assignment_locations.id')
            ->join('training_assignments', 'training_assignment_locations.training_assignment_id', '=', 'training_assignments.id')
            ->where('training_assignments.employee_id', $employee->id)
            ->where('training_assignment_locations.training_location_id', $locationId)
            ->where('training_assignment_location_records.status', 'confirmed')
            ->count();
    }

    /**
     * Get previous exam completions
     */
    protected function getPreviousExamCompletions(Employee $employee, int $assessmentId): int
    {
        return DB::table('exam_assessments')
            ->join('exam_sessions', 'exam_assessments.exam_session_id', '=', 'exam_sessions.id')
            ->join('exam_registrations', 'exam_sessions.exam_registration_id', '=', 'exam_registrations.id')
            ->where('exam_registrations.employee_id', $employee->id)
            ->where('exam_assessments.result', 'passed')
            ->where('exam_assessments.status', 'approved')
            ->count();
    }

    /**
     * Check prerequisite sequence completion
     */
    protected function checkPrerequisiteSequence(Employee $employee, ExamTypeSequence $sequence): bool
    {
        $prerequisite = $sequence->prerequisiteSequence;

        if (! $prerequisite) {
            return true;
        }

        $query = DB::table('exam_assessments')
            ->join('exam_sessions', 'exam_assessments.exam_session_id', '=', 'exam_sessions.id')
            ->join('exam_registrations', 'exam_sessions.exam_registration_id', '=', 'exam_registrations.id')
            ->where('exam_registrations.employee_id', $employee->id)
            ->where('exam_registrations.exam_type_sequence_id', $prerequisite->id)
            ->where('exam_assessments.status', 'approved');

        if ($sequence->prerequisite_result === 'passed') {
            $query->where('exam_assessments.result', 'passed');
        } elseif ($sequence->prerequisite_result === 'failed') {
            $query->where('exam_assessments.result', 'failed');
        }
        // 'any' means just need to have attempted, no filter needed

        return $query->exists();
    }

    /**
     * Create registration for employee
     */
    public function createRegistration(
        Employee $employee,
        ExamTypeSequence $sequence,
        int $formId,
        array $formResponses,
        array $uploadedFiles = []
    ): ExamRegistration {
        // Check eligibility
        $eligibility = $this->checkEligibility($employee, $sequence);

        if (! $eligibility['eligible']) {
            throw new \Exception('Employee is not eligible for this exam sequence. Missing criteria: '.json_encode($eligibility['missing_criteria']));
        }

        return ExamRegistration::create([
            'employee_id' => $employee->id,
            'exam_type_id' => $sequence->exam_type_id,
            'exam_type_sequence_id' => $sequence->id,
            'exam_registration_form_id' => $formId,
            'form_responses' => $formResponses,
            'uploaded_files' => $uploadedFiles,
            'status' => 'draft',
        ]);
    }

    /**
     * Submit registration for approval
     */
    public function submitRegistration(ExamRegistration $registration): void
    {
        if (! $registration->isEditable()) {
            throw new \Exception('Registration cannot be edited in current status');
        }

        $registration->status = 'submitted';
        $registration->save();

        // TODO: Send notification to exam organization manager
    }

    /**
     * Approve registration
     */
    public function approveRegistration(ExamRegistration $registration, int $approverId): void
    {
        if (! $registration->canBeApproved()) {
            throw new \Exception('Registration cannot be approved in current status');
        }

        $registration->status = 'approved';
        $registration->approved_by_user_id = $approverId;
        $registration->approved_at = now();
        $registration->save();

        // TODO: Send notification to employee and training manager
    }

    /**
     * Reject registration
     */
    public function rejectRegistration(ExamRegistration $registration, int $approverId, string $reason): void
    {
        if (! $registration->canBeApproved()) {
            throw new \Exception('Registration cannot be rejected in current status');
        }

        $registration->status = 'rejected';
        $registration->approved_by_user_id = $approverId;
        $registration->rejection_reason = $reason;
        $registration->approved_at = now();
        $registration->save();

        // TODO: Send notification to employee
    }

    /**
     * Get available exam sequences for employee
     */
    public function getAvailableSequences(Employee $employee, int $examTypeId): Collection
    {
        $sequences = ExamTypeSequence::where('exam_type_id', $examTypeId)
            ->active()
            ->ordered()
            ->get();

        return $sequences->map(function ($sequence) use ($employee) {
            $eligibility = $this->checkEligibility($employee, $sequence);

            return [
                'sequence' => $sequence,
                'eligible' => $eligibility['eligible'],
                'eligibility_details' => $eligibility,
            ];
        });
    }
}
