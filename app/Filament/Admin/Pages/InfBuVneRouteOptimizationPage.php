<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfLevelCrossing;
use App\Services\InfBuVneRouteOptimizationService;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * BÜ-Streckenoptimierung nach BÜV NE Anlage 6
 *
 * Analysiert alle BÜ der aktuell gewählten Strecke und generiert
 * konkrete Handlungsempfehlungen für eng aufeinanderfolgende Bahnübergänge.
 *
 * Module: Infrastructure | Feature: inf_level_crossing
 */
class InfBuVneRouteOptimizationPage extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_level_crossing';

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?int $navigationSort = 53;

    protected string $view = 'filament.admin.pages.inf-buvne-route-optimization';

    // ─── State ─────────────────────────────────────────────────────────

    public int $groupRadiusM = 1000;

    public array $analysisResult = [];

    public bool $analysisRun = false;

    // ─── Navigation ────────────────────────────────────────────────────

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.level_crossing.route_optimization.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.infrastructure.level_crossing.route_optimization.navigation_label');
    }

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return 'heroicon-o-adjustments-horizontal';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.infrastructure');
    }

    public static function getSlug(?\Filament\Panel $panel = null): string
    {
        return 'buvne-streckenoptimierung';
    }

    // ─── Page width ────────────────────────────────────────────────────

    public function getMaxContentWidth(): \Filament\Support\Enums\Width|string|null
    {
        return \Filament\Support\Enums\Width::Full;
    }

    // ─── Header Actions ────────────────────────────────────────────────

    protected function getHeaderActions(): array
    {
        return [
            Action::make('analyze')
                ->label(t('railsky.infrastructure.level_crossing.route_optimization.run_analysis'))
                ->icon('heroicon-o-magnifying-glass')
                ->color('primary')
                ->action('runAnalysis'),

            Action::make('export_pdf')
                ->label(t('railsky.infrastructure.level_crossing.route_optimization.export_pdf'))
                ->icon('heroicon-o-document-text')
                ->color('success')
                ->url(fn () => $this->analysisRun
                    ? route('buvne.optimization.pdf', [
                        'line_id' => app(InfLineAccessService::class)->getActiveLine()?->id,
                        'radius' => $this->groupRadiusM,
                    ])
                    : null)
                ->openUrlInNewTab()
                ->disabled(fn () => ! $this->analysisRun || ! app(InfLineAccessService::class)->getActiveLine()),
        ];
    }

    // ─── Analysis ──────────────────────────────────────────────────────

    public function runAnalysis(): void
    {
        $activeLine = app(InfLineAccessService::class)->getActiveLine();

        if (! $activeLine) {
            Notification::make()
                ->warning()
                ->title(__('railsky.infrastructure.level_crossing.route_optimization.no_line_selected'))
                ->send();

            return;
        }

        $crossings = InfLevelCrossing::with(['sightResults', 'element'])
            ->where('inf_line_id', $activeLine->id)
            ->where('is_active', true)
            ->orderBy('km_position')
            ->get();

        if ($crossings->isEmpty()) {
            Notification::make()
                ->warning()
                ->title(__('railsky.infrastructure.level_crossing.route_optimization.no_crossings'))
                ->send();

            return;
        }

        $service = app(InfBuVneRouteOptimizationService::class);
        $this->analysisResult = $service->analyzeRoute($crossings, $this->groupRadiusM);
        $this->analysisRun = true;

        Notification::make()
            ->success()
            ->title(__('railsky.infrastructure.level_crossing.route_optimization.analysis_done',
                ['n' => $crossings->count()]))
            ->send();
    }

    // ─── View helpers ──────────────────────────────────────────────────

    public function getActiveLine(): ?\App\Models\InfLine
    {
        return app(InfLineAccessService::class)->getActiveLine();
    }

    public function getSeverityClass(string $severity): string
    {
        return match ($severity) {
            'critical' => 'border-red-400 bg-red-50 dark:bg-red-900/20',
            'warning' => 'border-amber-400 bg-amber-50 dark:bg-amber-900/20',
            default => 'border-blue-300 bg-blue-50 dark:bg-blue-900/20',
        };
    }

    public function getSeverityIcon(string $severity): string
    {
        return match ($severity) {
            'critical' => '⛔',
            'warning' => '⚠',
            default => 'ℹ',
        };
    }

    public function getSeverityTextClass(string $severity): string
    {
        return match ($severity) {
            'critical' => 'text-red-700 dark:text-red-300',
            'warning' => 'text-amber-700 dark:text-amber-300',
            default => 'text-blue-700 dark:text-blue-300',
        };
    }

    /**
     * Statusklasse für einen BÜ in der Übersichtstabelle.
     * Gibt 'critical', 'warning', 'info' oder 'ok' zurück.
     */
    public function getCrossingStatus(\App\Models\InfLevelCrossing $bu): string
    {
        if (! $this->analysisRun || empty($this->analysisResult['groups'])) {
            return 'ok';
        }

        foreach ($this->analysisResult['groups'] as $group) {
            foreach ($group['recommendations'] as $rec) {
                if ($rec['bue_a']->id === $bu->id || $rec['bue_b']->id === $bu->id) {
                    if ($rec['severity'] === 'critical') {
                        return 'critical';
                    }
                    if ($rec['severity'] === 'warning') {
                        return 'warning';
                    }

                    return 'info';
                }
            }
        }

        return 'ok';
    }
}
