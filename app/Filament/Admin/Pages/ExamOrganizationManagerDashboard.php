<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use BackedEnum;
use Filament\Pages\Page;

class ExamOrganizationManagerDashboard extends Page
{
    use HasSubscriptionAccess;

    protected static ?string $navigationModule = 'personnel';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected string $view = 'filament.admin.pages.exam-organization-manager-dashboard';

    protected static ?int $navigationSort = 52;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation_groups.exam_organization');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.exam_organization_manager_dashboard.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.pages.exam_organization_manager_dashboard.title');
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

            // Allow if user has ExamOrganizationManager role
            if ($user->hasRole('ExamOrganizationManager')) {
                return true;
            }

            // Allow if user has manage_exam_organization permission
            if ($user->can('manage_exam_organization')) {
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
        $examAssessmentService = app(\App\Services\ExamAssessmentService::class);

        return [
            'pendingRegistrations' => \App\Models\ExamRegistration::submitted()->with(['employee', 'examType', 'examTypeSequence'])->get(),
            'upcomingSessions' => \App\Models\ExamSession::upcoming()->with(['examRegistration.employee', 'examiners'])->get(),
            'pendingAssessments' => $examAssessmentService->getAssessmentsAwaitingApproval(),
            'draftCertificates' => \App\Models\ExamCertificate::draft()->with(['employee', 'examType'])->get(),
            'recentCertificates' => \App\Models\ExamCertificate::issued()->orderBy('issue_date', 'desc')->limit(10)->with(['employee', 'examType'])->get(),
            'statistics' => [
                'pending_registrations' => \App\Models\ExamRegistration::submitted()->count(),
                'upcoming_sessions' => \App\Models\ExamSession::upcoming()->count(),
                'pending_assessments' => \App\Models\ExamAssessment::pending()->count(),
                'draft_certificates' => \App\Models\ExamCertificate::draft()->count(),
            ],
        ];
    }
}
