<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\ExamSession;
use App\Models\Settings;
use App\Services\ExamAssessmentService;
use App\Services\ExamSessionService;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

class ExaminerDashboard extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected static ?string $navigationModule = 'personnel';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected string $view = 'filament.admin.pages.examiner-dashboard';

    protected static ?int $navigationSort = 51;

    public static function getNavigationGroup(): ?string
    {
        return 'Exam Organization';
    }

    public static function getNavigationLabel(): string
    {
        return 'Examiner Dashboard';
    }

    public function getTitle(): string
    {
        return 'Examiner Dashboard';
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

            // Allow if user has Examiner role
            if ($user->hasRole('Examiner')) {
                return true;
            }

            // Allow if user has conduct_exams permission
            if ($user->can('conduct_exams')) {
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
                'upcomingSessions' => collect(),
                'pendingApprovals' => collect(),
                'completedSessions' => collect(),
            ];
        }

        $examSessionService = app(ExamSessionService::class);
        $examAssessmentService = app(ExamAssessmentService::class);

        return [
            'upcomingSessions' => $examSessionService->getExaminerUpcomingSessions($employee->id),
            'pendingApprovals' => $examAssessmentService->getPendingApprovalsForUser(auth()->id()),
            'completedSessions' => ExamSession::whereHas('examiners', function ($query) use ($employee) {
                $query->where('examiner_employee_id', $employee->id);
            })
                ->where('status', 'completed')
                ->with(['examRegistration.employee', 'assessment'])
                ->orderBy('scheduled_date', 'desc')
                ->limit(10)
                ->get(),
        ];
    }
}
