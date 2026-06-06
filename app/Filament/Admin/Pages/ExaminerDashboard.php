<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use BackedEnum;
use Filament\Pages\Page;

class ExaminerDashboard extends Page
{
    use HasSubscriptionAccess;

    protected static ?string $navigationModule = 'personnel';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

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
        // First check subscription access via the trait
        $subscriptionService = app(\App\Services\SubscriptionAccessService::class);
        $tenant = current_tenant();

        if (! $tenant) {
            return false;
        }

        // Check if tenant can access this resource (subscription check)
        if (! $subscriptionService->canAccessResourceByClass($tenant, static::class)) {
            return false;
        }

        // Then check user roles/permissions
        try {
            $user = \Illuminate\Support\Facades\Auth::user();
            if (! $user) {
                return false;
            }

            // Allow if user is tenant admin
            if ($user->hasRole('tenant_admin') || $user->user_type === 'tenant_admin') {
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
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist|\Spatie\Permission\Exceptions\RoleDoesNotExist $e) {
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

        $examSessionService = app(\App\Services\ExamSessionService::class);
        $examAssessmentService = app(\App\Services\ExamAssessmentService::class);

        return [
            'upcomingSessions' => $examSessionService->getExaminerUpcomingSessions($employee->id),
            'pendingApprovals' => $examAssessmentService->getPendingApprovalsForUser(auth()->id()),
            'completedSessions' => \App\Models\ExamSession::whereHas('examiners', function ($query) use ($employee) {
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
