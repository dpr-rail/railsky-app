<?php

use App\Filament\Admin\Widgets\SavedReportsWidget;
use App\Models\InstalledModule;
use App\Models\SavedReport;
use App\Models\Settings;
use App\Models\User;
use App\Services\ModuleAccessService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::current()->update(['setup_completed' => true]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    foreach ([['personal_management', InstalledModule::TYPE_MODULE], ['report_builder', InstalledModule::TYPE_MODULE]] as [$code, $type]) {
        InstalledModule::create(['code' => $code, 'name' => $code, 'item_type' => $type, 'is_enabled' => true]);
    }
    app(ModuleAccessService::class)->clearCache();

    foreach (['view_report_builder', 'view_employee'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }
    $this->user = User::factory()->create(['is_active' => true]);
    $this->user->givePermissionTo(['view_report_builder', 'view_employee']);
    $this->actingAs($this->user);
});

function pin(User $user, SavedReport $report, int $order = 1, string $dashboard = 'personnel'): void
{
    DB::table('saved_report_pins')->insert(['user_id' => $user->id, 'saved_report_id' => $report->id, 'dashboard' => $dashboard, 'sort_order' => $order, 'created_at' => now(), 'updated_at' => now()]);
}

function makeReport(User $owner, array $overrides = []): SavedReport
{
    return SavedReport::create($overrides + [
        'user_id' => $owner->id, 'name' => 'Staff', 'dataset' => 'employee', 'chart_type' => 'bar',
        'definition' => ['rows' => [['field' => 'status']], 'values' => [['agg' => 'count']]],
    ]);
}

it('is hidden without pins, and with the feature off', function () {
    expect(SavedReportsWidget::canView())->toBeFalse();

    pin($this->user, makeReport($this->user));
    expect(SavedReportsWidget::canView())->toBeTrue();

    InstalledModule::where('code', 'report_builder')->update(['is_enabled' => false]);
    app(ModuleAccessService::class)->clearCache();
    expect(SavedReportsWidget::canView())->toBeFalse();
});

it('is hidden without the report builder permission', function () {
    pin($this->user, makeReport($this->user));
    $this->actingAs(User::factory()->create(['is_active' => true]));

    expect(SavedReportsWidget::canView())->toBeFalse();
});

it('renders pinned reports in pin order with their results', function () {
    $second = makeReport($this->user, ['name' => 'Second', 'chart_type' => 'table']);
    $first = makeReport($this->user, ['name' => 'First']);
    pin($this->user, $second, 2);
    pin($this->user, $first, 1);

    $cards = Livewire::test(SavedReportsWidget::class)->assertSuccessful()->instance()->getCards();

    expect(collect($cards)->pluck('report.name')->all())->toBe(['First', 'Second'])
        ->and($cards[0]['error'])->toBeNull()
        ->and($cards[0]['result'])->toHaveKey('series');
});

it('drops pins of reports that are no longer visible to the viewer', function () {
    $owner = User::factory()->create(['is_active' => true]);
    $report = makeReport($owner, ['visibility' => 'all']);
    pin($this->user, $report);

    expect(Livewire::test(SavedReportsWidget::class)->instance()->getCards())->toHaveCount(1);

    $report->update(['visibility' => 'private']);
    expect(Livewire::test(SavedReportsWidget::class)->instance()->getCards())->toBe([]);
});

it('shows an error card instead of data when the viewer may not access the dataset', function () {
    $owner = User::factory()->create(['is_active' => true]);
    $owner->givePermissionTo('view_employee');
    $report = makeReport($owner, ['visibility' => 'all']);
    pin($this->user, $report);

    // The viewer loses the right to see employees; sharing must not bypass that.
    $this->user->revokePermissionTo('view_employee');
    $this->user->unsetRelation('permissions');
    $this->actingAs($this->user->fresh());

    $cards = Livewire::test(SavedReportsWidget::class)->instance()->getCards();

    expect($cards)->toHaveCount(1)
        ->and($cards[0]['result'])->toBeNull()
        ->and($cards[0]['error'])->toBe(__('railsky.pages.report_builder.unknown_dataset'));
});

it('shows an empty state inside the reports module even without pins', function () {
    session(['module_context' => 'reports']);
    expect(SavedReportsWidget::canView())->toBeTrue();

    Livewire::test(SavedReportsWidget::class)->assertSee(__('railsky.pages.report_builder.widget_empty'));
});

it('shows only the reports pinned to the dashboard of the current module', function () {
    $personnel = makeReport($this->user, ['name' => 'On personnel']);
    $reports = makeReport($this->user, ['name' => 'On reports']);
    pin($this->user, $personnel, 1, 'personnel');
    pin($this->user, $reports, 1, 'reports');

    session(['module_context' => 'personnel']);
    expect(collect(Livewire::test(SavedReportsWidget::class)->instance()->getCards())->pluck('report.name')->all())->toBe(['On personnel']);

    session(['module_context' => 'reports']);
    expect(collect(Livewire::test(SavedReportsWidget::class)->instance()->getCards())->pluck('report.name')->all())->toBe(['On reports']);
});

it('is hidden on a module dashboard without pins for it (outside the reports module)', function () {
    pin($this->user, makeReport($this->user), 1, 'reports');

    session(['module_context' => 'personnel']);
    expect(SavedReportsWidget::canView())->toBeFalse();

    session(['module_context' => 'reports']);
    expect(SavedReportsWidget::canView())->toBeTrue();
});

it('renders detail-list and time-series reports on the dashboard too', function () {
    $detail = makeReport($this->user, ['name' => 'Detail', 'chart_type' => 'table', 'definition' => ['mode' => 'detail', 'fields' => [['field' => 'last_name']], 'limit' => 5]]);
    $kpi = makeReport($this->user, ['name' => 'Kpi', 'chart_type' => 'kpi', 'definition' => ['mode' => 'kpi', 'value' => ['agg' => 'count']]]);
    pin($this->user, $detail, 1);
    pin($this->user, $kpi, 2);

    $widget = Livewire::test(SavedReportsWidget::class)->assertSuccessful();
    $cards = $widget->instance()->getCards();

    expect($cards[0]['result']['kind'])->toBe('detail')
        ->and($cards[1]['result']['kpi'])->toHaveKey('value')
        ->and($cards[1]['error'])->toBeNull();
});
