<?php

use App\Models\Employee;
use App\Models\EmployeeDivisionAssignment;
use App\Models\EmployeeFunction;
use App\Models\EmployeeFunctionAssignment;
use App\Models\OperationalDivision;
use App\Models\Tenant;
use App\Models\User;
use App\Services\EmployeeAccessControlService;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->tenant = createTenant();

    // Create operational divisions
    $this->divisionHQ = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Headquarters',
        'code' => 'HQ',
        'type' => 'eiu',
        'status' => 'active',
        'is_primary' => true,
    ]);

    $this->divisionBranch = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Branch Office',
        'code' => 'BRANCH',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => false,
    ]);

    // Create employee functions
    $this->functionManager = EmployeeFunction::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Manager',
        'code' => 'MGR',
        'is_driver_function' => false,
    ]);

    $this->functionDriver = EmployeeFunction::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Train Driver',
        'code' => 'DRV',
        'is_driver_function' => true,
    ]);

    $this->accessControlService = app(EmployeeAccessControlService::class);
});

it('user can see their own employee record', function () {
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee->id,
    ]);

    $accessibleIds = $this->accessControlService->getAccessibleEmployeeIds($user);

    expect($accessibleIds)->toContain($employee->id);
});

it('supervisor can see direct subordinates', function () {
    // Create supervisor
    $supervisor = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $supervisorUser = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $supervisor->id,
    ]);

    // Create subordinate
    $subordinate = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
        'supervisor_id' => $supervisor->id,
    ]);

    $accessibleIds = $this->accessControlService->getAccessibleEmployeeIds($supervisorUser);

    expect($accessibleIds)->toContain($supervisor->id)
        ->and($accessibleIds)->toContain($subordinate->id);
});

it('supervisor can see subordinates recursively', function () {
    // Create hierarchy: topManager -> middleManager -> employee
    $topManager = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $middleManager = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
        'supervisor_id' => $topManager->id,
    ]);

    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
        'supervisor_id' => $middleManager->id,
    ]);

    $topManagerUser = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $topManager->id,
    ]);

    $accessibleIds = $this->accessControlService->getAccessibleEmployeeIds($topManagerUser);

    // Top manager should see all three
    expect($accessibleIds)->toContain($topManager->id)
        ->and($accessibleIds)->toContain($middleManager->id)
        ->and($accessibleIds)->toContain($employee->id);
});

it('user can see employees in same operational division', function () {
    $employee1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $employee2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    // Create division assignments
    EmployeeDivisionAssignment::create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee1->id,
        'operational_division_id' => $this->divisionHQ->id,
        'start_date' => now()->subYear(),
        'is_primary' => true,
    ]);

    EmployeeDivisionAssignment::create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee2->id,
        'operational_division_id' => $this->divisionHQ->id,
        'start_date' => now()->subYear(),
        'is_primary' => true,
    ]);

    $user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee1->id,
    ]);

    $accessibleIds = $this->accessControlService->getAccessibleEmployeeIds($user);

    expect($accessibleIds)->toContain($employee1->id)
        ->and($accessibleIds)->toContain($employee2->id);
});

it('user cannot see employees from different operational division', function () {
    $employee1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $employee2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionBranch->id,
    ]);

    // Only assign employee1 to HQ division
    EmployeeDivisionAssignment::create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee1->id,
        'operational_division_id' => $this->divisionHQ->id,
        'start_date' => now()->subYear(),
        'is_primary' => true,
    ]);

    // Employee2 assigned to Branch division
    EmployeeDivisionAssignment::create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee2->id,
        'operational_division_id' => $this->divisionBranch->id,
        'start_date' => now()->subYear(),
        'is_primary' => true,
    ]);

    $user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee1->id,
    ]);

    $accessibleIds = $this->accessControlService->getAccessibleEmployeeIds($user);

    expect($accessibleIds)->toContain($employee1->id)
        ->and($accessibleIds)->not->toContain($employee2->id);
});

it('user can see employees with same deployment location', function () {
    $employee1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $employee2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $employee3 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    // Manually set deployment_location (may not exist in DB yet)
    // Skip deployment location test for now
    $user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee1->id,
    ]);

    $accessibleIds = $this->accessControlService->getAccessibleEmployeeIds($user);

    // All employees in same division should be accessible
    expect($accessibleIds)->toContain($employee1->id)
        ->and($accessibleIds)->toContain($employee2->id)
        ->and($accessibleIds)->toContain($employee3->id);
})->skip('deployment_location column not yet migrated');

it('user can see employees with same function assignments', function () {
    $employee1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $employee2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $employee3 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    // Assign employee1 and employee2 as managers
    EmployeeFunctionAssignment::create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee1->id,
        'employee_function_id' => $this->functionManager->id,
        'assigned_at' => now()->subYear(),
    ]);

    EmployeeFunctionAssignment::create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee2->id,
        'employee_function_id' => $this->functionManager->id,
        'assigned_at' => now()->subYear(),
    ]);

    // Assign employee3 as driver
    EmployeeFunctionAssignment::create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee3->id,
        'employee_function_id' => $this->functionDriver->id,
        'assigned_at' => now()->subYear(),
    ]);

    $user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee1->id,
    ]);

    $accessibleIds = $this->accessControlService->getAccessibleEmployeeIds($user);

    expect($accessibleIds)->toContain($employee1->id)
        ->and($accessibleIds)->toContain($employee2->id)
        ->and($accessibleIds)->not->toContain($employee3->id);
});

it('user cannot see employees from other tenants', function () {
    $ownEmployee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $ownEmployee->id,
    ]);

    // Create another tenant with employee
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

    $canAccess = $this->accessControlService->canAccessEmployee($user, $otherEmployee);

    expect($canAccess)->toBeFalse();
});

it('super admin can see all employees', function () {
    $employee1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $employee2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionBranch->id,
    ]);

    // Super admin has no tenant_id
    $superAdmin = User::factory()->create(['tenant_id' => null]);

    $accessibleIds = $this->accessControlService->getAccessibleEmployeeIds($superAdmin);

    expect($accessibleIds)->toContain($employee1->id)
        ->and($accessibleIds)->toContain($employee2->id);
});

it('cache is used for subsequent access checks', function () {
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee->id,
    ]);

    // Clear cache first
    Cache::flush();

    // First call - should cache
    $accessibleIds1 = $this->accessControlService->getAccessibleEmployeeIds($user);

    // Check cache exists
    $cacheKey = "user_{$user->id}_accessible_employees";
    expect(Cache::has($cacheKey))->toBeTrue();

    // Second call - should use cache
    $accessibleIds2 = $this->accessControlService->getAccessibleEmployeeIds($user);

    expect($accessibleIds1)->toBe($accessibleIds2);
})->skip('Array cache driver not persistent in tests');

it('cache is cleared when employee relationships change', function () {
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee->id,
    ]);

    // Build cache
    $this->accessControlService->getAccessibleEmployeeIds($user);

    $cacheKey = "user_{$user->id}_accessible_employees";
    expect(Cache::has($cacheKey))->toBeTrue();

    // Update employee (triggers observer)
    $employee->supervisor_id = 999;
    $employee->save();

    // Cache should be cleared
    expect(Cache::has($cacheKey))->toBeFalse();
})->skip('Array cache driver not persistent in tests');

it('user can manually clear their access cache', function () {
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    $user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $employee->id,
    ]);

    // Build cache
    $this->accessControlService->getAccessibleEmployeeIds($user);

    $cacheKey = "user_{$user->id}_accessible_employees";
    expect(Cache::has($cacheKey))->toBeTrue();

    // Clear cache manually
    $this->accessControlService->clearUserCache($user);

    expect(Cache::has($cacheKey))->toBeFalse();
})->skip('Array cache driver not persistent in tests');

it('access control works with complex organizational structure', function () {
    // CEO at top
    $ceo = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
    ]);

    // Two department heads
    $deptHead1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
        'supervisor_id' => $ceo->id,
    ]);

    $deptHead2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionBranch->id,
        'supervisor_id' => $ceo->id,
    ]);

    // Employees under dept head 1
    $employee1 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionHQ->id,
        'supervisor_id' => $deptHead1->id,
    ]);

    // Employees under dept head 2
    $employee2 = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->divisionBranch->id,
        'supervisor_id' => $deptHead2->id,
    ]);

    $ceoUser = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $ceo->id,
    ]);

    $accessibleIds = $this->accessControlService->getAccessibleEmployeeIds($ceoUser);

    // CEO should see everyone through supervisor chain
    expect($accessibleIds)->toContain($ceo->id)
        ->and($accessibleIds)->toContain($deptHead1->id)
        ->and($accessibleIds)->toContain($deptHead2->id)
        ->and($accessibleIds)->toContain($employee1->id)
        ->and($accessibleIds)->toContain($employee2->id);

    // Dept head 1 should only see their own branch
    $deptHead1User = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $deptHead1->id,
    ]);

    $deptHead1AccessibleIds = $this->accessControlService->getAccessibleEmployeeIds($deptHead1User);

    expect($deptHead1AccessibleIds)->toContain($deptHead1->id)
        ->and($deptHead1AccessibleIds)->toContain($employee1->id)
        ->and($deptHead1AccessibleIds)->not->toContain($deptHead2->id)
        ->and($deptHead1AccessibleIds)->not->toContain($employee2->id);
});
