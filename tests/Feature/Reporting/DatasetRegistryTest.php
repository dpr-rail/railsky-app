<?php

use App\Filament\Admin\Pages\ReportBuilder;
use App\Filament\Admin\Resources\EmployeeResource;
use App\Models\Employee;
use App\Models\InstalledModule;
use App\Models\OperationalDivision;
use App\Models\Settings;
use App\Models\User;
use App\Reporting\DatasetRegistry;
use App\Reporting\FieldValueService;
use App\Reporting\PivotService;
use App\Services\ModuleAccessService;
use App\Services\OperationalDivisionAccessService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::current()->update(['setup_completed' => true]);
    $this->user = User::factory()->create(['is_active' => true]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    InstalledModule::create([
        'code' => 'personal_management',
        'name' => 'Personalmanagement',
        'item_type' => InstalledModule::TYPE_MODULE,
        'is_enabled' => true,
    ]);
    app(ModuleAccessService::class)->clearCache();
});

it('offers a dataset only for resources the user may view', function () {
    $this->actingAs($this->user);
    expect(app(DatasetRegistry::class)->find('employee'))->toBeNull();

    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo('view_employee');
    $this->user->unsetRelation('permissions');

    expect(app(DatasetRegistry::class)->find('employee'))->not->toBeNull();
});

it('never exposes blocked columns and joins whitelisted relations', function () {
    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo('view_employee');
    $this->actingAs($this->user);

    $dataset = app(DatasetRegistry::class)->find('employee');
    $keys = $dataset->fields->keys();

    expect($keys)->toContain('last_name', 'status', 'weekly_hours', 'operationalDivision.name')
        ->not->toContain('iban', 'tax_id', 'social_security_number', 'deleted_at', 'id', 'metadata');
    expect($dataset->field('weekly_hours')->type)->toBe('measure');
});

it('hides datasets of disabled modules', function () {
    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo('view_employee');
    $this->actingAs($this->user);

    InstalledModule::where('code', 'personal_management')->update(['is_enabled' => false]);
    app(ModuleAccessService::class)->clearCache();

    expect(app(DatasetRegistry::class)->find('employee'))->toBeNull();
});

it('applies the active division scope and the joined relation', function () {
    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo('view_employee');
    Role::findOrCreate('admin', 'web');
    $this->user->assignRole('admin');
    $this->actingAs($this->user);

    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB', 'type' => 'eiu', 'status' => 'active']);
    Employee::factory()->count(2)->create(['operational_division_id' => $divA->id]);
    Employee::factory()->count(3)->create(['operational_division_id' => $divB->id]);

    $definition = [
        'rows' => [['field' => 'operationalDivision.name']],
        'values' => [['agg' => 'count']],
    ];

    app(OperationalDivisionAccessService::class)->setActiveDivision($divB);
    $dataset = app(DatasetRegistry::class)->find('employee');
    $result = app(PivotService::class)->run($dataset, $definition);

    expect($result['rows'])->toHaveCount(1)
        ->and($result['rows'][0]['keys'])->toBe(['Div B'])
        ->and($result['grand_total'][0])->toBe(3);

    app(OperationalDivisionAccessService::class)->selectAllDivisions();
    $result = app(PivotService::class)->run(app(DatasetRegistry::class)->find('employee'), $definition);

    expect($result['grand_total'][0])->toBe(5);
});

it('never offers security-internal datasets, even to a user who may view them', function () {
    foreach (['api_key', 'audit_log', 'email_log', 'security_event', 'role', 'permission', 'design_theme'] as $code) {
        Permission::findOrCreate("view_{$code}", 'web');
        $this->user->givePermissionTo("view_{$code}");
    }
    Role::findOrCreate('admin', 'web');
    $this->user->assignRole('admin');
    $this->actingAs($this->user);

    $keys = app(DatasetRegistry::class)->all()->keys();

    expect($keys)->not->toContain('api_key', 'audit_log', 'email_log', 'security_event', 'role', 'permission', 'design_theme');
});

it('discovers belongsTo relations automatically, across two levels, with grouped fields', function () {
    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo('view_employee');
    $this->actingAs($this->user);

    $dataset = app(DatasetRegistry::class)->find('employee');

    // 1st level (auto-discovered, not configured) and 2nd level
    expect($dataset->fields->keys())->toContain('operationalDivision.name', 'supervisor.last_name', 'supervisor.operationalDivision.name');
    expect($dataset->field('supervisor.operationalDivision.name')->group)->toBe('Supervisor › Operational Division');

    // Two relations to the same table get distinct aliases
    $aliases = collect($dataset->joins)->pluck('alias');
    expect($aliases->unique()->count())->toBe($aliases->count());

    // Blocked columns stay blocked on the joined side (supervisor is an Employee)
    expect($dataset->fields->keys())->not->toContain('supervisor.iban', 'supervisor.tax_id');

    // The blocked User model is never joined
    expect($dataset->fields->keys()->filter(fn ($k) => str_starts_with($k, 'user.')))->toBeEmpty();
});

it('combines tables: groups employees by supervisor and by supervisor division in one report', function () {
    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo('view_employee');
    Role::findOrCreate('admin', 'web');
    $this->user->assignRole('admin');
    $this->actingAs($this->user);

    $div = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $boss = Employee::factory()->create(['operational_division_id' => $div->id, 'last_name' => 'Boss']);
    Employee::factory()->count(2)->create(['operational_division_id' => $div->id, 'supervisor_id' => $boss->id]);
    Employee::factory()->create(['operational_division_id' => $div->id, 'supervisor_id' => null]);
    app(OperationalDivisionAccessService::class)->selectAllDivisions();

    $result = app(PivotService::class)->run(app(DatasetRegistry::class)->find('employee'), [
        'rows' => [['field' => 'supervisor.last_name'], ['field' => 'supervisor.operationalDivision.name']],
        'values' => [['agg' => 'count']],
    ]);

    $rows = collect($result['rows'])->mapWithKeys(fn ($r) => [implode('|', $r['keys']) => $r['total'][0]]);

    // Joined rows are not multiplied: 2 employees under Boss + the 2 without a (visible) supervisor path
    expect($rows['Boss|Div A'])->toBe(2)
        ->and($result['grand_total'][0])->toBe(4);
});

it('only joins related tables the user may open as a dataset themselves', function () {
    Permission::findOrCreate('view_qualification', 'web');
    $this->user->givePermissionTo('view_qualification');
    $this->actingAs($this->user);

    // Qualifications belong to an employee, but without view_employee the employee columns must not appear.
    $dataset = app(DatasetRegistry::class)->find('employee_qualification');
    expect($dataset)->not->toBeNull()
        ->and($dataset->fields->keys()->filter(fn ($k) => str_starts_with($k, 'employee.')))->toBeEmpty();

    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo('view_employee');
    $this->user->unsetRelation('permissions');
    app(DatasetRegistry::class)->forget();

    expect(app(DatasetRegistry::class)->find('employee_qualification')->fields->keys())->toContain('employee.last_name')
        ->not->toContain('employee.iban');
});

it('hides raw foreign keys that are replaced by joined fields, but keeps unjoinable ones', function () {
    Permission::findOrCreate('view_qualification', 'web');
    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo(['view_qualification', 'view_employee']);
    $this->actingAs($this->user);

    $keys = app(DatasetRegistry::class)->find('employee_qualification')->fields->keys();

    // employee_id is replaced by employee.* ; the nested supervisor_id by employee.supervisor.*
    expect($keys)->toContain('employee.last_name', 'employee.supervisor.last_name')
        ->not->toContain('employee_id', 'employee.supervisor_id');
});

it('lists category values only from records the user may see, and never for blocked fields', function () {
    Permission::findOrCreate('view_employee', 'web');
    Permission::findOrCreate('view_report_builder', 'web');
    $this->user->givePermissionTo(['view_employee', 'view_report_builder']);
    InstalledModule::updateOrCreate(['code' => 'report_builder'], ['name' => 'Reports', 'item_type' => InstalledModule::TYPE_MODULE, 'is_enabled' => true]);
    app(ModuleAccessService::class)->clearCache();

    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA9', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB9', 'type' => 'eiu', 'status' => 'active']);
    Employee::factory()->create(['operational_division_id' => $divA->id, 'department' => 'Operations']);
    Employee::factory()->create(['operational_division_id' => $divB->id, 'department' => 'Hidden unit']);
    $divA->users()->attach($this->user->id);

    $this->actingAs($this->user);
    app(OperationalDivisionAccessService::class)->selectAllDivisions();
    $service = app(FieldValueService::class);
    $dataset = app(DatasetRegistry::class)->find('employee');

    // only the user's own division contributes values — "all" never means every division
    expect(collect($service->distinct($dataset, 'department')['values'])->pluck('v')->all())->toBe(['Operations']);

    // the page endpoint refuses fields the registry does not expose or that are not categories
    $page = Livewire::test(ReportBuilder::class);
    expect($page->instance()->fieldValues('employee', 'iban'))->toHaveKey('error')            // blocked column
        ->and($page->instance()->fieldValues('employee', 'weekly_hours'))->toHaveKey('error') // number
        ->and($page->instance()->fieldValues('nope', 'status'))->toHaveKey('error');
});

it('names a data source like its resource, so the report builder speaks the language of the menu', function () {
    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo('view_employee');
    $this->actingAs($this->user);

    foreach (['de', 'en'] as $locale) {
        app()->setLocale($locale);
        app(DatasetRegistry::class)->forget();

        expect(app(DatasetRegistry::class)->find('employee')->label)->toBe(EmployeeResource::getPluralModelLabel());
    }
});
