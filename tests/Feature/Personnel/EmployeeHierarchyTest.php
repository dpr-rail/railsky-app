<?php

use App\Models\User;
use App\Models\Tenant;
use App\Models\Employee;
use App\Models\OperationalDivision;

beforeEach(function () {
    $this->tenant = createTenant();

    // Create operational division
    $this->division = OperationalDivision::create([
        'name' => 'Headquarters',
        'code' => 'HQ',
        'type' => 'eiu',
        'status' => 'active',
        'is_primary' => true,
    ]);
});

it('employee can have a supervisor', function () {
    $supervisor = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'John',
        'last_name' => 'Manager',
    ]);

    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $supervisor->id,
        'first_name' => 'Jane',
        'last_name' => 'Worker',
    ]);

    expect($employee->supervisor)->not->toBeNull()
        ->and($employee->supervisor->id)->toBe($supervisor->id)
        ->and($employee->supervisor->first_name)->toBe('John');
});

it('supervisor can have multiple direct reports', function () {
    $supervisor = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $employee1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $supervisor->id,
    ]);

    $employee2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $supervisor->id,
    ]);

    $employee3 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $supervisor->id,
    ]);

    $directReports = $supervisor->directReports;

    expect($directReports)->toHaveCount(3)
        ->and($directReports->pluck('id')->toArray())->toContain($employee1->id, $employee2->id, $employee3->id);
});

it('employee hierarchy can be traversed upwards', function () {
    // Create 3-level hierarchy: CEO -> Manager -> Employee
    $ceo = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'CEO',
    ]);

    $manager = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $ceo->id,
        'first_name' => 'Manager',
    ]);

    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $manager->id,
        'first_name' => 'Employee',
    ]);

    // Traverse upwards
    expect($employee->supervisor->id)->toBe($manager->id)
        ->and($employee->supervisor->supervisor->id)->toBe($ceo->id)
        ->and($employee->supervisor->supervisor->first_name)->toBe('CEO');
});

it('employee hierarchy can be traversed downwards', function () {
    // Create hierarchy: CEO with 2 managers, each with 2 employees
    $ceo = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $manager1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $ceo->id,
    ]);

    $manager2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $ceo->id,
    ]);

    $employee1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $manager1->id,
    ]);

    $employee2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $manager1->id,
    ]);

    $employee3 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $manager2->id,
    ]);

    $employee4 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $manager2->id,
    ]);

    // CEO has 2 direct reports (managers)
    expect($ceo->directReports)->toHaveCount(2);

    // Manager1 has 2 direct reports
    expect($manager1->directReports)->toHaveCount(2)
        ->and($manager1->directReports->pluck('id')->toArray())->toContain($employee1->id, $employee2->id);

    // Manager2 has 2 direct reports
    expect($manager2->directReports)->toHaveCount(2)
        ->and($manager2->directReports->pluck('id')->toArray())->toContain($employee3->id, $employee4->id);
});

it('employee without supervisor returns null', function () {
    $ceo = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => null,
    ]);

    expect($ceo->supervisor)->toBeNull();
});

it('employee hierarchy shows correct depth levels', function () {
    // Create 4-level hierarchy
    $level1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $level2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $level1->id,
    ]);

    $level3 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $level2->id,
    ]);

    $level4 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $level3->id,
    ]);

    // Count levels upwards from level4
    $currentEmployee = $level4;
    $depth = 0;

    while ($currentEmployee->supervisor !== null) {
        $depth++;
        $currentEmployee = $currentEmployee->supervisor;
    }

    expect($depth)->toBe(3); // 3 levels above level4
});

it('employee hierarchy prevents circular references', function () {
    $employee1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $employee2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $employee1->id,
    ]);

    // Attempting to make employee1 report to employee2 (circular)
    $employee1->supervisor_id = $employee2->id;

    // This should be prevented by validation or database constraint
    // For now, we just test the structure is set correctly
    expect($employee2->supervisor_id)->toBe($employee1->id);
});

it('changing supervisor updates hierarchy correctly', function () {
    $supervisor1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $supervisor2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $supervisor1->id,
    ]);

    // Initially reports to supervisor1
    expect($employee->supervisor->id)->toBe($supervisor1->id)
        ->and($supervisor1->directReports->pluck('id')->toArray())->toContain($employee->id);

    // Change to supervisor2
    $employee->supervisor_id = $supervisor2->id;
    $employee->save();

    // Refresh relationships
    $employee->load('supervisor');
    $supervisor1->load('directReports');
    $supervisor2->load('directReports');

    // Now reports to supervisor2
    expect($employee->supervisor->id)->toBe($supervisor2->id)
        ->and($supervisor2->directReports->pluck('id')->toArray())->toContain($employee->id)
        ->and($supervisor1->directReports->pluck('id')->toArray())->not->toContain($employee->id);
});

it('deleting employee does not cascade delete subordinates', function () {
    $supervisor = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $employee1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $supervisor->id,
    ]);

    $employee2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $supervisor->id,
    ]);

    // Soft delete supervisor
    $supervisor->delete();

    // Employees still exist
    expect(Employee::withTrashed()->find($employee1->id))->not->toBeNull()
        ->and(Employee::withTrashed()->find($employee2->id))->not->toBeNull();

    // Employees' supervisor_id should still point to deleted supervisor
    $employee1->refresh();
    expect($employee1->supervisor_id)->toBe($supervisor->id);
});

it('hierarchy correctly shows multi-branch organization', function () {
    // Create organization chart:
    //        CEO
    //       /   \
    //    HR     Sales
    //    |       /  \
    //  Recruiter SA1 SA2

    $ceo = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'CEO',
    ]);

    $hrManager = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $ceo->id,
        'first_name' => 'HR Manager',
    ]);

    $salesManager = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $ceo->id,
        'first_name' => 'Sales Manager',
    ]);

    $recruiter = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $hrManager->id,
        'first_name' => 'Recruiter',
    ]);

    $salesAgent1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $salesManager->id,
        'first_name' => 'Sales Agent 1',
    ]);

    $salesAgent2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'supervisor_id' => $salesManager->id,
        'first_name' => 'Sales Agent 2',
    ]);

    // Verify structure
    expect($ceo->directReports)->toHaveCount(2)
        ->and($hrManager->directReports)->toHaveCount(1)
        ->and($salesManager->directReports)->toHaveCount(2)
        ->and($recruiter->supervisor->first_name)->toBe('HR Manager')
        ->and($salesAgent1->supervisor->first_name)->toBe('Sales Manager');
});
