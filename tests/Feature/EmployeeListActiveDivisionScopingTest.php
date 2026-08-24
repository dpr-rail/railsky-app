<?php

use App\Models\Employee;
use App\Models\InstalledModule;
use App\Models\OperationalDivision;
use App\Models\Settings;
use App\Models\User;
use App\Services\OperationalDivisionAccessService;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    Settings::current()->update(['setup_completed' => true]);

    $this->user = User::factory()->create(['is_active' => true]);
    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo('view_employee');
    Role::findOrCreate('tenant_admin', 'web');
    $this->user->assignRole('tenant_admin');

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

    $component = Livewire::test(\App\Filament\Admin\Resources\EmployeeResource\Pages\ListEmployees::class)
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

    $response = $this->get(\App\Filament\Admin\Resources\EmployeeResource::getUrl('overview', ['record' => $empA]));

    $response->assertSuccessful();
});

it('scopes a related personnel resource (through the employee relation) to the active division', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA2', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB2', 'type' => 'eiu', 'status' => 'active']);

    $empA = Employee::factory()->create(['operational_division_id' => $divA->id]);
    $empB = Employee::factory()->create(['operational_division_id' => $divB->id]);

    $examType = \App\Models\MedicalExaminationType::create([
        'code' => 'ADS-1', 'name' => 'Standard', 'type' => 'medical',
        'validity_months' => 12, 'renewal_reminder_days' => 30, 'is_active' => true,
    ]);

    $examA = \App\Models\MedicalExamination::create([
        'employee_id' => $empA->id, 'medical_examination_type_id' => $examType->id,
        'examination_date' => now(), 'next_examination_date' => now()->addYear(), 'result' => 'fit',
    ]);
    $examB = \App\Models\MedicalExamination::create([
        'employee_id' => $empB->id, 'medical_examination_type_id' => $examType->id,
        'examination_date' => now(), 'next_examination_date' => now()->addYear(), 'result' => 'fit',
    ]);

    Permission::findOrCreate('view_medical_examination', 'web');
    $this->user->givePermissionTo('view_medical_examination');

    $this->actingAs($this->user);
    app(OperationalDivisionAccessService::class)->setActiveDivision($divA);

    $component = Livewire::test(\App\Filament\Admin\Resources\MedicalExaminationResource\Pages\ListMedicalExaminations::class)
        ->assertSuccessful();

    $records = $component->instance()->getTable()->getRecords();

    expect($records->pluck('id')->all())->toBe([$examA->id]);
});

it('scopes the AuthorityReportResource navigation badge to the active division', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA3', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB3', 'type' => 'eiu', 'status' => 'active']);

    $empA = Employee::factory()->create(['operational_division_id' => $divA->id]);
    $empB = Employee::factory()->create(['operational_division_id' => $divB->id]);

    \App\Models\AuthorityReport::create([
        'employee_id' => $empA->id, 'report_type' => 'employment_start',
        'status' => \App\Models\AuthorityReport::STATUS_DRAFT, 'thread_id' => (string) \Illuminate\Support\Str::uuid(),
    ]);
    \App\Models\AuthorityReport::create([
        'employee_id' => $empB->id, 'report_type' => 'employment_start',
        'status' => \App\Models\AuthorityReport::STATUS_DRAFT, 'thread_id' => (string) \Illuminate\Support\Str::uuid(),
    ]);

    Permission::findOrCreate('view_authority_report', 'web');
    $this->user->givePermissionTo('view_authority_report');

    $this->actingAs($this->user);
    app(OperationalDivisionAccessService::class)->setActiveDivision($divA);

    expect(\App\Filament\Admin\Resources\AuthorityReportResource::getNavigationBadge())->toBe('1');
});

it('lets a user with access to more than one division lift the active-division scope via "Alle Betriebsteile"', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA4', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);
    $divB = OperationalDivision::create(['name' => 'Div B', 'code' => 'DVB4', 'type' => 'eiu', 'status' => 'active']);

    $empA = Employee::factory()->create(['operational_division_id' => $divA->id]);
    $empB = Employee::factory()->create(['operational_division_id' => $divB->id]);

    $this->actingAs($this->user);
    $service = app(OperationalDivisionAccessService::class);

    // First visit auto-selects the first accessible division (existing behavior).
    expect($service->getActiveDivision()->id)->toBe($divA->id);
    expect($service->isAllDivisionsSelected())->toBeFalse();

    $component = Livewire::test(\App\Filament\Admin\Resources\EmployeeResource\Pages\ListEmployees::class)->assertSuccessful();
    expect($component->instance()->getTable()->getRecords()->pluck('id')->all())->toBe([$empA->id]);

    // Explicitly lifting the scope shows everyone and persists as "all", not
    // just reverting to the auto-selected first division on next read.
    $service->selectAllDivisions();

    expect($service->isAllDivisionsSelected())->toBeTrue();
    expect($service->getActiveDivision())->toBeNull();

    $component = Livewire::test(\App\Filament\Admin\Resources\EmployeeResource\Pages\ListEmployees::class)->assertSuccessful();
    expect($component->instance()->getTable()->getRecords()->pluck('id')->sort()->values()->all())
        ->toBe(collect([$empA->id, $empB->id])->sort()->values()->all());
});

it('hides the "Alle Betriebsteile" switch when the user only has access to a single division', function () {
    $divA = OperationalDivision::create(['name' => 'Div A', 'code' => 'DVA5', 'type' => 'eiu', 'status' => 'active', 'is_primary' => true]);

    $this->actingAs($this->user);

    $response = $this->get(\App\Filament\Admin\Resources\EmployeeResource::getUrl('index'));

    $response->assertSuccessful();
    $response->assertDontSee(__('railsky.navigation.all_divisions'));
});
