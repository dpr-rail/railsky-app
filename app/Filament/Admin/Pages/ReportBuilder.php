<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\SavedReport;
use App\Reporting\DashboardTargets;
use App\Reporting\DatasetRegistry;
use App\Reporting\Field;
use App\Reporting\FieldValueService;
use App\Reporting\ReportDefinitionValidator;
use App\Reporting\ReportRunner;
use App\Reporting\ReportTemplates;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Spatie\Permission\Models\Role;

/**
 * Graphical pivot / chart designer. All state lives in the Alpine component
 * (resources/js/reporting/chart.js); this page only serves datasets, runs
 * validated definitions and persists saved reports. Every call re-resolves the
 * dataset through DatasetRegistry, so the viewer's own permissions apply.
 */
class ReportBuilder extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'report_builder';

    protected static ?string $requiredFeature = null;

    /** Shown in the sidebar only while the "Reports" module is selected in the top bar. */
    protected static ?string $navigationModule = 'reports';

    protected static ?int $navigationSort = 80;

    protected string $view = 'filament.admin.pages.report-builder';

    #[Url(as: 'report')]
    public ?int $reportId = null;

    /** Key of a shipped template to open as an unsaved copy (see ReportTemplates). */
    #[Url(as: 'template')]
    public ?string $template = null;

    /** The designer needs the full page width (field list, four zones and the preview side by side). */
    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-chart-bar-square';
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.report_builder.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.reports');
    }

    public function getTitle(): string
    {
        return __('railsky.pages.report_builder.title');
    }

    /** @return array<int, array{key: string, label: string, fields: array}> */
    public function datasets(): array
    {
        return app(DatasetRegistry::class)->all()->map->toArray()->values()->all();
    }

    /** Shipped templates the current user can use (dataset available and definition valid). */
    public function templates(): Collection
    {
        return ReportTemplates::availableTo(app(DatasetRegistry::class), app(ReportDefinitionValidator::class));
    }

    /** @return Collection<int, SavedReport> */
    public function reports(): Collection
    {
        return SavedReport::query()->visibleTo(auth()->user())->latest()->get();
    }

    /** @return array{id: ?int, name: string, dataset: ?string, definition: ?array, chart_type: string, own: bool}|array{} */
    public function initial(): array
    {
        $report = $this->reportId ? $this->reports()->firstWhere('id', $this->reportId) : null;

        if (! $report) {
            // A template opens as an unsaved copy: nothing is stored until the user saves it.
            $template = $this->reportId === null && $this->template ? $this->templates()->get($this->template) : null;

            return $template ? [
                'id' => null,
                'name' => $template['name'].' ('.__('railsky.pages.report_builder.template_copy').')',
                'dataset' => $template['dataset'],
                'definition' => $template['definition'],
                'chart_type' => $template['chart_type'],
                'own' => true,
            ] : [];
        }

        $own = $report->user_id === auth()->id();

        return [
            // Someone else's report opens as an editable copy (id = null → save creates a new one).
            'id' => $own ? $report->id : null,
            'name' => $own ? $report->name : $report->name.' ('.__('railsky.pages.report_builder.copy').')',
            'dataset' => $report->dataset,
            'definition' => $report->definition,
            'chart_type' => $report->chart_type,
            'own' => $own,
        ];
    }

    /** Called from the designer ($wire.run). Never throws to the client. */
    public function run(string $dataset, array $definition): array
    {
        // The designer renders the result client-side; no need to re-render the page.
        $this->skipRender();

        return app(ReportRunner::class)->run($dataset, $definition);
    }

    /**
     * Distinct values (with counts) of a category field for the value picker; only for fields
     * of datasets the user may use, and only from records they may see.
     */
    public function fieldValues(string $dataset, string $field, string $search = ''): array
    {
        $this->skipRender();
        $ds = app(DatasetRegistry::class)->find($dataset);

        if (! $ds || $ds->field($field)?->type !== Field::TYPE_DIMENSION) {
            return ['values' => [], 'more' => false, 'error' => __('railsky.pages.report_builder.unknown_dataset')];
        }

        try {
            return app(FieldValueService::class)->distinct($ds, $field, mb_substr(trim($search), 0, 100));
        } catch (\Throwable $e) {
            report($e);

            return ['values' => [], 'more' => false, 'error' => __('railsky.pages.report_builder.run_failed')];
        }
    }

    public function saveReport(array $payload): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        $dataset = app(DatasetRegistry::class)->find((string) ($payload['dataset'] ?? ''));
        $chartType = $payload['chart_type'] ?? 'table';

        if ($name === '' || mb_strlen($name) > 255 || ! $dataset || ! in_array($chartType, SavedReport::CHART_TYPES, true)) {
            return ['error' => __('railsky.pages.report_builder.save_invalid')];
        }

        try {
            // Store the validated, normalized definition — never the raw client payload.
            $definition = app(ReportDefinitionValidator::class)->validate((array) ($payload['definition'] ?? []), $dataset);
        } catch (ValidationException $e) {
            return ['error' => collect($e->errors())->flatten()->first()];
        }

        $report = ! empty($payload['id'])
            ? SavedReport::query()->where('user_id', auth()->id())->find($payload['id'])
            : null;

        $attributes = ['name' => $name, 'dataset' => $dataset->key, 'definition' => $definition, 'chart_type' => $chartType];
        if ($report) {
            $report->update($attributes);
        } else {
            $report = SavedReport::create($attributes + ['user_id' => auth()->id()]);
        }

        $this->reportId = $report->id;

        Notification::make()->title(__('railsky.pages.report_builder.saved'))->success()->send();

        return ['id' => $report->id];
    }

    /** @return list<string> */
    public function roles(): array
    {
        return Role::query()->orderBy('name')->pluck('name')->all();
    }

    /** Owner only. Sharing never widens data access: viewers run the report with their own permissions. */
    public function shareReport(int $id, string $visibility, array $roles = []): array
    {
        $report = SavedReport::query()->where('user_id', auth()->id())->find($id);

        if (! $report || ! in_array($visibility, SavedReport::VISIBILITIES, true)) {
            return ['error' => __('railsky.pages.report_builder.share_invalid')];
        }

        $roles = array_values(array_unique(array_filter($roles, 'is_string')));

        if ($visibility === 'roles') {
            $roles = array_values(array_intersect($roles, $this->roles()));

            if ($roles === []) {
                return ['error' => __('railsky.pages.report_builder.share_roles_required')];
            }
        }

        $report->update([
            'visibility' => $visibility,
            'shared_roles' => $visibility === 'roles' ? $roles : null,
        ]);

        Notification::make()->title(__('railsky.pages.report_builder.share_saved'))->success()->send();

        return ['ok' => true];
    }

    /**
     * Pin a visible report to the given module dashboards (replaces its current pins).
     * Only dashboards the user can use are accepted; each holds at most SavedReport::MAX_PINS.
     */
    public function setPins(int $id, array $dashboards): array
    {
        $user = auth()->user();
        $report = SavedReport::query()->visibleTo($user)->find($id);

        if (! $report) {
            return ['error' => __('railsky.pages.report_builder.share_invalid')];
        }

        $wanted = array_values(array_intersect(DashboardTargets::available($user), array_filter($dashboards, 'is_string')));
        $table = DB::table('saved_report_pins');

        foreach ($wanted as $dashboard) {
            $others = (clone $table)->where('user_id', $user->id)->where('dashboard', $dashboard)->where('saved_report_id', '!=', $id)->count();

            if ($others >= SavedReport::MAX_PINS) {
                return ['error' => __('railsky.pages.report_builder.pin_limit', ['max' => SavedReport::MAX_PINS, 'dashboard' => __('railsky.navigation.modules.'.$dashboard)])];
            }
        }

        DB::transaction(function () use ($user, $id, $wanted) {
            DB::table('saved_report_pins')->where('user_id', $user->id)->where('saved_report_id', $id)->whereNotIn('dashboard', $wanted ?: [''])->delete();

            foreach ($wanted as $dashboard) {
                $exists = DB::table('saved_report_pins')->where(['user_id' => $user->id, 'saved_report_id' => $id, 'dashboard' => $dashboard])->exists();

                if (! $exists) {
                    $next = (int) DB::table('saved_report_pins')->where('user_id', $user->id)->where('dashboard', $dashboard)->max('sort_order') + 1;
                    DB::table('saved_report_pins')->insert(['user_id' => $user->id, 'saved_report_id' => $id, 'dashboard' => $dashboard, 'sort_order' => $next, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });

        Notification::make()->title(__('railsky.pages.report_builder.pin_saved'))->success()->send();

        return ['ok' => true];
    }

    /** @return array<int, list<string>> report id => dashboards the current user pinned it to */
    public function pinsByReport(): array
    {
        return DB::table('saved_report_pins')->where('user_id', auth()->id())->orderBy('sort_order')->get(['saved_report_id', 'dashboard'])
            ->groupBy('saved_report_id')->map(fn ($rows) => $rows->pluck('dashboard')->all())->all();
    }

    /** @return list<string> dashboards the user may pin to */
    public function pinTargets(): array
    {
        return DashboardTargets::available(auth()->user());
    }

    public function deleteReport(int $id): void
    {
        SavedReport::query()->where('user_id', auth()->id())->whereKey($id)->delete();

        if ($this->reportId === $id) {
            $this->reportId = null;
        }
    }
}
