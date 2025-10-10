<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use App\Filament\Pages\Auth\Login;
use App\Filament\Admin\Resources\EmployeeResource;
use App\Filament\Admin\Resources\QualificationResource;
use App\Filament\Admin\Resources\QualificationTypeResource;
use App\Filament\Admin\Resources\MedicalExaminationResource;
use App\Filament\Admin\Resources\TenantUserResource;
use App\Filament\Admin\Resources\OperationalDivisionResource;
use App\Filament\Admin\Resources\DeploymentLocationResource;
use App\Filament\Admin\Resources\SecurityEventResource;
use App\Filament\Admin\Resources\EventTypeResource;
use App\Filament\Admin\Resources\EventFactorResource;
use App\Filament\Admin\Resources\SeverityLevelResource;
use App\Filament\Admin\Resources\EventStatusResource;
use App\Filament\Admin\Resources\MonitoringCycleResource;
use App\Filament\Admin\Resources\EmployeeSuspensionResource;
use App\Filament\Admin\Resources\SuspensionReasonResource;
use App\Filament\Admin\Resources\DrivingLicenseResource;
use App\Filament\Admin\Resources\LanguageSkillResource;
use App\Filament\Admin\Resources\EmployeeHierarchyResource;
use App\Filament\Admin\Resources\DesignThemeResource;
use App\Filament\Admin\Resources\EmployeeFunctionResource;
use App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource;
use App\Filament\Admin\Resources\MonitoringEventTypeResource;
use App\Filament\Admin\Resources\MonitoringEventResource;
use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource;
use App\Filament\Admin\Resources\MedicalExaminationTypes\MedicalExaminationTypeResource;
use App\Filament\Admin\Resources\ActionPlanTaskTypeResource;
use App\Filament\Admin\Resources\EmployeeActionPlanResource;
use App\Filament\Admin\Resources\AdditionalCertificateResource;
use App\Filament\Admin\Widgets\PersonnelStatsWidget;
use App\Filament\Admin\Widgets\ExpiringQualificationsWidget;
use App\Filament\Admin\Widgets\PendingApprovalsWidget;
use App\Filament\Admin\Widgets\EmployeeSearchWidget;
use App\Filament\Admin\Pages\EmployeeOnboardingWizard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->colors([
                'primary' => Color::Blue,
            ])
            ->brandName('RailSky')
            ->favicon(asset('favicon.ico'))
            ->resources([
                // Personnel Management
                EmployeeResource::class,
                EmployeeMonitoringEventExecutionResource::class,
                EmployeeMonitoringResource::class,
                EmployeeFunctionAssignmentResource::class,
                QualificationResource::class,
                AdditionalCertificateResource::class,
                MedicalExaminationResource::class,
                EmployeeSuspensionResource::class,
                EmployeeActionPlanResource::class,
                DrivingLicenseResource::class,
                LanguageSkillResource::class,
                EmployeeHierarchyResource::class,

                // Event/Incident Management (CSM ASLP)
                SecurityEventResource::class,

                // Administration
                TenantUserResource::class,
                EmployeeFunctionResource::class,
                QualificationTypeResource::class,
                MedicalExaminationTypeResource::class,
                OperationalDivisionResource::class,
                DeploymentLocationResource::class,
                EventTypeResource::class,
                EventFactorResource::class,
                SeverityLevelResource::class,
                EventStatusResource::class,
                MonitoringCycleResource::class,
                MonitoringEventTypeResource::class,
                MonitoringEventResource::class,
                SuspensionReasonResource::class,
                ActionPlanTaskTypeResource::class,
                DesignThemeResource::class,
            ])
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->pages([
                Dashboard::class,
                EmployeeOnboardingWizard::class,
            ])
            ->widgets([
                EmployeeSearchWidget::class,
                PersonnelStatsWidget::class,
                ExpiringQualificationsWidget::class,
                // PendingApprovalsWidget::class, // Temporarily disabled due to complexity
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->databaseNotifications()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                __('railsky.navigation.groups.personnel_management'),
                __('railsky.navigation.groups.administration'),
                __('railsky.navigation.groups.reports'),
            ]);
    }
}
