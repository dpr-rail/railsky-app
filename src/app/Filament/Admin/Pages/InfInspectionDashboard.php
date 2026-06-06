<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfDefect;
use App\Models\InfElement;
use App\Models\InfInspectionExecution;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Pages\Page;

class InfInspectionDashboard extends Page
{
    use HasSubscriptionAccess;

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_inspection_management';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 9;

    protected string $view = 'filament.admin.pages.inf-inspection-dashboard';

    public static function getNavigationLabel(): string
    {
        return __('railsky.inspection.pages.dashboard.navigation_label');
    }

    public function getTitle(): string
    {
        return __('railsky.inspection.pages.dashboard.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.infrastructure.navigation.inspection_management');
    }

    public function getDashboardData(): array
    {
        $lineAccessService = app(InfLineAccessService::class);
        $activeLine = $lineAccessService->getActiveLine();

        // Build base queries for the active line
        $elementQuery = InfElement::operational();
        $executionQuery = InfInspectionExecution::query();
        $defectQuery = InfDefect::query();

        if ($activeLine) {
            $elementQuery->onLine($activeLine->id);
            $executionQuery->whereHas('element', fn ($q) => $q->where('line_id', $activeLine->id));
            $defectQuery->where('line_id', $activeLine->id);
        } else {
            $accessibleLineIds = $lineAccessService->getAccessibleLines()->pluck('id');
            $elementQuery->whereIn('line_id', $accessibleLineIds);
            $executionQuery->whereHas('element', fn ($q) => $q->whereIn('line_id', $accessibleLineIds));
            $defectQuery->whereIn('line_id', $accessibleLineIds);
        }

        // Stats
        $totalElements = $elementQuery->count();

        $dueSoon = (clone $executionQuery)
            ->dueWithinDays(30)
            ->count();

        $overdue = (clone $executionQuery)
            ->overdue()
            ->count();

        $openDefects = (clone $defectQuery)
            ->open()
            ->count();

        $criticalDefects = (clone $defectQuery)
            ->critical()
            ->where('status', '!=', InfDefect::STATUS_RESOLVED)
            ->where('status', '!=', InfDefect::STATUS_VERIFIED)
            ->count();

        // Overdue inspections list
        $overdueExecutions = (clone $executionQuery)
            ->overdue()
            ->with(['element.elementType', 'inspectionEvent', 'inspectionCycle'])
            ->orderBy('planned_date')
            ->limit(20)
            ->get();

        // Upcoming inspections (next 30 days)
        $upcomingExecutions = (clone $executionQuery)
            ->dueWithinDays(30)
            ->whereNotIn('status', [InfInspectionExecution::STATUS_COMPLETED, InfInspectionExecution::STATUS_CANCELLED])
            ->with(['element.elementType', 'inspectionEvent'])
            ->orderBy('planned_date')
            ->limit(20)
            ->get();

        // Open defects by severity
        $defectsBySeverity = (clone $defectQuery)
            ->open()
            ->selectRaw('severity, count(*) as count')
            ->groupBy('severity')
            ->pluck('count', 'severity');

        return compact(
            'activeLine',
            'totalElements',
            'dueSoon',
            'overdue',
            'openDefects',
            'criticalDefects',
            'overdueExecutions',
            'upcomingExecutions',
            'defectsBySeverity',
        );
    }
}
