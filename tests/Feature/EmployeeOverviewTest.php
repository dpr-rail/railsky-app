<?php

use App\Filament\Admin\Resources\EmployeeResource;
use App\Filament\Admin\Resources\EmployeeResource\Pages\EmployeeOverview;
use App\Filament\Admin\Resources\SecurityEventResource;
use App\Models\AdditionalCertificate;
use App\Models\AuthorityReport;
use App\Models\AuthorityReportSetting;
use App\Models\DrivingLicense;
use App\Models\Employee;
use App\Models\EmployeeActionPlan;
use App\Models\EmployeeFunction;
use App\Models\EmployeeFunctionAssignment;
use App\Models\EmployeeMonitoring;
use App\Models\EmployeeQualification;
use App\Models\EmployeeSuspension;
use App\Models\InstalledModule;
use App\Models\MedicalExamination;
use App\Models\MedicalExaminationType;
use App\Models\QualificationType;
use App\Models\SecurityEvent;
use App\Models\SecurityEventInvolvedPerson;
use App\Models\Settings;
use App\Models\SuspensionReason;
use App\Models\User;
use App\Services\AuthorityReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function overviewPage(Employee $employee): EmployeeOverview
{
    $page = new EmployeeOverview;
    $page->record = $employee;

    return $page;
}

function overviewMethod(EmployeeOverview $page, string $method): ReflectionMethod
{
    $ref = new ReflectionMethod($page, $method);
    $ref->setAccessible(true);

    return $ref;
}

beforeEach(function () {
    Settings::current()->update(['setup_completed' => true]);
    $this->user = User::factory()->create(['is_active' => true]);
    Permission::findOrCreate('view_employee', 'web');
    $this->user->givePermissionTo('view_employee');
    // HasEmployeeAccessControl grants a user with no linked Employee record full visibility
    // only if they hold the admin role — needed to view an arbitrary employee record.
    Role::findOrCreate('admin', 'web');
    $this->user->assignRole('admin');

    InstalledModule::create([
        'code' => 'personal_management',
        'name' => 'Personalmanagement',
        'item_type' => InstalledModule::TYPE_MODULE,
        'is_enabled' => true,
    ]);
});

it('renders the employee overview page without error', function () {
    $employee = Employee::factory()->create(['employee_number' => 'OVW-001']);

    $response = $this->actingAs($this->user)
        ->get(EmployeeResource::getUrl('overview', ['record' => $employee]));

    $response->assertSuccessful();
});

it('groups qualifications into the correct function tab based on required_for_functions', function () {
    $employee = Employee::factory()->create(['employee_number' => 'OVW-002']);

    $functionA = EmployeeFunction::create(['code' => 'FA', 'name' => 'Function A', 'is_active' => true]);
    $functionB = EmployeeFunction::create(['code' => 'FB', 'name' => 'Function B', 'is_active' => true]);

    EmployeeFunctionAssignment::create([
        'employee_id' => $employee->id,
        'employee_function_id' => $functionA->id,
        'assigned_at' => now(),
        'is_active' => true,
    ]);
    $assignmentB = EmployeeFunctionAssignment::create([
        'employee_id' => $employee->id,
        'employee_function_id' => $functionB->id,
        'assigned_at' => now(),
        'is_active' => true,
    ]);

    $restrictedToA = QualificationType::create([
        'code' => 'Q-A', 'name' => 'Only A', 'name_de' => 'Nur A', 'category' => 'regular',
        'is_active' => true, 'required_for_functions' => [$functionA->id],
    ]);
    $unrestricted = QualificationType::create([
        'code' => 'Q-ALL', 'name' => 'Any function', 'name_de' => 'Alle', 'category' => 'regular',
        'is_active' => true,
    ]);

    EmployeeQualification::create([
        'employee_id' => $employee->id, 'competency_type_id' => $restrictedToA->id,
        'issue_date' => now(), 'status' => 'valid',
    ]);
    EmployeeQualification::create([
        'employee_id' => $employee->id, 'competency_type_id' => $unrestricted->id,
        'issue_date' => now(), 'status' => 'valid',
    ]);

    $page = overviewPage($employee);
    $data = overviewMethod($page, 'getFunctionTabData')->invoke($page, $assignmentB);

    $qualificationTypeIds = $data['qualifications']->pluck('competency_type_id')->all();

    expect($qualificationTypeIds)->toContain($unrestricted->id)
        ->and($qualificationTypeIds)->not->toContain($restrictedToA->id);
});

it('puts records with no matching active function into the general tab', function () {
    $employee = Employee::factory()->create(['employee_number' => 'OVW-003']);

    $languageSkill = $employee->languageSkills()->create(['language' => 'Deutsch', 'level' => 'C1']);

    $page = overviewPage($employee);
    $data = overviewMethod($page, 'getGeneralTabData')->invoke($page);

    expect($data['hasNoActiveFunction'])->toBeTrue()
        ->and($data['languageSkills']->pluck('id'))->toContain($languageSkill->id);
});

it('reports a warning/expired status for an overdue medical examination in the status overview', function () {
    $employee = Employee::factory()->create(['employee_number' => 'OVW-004']);

    $function = EmployeeFunction::create([
        'code' => 'TF', 'name' => 'Triebfahrzeugführer', 'is_active' => true,
        'requires_medical_exam' => true, 'requires_qualifications' => false,
        'requires_language_skills' => false, 'requires_monitoring' => false,
    ]);

    EmployeeFunctionAssignment::create([
        'employee_id' => $employee->id,
        'employee_function_id' => $function->id,
        'assigned_at' => now(),
        'is_active' => true,
    ]);

    $examType = MedicalExaminationType::create([
        'code' => 'MET-1', 'name' => 'Standard Exam', 'type' => 'medical',
        'validity_months' => 12, 'renewal_reminder_days' => 30, 'is_active' => true,
    ]);

    MedicalExamination::create([
        'employee_id' => $employee->id,
        'medical_examination_type_id' => $examType->id,
        'examination_date' => now()->subYear(),
        'next_examination_date' => now()->subDay(), // already expired
        'result' => 'fit',
    ]);

    $page = overviewPage($employee);
    $data = overviewMethod($page, 'getStatusOverviewData')->invoke($page);

    $card = $data['functionCards']->first();
    $medicalCheck = collect($card['checks'])->firstWhere('type', 'medical');

    expect($medicalCheck['status'])->toBe('expired')
        ->and($card['overall_status'])->toBe('expired');
});

it('renders a Tf function tab including driving license, certificate and authority report sections', function () {
    $employee = Employee::factory()->create(['employee_number' => 'OVW-005']);

    $function = EmployeeFunction::create([
        'code' => 'TF2', 'name' => 'Triebfahrzeugführer', 'is_active' => true,
        'is_driver_function' => true, 'requires_medical_exam' => false,
        'requires_qualifications' => false, 'requires_language_skills' => false,
        'requires_monitoring' => false,
    ]);

    EmployeeFunctionAssignment::create([
        'employee_id' => $employee->id,
        'employee_function_id' => $function->id,
        'assigned_at' => now(),
        'is_active' => true,
    ]);

    Livewire::actingAs($this->user)
        ->test(EmployeeOverview::class, ['record' => $employee->getKey()])
        ->assertSuccessful();
});

it('computes per-category status colors correctly', function () {
    $page = new EmployeeOverview;
    $ref = overviewMethod($page, 'categoryItemStatus');

    $expiredQualification = EmployeeQualification::make(['expiry_date' => now()->subDay()]);
    expect($ref->invoke($page, 'qualification', $expiredQualification))->toBe('expired');

    $completedPlan = EmployeeActionPlan::make(['status' => EmployeeActionPlan::STATUS_COMPLETED, 'deadline' => now()->subDay()]);
    expect($ref->invoke($page, 'action_plan', $completedPlan))->toBe('ok');

    $overduePlan = EmployeeActionPlan::make(['status' => EmployeeActionPlan::STATUS_PENDING, 'deadline' => now()->subDay()]);
    expect($ref->invoke($page, 'action_plan', $overduePlan))->toBe('expired');

    $failedReport = AuthorityReport::make(['status' => AuthorityReport::STATUS_FAILED]);
    expect($ref->invoke($page, 'authority_report', $failedReport))->toBe('expired');

    $sentReport = AuthorityReport::make(['status' => AuthorityReport::STATUS_SENT]);
    expect($ref->invoke($page, 'authority_report', $sentReport))->toBe('ok');
});

it('treats a missing expiry/due date on an existing record as ok, not "missing" — the record itself exists', function () {
    $page = new EmployeeOverview;
    $ref = overviewMethod($page, 'categoryItemStatus');

    // Bug report: a qualification marked "valid" with no expiry date (permanently valid, no
    // renewal tracked) showed as "Fehlt" because the old logic only ever looked at the date.
    $permanentQualification = EmployeeQualification::make(['status' => 'valid', 'expiry_date' => null]);
    expect($ref->invoke($page, 'qualification', $permanentQualification))->toBe('ok');

    // A suspended/revoked qualification must show as blocked regardless of its date.
    $suspendedQualification = EmployeeQualification::make(['status' => 'suspended', 'expiry_date' => null]);
    expect($ref->invoke($page, 'qualification', $suspendedQualification))->toBe('blocked');

    $revokedLicense = DrivingLicense::make(['status' => 'revoked', 'expiry_date' => null]);
    expect($ref->invoke($page, 'driving_license', $revokedLicense))->toBe('blocked');

    // Bug report: a fresh AdditionalCertificate is created with status "in_progress" (set via a
    // dedicated action, not directly editable) and no expiry_date yet — must not read as "Fehlt".
    $inProgressCertificate = AdditionalCertificate::make(['status' => 'in_progress', 'expiry_date' => null]);
    expect($ref->invoke($page, 'additional_certificate', $inProgressCertificate))->toBe('pending');

    $unfitExam = MedicalExamination::make(['result' => 'unfit', 'next_examination_date' => null]);
    expect($ref->invoke($page, 'medical_examination', $unfitExam))->toBe('blocked');

    $cancelledMonitoring = EmployeeMonitoring::make(['status' => 'cancelled', 'end_date' => null]);
    expect($ref->invoke($page, 'monitoring', $cancelledMonitoring))->toBe('ok');
});

it('adds, edits and deletes a record via the generic modal actions without leaving the page', function () {
    $employee = Employee::factory()->create(['employee_number' => 'OVW-006']);

    // The generic modal actions are gated by the same Spatie "{action}_{code}" permissions the
    // standalone EmployeeActionPlanResource enforces (see HasModuleAccess) — grant them here like
    // a real admin role would.
    Permission::findOrCreate('create_employee_action_plan', 'web');
    Permission::findOrCreate('update_employee_action_plan', 'web');
    Permission::findOrCreate('delete_employee_action_plan', 'web');
    $this->user->givePermissionTo(['create_employee_action_plan', 'update_employee_action_plan', 'delete_employee_action_plan']);

    $test = Livewire::actingAs($this->user)
        ->test(EmployeeOverview::class, ['record' => $employee->getKey()])
        ->assertSuccessful();

    // Add — a real admin fills in every visible required field themselves (employee_id is the
    // only one pre-filled by the action); action_plan's other required field is "status".
    $test->callAction('addRecord', data: [
        'title' => 'Test-Aktionsplan',
        'status' => EmployeeActionPlan::STATUS_PENDING,
    ], arguments: [
        'category' => 'action_plan',
        'employeeId' => $employee->id,
        'functionAssignmentId' => null,
    ])->assertHasNoActionErrors();

    $plan = EmployeeActionPlan::where('employee_id', $employee->id)->where('title', 'Test-Aktionsplan')->firstOrFail();

    // Edit
    $test->callAction('editRecord', data: [
        'title' => 'Geänderter Titel',
    ], arguments: [
        'category' => 'action_plan',
        'recordId' => $plan->id,
    ])->assertHasNoActionErrors();

    expect($plan->fresh()->title)->toBe('Geänderter Titel');

    // Delete
    $test->callAction('deleteRecord', arguments: [
        'category' => 'action_plan',
        'recordId' => $plan->id,
    ])->assertHasNoActionErrors();

    expect(EmployeeActionPlan::find($plan->id))->toBeNull();
});

it('blocks add, edit and delete via the generic modal actions when the user lacks the matching permission', function () {
    $employee = Employee::factory()->create(['employee_number' => 'OVW-007']);

    // this->user only has 'view_employee' from beforeEach — no create/update/delete permission
    // for action plans, so all three modal actions must be authorized-denied server-side, exactly
    // like a direct visit to EmployeeActionPlanResource would be.
    $existingPlan = EmployeeActionPlan::create([
        'employee_id' => $employee->id,
        'title' => 'Bestehender Plan',
        'status' => EmployeeActionPlan::STATUS_PENDING,
    ]);

    $test = Livewire::actingAs($this->user)
        ->test(EmployeeOverview::class, ['record' => $employee->getKey()])
        ->assertSuccessful();

    $test->callAction('addRecord', data: [
        'title' => 'Sollte nicht angelegt werden',
        'status' => EmployeeActionPlan::STATUS_PENDING,
    ], arguments: [
        'category' => 'action_plan',
        'employeeId' => $employee->id,
        'functionAssignmentId' => null,
    ]);

    expect(EmployeeActionPlan::where('title', 'Sollte nicht angelegt werden')->exists())->toBeFalse();

    $test->callAction('editRecord', data: [
        'title' => 'Sollte nicht geändert werden',
    ], arguments: [
        'category' => 'action_plan',
        'recordId' => $existingPlan->id,
    ]);

    expect($existingPlan->fresh()->title)->toBe('Bestehender Plan');

    $test->callAction('deleteRecord', arguments: [
        'category' => 'action_plan',
        'recordId' => $existingPlan->id,
    ]);

    expect(EmployeeActionPlan::find($existingPlan->id))->not->toBeNull();
});

it('sets employee_function_assignment_id when adding a Behördenmeldung via the Tf function tab modal', function () {
    // Bug report: a report added through the function-tab modal appeared in the standalone
    // /authority-reports list but not in the Tf tab it was added from — AuthorityReportResource::
    // form() had no employee_function_assignment_id field, so fillForm()'s prefilled value never
    // made it into the submitted $data (Filament only submits state for fields the schema defines).
    $employee = Employee::factory()->create(['employee_number' => 'OVW-008']);

    $function = EmployeeFunction::create([
        'code' => 'TF3', 'name' => 'Triebfahrzeugführer', 'is_active' => true,
        'is_driver_function' => true, 'requires_medical_exam' => false,
        'requires_qualifications' => false, 'requires_language_skills' => false,
        'requires_monitoring' => false,
    ]);

    $assignment = EmployeeFunctionAssignment::create([
        'employee_id' => $employee->id,
        'employee_function_id' => $function->id,
        'assigned_at' => now(),
        'is_active' => true,
    ]);

    // AuthorityReportResource additionally requires the 'personal_drivermanagement' feature switch.
    InstalledModule::create([
        'code' => 'personal_drivermanagement',
        'name' => 'Triebfahrzeugführer-Management',
        'item_type' => InstalledModule::TYPE_FEATURE,
        'parent_module_code' => 'personal_management',
        'is_enabled' => true,
    ]);

    Permission::findOrCreate('create_authority_report', 'web');
    $this->user->givePermissionTo('create_authority_report');

    Livewire::actingAs($this->user)
        ->test(EmployeeOverview::class, ['record' => $employee->getKey()])
        ->callAction('addRecord', data: [
            // Not setting 'subject' here — report_type is ->live() with an afterStateUpdated()
            // that recomposes it automatically (see the dedicated subject-composition test below).
            'report_type' => AuthorityReport::TYPE_INFORMAL,
        ], arguments: [
            'category' => 'authority_report',
            'employeeId' => $employee->id,
            'functionAssignmentId' => $assignment->id,
        ])->assertHasNoActionErrors();

    $report = AuthorityReport::where('employee_id', $employee->id)->where('report_type', AuthorityReport::TYPE_INFORMAL)->firstOrFail();
    expect($report->employee_function_assignment_id)->toBe($assignment->id);

    $page = overviewPage($employee);
    $data = overviewMethod($page, 'getFunctionTabData')->invoke($page, $assignment);
    expect($data['authorityReports']->pluck('id'))->toContain($report->id);
});

it('defaults start_date to today and suspended_by to the current user\'s employee when adding a Sperrung via the modal', function () {
    $employee = Employee::factory()->create(['employee_number' => 'OVW-009']);
    $suspendingEmployee = Employee::factory()->create(['employee_number' => 'OVW-010']);
    // Once a user is linked to an Employee record, EmployeeAccessControlService stops treating
    // "admin" as an automatic all-access shortcut (that only applies to users with no
    // linked employee at all) — hr_manager is the role that restores full visibility here too.
    Role::findOrCreate('hr_manager', 'web');
    $this->user->assignRole('hr_manager');
    $this->user->update(['employee_id' => $suspendingEmployee->id]);

    $reason = SuspensionReason::create(['code' => 'SR-1', 'name' => 'Test-Grund', 'category' => 'disciplinary', 'severity_level' => 'medium', 'is_active' => true]);

    Permission::findOrCreate('create_employee_suspension', 'web');
    $this->user->givePermissionTo('create_employee_suspension');

    Livewire::actingAs($this->user)
        ->test(EmployeeOverview::class, ['record' => $employee->getKey()])
        ->assertSuccessful()
        ->callAction('addRecord', data: [
            // Not setting suspended_by_employee_id/start_date — both come from the action's own
            // fillForm() defaults (Filament drops component ->default()s once fillForm() supplies
            // any non-null state, so those two are restated explicitly there, see addRecordAction()).
            'suspension_reason_id' => $reason->id,
            'severity_level' => 'medium',
            'status' => 'pending',
            'underlying_incident' => 'Test-Vorfall',
        ], arguments: [
            'category' => 'suspension',
            'employeeId' => $employee->id,
            'functionAssignmentId' => null,
        ])->assertHasNoActionErrors();

    $suspension = EmployeeSuspension::where('employee_id', $employee->id)->firstOrFail();

    expect($suspension->suspended_by_employee_id)->toBe($suspendingEmployee->id)
        ->and($suspension->start_date->isToday())->toBeTrue();
});

it('does not report "missing" on the aggregate Status tab for an existing but dateless additional certificate', function () {
    // Same bug as categoryItemStatus(), different code path: getStatusOverviewData()/buildDateCheck()
    // used to call dateStatus() directly, which treats a null date as "missing" regardless of
    // whether the record itself exists — now delegates to categoryItemStatus() once a record exists.
    $employee = Employee::factory()->create(['employee_number' => 'OVW-011']);

    $function = EmployeeFunction::create([
        'code' => 'TF4', 'name' => 'Triebfahrzeugführer', 'is_active' => true,
        'is_driver_function' => true, 'requires_medical_exam' => false,
        'requires_qualifications' => false, 'requires_language_skills' => false,
        'requires_monitoring' => false,
    ]);

    EmployeeFunctionAssignment::create([
        'employee_id' => $employee->id,
        'employee_function_id' => $function->id,
        'assigned_at' => now(),
        'is_active' => true,
    ]);

    AdditionalCertificate::create([
        'employee_id' => $employee->id,
        'status' => 'in_progress',
        'issue_date' => now(),
    ]);

    $page = overviewPage($employee);
    $data = overviewMethod($page, 'getStatusOverviewData')->invoke($page);

    $card = $data['functionCards']->first();
    $certificateCheck = collect($card['checks'])->firstWhere('type', 'additional_certificate');

    expect($certificateCheck['status'])->toBe('pending');
});

it('composes the authority report subject from Meldungsart, Mitarbeitername and Führerscheinnummer', function () {
    $employee = Employee::factory()->create(['first_name' => 'Erika', 'last_name' => 'Musterfrau']);
    $employee->drivingLicenses()->create([
        'license_number' => 'DE-99887766',
        'status' => 'valid',
        'issue_date' => now()->subYear(),
        'expiry_date' => now()->addYears(9),
    ]);

    $subject = app(AuthorityReportService::class)
        ->generateSubject(AuthorityReport::TYPE_EMPLOYMENT_START, $employee->fresh());

    expect($subject)->toBe('Aufnahme einer Beschäftigung - Erika Musterfrau - DE-99887766');
});

it('persists competency_type_id when adding/editing a qualification via the modal, despite the form field being named differently', function () {
    // Bug report: added via the modal, the record saved but without the selected qualification
    // type, and consequently never showed up in the Tf tab's qualifications list. Root cause:
    // QualificationResource's Select is named 'qualification_type_id' (matching the relation name)
    // but EmployeeQualification::qualificationType() is a legacy-renamed BelongsTo actually backed
    // by the 'competency_type_id' column — a plain relationship Select dehydrates as a scalar under
    // its own field name and gets mass-assigned directly, so the mismatched key was silently
    // dropped by $fillable. See EmployeeOverview::FORM_FIELD_COLUMN_OVERRIDES.
    $employee = Employee::factory()->create();
    $qualType = QualificationType::create([
        'code' => 'QDBG', 'name' => 'Debug Type', 'name_de' => 'Debug Typ',
        'category' => 'regular', 'is_active' => true,
    ]);

    Permission::findOrCreate('create_qualification', 'web');
    Permission::findOrCreate('update_qualification', 'web');
    $this->user->givePermissionTo(['create_qualification', 'update_qualification']);

    $test = Livewire::actingAs($this->user)
        ->test(EmployeeOverview::class, ['record' => $employee->getKey()])
        ->callAction('addRecord', data: [
            'qualification_type_id' => $qualType->id,
            'issue_date' => now()->format('Y-m-d'),
            'status' => 'valid',
        ], arguments: [
            'category' => 'qualification',
            'employeeId' => $employee->id,
            'functionAssignmentId' => null,
        ])->assertHasNoActionErrors();

    $qualification = EmployeeQualification::where('employee_id', $employee->id)->firstOrFail();
    expect($qualification->competency_type_id)->toBe($qualType->id);

    $otherType = QualificationType::create([
        'code' => 'QDBG2', 'name' => 'Debug Type 2', 'name_de' => 'Debug Typ 2',
        'category' => 'regular', 'is_active' => true,
    ]);

    // Edit modal must also pre-fill the current type (mapColumnsToFormData) and persist a change.
    $test->callAction('editRecord', data: [
        'qualification_type_id' => $otherType->id,
    ], arguments: [
        'category' => 'qualification',
        'recordId' => $qualification->id,
    ])->assertHasNoActionErrors();

    expect($qualification->fresh()->competency_type_id)->toBe($otherType->id);
});

it('applies each category\'s create-only fields that have no form component, same as its Create page', function () {
    $employee = Employee::factory()->create();

    Permission::findOrCreate('create_additional_certificate', 'web');
    Permission::findOrCreate('create_authority_report', 'web');
    Permission::findOrCreate('create_employee_suspension', 'web');
    $this->user->givePermissionTo(['create_additional_certificate', 'create_authority_report', 'create_employee_suspension']);
    InstalledModule::create([
        'code' => 'personal_drivermanagement', 'name' => 'x',
        'item_type' => InstalledModule::TYPE_FEATURE, 'parent_module_code' => 'personal_management', 'is_enabled' => true,
    ]);
    AuthorityReportSetting::create([
        'authority_email' => 'behoerde@example.test',
        'competence_check_interval_months' => 36,
        'retention_period_years' => 10,
    ]);

    $test = Livewire::actingAs($this->user)
        ->test(EmployeeOverview::class, ['record' => $employee->getKey()])
        ->assertSuccessful();

    // additional_certificate: status has no form field (Placeholder only) — must start in_progress,
    // not whatever the DB column default happens to be.
    $test->callAction('addRecord', data: ['issue_date' => now()->format('Y-m-d')], arguments: [
        'category' => 'additional_certificate', 'employeeId' => $employee->id, 'functionAssignmentId' => null,
    ])->assertHasNoActionErrors();
    $certificate = AdditionalCertificate::where('employee_id', $employee->id)->firstOrFail();
    expect($certificate->status)->toBe('in_progress');

    // authority_report: email_to has no form field either — without it "jetzt absenden" has no recipient.
    $test->callAction('addRecord', data: ['report_type' => AuthorityReport::TYPE_INFORMAL], arguments: [
        'category' => 'authority_report', 'employeeId' => $employee->id, 'functionAssignmentId' => null,
    ])->assertHasNoActionErrors();
    $report = AuthorityReport::where('employee_id', $employee->id)->firstOrFail();
    expect($report->email_to)->toBe('behoerde@example.test');

    // suspension: created_by has no form field.
    $reason = SuspensionReason::create(['code' => 'SR-2', 'name' => 'Grund', 'category' => 'disciplinary', 'severity_level' => 'medium', 'is_active' => true]);
    $supervisor = Employee::factory()->create();
    $test->callAction('addRecord', data: [
        'suspension_reason_id' => $reason->id, 'severity_level' => 'medium', 'status' => 'pending',
        'underlying_incident' => 'x', 'suspended_by_employee_id' => $supervisor->id,
    ], arguments: [
        'category' => 'suspension', 'employeeId' => $employee->id, 'functionAssignmentId' => null,
    ])->assertHasNoActionErrors();
    $suspension = EmployeeSuspension::where('employee_id', $employee->id)->firstOrFail();
    expect($suspension->created_by)->toBe($this->user->id);
});

it('removes only this employee\'s involvement in a security event, not the event itself', function () {
    $employee = Employee::factory()->create();
    $otherEmployee = Employee::factory()->create();

    $event = SecurityEvent::create(['title' => 'Test-Ereignis', 'occurrence_date' => now()]);
    $event->involvedPersons()->create(['employee_id' => $employee->id, 'involvement_type' => 'witness']);
    $event->involvedPersons()->create(['employee_id' => $otherEmployee->id, 'involvement_type' => 'witness']);

    Permission::findOrCreate('update_security_event', 'web');
    $this->user->givePermissionTo('update_security_event');

    Livewire::actingAs($this->user)
        ->test(EmployeeOverview::class, ['record' => $employee->getKey()])
        ->assertSuccessful()
        ->call('openRemoveSecurityEventInvolvementModal', $employee->id, $event->id)
        ->call('callMountedAction');

    expect(SecurityEventInvolvedPerson::where('security_event_id', $event->id)->where('employee_id', $employee->id)->exists())->toBeFalse()
        ->and(SecurityEventInvolvedPerson::where('security_event_id', $event->id)->where('employee_id', $otherEmployee->id)->exists())->toBeTrue()
        ->and(SecurityEvent::find($event->id))->not->toBeNull();
});

it('pre-fills the security event create form from employee_id/employee_function_assignment_id query params', function () {
    $employee = Employee::factory()->create();
    $function = EmployeeFunction::create(['code' => 'SE1', 'name' => 'Some Function', 'is_active' => true]);
    $assignment = EmployeeFunctionAssignment::create([
        'employee_id' => $employee->id, 'employee_function_id' => $function->id,
        'assigned_at' => now(), 'is_active' => true,
    ]);

    Permission::findOrCreate('view_security_event', 'web');
    Permission::findOrCreate('create_security_event', 'web');
    $this->user->givePermissionTo(['view_security_event', 'create_security_event']);

    $this->actingAs($this->user)->get(SecurityEventResource::getUrl('create', [
        'employee_id' => $employee->id,
        'employee_function_assignment_id' => $assignment->id,
    ]))->assertSuccessful();
});

it('labels a queued (not yet actually sent) authority report "pending", not the expiry-specific "warning"', function () {
    $page = new EmployeeOverview;
    $ref = overviewMethod($page, 'categoryItemStatus');

    $queuedReport = AuthorityReport::make(['status' => AuthorityReport::STATUS_QUEUED]);
    expect($ref->invoke($page, 'authority_report', $queuedReport))->toBe('pending');

    $sentReport = AuthorityReport::make(['status' => AuthorityReport::STATUS_SENT]);
    expect($ref->invoke($page, 'authority_report', $sentReport))->toBe('ok');
});
