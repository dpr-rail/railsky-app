<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\ExamAssessment;
use App\Models\ExamCertificate;
use App\Models\ExamRegistration;
use App\Models\ExamSession;
use App\Models\Settings;
use App\Services\ExamAssessmentService;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

class ExamOrganizationManagerDashboard extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected static ?string $navigationModule = 'personnel';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected string $view = 'filament.admin.pages.exam-organization-manager-dashboard';

    protected static ?int $navigationSort = 52;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.exam_organization');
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

            // Allow if user has ExamOrganizationManager role
            if ($user->hasRole('ExamOrganizationManager')) {
                return true;
            }

            // Allow if user has manage_exam_organization permission
            if ($user->can('manage_exam_organization')) {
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
        $examAssessmentService = app(ExamAssessmentService::class);

        return [
            'pendingRegistrations' => ExamRegistration::submitted()->with(['employee', 'examType', 'examTypeSequence'])->get(),
            'upcomingSessions' => ExamSession::upcoming()->with(['examRegistration.employee', 'examiners'])->get(),
            'pendingAssessments' => $examAssessmentService->getAssessmentsAwaitingApproval(),
            'draftCertificates' => ExamCertificate::draft()->with(['employee', 'examType'])->get(),
            'recentCertificates' => ExamCertificate::issued()->orderBy('issue_date', 'desc')->limit(10)->with(['employee', 'examType'])->get(),
            'statistics' => [
                'pending_registrations' => ExamRegistration::submitted()->count(),
                'upcoming_sessions' => ExamSession::upcoming()->count(),
                'pending_assessments' => ExamAssessment::pending()->count(),
                'draft_certificates' => ExamCertificate::draft()->count(),
            ],
        ];
    }
}
