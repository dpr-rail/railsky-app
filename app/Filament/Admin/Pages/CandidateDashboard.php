<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\ExamRegistration;
use App\Models\ExamSession;
use App\Models\ExamType;
use App\Models\ExamTypeSequence;
use App\Models\Settings;
use App\Services\ExamCertificateService;
use App\Services\ExamRegistrationService;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

class CandidateDashboard extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected static ?string $navigationModule = 'personnel';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-user-circle';

    protected string $view = 'filament.admin.pages.candidate-dashboard';

    protected static ?int $navigationSort = 50;

    public static function getNavigationGroup(): ?string
    {
        return 'Exam Organization';
    }

    public static function getNavigationLabel(): string
    {
        return 'My Exam Registrations';
    }

    public function getTitle(): string
    {
        return 'Candidate Dashboard';
    }

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        if (current_module_context() !== 'personnel') {
            return false;
        }

        return static::canAccess();
    }

    public static function canAccess(array $parameters = []): bool
    {
        $tenant = Settings::current();

        if (! $tenant) {
            return false;
        }

        // Check user roles/permissions
        try {
            $user = Auth::user();
            if (! $user) {
                return false;
            }

            // Allow if user is admin
            if ($user->hasRole('admin') || $user->user_type === 'admin') {
                return true;
            }

            // Allow if user has Candidate role
            if ($user->hasRole('Candidate')) {
                return true;
            }

            // Allow if user is linked to an employee (all employees can be candidates)
            if ($user->employee_id) {
                return true;
            }

            return false;
        } catch (PermissionDoesNotExist|RoleDoesNotExist $e) {
            return false;
        }
    }

    /**
     * Get data for the view
     */
    protected function getViewData(): array
    {
        $employee = auth()->user()->employee;

        if (! $employee) {
            return [
                'availableExams' => collect(),
                'myRegistrations' => collect(),
                'upcomingSessions' => collect(),
                'certificates' => collect(),
            ];
        }

        $examRegistrationService = app(ExamRegistrationService::class);
        $examCertificateService = app(ExamCertificateService::class);

        // Get available exam types and determine next available sequence for each
        $examTypes = ExamType::active()->with(['sequences' => function ($q) {
            $q->active()->ordered();
        }])->get();

        $availableExams = $examTypes->map(function ($examType) use ($employee, $examRegistrationService) {
            $nextSequence = $this->getNextAvailableSequence($employee, $examType);
            $eligibility = null;

            if ($nextSequence) {
                $eligibility = $examRegistrationService->checkEligibility($employee, $nextSequence);
            }

            return [
                'examType' => $examType,
                'nextSequence' => $nextSequence,
                'eligibility' => $eligibility,
                'allSequences' => $examType->sequences,
            ];
        });

        return [
            'availableExams' => $availableExams,
            'myRegistrations' => ExamRegistration::where('employee_id', $employee->id)
                ->with(['examType', 'examTypeSequence', 'examSession'])
                ->orderBy('created_at', 'desc')
                ->get(),
            'upcomingSessions' => ExamSession::whereHas('examRegistration', function ($query) use ($employee) {
                $query->where('employee_id', $employee->id);
            })
                ->upcoming()
                ->with(['examRegistration.examType', 'examiners.examiner'])
                ->get(),
            'certificates' => $examCertificateService->getEmployeeCertificates($employee),
        ];
    }

    /**
     * Get the next available sequence for an employee based on their exam history
     */
    protected function getNextAvailableSequence($employee, $examType): ?ExamTypeSequence
    {
        $sequences = $examType->sequences()->active()->ordered()->get();

        if ($sequences->isEmpty()) {
            return null;
        }

        // Get employee's exam history for this type
        $examHistory = ExamRegistration::where('employee_id', $employee->id)
            ->where('exam_type_id', $examType->id)
            ->with(['examSession.assessment'])
            ->get();

        // Find the latest completed attempt with its result
        $latestCompletedSequence = null;
        $latestResult = null;

        foreach ($examHistory as $registration) {
            if ($registration->examSession && $registration->examSession->assessment) {
                $assessment = $registration->examSession->assessment;
                if ($assessment->status === 'approved') {
                    $latestCompletedSequence = $registration->examTypeSequence;
                    $latestResult = $assessment->result;
                }
            }
        }

        // Check for pending registrations (not yet completed)
        $pendingRegistration = $examHistory->whereIn('status', ['draft', 'submitted', 'approved', 'scheduled'])->first();
        if ($pendingRegistration) {
            // Already has a pending registration, can't register again
            return null;
        }

        // If no history, return first sequence (no prerequisite)
        if (! $latestCompletedSequence) {
            return $sequences->first(function ($seq) {
                return is_null($seq->prerequisite_sequence_id);
            });
        }

        // If passed the last attempt, check if there's a next sequence that requires passing
        if ($latestResult === 'passed') {
            // Look for a sequence that requires the passed one as prerequisite
            $nextSequence = $sequences->first(function ($seq) use ($latestCompletedSequence) {
                return $seq->prerequisite_sequence_id === $latestCompletedSequence->id
                    && $seq->prerequisite_result === 'passed';
            });

            return $nextSequence;
        }

        // If failed, look for a retry sequence
        if ($latestResult === 'failed') {
            // Look for a sequence that requires failing the previous one (retry)
            $retrySequence = $sequences->first(function ($seq) use ($latestCompletedSequence) {
                return $seq->prerequisite_sequence_id === $latestCompletedSequence->id
                    && $seq->prerequisite_result === 'failed';
            });

            return $retrySequence;
        }

        return null;
    }
}
