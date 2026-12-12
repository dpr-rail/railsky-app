<?php

use App\Filament\Admin\Pages\ReportBuilder;
use App\Models\Employee;
use App\Models\InstalledModule;
use App\Models\OperationalDivision;
use App\Models\SavedReport;
use App\Models\Settings;
use App\Models\User;
use App\Services\ModuleAccessService;
use App\Services\OperationalDivisionAccessService;
use Filament\Facades\Filament;
use Filament\Support\Enums\Width;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function reportUser(array $permissions = ['view_report_builder', 'view_employee']): User
{
    $user = User::factory()->create(['is_active' => true]);

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);
    }

    return $user;
}

beforeEach(function () {
    Settings::current()->update(['setup_completed' => true]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    foreach ([['personal_management', InstalledModule::TYPE_MODULE], ['report_builder', InstalledModule::TYPE_MODULE]] as [$code, $type]) {
        InstalledModule::create(['code' => $code, 'name' => $code, 'item_type' => $type, 'is_enabled' => true]);
    }
    app(ModuleAccessService::class)->clearCache();

    $this->user = reportUser();
    $this->actingAs($this->user);
});

it('renders for a permitted user and offers datasets', function () {
    Livewire::test(ReportBuilder::class)->assertSuccessful()->assertSee('Employee');
});

it('is blocked while the report_builder feature is disabled', function () {
    InstalledModule::where('code', 'report_builder')->update(['is_enabled' => false]);
    app(ModuleAccessService::class)->clearCache();

    expect(ReportBuilder::canAccess())->toBeFalse()
        ->and(ReportBuilder::shouldRegisterNavigation())->toBeFalse();
});

it('is blocked without the view permission', function () {
    $this->actingAs(reportUser(['view_employee']));

    expect(ReportBuilder::canAccess())->toBeFalse();
});

it('runs a definition and returns a pivot result', function () {
    Role::findOrCreate('admin', 'web');
    $this->user->assignRole('admin');
    $div = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    Employee::factory()->count(2)->create(['operational_division_id' => $div->id]);
    app(OperationalDivisionAccessService::class)->setActiveDivision($div);

    $res = Livewire::test(ReportBuilder::class)
        ->instance()
        ->run('employee', ['rows' => [['field' => 'operationalDivision.name']], 'values' => [['agg' => 'count']]]);

    expect($res)->toHaveKey('result')
        ->and($res['result']['rows'][0]['keys'])->toBe(['Div A'])
        ->and($res['result']['grand_total'][0])->toBe(2);
});

it('returns an error instead of throwing for forbidden fields and datasets', function () {
    $page = Livewire::test(ReportBuilder::class)->instance();

    expect($page->run('employee', ['rows' => [['field' => 'iban']]]))->toHaveKey('error')
        ->and($page->run('does_not_exist', []))->toHaveKey('error');
});

it('saves a normalized report and only lets the owner update it', function () {
    $component = Livewire::test(ReportBuilder::class);

    $saved = $component->instance()->saveReport([
        'name' => 'Staff by status',
        'dataset' => 'employee',
        'chart_type' => 'bar',
        'definition' => ['rows' => [['field' => 'status']], 'values' => [['agg' => 'count']], 'evil' => 'x'],
    ]);

    $report = SavedReport::findOrFail($saved['id']);
    expect($report->user_id)->toBe($this->user->id)
        ->and($report->definition)->not->toHaveKey('evil')
        ->and($report->definition['rows'][0]['field'])->toBe('status');

    // Another user cannot overwrite it by passing its id; a new report is created instead.
    $other = reportUser();
    $this->actingAs($other);
    $copy = Livewire::test(ReportBuilder::class)->instance()->saveReport([
        'id' => $report->id, 'name' => 'Hijack', 'dataset' => 'employee', 'chart_type' => 'bar',
        'definition' => ['values' => [['agg' => 'count']]],
    ]);

    expect($copy['id'])->not->toBe($report->id)
        ->and($report->fresh()->name)->toBe('Staff by status');
});

it('rejects invalid saves', function () {
    $page = Livewire::test(ReportBuilder::class)->instance();

    expect($page->saveReport(['name' => '', 'dataset' => 'employee', 'chart_type' => 'bar', 'definition' => []]))->toHaveKey('error')
        ->and($page->saveReport(['name' => 'x', 'dataset' => 'employee', 'chart_type' => 'nope', 'definition' => []]))->toHaveKey('error')
        ->and($page->saveReport(['name' => 'x', 'dataset' => 'employee', 'chart_type' => 'bar', 'definition' => ['rows' => [['field' => 'iban']]]]))->toHaveKey('error');

    expect(SavedReport::count())->toBe(0);
});

it('scopes saved reports by visibility', function () {
    $owner = $this->user;
    $reader = reportUser();
    Role::findOrCreate('planner', 'web');
    $reader->assignRole('planner');
    $outsider = reportUser();

    $make = fn (string $name, string $visibility, ?array $roles = null) => SavedReport::create([
        'user_id' => $owner->id, 'name' => $name, 'dataset' => 'employee', 'definition' => [],
        'visibility' => $visibility, 'shared_roles' => $roles,
    ]);
    $make('private', 'private');
    $make('everyone', 'all');
    $make('planners', 'roles', ['planner']);
    $make('nobody-role', 'roles', []);

    expect(SavedReport::visibleTo($owner)->pluck('name')->sort()->values()->all())->toBe(['everyone', 'nobody-role', 'planners', 'private'])
        ->and(SavedReport::visibleTo($reader)->pluck('name')->sort()->values()->all())->toBe(['everyone', 'planners'])
        ->and(SavedReport::visibleTo($outsider)->pluck('name')->all())->toBe(['everyone']);
});

it('opens another user\'s shared report as a copy and ignores invisible ones', function () {
    $owner = reportUser();
    $shared = SavedReport::create(['user_id' => $owner->id, 'name' => 'Shared', 'dataset' => 'employee', 'definition' => [], 'visibility' => 'all']);
    $private = SavedReport::create(['user_id' => $owner->id, 'name' => 'Secret', 'dataset' => 'employee', 'definition' => [], 'visibility' => 'private']);

    $page = Livewire::test(ReportBuilder::class, ['reportId' => $shared->id])->instance();
    expect($page->initial()['id'])->toBeNull()->and($page->initial()['name'])->toContain('Shared');

    $page = Livewire::test(ReportBuilder::class, ['reportId' => $private->id])->instance();
    expect($page->initial())->toBe([]);
});

it('lets only the owner delete', function () {
    $owner = reportUser();
    $report = SavedReport::create(['user_id' => $owner->id, 'name' => 'Mine', 'dataset' => 'employee', 'definition' => [], 'visibility' => 'all']);

    Livewire::test(ReportBuilder::class)->call('deleteReport', $report->id);
    expect(SavedReport::find($report->id))->not->toBeNull();

    $this->actingAs($owner);
    Livewire::test(ReportBuilder::class)->call('deleteReport', $report->id);
    expect(SavedReport::find($report->id))->toBeNull();
});

it('shares reports by role with validation and only for the owner', function () {
    Role::findOrCreate('planner', 'web');
    $report = SavedReport::create(['user_id' => $this->user->id, 'name' => 'R', 'dataset' => 'employee', 'definition' => []]);
    $page = Livewire::test(ReportBuilder::class)->instance();

    expect($page->shareReport($report->id, 'roles', []))->toHaveKey('error')                // needs a role
        ->and($page->shareReport($report->id, 'roles', ['ghost-role']))->toHaveKey('error') // unknown role dropped → empty
        ->and($page->shareReport($report->id, 'bogus', []))->toHaveKey('error');

    expect($page->shareReport($report->id, 'roles', ['planner', 'ghost-role']))->toBe(['ok' => true]);
    expect($report->fresh()->visibility)->toBe('roles')->and($report->fresh()->shared_roles)->toBe(['planner']);

    $page->shareReport($report->id, 'all', ['planner']);
    expect($report->fresh()->shared_roles)->toBeNull();

    // A non-owner cannot change sharing.
    $this->actingAs(reportUser());
    $res = Livewire::test(ReportBuilder::class)->instance()->shareReport($report->id, 'private', []);
    expect($res)->toHaveKey('error')->and($report->fresh()->visibility)->toBe('all');
});

it('pins a report to the chosen module dashboards and only to those available to the user', function () {
    $report = SavedReport::create(['user_id' => $this->user->id, 'name' => 'R', 'dataset' => 'employee', 'definition' => []]);
    $page = Livewire::test(ReportBuilder::class)->instance();

    // personnel + reports are available in this setup, infrastructure is not (module disabled)
    expect($page->pinTargets())->toBe(['personnel', 'reports']);

    $page->setPins($report->id, ['personnel', 'reports', 'infrastructure', 'bogus']);
    expect($page->pinsByReport()[$report->id])->toBe(['personnel', 'reports']);

    // setting replaces: dropping 'personnel' removes that pin only
    $page->setPins($report->id, ['reports']);
    expect($page->pinsByReport()[$report->id])->toBe(['reports']);

    $page->setPins($report->id, []);
    expect($page->pinsByReport())->toBe([]);
});

it('limits pins per dashboard, not overall', function () {
    $reports = collect(range(1, SavedReport::MAX_PINS + 1))->map(fn ($i) => SavedReport::create(['user_id' => $this->user->id, 'name' => "R$i", 'dataset' => 'employee', 'definition' => []]));
    $page = Livewire::test(ReportBuilder::class)->instance();

    foreach ($reports->take(SavedReport::MAX_PINS) as $report) {
        expect($page->setPins($report->id, ['personnel']))->toBe(['ok' => true]);
    }

    $last = $reports->last();
    expect($page->setPins($last->id, ['personnel']))->toHaveKey('error')       // personnel is full
        ->and($page->pinsByReport())->not->toHaveKey($last->id)
        ->and($page->setPins($last->id, ['reports']))->toBe(['ok' => true]);   // other dashboard still has room

    // Re-saving an already pinned report on a full dashboard is not blocked by its own pin.
    expect($page->setPins($reports->first()->id, ['personnel', 'reports']))->toBe(['ok' => true]);
});

it('cannot pin a report the user may not see', function () {
    $secret = SavedReport::create(['user_id' => reportUser()->id, 'name' => 'Secret', 'dataset' => 'employee', 'definition' => [], 'visibility' => 'private']);
    $page = Livewire::test(ReportBuilder::class)->instance();

    expect($page->setPins($secret->id, ['personnel']))->toHaveKey('error')->and($page->pinsByReport())->toBe([]);
});

it('lives in its own Reports module: navigation only in that context, topbar entry for the module', function () {
    session(['module_context' => 'personnel']);
    expect(ReportBuilder::shouldRegisterNavigation())->toBeFalse();

    session(['module_context' => 'reports']);
    expect(ReportBuilder::shouldRegisterNavigation())->toBeTrue();

    $html = view('filament.components.topbar-actions')->render();
    expect($html)->toContain('value="reports"')->toContain(__('railsky.navigation.modules.reports'));
});

it('switches to the reports context via the switcher route and rejects unknown contexts', function () {
    $this->post(route('admin.switch-module'), ['module' => 'reports', 'redirect' => '/']);
    expect(session('module_context'))->toBe('reports');

    $this->post(route('admin.switch-module'), ['module' => 'hacker', 'redirect' => '/']);
    expect(session('module_context'))->toBe('reports');
});

it('defaults to the reports context when it is the only enabled module', function () {
    InstalledModule::where('code', 'personal_management')->update(['is_enabled' => false]);
    app(ModuleAccessService::class)->clearCache();
    session()->forget('module_context');

    expect(current_module_context())->toBe('reports');
});

it('uses the full page width', function () {
    expect(Livewire::test(ReportBuilder::class)->instance()->getMaxContentWidth())->toBe(Width::Full);
});
