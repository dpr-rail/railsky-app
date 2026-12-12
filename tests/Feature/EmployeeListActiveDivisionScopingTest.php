<?php

use App\Filament\Admin\Resources\AuthorityReportResource;
use App\Filament\Admin\Resources\EmployeeResource;
use App\Filament\Admin\Resources\EmployeeResource\Pages\ListEmployees;
use App\Filament\Admin\Resources\MedicalExaminationResource\Pages\ListMedicalExaminations;
use App\Filament\Admin\Widgets\PersonnelStatsWidget;
use App\Models\AuthorityReport;
use App\Models\Employee;
use App\Models\InstalledModule;
use App\Models\MedicalExamination;
use App\Models\MedicalExaminationType;
use App\Models\OperationalDivision;
use App\Models\Settings;
use App\Models\User;
use App\Services\OperationalDivisionAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::current()->update(['setup_completed' => true]);

    $this->user = User::factory()->create(['is_active' => true]);
    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo('view_employee');
    Role::findOrCreate('admin', 'web');
    $this->user->assignRole('admin');

    InstalledModule::create([
        'code' => 'personal_management',
        'name' => 'Personalmanagement',
        'item_type' => InstalledModule::TYPE_MODULE,
        'is_enabled' => true,
    ]);
});

it('scopes the employees table to the active division picked via the topbar switcher', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB', 'type' => 'eiu', 'status' => 'active']);

    $empA = Employee::factory()->create(['operational_division_id' => $divA->id]);
    $empB = Employee::factory()->create(['operational_division_id' => $divB->id]);

    $this->actingAs($this->user);
    app(OperationalDivisionAccessService::class)->setActiveDivision($divB);

    $component = Livewire::test(ListEmployees::class)
        ->assertSuccessful();

    $records = $component->instance()->getTable()->getRecords();

    expect($records->pluck('id')->all())->toBe([$empB->id]);
});

it('still resolves an individual employee record outside the active division (view/overview links keep working)', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB', 'type' => 'eiu', 'status' => 'active']);

    $empA = Employee::factory()->create(['operational_division_id' => $divA->id]);

    $this->actingAs($this->user);
    app(OperationalDivisionAccessService::class)->setActiveDivision($divB);

    $response = $this->get(EmployeeResource::getUrl('overview', ['record' => $empA]));

    $response->assertSuccessful();
});

it('scopes a related personnel resource (through the employee relation) to the active division', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA2', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB2', 'type' => 'eiu', 'status' => 'active']);

    $empA = Employee::factory()->create(['operational_division_id' => $divA->id]);
    $empB = Employee::factory()->create(['operational_division_id' => $divB->id]);

    $examType = MedicalExaminationType::create([
        'code' => 'ADS-1', 'name' => 'Standard', 'type' => 'medical',
        'validity_months' => 12, 'renewal_reminder_days' => 30, 'is_active' => true,
    ]);

    $examA = MedicalExamination::create([
        'employee_id' => $empA->id, 'medical_examination_type_id' => $examType->id,
        'examination_date' => now(), 'next_examination_date' => now()->addYear(), 'result' => 'fit',
    ]);
    $examB = MedicalExamination::create([
        'employee_id' => $empB->id, 'medical_examination_type_id' => $examType->id,
        'examination_date' => now(), 'next_examination_date' => now()->addYear(), 'result' => 'fit',
    ]);

    Permission::findOrCreate('view_medical_examination', 'web');
    $this->user->givePermissionTo('view_medical_examination');

    $this->actingAs($this->user);
    app(OperationalDivisionAccessService::class)->setActiveDivision($divA);

    $component = Livewire::test(ListMedicalExaminations::class)
        ->assertSuccessful();

    $records = $component->instance()->getTable()->getRecords();

    expect($records->pluck('id')->all())->toBe([$examA->id]);
});

it('scopes the AuthorityReportResource navigation badge to the active division', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA3', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB3', 'type' => 'eiu', 'status' => 'active']);

    $empA = Employee::factory()->create(['operational_division_id' => $divA->id]);
    $empB = Employee::factory()->create(['operational_division_id' => $divB->id]);

    AuthorityReport::create([
        'employee_id' => $empA->id, 'report_type' => 'employment_start',
        'status' => AuthorityReport::STATUS_DRAFT, 'thread_id' => (string) Str::uuid(),
    ]);
    AuthorityReport::create([
        'employee_id' => $empB->id, 'report_type' => 'employment_start',
        'status' => AuthorityReport::STATUS_DRAFT, 'thread_id' => (string) Str::uuid(),
    ]);

    Permission::findOrCreate('view_authority_report', 'web');
    $this->user->givePermissionTo('view_authority_report');

    $this->actingAs($this->user);
    app(OperationalDivisionAccessService::class)->setActiveDivision($divA);

    expect(AuthorityReportResource::getNavigationBadge())->toBe('1');
});

it('shows all accessible divisions by default and only narrows after an explicit choice', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA4', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB4', 'type' => 'eiu', 'status' => 'active']);

    $empA = Employee::factory()->create(['operational_division_id' => $divA->id]);
    $empB = Employee::factory()->create(['operational_division_id' => $divB->id]);
    $both = collect([$empA->id, $empB->id])->sort()->values()->all();
    $ids = fn () => Livewire::test(ListEmployees::class)->assertSuccessful()
        ->instance()->getTable()->getRecords()->pluck('id')->sort()->values()->all();

    $this->actingAs($this->user);
    $service = app(OperationalDivisionAccessService::class);

    // Default: nothing is selected automatically, so no hidden selection can empty the list.
    expect($service->getActiveDivision())->toBeNull()
        ->and($service->isAllDivisionsSelected())->toBeFalse()
        ->and($ids())->toBe($both);

    // An explicit choice narrows the view ...
    $service->setActiveDivision($divA);
    expect($service->getActiveDivision()->id)->toBe($divA->id)
        ->and($ids())->toBe([$empA->id]);

    // ... and "Alle Betriebsteile" goes back to everything accessible.
    $service->selectAllDivisions();
    expect($service->isAllDivisionsSelected())->toBeTrue()
        ->and($service->getActiveDivision())->toBeNull()
        ->and($ids())->toBe($both);
});

it('limits a user without admin rights to their own divisions, also in the "all" view', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA6', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB6', 'type' => 'eiu', 'status' => 'active']);
    $empA = Employee::factory()->create(['operational_division_id' => $divA->id]);
    Employee::factory()->create(['operational_division_id' => $divB->id]);

    $limited = User::factory()->create(['is_active' => true]);
    $divA->users()->attach($limited->id);

    $this->actingAs($limited);
    $service = app(OperationalDivisionAccessService::class);
    $service->selectAllDivisions(); // "all" must mean all *accessible* divisions, never every division

    expect($service->scopeDivisionIds())->toBe([$divA->id])
        ->and($service->scopeQuery(Employee::query(), 'operational_division_id')->pluck('id')->all())->toBe([$empA->id]);

    // A division the user has no access to cannot be selected explicitly either.
    expect($service->setActiveDivision($divB))->toBeFalse()
        ->and($service->scopeDivisionIds())->toBe([$divA->id]);

    // Admins stay unrestricted.
    $this->actingAs($this->user);
    expect($service->scopeDivisionIds())->toBeNull();
});

it('counts the dashboard figures over the same divisions as the list', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA7', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB7', 'type' => 'eiu', 'status' => 'active']);
    Employee::factory()->count(2)->create(['operational_division_id' => $divA->id, 'status' => 'active']);
    Employee::factory()->count(3)->create(['operational_division_id' => $divB->id, 'status' => 'active']);

    $stat = function () {
        $widget = new PersonnelStatsWidget;
        $method = new ReflectionMethod($widget, 'getStats');

        return (int) $method->invoke($widget)[0]->getValue();
    };

    $this->actingAs($this->user);
    expect($stat())->toBe(5);                                                        // admin, default: everything

    app(OperationalDivisionAccessService::class)->setActiveDivision($divB);
    expect($stat())->toBe(3);                                                        // explicit narrowing applies to the figures too

    $limited = User::factory()->create(['is_active' => true]);
    $divA->users()->attach($limited->id);
    $this->actingAs($limited);
    app(OperationalDivisionAccessService::class)->clearActiveDivision();
    app(OperationalDivisionAccessService::class)->clearUserCache($limited);
    expect($stat())->toBe(2);                                                        // limited user: only their division
});

it('hides the "Alle Betriebsteile" switch when the user only has access to a single division', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA5', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);

    $this->actingAs($this->user);

    $response = $this->get(EmployeeResource::getUrl('index'));

    $response->assertSuccessful();
    $response->assertDontSee(__('railsky.navigation.all_divisions'));
});
