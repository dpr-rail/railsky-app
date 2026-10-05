<?php

namespace App\Filament\Admin\Widgets;

use App\Models\SavedReport;
use App\Reporting\ReportRunner;
use App\Services\ModuleAccessService;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard widget showing the reports the current user pinned to the dashboard of
 * the module currently selected in the top bar. Each report is executed for the viewer (see ReportRunner), so a
 * shared report only ever shows data the viewer may access.
 */
class SavedReportsWidget extends Widget
{
    protected string $view = 'filament.admin.widgets.saved-reports-widget';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 5;

    public static function canView(): bool
    {
        $user = auth()->user();

        if ($user === null
            || ! app(ModuleAccessService::class)->isModuleEnabled('report_builder')
            || ! $user->can('view_report_builder')) {
            return false;
        }

        // Inside the Reports module the widget always shows (with an empty state); elsewhere only with pins.
        $context = current_module_context();

        return static::pinnedIds($user->id, $context) !== [] || $context === 'reports';
    }

    /** @return list<int> reports the user pinned to the given module dashboard, in pin order */
    protected static function pinnedIds(int $userId, string $dashboard): array
    {
        return DB::table('saved_report_pins')
            ->where('user_id', $userId)->where('dashboard', $dashboard)
            ->orderBy('sort_order')->pluck('saved_report_id')->all();
    }

    /** @return list<array{report: SavedReport, result: ?array, error: ?string}> */
    public function getCards(): array
    {
        $user = auth()->user();
        $ids = static::pinnedIds($user->id, current_module_context());

        // Pins of reports that are no longer shared with the user simply drop out.
        $reports = SavedReport::query()->visibleTo($user)->whereIn('id', $ids)->get()->keyBy('id');
        $runner = app(ReportRunner::class);
        $cards = [];

        foreach ($ids as $id) {
            if (! $report = $reports->get($id)) {
                continue;
            }

            $run = $runner->runSaved($report);
            $cards[] = ['report' => $report, 'result' => $run['result'] ?? null, 'error' => $run['error'] ?? null];
        }

        return $cards;
    }
}
