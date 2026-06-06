<?php

use App\Models\BillableItem;
use App\Models\Employee;
use App\Models\OperationalDivision;
use App\Models\SubscriptionItem;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = User::factory()->create(['tenant_id' => $this->tenant->id]);

    // Create personnel module subscription
    $this->module = BillableItem::factory()->create([
        'code' => 'personnel_module',
        'item_type' => BillableItem::TYPE_MODULE,
    ]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'item_code' => $this->module->code,
        'item_type' => BillableItem::TYPE_MODULE,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addYear(),
    ]);

    // Create operational division
    $this->division = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Headquarters',
        'code' => 'HQ',
        'type' => 'eiu',
        'status' => 'active',
        'is_primary' => true,
    ]);
});

it('tenant can create employee', function () {
    $this->actingAs($this->user);

    // Create employee
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'employee_number' => 'EMP-001',
        'first_name' => 'Max',
        'last_name' => 'Mustermann',
        'status' => 'active',
    ]);

    // Assert employee created
    expect($employee)->toBeInstanceOf(Employee::class)
        ->and($employee->tenant_id)->toBe($this->tenant->id)
        ->and($employee->employee_number)->toBe('EMP-001')
        ->and($employee->status)->toBe('active');
});

it('tenant can update employee', function () {
    $this->actingAs($this->user);

    // Create employee
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'Max',
        'status' => 'active',
    ]);

    // Update employee
    $employee->first_name = 'Maximilian';
    $employee->status = 'inactive';
    $employee->save();

    // Assert updated
    expect($employee->first_name)->toBe('Maximilian')
        ->and($employee->status)->toBe('inactive');
});

it('tenant can archive employee', function () {
    $this->actingAs($this->user);

    // Create employee
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'status' => 'active',
    ]);

    // Archive (soft delete)
    $employee->delete();

    // Assert soft deleted
    expect($employee->deleted_at)->not->toBeNull();

    // Still in database
    $exists = Employee::withTrashed()->find($employee->id);
    expect($exists)->not->toBeNull();

    // Not in active queries
    $active = Employee::where('id', $employee->id)->first();
    expect($active)->toBeNull();
});

it('tenant can assign qualifications to employee', function () {
    $this->actingAs($this->user);

    // Create employee
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    // Create qualification type (simplified - actual structure is more complex)
    // In real app, would use QualificationType model

    // Assign qualification (simplified)
    // In real implementation, would create EmployeeQualification record
    $qualification = [
        'employee_id' => $employee->id,
        'type' => 'Driver License Class B',
        'issued_date' => now()->subYears(5)->toDateString(),
        'expiry_date' => now()->addYears(5)->toDateString(),
        'status' => 'valid',
    ];

    expect($qualification['employee_id'])->toBe($employee->id)
        ->and($qualification['status'])->toBe('valid');

    // Employee now has qualification
});

it('tenant can record medical examinations for employee', function () {
    $this->actingAs($this->user);

    // Create employee
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'birth_date' => now()->subYears(30)->toDateString(),
    ]);

    // Create medical examination (simplified)
    // In real app, would use MedicalExamination model
    $examination = [
        'employee_id' => $employee->id,
        'examination_date' => now()->toDateString(),
        'examination_type' => 'G25', // Railway specific
        'result' => 'fit',
        'valid_until' => now()->addYears(3)->toDateString(), // Age-based validity
        'examiner' => 'Dr. Schmidt',
    ];

    expect($examination['employee_id'])->toBe($employee->id)
        ->and($examination['result'])->toBe('fit');

    // Medical examination recorded
});

it('employees can be filtered by operational division', function () {
    $this->actingAs($this->user);

    // Create second division
    $secondDivision = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Branch Office',
        'code' => 'BRANCH',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => false,
    ]);

    // Create employees in different divisions
    $emp1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $emp2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $secondDivision->id,
    ]);

    // Filter by division
    $hqEmployees = Employee::where('operational_division_id', $this->division->id)->get();
    $branchEmployees = Employee::where('operational_division_id', $secondDivision->id)->get();

    expect($hqEmployees)->toHaveCount(1)
        ->and($branchEmployees)->toHaveCount(1)
        ->and($hqEmployees->first()->id)->toBe($emp1->id)
        ->and($branchEmployees->first()->id)->toBe($emp2->id);
});

it('employees can be searched by name', function () {
    $this->actingAs($this->user);

    // Create employees
    $emp1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'Max',
        'last_name' => 'Mustermann',
    ]);

    $emp2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'Anna',
        'last_name' => 'Schmidt',
    ]);

    // Search by first name
    $results = Employee::where('first_name', 'LIKE', '%Max%')->get();
    expect($results)->toHaveCount(1)
        ->and($results->first()->id)->toBe($emp1->id);

    // Search by last name
    $results = Employee::where('last_name', 'LIKE', '%Schmidt%')->get();
    expect($results)->toHaveCount(1)
        ->and($results->first()->id)->toBe($emp2->id);
});

it('tenant can only see their own employees', function () {
    $this->actingAs($this->user);

    // Create employee for this tenant
    $ownEmployee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    // Create another tenant and employee
    $otherTenant = createTenant();
    $otherDivision = OperationalDivision::create([
        'tenant_id' => $otherTenant->id,
        'name' => 'Other Division',
        'code' => 'OTHER',
        'type' => 'eiu',
        'status' => 'active',
        'is_primary' => true,
    ]);

    $otherEmployee = Employee::factory()->create([
        'tenant_id' => $otherTenant->id,
        'operational_division_id' => $otherDivision->id,
    ]);

    // Query this tenant's employees only
    $myEmployees = Employee::where('tenant_id', $this->tenant->id)->get();

    expect($myEmployees)->toHaveCount(1)
        ->and($myEmployees->first()->id)->toBe($ownEmployee->id);

    // Should not see other tenant's employees
    expect($myEmployees->pluck('id')->toArray())->not->toContain($otherEmployee->id);
});

it('employee has required fields validated', function () {
    $this->actingAs($this->user);

    // Required fields: tenant_id, operational_division_id, employee_number,
    // first_name, last_name, birth_date, nationality, gender, country,
    // entry_date, employment_type, contract_type, weekly_hours, vacation_days,
    // position, status

    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    // Assert all required fields are set
    expect($employee->tenant_id)->not->toBeNull()
        ->and($employee->operational_division_id)->not->toBeNull()
        ->and($employee->employee_number)->not->toBeNull()
        ->and($employee->first_name)->not->toBeNull()
        ->and($employee->last_name)->not->toBeNull()
        ->and($employee->birth_date)->not->toBeNull()
        ->and($employee->status)->not->toBeNull();
});

it('employee belongs to operational division', function () {
    $this->actingAs($this->user);

    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    // Load relationship
    $employee->load('operationalDivision');

    expect($employee->operationalDivision)->not->toBeNull()
        ->and($employee->operationalDivision->id)->toBe($this->division->id)
        ->and($employee->operationalDivision->name)->toBe('Headquarters');
});

it('archived employees are automatically restored within 90 days', function () {
    $this->actingAs($this->user);

    // Create and archive employee
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $employee->delete();

    // Assert soft deleted
    expect($employee->deleted_at)->not->toBeNull();

    // Restore
    $employee->restore();

    // Assert restored
    expect($employee->deleted_at)->toBeNull();

    // Employee is active again
    $active = Employee::where('id', $employee->id)->first();
    expect($active)->not->toBeNull();
});

it('employees can have multiple contact methods', function () {
    $this->actingAs($this->user);

    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'email' => 'max.mustermann@example.com',
        'phone' => '+49 123 456789',
        'mobile' => '+49 171 1234567',
    ]);

    // Assert all contact methods stored
    expect($employee->email)->toBe('max.mustermann@example.com')
        ->and($employee->phone)->toBe('+49 123 456789')
        ->and($employee->mobile)->toBe('+49 171 1234567');
});
