<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\BulkPermissionManagement;
use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Pages\EmployeeOnboardingWizard;
use App\Filament\Admin\Pages\InfBuVneRouteOptimizationPage;
use App\Filament\Admin\Pages\InfBuVneWizardPage;
use App\Filament\Admin\Pages\InfLevelCrossingVerzeichnisPage;
use App\Filament\Admin\Pages\TwoFactorAuthentication;
use App\Filament\Admin\Resources\ActionPlanTaskTypeResource;
use App\Filament\Admin\Resources\AdditionalCertificateResource;
use App\Filament\Admin\Resources\ApiKeyResource;
use App\Filament\Admin\Resources\AuditLogResource;
use App\Filament\Admin\Resources\AuthorityReportResource;
use App\Filament\Admin\Resources\AuthorityReportSettingResource;
use App\Filament\Admin\Resources\DeploymentLocationResource;
use App\Filament\Admin\Resources\DesignThemeResource;
use App\Filament\Admin\Resources\DrivingLicenseResource;
use App\Filament\Admin\Resources\EmailLogResource;
use App\Filament\Admin\Resources\EmployeeActionPlanResource;
use App\Filament\Admin\Resources\EmployeeFieldRequirementResource;
use App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource;
use App\Filament\Admin\Resources\EmployeeFunctionResource;
use App\Filament\Admin\Resources\EmployeeHierarchyResource;
use App\Filament\Admin\Resources\EmployeeMonitoringEventExecutionResource;
use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use App\Filament\Admin\Resources\EmployeeResource;
use App\Filament\Admin\Resources\EmployeeSuspensionResource;
use App\Filament\Admin\Resources\EventFactorResource;
use App\Filament\Admin\Resources\EventStatusResource;
use App\Filament\Admin\Resources\EventTypeResource;
use App\Filament\Admin\Resources\ExamAssessmentResource;
use App\Filament\Admin\Resources\ExamCertificateResource;
use App\Filament\Admin\Resources\ExamRegistrationResource;
use App\Filament\Admin\Resources\ExamSessionResource;
use App\Filament\Admin\Resources\ExamTypeResource;
use App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\FunctionMonitoringEventTypePermissionResource;
use App\Filament\Admin\Resources\InfChangeFeeRuleResource;
use App\Filament\Admin\Resources\InfDefectResource;
use App\Filament\Admin\Resources\InfDefectSeverityTypeResource;
use App\Filament\Admin\Resources\InfDiscountResource;
use App\Filament\Admin\Resources\InfDistancePriceBandResource;
// Training Management Resources
use App\Filament\Admin\Resources\InfElementResource;
use App\Filament\Admin\Resources\InfElementTypeResource;
use App\Filament\Admin\Resources\InfInspectionChecklistResource;
use App\Filament\Admin\Resources\InfInspectionCycleResource;
use App\Filament\Admin\Resources\InfInspectionExecutionResource;
use App\Filament\Admin\Resources\InfIntegrationClientResource;
use App\Filament\Admin\Resources\InfLevelCrossingResource;
// Exam Organization Resources
use App\Filament\Admin\Resources\InfLineResource;
use App\Filament\Admin\Resources\InfLineSectionResource;
use App\Filament\Admin\Resources\InfRailwayOperatorResource;
use App\Filament\Admin\Resources\InfServiceOrderResource;
use App\Filament\Admin\Resources\InfSpeedChartVersionResource;
use App\Filament\Admin\Resources\InfSpeedRestrictionResource;
// Infrastructure Management Resources
use App\Filament\Admin\Resources\InfStopTypeResource;
use App\Filament\Admin\Resources\InfTariffResource;
use App\Filament\Admin\Resources\InfTimetableLocationMessageResource;
use App\Filament\Admin\Resources\InfTimetablePriceResource;
// Infrastructure Inspection Management Resources
use App\Filament\Admin\Resources\InfTimetableStopDefaultResource;
use App\Filament\Admin\Resources\InfTrainPathOrderResource;
use App\Filament\Admin\Resources\InfTrainPathResource;
use App\Filament\Admin\Resources\InfTravelTimeResource;
// Email Log Resource
use App\Filament\Admin\Resources\InfVehicleTypeResource;
// Infrastructure Timetable Management Resources
use App\Filament\Admin\Resources\InfZuglaufmeldungTypeResource;
use App\Filament\Admin\Resources\LanguageSkillResource;
use App\Filament\Admin\Resources\LearningUnitTypeResource;
use App\Filament\Admin\Resources\MedicalExaminationResource;
use App\Filament\Admin\Resources\MedicalExaminationTypes\MedicalExaminationTypeResource;
use App\Filament\Admin\Resources\MonitoringCycleResource;
use App\Filament\Admin\Resources\MonitoringEventResource;
use App\Filament\Admin\Resources\MonitoringEventTypeResource;
use App\Filament\Admin\Resources\OperationalDivisionResource;
use App\Filament\Admin\Resources\PermissionResource;
// Track Geometry Measurement (GLM) Resources
use App\Filament\Admin\Resources\ProfessionalExperienceTypeResource;
use App\Filament\Admin\Resources\QualificationResource;
use App\Filament\Admin\Resources\QualificationTypeResource;
use App\Filament\Admin\Resources\ReportScheduleResource;
use App\Filament\Admin\Resources\RoleResource;
use App\Filament\Admin\Resources\SecurityEventResource;
use App\Filament\Admin\Resources\SeverityLevelResource;
use App\Filament\Admin\Resources\SuspensionReasonResource;
use App\Filament\Admin\Resources\TrainingAssignmentResource;
use App\Filament\Admin\Resources\TrainingContentTypeResource;
use App\Filament\Admin\Resources\TrainingFeedbackFormResource;
use App\Filament\Admin\Resources\TrainingLocationResource;
use App\Filament\Admin\Resources\TrainingManagerFunctionAssignmentResource;
use App\Filament\Admin\Resources\TrainingRouteResource;
use App\Filament\Admin\Resources\TranslationResource;
use App\Filament\Admin\Resources\UserResource;
use App\Filament\Admin\Resources\ZlbConfigurationResource;
use App\Filament\Admin\Widgets\EmployeeSearchWidget;
use App\Filament\Admin\Widgets\ExpiringQualificationsWidget;
use App\Filament\Admin\Widgets\PendingApprovalsWidget;
use App\Filament\Admin\Widgets\PersonnelStatsWidget;
use App\Filament\Admin\Widgets\SavedReportsWidget;
use App\Http\Middleware\EnsureSetupCompleted;
use App\Http\Middleware\RememberModulePage;
use App\Models\DesignTheme;
use App\Models\Settings;
use App\Services\ModuleAccessService;
use App\Services\SsoService;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Railsky\InfraExt2\Filament\InfraExt2Resource;
use Railsky\InfraExt3\Filament\InfraExt3ImportResource;
use Railsky\InfraExt3\Filament\InfraExt3Resource;
use Railsky\Regulations\Filament\Resources\RegulationResource;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->login()
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable(),
                EmailAuthentication::make(),
            ])
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                function () {
                    $sso = app(SsoService::class);
                    if (! $sso->isEnabled()) {
                        return '';
                    }
                    $hide = ! $sso->passwordLoginAllowed() && ! request()->boolean('local');

                    return new HtmlString(
                        ($hide ? '<style>.fi-simple-main form.fi-form{display:none}</style>' : '')
                        .'<a href="'.e(route('sso.redirect')).'" class="fi-btn fi-color-primary fi-btn-color-primary" style="display:block;margin-top:1rem;text-align:center;padding:.5rem 1rem;border-radius:.5rem;background:rgb(var(--primary-600));color:#fff">'
                        .e($sso->get('button_label') ?: __('railsky.admin.sso.login_button')).'</a>'
                    );
                }
            )
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->colors($this->getThemeColors())
            ->brandName('RailSky')
            ->brandLogo(new HtmlString(
                '<img src="'.e(asset('images/railsky-icon-192.png')).'" alt="RailSky" class="h-full w-auto shrink-0 mr-2" />'
                .'<span>RailSky</span>'
            ))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.ico').'?v='.filemtime(public_path('favicon.ico')))
            ->resources([
                ReportScheduleResource::class,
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
                AuthorityReportResource::class,
                AuthorityReportSettingResource::class,

                // Event/Incident Management (CSM ASLP)
                SecurityEventResource::class,

                // Administration
                UserResource::class,
                RoleResource::class,
                PermissionResource::class,
                DesignThemeResource::class,
                EmployeeFieldRequirementResource::class,
                TranslationResource::class,

                // System & API
                ApiKeyResource::class,
                AuditLogResource::class,

                // Master Data (Stammdaten)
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
                FunctionMonitoringEventTypePermissionResource::class,

                // Training Management
                TrainingAssignmentResource::class,
                TrainingContentTypeResource::class,
                TrainingFeedbackFormResource::class,
                TrainingLocationResource::class,
                TrainingRouteResource::class,
                TrainingManagerFunctionAssignmentResource::class,
                LearningUnitTypeResource::class,
                ProfessionalExperienceTypeResource::class,

                // Exam Organization
                ExamTypeResource::class,
                ExamRegistrationResource::class,
                ExamSessionResource::class,
                ExamAssessmentResource::class,
                ExamCertificateResource::class,

                // Infrastructure Management
                InfLineResource::class,
                InfElementTypeResource::class,
                InfElementResource::class,
                InfSpeedRestrictionResource::class,
                InfSpeedChartVersionResource::class,
                // Inspection Management
                InfInspectionCycleResource::class,
                InfInspectionChecklistResource::class,
                InfInspectionExecutionResource::class,
                InfDefectResource::class,
                InfDefectSeverityTypeResource::class,
                // Timetable Management
                InfTrainPathResource::class,
                InfTrainPathOrderResource::class,
                InfZuglaufmeldungTypeResource::class,
                InfStopTypeResource::class,
                InfRailwayOperatorResource::class,
                InfLineSectionResource::class,
                InfTravelTimeResource::class,
                InfTimetablePriceResource::class,
                // Service facilities and pricing
                InfServiceOrderResource::class,
                InfTariffResource::class,
                InfDiscountResource::class,
                InfChangeFeeRuleResource::class,
                InfDistancePriceBandResource::class,
                InfIntegrationClientResource::class,
                InfTimetableLocationMessageResource::class,
                InfTimetableStopDefaultResource::class,
                InfVehicleTypeResource::class,
                // E-Mail Protokoll
                EmailLogResource::class,
                // Zugleitbetrieb (Train Control)
                ZlbConfigurationResource::class,
                // BÜV NE – Bahnübergangs-Verwaltung
                InfLevelCrossingResource::class,
                ...$this->getOptionalAddonResources(),
            ])
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->pages([
                Dashboard::class,
                EmployeeOnboardingWizard::class,
                BulkPermissionManagement::class,
                InfBuVneWizardPage::class,
                InfLevelCrossingVerzeichnisPage::class,
                InfBuVneRouteOptimizationPage::class,
            ])
            ->widgets([
                EmployeeSearchWidget::class,
                PersonnelStatsWidget::class,
                ExpiringQualificationsWidget::class,
                SavedReportsWidget::class,
                // PendingApprovalsWidget::class, // Temporarily disabled due to complexity
            ])
            // Chart bundle for the pinned-reports dashboard widget. Widgets are lazy-loaded, and scripts
            // inside lazily morphed HTML do not run, so the bundle is loaded with the dashboard page itself.
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => request()->routeIs('filament.admin.pages.dashboard', 'filament.admin.pages.infrastructure-dashboard')
                    && app(ModuleAccessService::class)->isModuleEnabled('report_builder')
                        ? (string) app(Vite::class)('resources/js/reporting/chart.js')
                        : ''
            )
            ->middleware([
                // Standard middleware stack
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                // AuthenticateSession::class,  // DISABLED - causes session regeneration issues with Livewire
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureSetupCompleted::class,
                RememberModulePage::class,
            ])
            ->databaseNotifications()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->sidebarCollapsibleOnDesktop()
            ->userMenuItems([
                MenuItem::make()
                    ->label(__('railsky.pages.user_profile.navigation_label'))
                    ->url(fn (): string => route('filament.admin.pages.user-profile'))
                    ->icon('heroicon-o-user-circle'),
                MenuItem::make()
                    ->label(__('railsky.two_factor_setup.navigation_label'))
                    ->url(fn (): string => TwoFactorAuthentication::getUrl())
                    ->icon('heroicon-o-shield-check'),
            ])
            ->navigationGroups([
                // ── Personnel module groups ─────────────────────────────────
                NavigationGroup::make('personnel_management')
                    ->label(__('railsky.navigation.groups.personnel_management'))
                    ->icon('heroicon-o-users'),
                NavigationGroup::make('monitoring_events')
                    ->label(__('railsky.navigation.groups.monitoring_events'))
                    ->icon('heroicon-o-eye'),
                NavigationGroup::make('training')
                    ->label(__('railsky.navigation.groups.training'))
                    ->icon('heroicon-o-academic-cap'),
                NavigationGroup::make('exam_organization')
                    ->label(__('railsky.navigation.groups.exam_organization'))
                    ->icon('heroicon-o-clipboard-document-check'),
                NavigationGroup::make('master_data')
                    ->label(__('railsky.navigation.groups.master_data'))
                    ->icon('heroicon-o-archive-box')
                    ->collapsed(),
                // ── Infrastructure module groups ────────────────────────────
                NavigationGroup::make('infrastructure')
                    ->label(__('railsky.navigation.groups.infrastructure'))
                    ->icon('heroicon-o-building-office-2'),
                NavigationGroup::make('inspections')
                    ->label(__('railsky.infrastructure.navigation.inspection_management'))
                    ->icon('heroicon-o-magnifying-glass'),
                NavigationGroup::make('level_crossings')
                    ->label(__('railsky.navigation.groups.level_crossings'))
                    ->icon('heroicon-o-x-mark'),
                NavigationGroup::make('timetable')
                    ->label(__('railsky.timetable.navigation.group'))
                    ->icon('heroicon-o-clock'),
                NavigationGroup::make('timetable_settings')
                    ->label(__('railsky.timetable.navigation.settings'))
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsed(),
                NavigationGroup::make('zlb')
                    ->label(__('railsky.navigation.groups.zlb'))
                    ->icon('heroicon-o-signal'),
                NavigationGroup::make('infrastructure_settings')
                    ->label(__('railsky.navigation.groups.settings_infrastructure'))
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsed(),
                // ── Always visible ──────────────────────────────────────────
                NavigationGroup::make('administration')
                    ->label(__('railsky.navigation.groups.administration'))
                    ->icon('heroicon-o-cog'),
            ])
            ->renderHook(
                'panels::scripts.before',
                fn (): string => '<script src="'.asset('vendor/signature_pad/4.1.7/signature_pad.umd.min.js').'"></script>'
            )
            ->renderHook(
                'panels::scripts.before',
                fn (): string => '<script src="'.asset('vendor/fabric/5.3.0/fabric.min.js').'"></script>'
            )
            ->renderHook(
                'panels::scripts.before',
                fn (): string => <<<'JS'
                <script>
                    document.addEventListener('alpine:init', () => {
                        Alpine.data('signaturePadComponent', ({ state, canvasHeight, penColor }) => ({
                            signaturePad: null,
                            state: state,

                            init() {
                                const canvas = this.$refs.canvas;
                                const container = canvas.parentElement;

                                // Wait for the element to be fully rendered
                                setTimeout(() => {
                                    const resizeCanvas = () => {
                                        // Get the container width, ensure it's not zero
                                        const width = container.offsetWidth || 500;
                                        const height = canvasHeight || 200;

                                        // Set the canvas internal size
                                        canvas.width = width;
                                        canvas.height = height;

                                        // Restore signature after resize
                                        if (this.state && this.signaturePad) {
                                            this.signaturePad.fromDataURL(this.state);
                                        }
                                    };

                                    // Initialize signature pad
                                    this.signaturePad = new SignaturePad(canvas, {
                                        backgroundColor: 'rgb(255, 255, 255)',
                                        penColor: penColor,
                                        minWidth: 0.5,
                                        maxWidth: 2.5,
                                        throttle: 16,
                                        velocityFilterWeight: 0.7,
                                        onEnd: () => {
                                            this.save();
                                        }
                                    });

                                    // Set initial size
                                    resizeCanvas();

                                    // Load existing signature
                                    if (this.state) {
                                        setTimeout(() => {
                                            this.signaturePad.fromDataURL(this.state);
                                        }, 50);
                                    }

                                    // Redraw on window resize
                                    window.addEventListener('resize', resizeCanvas);

                                    // Make sure canvas is visible
                                    canvas.style.display = 'block';
                                    canvas.style.touchAction = 'none';
                                }, 100);
                            },

                            save() {
                                if (!this.signaturePad.isEmpty()) {
                                    this.state = this.signaturePad.toDataURL('image/png');
                                } else {
                                    this.state = null;
                                }
                            },

                            clear() {
                                this.signaturePad.clear();
                                this.state = null;
                            },

                            undo() {
                                const data = this.signaturePad.toData();
                                if (data) {
                                    data.pop();
                                    this.signaturePad.fromData(data);
                                    this.save();
                                }
                            }
                        }));
                    });
                </script>
                JS
            )
            ->renderHook(
                'panels::topbar.end',
                fn (): View => view('filament.components.topbar-actions')
            )
            ->renderHook(
                'panels::global-search.after',
                fn (): View => view('filament.components.active-line-display')
            )
            ->renderHook(
                'panels::styles.after',
                fn (): HtmlString => new HtmlString(
                    app(Vite::class)(['resources/css/app.css'])
                )
            )
            ->renderHook(
                'panels::styles.before',
                fn (): string => $this->getThemeStyles()
            );
    }

    /**
     * Optional, separately-licensed add-on packages register a Filament Resource
     * class here if (and only if) installed. Filament builds each panel's resource
     * routes once, at panel-construction time — a package cannot add a routable
     * Resource to an already-built panel later on (e.g. via Filament::serving()),
     * so this class_exists() guard is the one place core has to know the FQCN of
     * an otherwise entirely optional, not-installed-by-default package. See
     * docs/extension-points.md.
     *
     * @return array<class-string>
     */
    protected function getOptionalAddonResources(): array
    {
        return array_values(array_filter([
            class_exists(RegulationResource::class)
                ? RegulationResource::class
                : null,
            class_exists(InfraExt2Resource::class)
                ? InfraExt2Resource::class
                : null,
            class_exists(InfraExt3Resource::class)
                ? InfraExt3Resource::class
                : null,
            class_exists(InfraExt3ImportResource::class)
                ? InfraExt3ImportResource::class
                : null,
        ]));
    }

    protected function getThemeColors(): array
    {
        // Get the current tenant's theme
        $theme = $this->getCurrentTheme();

        if (! $theme || ! $theme->primary_color) {
            // Default Filament colors
            return [
                'primary' => Color::Blue,
                'gray' => Color::Slate,
                'danger' => Color::Rose,
                'info' => Color::Sky,
                'success' => Color::Green,
                'warning' => Color::Orange,
            ];
        }

        // Convert hex colors to Filament Color objects
        return [
            'primary' => $this->hexToFilamentColor($theme->primary_color),
            'secondary' => $theme->secondary_color ? $this->hexToFilamentColor($theme->secondary_color) : Color::Gray,
            'gray' => Color::Slate,
            'danger' => Color::Rose,
            'info' => $theme->accent_color ? $this->hexToFilamentColor($theme->accent_color) : Color::Sky,
            'success' => Color::Green,
            'warning' => Color::Orange,
        ];
    }

    protected function getCurrentTheme(): ?DesignTheme
    {
        // During config phase, auth might not be available yet
        try {
            if (auth()->check()) {
                $tenant = Settings::current();

                if ($tenant->design_theme_id) {
                    return $tenant->designTheme;
                }
            }
        } catch (\Exception $e) {
            // Auth not available yet, try to get default theme
        }

        // Fallback to default theme
        try {
            return DesignTheme::where('is_default', true)
                ->where('is_active', true)
                ->first();
        } catch (\Exception $e) {
            // Table might not exist yet (e.g., during migrations)
            return null;
        }
    }

    protected function hexToFilamentColor(string $hex): array
    {
        // Remove # if present
        $hex = ltrim($hex, '#');

        // Convert hex to RGB
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        // Generate color shades (50-950) based on the base color
        // This is a simplified version - Filament expects 11 shades
        return [
            50 => $this->lightenColor($r, $g, $b, 0.95),
            100 => $this->lightenColor($r, $g, $b, 0.9),
            200 => $this->lightenColor($r, $g, $b, 0.75),
            300 => $this->lightenColor($r, $g, $b, 0.6),
            400 => $this->lightenColor($r, $g, $b, 0.3),
            500 => "rgb($r, $g, $b)", // Base color
            600 => $this->darkenColor($r, $g, $b, 0.15),
            700 => $this->darkenColor($r, $g, $b, 0.3),
            800 => $this->darkenColor($r, $g, $b, 0.45),
            900 => $this->darkenColor($r, $g, $b, 0.6),
            950 => $this->darkenColor($r, $g, $b, 0.75),
        ];
    }

    protected function lightenColor(int $r, int $g, int $b, float $percent): string
    {
        $r = min(255, $r + (255 - $r) * $percent);
        $g = min(255, $g + (255 - $g) * $percent);
        $b = min(255, $b + (255 - $b) * $percent);

        return sprintf('rgb(%d, %d, %d)', round($r), round($g), round($b));
    }

    protected function darkenColor(int $r, int $g, int $b, float $percent): string
    {
        $r = max(0, $r * (1 - $percent));
        $g = max(0, $g * (1 - $percent));
        $b = max(0, $b * (1 - $percent));

        return sprintf('rgb(%d, %d, %d)', round($r), round($g), round($b));
    }

    protected function getThemeStyles(): string
    {
        // Get additional CSS customizations from theme
        $theme = $this->getCurrentTheme();

        if (! $theme) {
            return '';
        }

        $css = '<style>';

        // Add custom CSS variables for additional colors
        $css .= ':root {';

        if ($theme->background_color) {
            $css .= '--theme-background: '.$theme->background_color.';';
        }

        if ($theme->text_color) {
            $css .= '--theme-text: '.$theme->text_color.';';
        }

        if ($theme->sidebar_color) {
            $css .= '--theme-sidebar: '.$theme->sidebar_color.';';
        }

        if ($theme->header_color) {
            $css .= '--theme-header: '.$theme->header_color.';';
        }

        $css .= '}';

        // Apply theme-specific customizations
        if ($theme->sidebar_color) {
            $css .= '.fi-sidebar { background-color: var(--theme-sidebar) !important; }';
        }

        if ($theme->header_color) {
            $css .= '.fi-topbar { background-color: var(--theme-header) !important; }';
        }

        if ($theme->background_color) {
            $css .= 'body, .fi-body { background-color: var(--theme-background) !important; }';
        }

        // Add custom CSS if provided
        if ($theme->custom_css) {
            $css .= $theme->custom_css;
        }

        $css .= '</style>';

        return $css;
    }
}
