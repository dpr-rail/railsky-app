<?php

use App\Models\InstalledModule;
use App\Models\SavedReport;
use App\Models\Settings;
use App\Models\User;
use App\Reporting\DatasetRegistry;
use App\Reporting\ReportDefinitionValidator;
use App\Reporting\ReportEngine;
use App\Reporting\ReportTemplates;
use App\Services\ModuleAccessService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

function enableAllModules(): void
{
    foreach (['personal_management', 'infrastructure_module', 'report_builder'] as $code) {
        InstalledModule::updateOrCreate(['code' => $code], ['name' => $code, 'item_type' => InstalledModule::TYPE_MODULE, 'is_enabled' => true]);
    }
    // Several datasets belong to features (e.g. defects → inf_inspection_management); templates on them
    // are hidden while the feature is off, so tests that expect all templates enable them too.
    foreach (['training_management', 'inf_inspection_management', 'inf_level_crossing', 'inf_timetable_management'] as $code) {
        InstalledModule::updateOrCreate(['code' => $code], ['name' => $code, 'item_type' => InstalledModule::TYPE_FEATURE, 'is_enabled' => true]);
    }
    app(ModuleAccessService::class)->clearCache();
}

beforeEach(function () {
    Settings::current()->update(['setup_completed' => true]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    enableAllModules();
    $this->actingAs(User::factory()->create(['is_active' => true]));
});

function templatesFor(): Collection
{
    return ReportTemplates::availableTo(app(DatasetRegistry::class), app(ReportDefinitionValidator::class));
}

it('offers every shipped template to a user who may see all datasets', function () {
    Gate::before(fn () => true);

    $offered = templatesFor()->keys()->all();
    $missing = array_diff(array_keys(ReportTemplates::definitions()), $offered);

    // A non-empty list means a template references a dataset/field that no longer exists.
    expect($missing)->toBe([]);
});

it('runs every template against the real schema without errors', function () {
    Gate::before(fn () => true);

    foreach (templatesFor() as $key => $template) {
        $dataset = app(DatasetRegistry::class)->find($template['dataset']);
        $result = app(ReportEngine::class)->run($dataset, $template['definition']);

        expect($result['kind'])->toBeIn(['pivot', 'detail'], "template {$key}");
    }
});

it('uses chart types that fit the mode of each template', function () {
    foreach (ReportTemplates::definitions() as $key => $t) {
        $mode = $t['definition']['mode'] ?? 'pivot';

        if ($mode === 'detail') {
            expect($t['chart_type'])->toBe('table', $key);
        }

        expect(in_array($t['chart_type'], SavedReport::CHART_TYPES, true))->toBeTrue("{$key}: unknown chart type {$t['chart_type']}");
    }
});

it('translates every template name, description and series label in German and English', function () {
    foreach (['de', 'en'] as $locale) {
        app()->setLocale($locale);

        foreach (ReportTemplates::definitions() as $key => $t) {
            foreach (['name', 'description'] as $part) {
                $path = "railsky.report_templates.{$key}.{$part}";
                expect(__($path))->not->toBe($path)->and(__($path))->toBeString();
            }

            foreach (array_merge($t['definition']['series'] ?? [], $t['definition']['derived'] ?? []) as $item) {
                if (str_starts_with($item['label'] ?? '', 'lbl:')) {
                    $path = 'railsky.report_templates.labels.'.substr($item['label'], 4);
                    expect(__($path))->not->toBe($path);
                }
            }
        }
    }
});

it('resolves series labels into the active language', function () {
    Gate::before(fn () => true);
    app()->setLocale('en');

    $labels = collect(templatesFor()['defects_burn_up']['definition']['series'])->pluck('label')->all();

    expect($labels)->toBe(['Recorded', 'Resolved']);
});

it('hides templates whose dataset the user may not see or whose module is off', function () {
    // No permissions at all
    expect(templatesFor())->toBeEmpty();

    Gate::before(fn () => true);
    expect(templatesFor())->not->toBeEmpty();

    InstalledModule::where('code', 'infrastructure_module')->update(['is_enabled' => false]);
    app(ModuleAccessService::class)->clearCache();
    app(DatasetRegistry::class)->forget();

    $categories = templatesFor()->pluck('category')->unique()->values()->all();
    expect($categories)->toBe(['personnel']);
});

it('hides templates of a disabled feature but keeps the rest of the module', function () {
    Gate::before(fn () => true);
    InstalledModule::where('code', 'inf_inspection_management')->update(['is_enabled' => false]);
    app(ModuleAccessService::class)->clearCache();
    app(DatasetRegistry::class)->forget();

    $keys = templatesFor()->keys();

    expect($keys)->not->toContain('defects_burn_up', 'inspections_per_month')
        ->and($keys)->toContain('level_crossings_by_line', 'train_paths_by_operator');
});

it('ships a burn-up for monitoring events that covers all event types', function () {
    Gate::before(fn () => true);
    $template = templatesFor()['monitoring_events_burn_up'];

    // No filter on the event type: monitoring and training events count alike.
    expect($template['definition']['filters'] ?? [])->toBe([])
        ->and($template['mode'])->toBe('timeseries')
        // due (scope), planned so far (plan date) and completed, each as a running total
        ->and(collect($template['definition']['series'])->pluck('cumulative')->all())->toBe([true, true, true])
        ->and(collect($template['definition']['series'])->pluck('date_field')->all())->toBe(['due_date', 'planned_date', 'completed_at'])
        // "open" = due minus completed
        ->and($template['definition']['derived'][0]['minus'])->toBe([0, 2]);
});

it('labels the monitoring burn-up series in the active language', function () {
    Gate::before(fn () => true);
    app()->setLocale('en');
    $definition = templatesFor()['monitoring_events_burn_up']['definition'];

    // The cumulative maths itself (running totals, gap filling, derived series) is covered by ReportModesTest.
    expect(collect($definition['series'])->pluck('label')->all())->toBe(['Due', 'Planned', 'Completed'])
        ->and($definition['derived'][0]['label'])->toBe('Open');
});
