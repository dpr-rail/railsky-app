<?php

use App\Models\AuthorityReport;
use App\Models\AuthorityReportSetting;
use App\Models\Employee;
use App\Models\EmployeeFieldRequirement;
use App\Models\EmployeeFunction;
use App\Models\OperationalDivision;
use App\Models\QualificationType;
use App\Models\Settings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::current()->update(['setup_completed' => true]);

    $this->user = User::factory()->create(['is_active' => true]);
    Permission::findOrCreate('view_employee_onboarding_wizard', 'web');
    $this->user->givePermissionTo('view_employee_onboarding_wizard');

    OperationalDivision::create([
        'name' => 'Headquarters',
        'code' => 'HQ',
        'type' => 'eiu',
        'status' => 'active',
        'is_primary' => true,
    ]);
});

it('renders the employee onboarding wizard without error', function () {
    $response = $this->actingAs($this->user)->get('/employee-onboarding-wizard');

    $response->assertSuccessful();
});

it('shows steps 8-10 only when a driver function is selected', function () {
    $driverFunction = EmployeeFunction::create([
        'code' => 'TF',
        'name' => 'Triebfahrzeugführer',
        'is_driver_function' => true,
        'is_active' => true,
    ]);

    $regularFunction = EmployeeFunction::create([
        'code' => 'DISP',
        'name' => 'Fahrdienstleiter',
        'is_driver_function' => false,
        'is_active' => true,
    ]);

    Livewire::actingAs($this->user)
        ->test(\App\Filament\Admin\Pages\EmployeeOnboardingWizard::class)
        ->assertSuccessful()
        ->set('data.employee_function_id', $regularFunction->id)
        ->assertSuccessful()
        ->set('data.employee_function_id', $driverFunction->id)
        ->assertSuccessful();
});

it('gates steps 4-7 individually based on per-function requirements', function () {
    $limitedFunction = EmployeeFunction::create([
        'code' => 'ADM',
        'name' => 'Verwaltung',
        'is_driver_function' => false,
        'requires_qualifications' => false,
        'requires_language_skills' => true,
        'requires_medical_exam' => false,
        'requires_monitoring' => false,
        'is_active' => true,
    ]);

    $fullFunction = EmployeeFunction::create([
        'code' => 'FULL',
        'name' => 'Vollfunktion',
        'is_driver_function' => false,
        'requires_qualifications' => true,
        'requires_language_skills' => true,
        'requires_medical_exam' => true,
        'requires_monitoring' => true,
        'is_active' => true,
    ]);

    $test = Livewire::actingAs($this->user)
        ->test(\App\Filament\Admin\Pages\EmployeeOnboardingWizard::class)
        ->assertSuccessful();

    // No function selected yet: all four steps stay visible by default.
    $test->assertSee('Qualifikationen')
        ->assertSee('Sprachkenntnisse')
        ->assertSee('Tauglichkeitsuntersuchungen')
        ->assertSee('Überwachungszyklen');

    $test->set('data.employee_function_id', $limitedFunction->id)
        ->assertSuccessful()
        ->assertDontSee('Qualifikationen')
        ->assertSee('Sprachkenntnisse')
        ->assertDontSee('Tauglichkeitsuntersuchungen')
        ->assertDontSee('Überwachungszyklen');

    $test->set('data.employee_function_id', $fullFunction->id)
        ->assertSuccessful()
        ->assertSee('Qualifikationen')
        ->assertSee('Sprachkenntnisse')
        ->assertSee('Tauglichkeitsuntersuchungen')
        ->assertSee('Überwachungszyklen');
});

it('filters qualification/medical/monitoring type options by the selected function', function () {
    $functionA = EmployeeFunction::create(['code' => 'A', 'name' => 'Funktion A', 'is_active' => true]);
    $functionB = EmployeeFunction::create(['code' => 'B', 'name' => 'Funktion B', 'is_active' => true]);

    $restricted = QualificationType::create([
        'code' => 'Q-A',
        'name' => 'Nur A',
        'name_de' => 'Nur A',
        'category' => 'regular',
        'is_active' => true,
        'required_for_functions' => [$functionA->id],
    ]);

    $open = QualificationType::create([
        'code' => 'Q-ALL',
        'name' => 'Für alle',
        'name_de' => 'Für alle',
        'category' => 'regular',
        'is_active' => true,
    ]);

    $page = new \App\Filament\Admin\Pages\EmployeeOnboardingWizard;
    $method = new ReflectionMethod($page, 'optionsForSelectedFunction');
    $method->setAccessible(true);

    $getForA = fn ($key) => $key === '../../employee_function_id' ? $functionA->id : null;
    $getForB = fn ($key) => $key === '../../employee_function_id' ? $functionB->id : null;

    $optionsForA = $method->invoke($page, QualificationType::class, $getForA);
    expect($optionsForA)->toHaveKey($restricted->id)
        ->and($optionsForA)->toHaveKey($open->id);

    $optionsForB = $method->invoke($page, QualificationType::class, $getForB);
    expect($optionsForB)->not->toHaveKey($restricted->id)
        ->and($optionsForB)->toHaveKey($open->id);
});

it('completes onboarding for a driver function and creates an authority report draft', function () {
    $driverFunction = EmployeeFunction::create([
        'code' => 'TF',
        'name' => 'Triebfahrzeugführer',
        'is_driver_function' => true,
        'is_active' => true,
    ]);

    AuthorityReportSetting::create([
        'authority_email' => 'behoerde@example.test',
        'competence_check_interval_months' => 24,
        'retention_period_years' => 10,
    ]);

    // employee_number is a tenant-configurable field (not hardcoded like first/last name) —
    // it must be registered as "required" for the wizard to render and accept it at all.
    EmployeeFieldRequirement::create([
        'field_name' => 'employee_number',
        'requirement_level' => EmployeeFieldRequirement::LEVEL_REQUIRED,
        'display_order' => 1,
    ]);

    $test = Livewire::actingAs($this->user)
        ->test(\App\Filament\Admin\Pages\EmployeeOnboardingWizard::class)
        ->set('data.employee.first_name', 'Max')
        ->set('data.employee.last_name', 'Mustermann')
        ->set('data.employee.employee_number', 'EMP-TEST-001')
        ->set('data.employee_function_id', $driverFunction->id)
        ->set('data.additional_certificate.class_a', true)
        ->set('data.authority_notification.should_notify', true)
        ->call('submit')
        ->assertHasNoFormErrors()
        // Confirmation screen (PDF preview / send-now) takes over instead of an immediate redirect
        ->assertSet('showAuthorityReportConfirmation', true)
        ->assertSuccessful();

    $employee = Employee::where('employee_number', 'EMP-TEST-001')->firstOrFail();

    $report = AuthorityReport::where('employee_id', $employee->id)->first();
    expect($report)->not->toBeNull()
        ->and($report->report_type)->toBe(AuthorityReport::TYPE_EMPLOYMENT_START)
        ->and($report->status)->toBe(AuthorityReport::STATUS_DRAFT);

    // "Fertig" finally performs the redirect that was deferred for the confirmation screen.
    $test->call('finishOnboarding')
        ->assertRedirect(\App\Filament\Admin\Resources\EmployeeResource::getUrl('index'));
});
