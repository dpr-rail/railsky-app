<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\BulkPermissionManagement;
use App\Filament\Admin\Pages\EmployeeOnboardingWizard;
use App\Filament\Admin\Pages\Marketplace;
use App\Filament\Admin\Resources\ActionPlanTaskTypeResource;
use App\Filament\Admin\Resources\AdditionalCertificateResource;
use App\Filament\Admin\Resources\ApiKeyResource;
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
use App\Filament\Admin\Resources\InfDefectResource;
use App\Filament\Admin\Resources\InfDefectSeverityTypeResource;
use App\Filament\Admin\Resources\InfElementResource;
use App\Filament\Admin\Resources\InfElementTypeResource;
use App\Filament\Admin\Resources\InfGlmImportModelResource;
use App\Filament\Admin\Resources\InfGlmMeasurementResource;
use App\Filament\Admin\Resources\InfInspectionCycleResource;
use App\Filament\Admin\Resources\InfInspectionExecutionResource;
use App\Filament\Admin\Resources\InfLineResource;
use App\Filament\Admin\Resources\InfLineSectionResource;
// Training Management Resources
use App\Filament\Admin\Resources\InfRailwayOperatorResource;
use App\Filament\Admin\Resources\InfSectionKeyResource;
use App\Filament\Admin\Resources\InfSpeedChartVersionResource;
use App\Filament\Admin\Resources\InfSpeedRestrictionResource;
use App\Filament\Admin\Resources\InfStopTypeResource;
use App\Filament\Admin\Resources\InfTimetableLocationMessageResource;
use App\Filament\Admin\Resources\InfTimetablePriceResource;
use App\Filament\Admin\Resources\InfTimetableStopDefaultResource;
// Exam Organization Resources
use App\Filament\Admin\Resources\InfTrainPathOrderResource;
use App\Filament\Admin\Resources\InfTrainPathResource;
use App\Filament\Admin\Resources\InfTravelTimeResource;
use App\Filament\Admin\Resources\InfZuglaufmeldungTypeResource;
use App\Filament\Admin\Resources\InvoiceResource;
// Infrastructure Management Resources
use App\Filament\Admin\Resources\LanguageSkillResource;
use App\Filament\Admin\Resources\LearningUnitTypeResource;
use App\Filament\Admin\Resources\MedicalExaminationResource;
use App\Filament\Admin\Resources\MedicalExaminationTypes\MedicalExaminationTypeResource;
use App\Filament\Admin\Resources\MonitoringCycleResource;
// Infrastructure Inspection Management Resources
use App\Filament\Admin\Resources\MonitoringEventResource;
use App\Filament\Admin\Resources\MonitoringEventTypeResource;
use App\Filament\Admin\Resources\OperationalDivisionResource;
use App\Filament\Admin\Resources\PermissionResource;
// Email Log Resource
use App\Filament\Admin\Resources\ProfessionalExperienceTypeResource;
// Infrastructure Timetable Management Resources
use App\Filament\Admin\Resources\QualificationResource;
use App\Filament\Admin\Resources\QualificationTypeResource;
use App\Filament\Admin\Resources\RoleResource;
use App\Filament\Admin\Resources\SecurityEventResource;
use App\Filament\Admin\Resources\SeverityLevelResource;
use App\Filament\Admin\Resources\SuspensionReasonResource;
use App\Filament\Admin\Resources\TenantUserResource;
use App\Filament\Admin\Resources\TrainingAssignmentResource;
use App\Filament\Admin\Resources\TrainingContentTypeResource;
use App\Filament\Admin\Resources\TrainingFeedbackFormResource;
use App\Filament\Admin\Resources\TrainingLocationResource;
// Track Geometry Measurement (GLM) Resources
use App\Filament\Admin\Resources\TrainingManagerFunctionAssignmentResource;
use App\Filament\Admin\Resources\TrainingRouteResource;
use App\Filament\Admin\Widgets\EmployeeSearchWidget;
use App\Filament\Admin\Widgets\ExpiringQualificationsWidget;
use App\Filament\Admin\Widgets\PendingApprovalsWidget;
use App\Filament\Admin\Widgets\PersonnelStatsWidget;
use App\Services\InfLineAccessService;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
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
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->colors($this->getThemeColors())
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
                AuthorityReportResource::class,
                AuthorityReportSettingResource::class,

                // Event/Incident Management (CSM ASLP)
                SecurityEventResource::class,

                // Administration & Billing
                TenantUserResource::class,
                RoleResource::class,
                PermissionResource::class,
                DesignThemeResource::class,
                InvoiceResource::class,
                EmployeeFieldRequirementResource::class,

                // System & API
                ApiKeyResource::class,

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
                InfSectionKeyResource::class,
                InfTravelTimeResource::class,
                InfTimetablePriceResource::class,
                InfTimetableLocationMessageResource::class,
                InfTimetableStopDefaultResource::class,
                // Track Geometry Measurement (GLM)
                InfGlmImportModelResource::class,
                InfGlmMeasurementResource::class,
                // E-Mail Protokoll
                EmailLogResource::class,
                // Zugleitbetrieb (Train Control)
                \App\Filament\Admin\Resources\ZlbConfigurationResource::class,
            ])
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->pages([
                Dashboard::class,
                EmployeeOnboardingWizard::class,
                Marketplace::class,
                BulkPermissionManagement::class,
            ])
            ->widgets([
                EmployeeSearchWidget::class,
                PersonnelStatsWidget::class,
                ExpiringQualificationsWidget::class,
                // PendingApprovalsWidget::class, // Temporarily disabled due to complexity
            ])
            ->middleware([
                // CRITICAL: Tenancy MUST initialize BEFORE StartSession
                \App\Http\Middleware\EnsureTenancyInitialized::class,
                \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::class,
                \Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains::class,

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
            ])
            ->databaseNotifications()
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->sidebarCollapsibleOnDesktop()
            ->userMenuItems($this->getLineMenuItems())
            ->navigationGroups([
                __('railsky.navigation.groups.personnel_management'),
                'Training Management',
                'Exam Organization',
                __('railsky.navigation.groups.infrastructure'),
                __('railsky.infrastructure.navigation.inspection_management'),
                __('railsky.navigation.groups.administration'),
                'Billing',
                __('railsky.navigation.groups.master_data'),
                __('railsky.navigation.groups.reports'),
            ])
            ->renderHook(
                'panels::scripts.before',
                fn (): string => '<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>'
            )
            ->renderHook(
                'panels::scripts.before',
                fn (): string => '<script src="https://cdn.jsdelivr.net/npm/fabric@5.3.0/dist/fabric.min.js"></script>'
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
                'panels::global-search.after',
                fn (): \Illuminate\Contracts\View\View => view('filament.components.active-line-display')
            )
            ->renderHook(
                'panels::styles.after',
                fn (): \Illuminate\Support\HtmlString => new \Illuminate\Support\HtmlString(
                    app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css'])
                )
            )
            ->renderHook(
                'panels::styles.before',
                fn (): string => $this->getThemeStyles()
            );
    }

    protected function getLineMenuItems(): array
    {
        // Build line items dynamically using closures for visibility
        $items = [];

        // We need to return Actions that will be evaluated at render time
        // Create placeholder actions that check visibility via closures
        for ($i = 0; $i < 10; $i++) {
            $index = $i;
            $items[] = Action::make('line_'.$i)
                ->label(function () use ($index): string {
                    $lines = $this->getCachedAccessibleLines();
                    if (isset($lines[$index])) {
                        $line = $lines[$index];
                        $activeLine = $this->getCachedActiveLine();
                        $isActive = $activeLine && $activeLine->id === $line->id;

                        return ($isActive ? '● ' : '○ ').$line->code.' - '.$line->name;
                    }

                    return '';
                })
                ->icon(function () use ($index): string {
                    $lines = $this->getCachedAccessibleLines();
                    if (isset($lines[$index])) {
                        $line = $lines[$index];
                        $activeLine = $this->getCachedActiveLine();
                        $isActive = $activeLine && $activeLine->id === $line->id;

                        return $isActive ? 'heroicon-s-check-circle' : 'heroicon-o-map-pin';
                    }

                    return 'heroicon-o-map-pin';
                })
                ->color(function () use ($index): string {
                    $lines = $this->getCachedAccessibleLines();
                    if (isset($lines[$index])) {
                        $line = $lines[$index];
                        $activeLine = $this->getCachedActiveLine();
                        $isActive = $activeLine && $activeLine->id === $line->id;

                        return $isActive ? 'success' : 'gray';
                    }

                    return 'gray';
                })
                ->visible(function () use ($index): bool {
                    $lines = $this->getCachedAccessibleLines();

                    return isset($lines[$index]);
                })
                ->url(function () use ($index): string {
                    $lines = $this->getCachedAccessibleLines();
                    if (isset($lines[$index])) {
                        return '/admin/select-active-line/'.$lines[$index]->id;
                    }

                    return '#';
                });
        }

        return $items;
    }

    protected ?array $cachedAccessibleLines = null;

    protected mixed $cachedActiveLine = false;

    protected function getCachedAccessibleLines(): array
    {
        if ($this->cachedAccessibleLines === null) {
            try {
                if (auth()->check() && tenancy()->initialized) {
                    $tenant = tenancy()->tenant;
                    if ($tenant && $tenant->hasModule('infrastructure_module')) {
                        $lineAccessService = app(InfLineAccessService::class);
                        $this->cachedAccessibleLines = $lineAccessService->getAccessibleLines()->values()->all();
                    } else {
                        $this->cachedAccessibleLines = [];
                    }
                } else {
                    $this->cachedAccessibleLines = [];
                }
            } catch (\Exception $e) {
                $this->cachedAccessibleLines = [];
            }
        }

        return $this->cachedAccessibleLines;
    }

    protected function getCachedActiveLine()
    {
        if ($this->cachedActiveLine === false) {
            try {
                if (auth()->check() && tenancy()->initialized) {
                    $lineAccessService = app(InfLineAccessService::class);
                    $this->cachedActiveLine = $lineAccessService->getActiveLine();
                } else {
                    $this->cachedActiveLine = null;
                }
            } catch (\Exception $e) {
                $this->cachedActiveLine = null;
            }
        }

        return $this->cachedActiveLine;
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

    protected function getCurrentTheme(): ?\App\Models\DesignTheme
    {
        // During config phase, auth might not be available yet
        try {
            if (auth()->check() && tenancy()->initialized) {
                $tenant = tenancy()->tenant;

                if ($tenant && $tenant->design_theme_id) {
                    return $tenant->designTheme;
                }
            }
        } catch (\Exception $e) {
            // Auth not available yet, try to get default theme
        }

        // Fallback to default theme
        try {
            return \App\Models\DesignTheme::where('is_default', true)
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
