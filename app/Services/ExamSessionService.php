<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\ExamRegistration;
use App\Models\ExamSession;
use App\Models\ExamSessionExaminer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExamSessionService
{
    /**
     * Create exam session with examiners
     */
    public function createSession(
        ExamRegistration $registration,
        \DateTime $scheduledDate,
        ?string $location,
        int $leadExaminerId,
        array $coExaminerIds = []
    ): ExamSession {
        if ($registration->status !== 'approved') {
            throw new \Exception('Registration must be approved before scheduling exam session');
        }

        DB::beginTransaction();

        try {
            // Create session
            $session = ExamSession::create([
                'exam_registration_id' => $registration->id,
                'scheduled_date' => $scheduledDate,
                'location' => $location,
                'status' => 'scheduled',
            ]);

            // Add lead examiner
            $this->addExaminer($session, $leadExaminerId, 'lead');

            // Add co-examiners
            foreach ($coExaminerIds as $coExaminerId) {
                $this->addExaminer($session, $coExaminerId, 'co_examiner');
            }

            // Update registration status
            $registration->status = 'scheduled';
            $registration->scheduled_date = $scheduledDate;
            $registration->save();

            DB::commit();

            return $session;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Add examiner to session with conflict detection
     */
    protected function addExaminer(ExamSession $session, int $examinerId, string $role): ExamSessionExaminer
    {
        $candidate = $session->examRegistration->employee;
        $examiner = Employee::findOrFail($examinerId);

        // Check for conflicts
        $conflict = $this->detectConflict($candidate, $examiner);

        return ExamSessionExaminer::create([
            'exam_session_id' => $session->id,
            'examiner_employee_id' => $examinerId,
            'role' => $role,
            'has_conflict' => $conflict['has_conflict'],
            'conflict_notes' => $conflict['notes'] ?? null,
        ]);
    }

    /**
     * Detect if examiner has trained the candidate (conflict of interest)
     */
    public function detectConflict(Employee $candidate, Employee $examiner): array
    {
        $result = [
            'has_conflict' => false,
            'notes' => null,
        ];

        // Check if examiner has been trainer for this candidate
        $trainingRecords = DB::table('training_assignment_item_records')
            ->join('training_assignment_items', 'training_assignment_item_records.training_assignment_item_id', '=', 'training_assignment_items.id')
            ->join('training_assignments', 'training_assignment_items.training_assignment_id', '=', 'training_assignments.id')
            ->where('training_assignments.employee_id', $candidate->id)
            ->where('training_assignment_item_records.trainer_employee_id', $examiner->id)
            ->where('training_assignment_item_records.status', 'confirmed')
            ->count();

        $routeRecords = DB::table('training_assignment_route_records')
            ->join('training_assignment_routes', 'training_assignment_route_records.training_assignment_route_id', '=', 'training_assignment_routes.id')
            ->join('training_assignments', 'training_assignment_routes.training_assignment_id', '=', 'training_assignments.id')
            ->where('training_assignments.employee_id', $candidate->id)
            ->where('training_assignment_route_records.trainer_employee_id', $examiner->id)
            ->where('training_assignment_route_records.status', 'confirmed')
            ->count();

        $locationRecords = DB::table('training_assignment_location_records')
            ->join('training_assignment_locations', 'training_assignment_location_records.training_assignment_location_id', '=', 'training_assignment_locations.id')
            ->join('training_assignments', 'training_assignment_locations.training_assignment_id', '=', 'training_assignments.id')
            ->where('training_assignments.employee_id', $candidate->id)
            ->where('training_assignment_location_records.trainer_employee_id', $examiner->id)
            ->where('training_assignment_location_records.status', 'confirmed')
            ->count();

        $totalRecords = $trainingRecords + $routeRecords + $locationRecords;

        if ($totalRecords > 0) {
            $result['has_conflict'] = true;
            $result['notes'] = "Examiner has trained candidate in {$totalRecords} training record(s). Potential conflict of interest.";
        }

        return $result;
    }

    /**
     * Update session schedule
     */
    public function updateSchedule(
        ExamSession $session,
        \DateTime $scheduledDate,
        ?string $location
    ): void {
        if (! in_array($session->status, ['scheduled', 'in_progress'])) {
            throw new \Exception('Cannot update schedule for session in current status');
        }

        $session->scheduled_date = $scheduledDate;
        $session->location = $location;
        $session->save();

        // Update registration scheduled date
        $session->examRegistration->update([
            'scheduled_date' => $scheduledDate,
        ]);

        // TODO: Send notification to examiners and candidate
    }

    /**
     * Add additional examiner to session
     */
    public function addAdditionalExaminer(ExamSession $session, int $examinerId, string $role = 'co_examiner'): ExamSessionExaminer
    {
        if ($session->status !== 'scheduled') {
            throw new \Exception('Cannot add examiners to session in current status');
        }

        // Check if already assigned
        $existing = $session->examiners()
            ->where('examiner_employee_id', $examinerId)
            ->first();

        if ($existing) {
            throw new \Exception('Examiner is already assigned to this session');
        }

        return $this->addExaminer($session, $examinerId, $role);
    }

    /**
     * Remove examiner from session
     */
    public function removeExaminer(ExamSession $session, int $examinerRecordId): void
    {
        if ($session->status !== 'scheduled') {
            throw new \Exception('Cannot remove examiners from session in current status');
        }

        $examinerRecord = ExamSessionExaminer::findOrFail($examinerRecordId);

        if ($examinerRecord->role === 'lead') {
            throw new \Exception('Cannot remove lead examiner. Assign a new lead examiner first.');
        }

        $examinerRecord->delete();
    }

    /**
     * Start exam session
     */
    public function startSession(ExamSession $session): void
    {
        if ($session->status !== 'scheduled') {
            throw new \Exception('Only scheduled sessions can be started');
        }

        $session->status = 'in_progress';
        $session->save();

        // TODO: Send notification to examiners
    }

    /**
     * Cancel exam session
     */
    public function cancelSession(ExamSession $session, string $reason): void
    {
        if (! in_array($session->status, ['scheduled', 'in_progress'])) {
            throw new \Exception('Cannot cancel session in current status');
        }

        $session->status = 'cancelled';
        $session->save();

        // Update registration back to approved
        $registration = $session->examRegistration;
        $registration->status = 'approved';
        $registration->scheduled_date = null;
        $registration->save();

        // TODO: Send notification to examiners and candidate with reason
    }

    /**
     * Complete exam session (after assessment is approved)
     */
    public function completeSession(ExamSession $session): void
    {
        if ($session->status !== 'in_progress') {
            throw new \Exception('Only in-progress sessions can be completed');
        }

        $session->status = 'completed';
        $session->save();

        // Update registration status
        $session->examRegistration->update([
            'status' => 'completed',
        ]);
    }

    /**
     * Get available examiners for exam type (exclude those with conflicts)
     */
    public function getAvailableExaminers(ExamRegistration $registration, bool $excludeConflicts = true): Collection
    {
        // TODO: This should filter by examiner qualifications/roles
        // For now, get all active employees
        $employees = Employee::active()->get();

        if (! $excludeConflicts) {
            return $employees;
        }

        $candidate = $registration->employee;

        return $employees->map(function ($employee) use ($candidate) {
            $conflict = $this->detectConflict($candidate, $employee);

            return [
                'employee' => $employee,
                'has_conflict' => $conflict['has_conflict'],
                'conflict_notes' => $conflict['notes'] ?? null,
            ];
        })->filter(function ($item) use ($excludeConflicts) {
            return ! $excludeConflicts || ! $item['has_conflict'];
        });
    }

    /**
     * Get upcoming sessions for examiner
     */
    public function getExaminerUpcomingSessions(int $examinerId): Collection
    {
        return ExamSession::whereHas('examiners', function ($query) use ($examinerId) {
            $query->where('examiner_employee_id', $examinerId);
        })
            ->upcoming()
            ->with(['examRegistration.employee', 'examiners.examiner'])
            ->get();
    }
}
