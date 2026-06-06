<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfDefect;
use App\Models\InfInspectionExecution;
use App\Models\InfTrainPath;
use App\Models\InfTrainPathOperatingDay;
use App\Models\InfTrainPathOrder;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Pages\Page;

class InfrastructureDashboard extends Page
{
    use HasSubscriptionAccess;

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.admin.pages.infrastructure-dashboard';

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.pages.dashboard.navigation_label', [], app()->getLocale()) ?: 'Dashboard';
    }

    public function getTitle(): string
    {
        return 'Infrastruktur-Dashboard';
    }

    public static function getNavigationGroup(): ?string
    {
        return null; // top-level item
    }

    public function mount(): void
    {
        if (current_module_context() !== 'infrastructure') {
            $this->redirect(route('filament.admin.pages.dashboard'));
        }
    }

    protected function getViewData(): array
    {
        $lineService = app(InfLineAccessService::class);
        $activeLine = $lineService->getActiveLine();

        $lineIds = $activeLine
            ? [$activeLine->id]
            : $lineService->getAccessibleLines()->pluck('id')->all();

        // ── Inspections ──────────────────────────────────────────────────
        $inspBase = InfInspectionExecution::query()
            ->whereHas('element', fn ($q) => $q->whereIn('line_id', $lineIds));

        $upcomingInspections = (clone $inspBase)
            ->dueWithinDays(30)
            ->whereNotIn('status', [
                InfInspectionExecution::STATUS_COMPLETED,
                InfInspectionExecution::STATUS_CANCELLED,
            ])
            ->with(['element', 'inspectionCycle', 'inspectionEvent'])
            ->orderBy('planned_date')
            ->limit(10)
            ->get();

        $overdueCount = (clone $inspBase)->overdue()->count();
        $dueSoonCount = (clone $inspBase)->dueWithinDays(30)->count();

        // ── Defects ──────────────────────────────────────────────────────
        $defectBase = InfDefect::query()->whereIn('line_id', $lineIds);

        $openDefects = (clone $defectBase)
            ->open()
            ->with(['element', 'line'])
            ->orderByRaw("CASE severity
                WHEN 'critical' THEN 1
                WHEN 'major'    THEN 2
                WHEN 'minor'    THEN 3
                ELSE 4 END")
            ->orderBy('created_at', 'asc')
            ->limit(10)
            ->get();

        $openDefectCount = (clone $defectBase)->open()->count();
        $criticalDefectCount = (clone $defectBase)->open()->critical()->count();

        // ── Train-path orders ─────────────────────────────────────────────
        $orderBase = InfTrainPathOrder::query()->whereIn('line_id', $lineIds);

        $openOrders = (clone $orderBase)
            ->whereIn('status', [
                InfTrainPathOrder::STATUS_OPEN,
                InfTrainPathOrder::STATUS_OFFERED,
                InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED,
            ])
            ->with(['line', 'railwayOperator'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $openOrderCount = (clone $orderBase)
            ->whereIn('status', [
                InfTrainPathOrder::STATUS_OPEN,
                InfTrainPathOrder::STATUS_OFFERED,
                InfTrainPathOrder::STATUS_PARTIALLY_CONFIRMED,
            ])
            ->count();

        // ── Train paths (Trassen) — upcoming operating days from today ────
        $pathBase = InfTrainPath::query()->whereIn('line_id', $lineIds);

        // Upcoming runs: one row per operating day, from today ascending
        $upcomingRuns = InfTrainPathOperatingDay::query()
            ->where('operating_date', '>=', now()->toDateString())
            ->whereHas('trainPath', fn ($q) => $q
                ->whereIn('line_id', $lineIds)
                ->whereIn('status', [InfTrainPath::STATUS_CONFIRMED, InfTrainPath::STATUS_REQUESTED])
            )
            ->with([
                'trainPath.line',
                'trainPath.railwayOperator',
                'trainPath.stops' => fn ($q) => $q->with('element')->orderBy('sort_order'),
            ])
            ->orderBy('operating_date')
            ->limit(5)
            ->get()
            ->map(function ($day) {
                $stops = $day->trainPath->stops;
                $firstStop = $stops->first();
                $lastStop = $stops->last();

                return (object) [
                    'operating_date' => $day->operating_date,
                    'train_number' => $day->trainPath->train_number,
                    'status' => $day->trainPath->status,
                    'line_code' => $day->trainPath->line?->code,
                    'from_name' => $firstStop?->element?->name ?? '–',
                    'departure_time' => $firstStop?->departure_time,
                    'to_name' => $lastStop?->element?->name ?? '–',
                    'arrival_time' => $lastStop?->arrival_time,
                    'path_id' => $day->trainPath->id,
                ];
            });

        $activePaths = $upcomingRuns; // alias for template

        $activePathCount = (clone $pathBase)
            ->whereIn('status', [InfTrainPath::STATUS_CONFIRMED, InfTrainPath::STATUS_REQUESTED])
            ->count();

        return compact(
            'activeLine',
            'overdueCount',
            'dueSoonCount',
            'openDefectCount',
            'criticalDefectCount',
            'openOrderCount',
            'activePathCount',
            'upcomingInspections',
            'openDefects',
            'openOrders',
            'activePaths',
        );
    }
}
