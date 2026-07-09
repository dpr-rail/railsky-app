<?php

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\OperationalDivision;
use App\Models\User;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = createUser(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->user);

    $this->division = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Test Division',
        'code' => 'AUDIT-TEST',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);
});

it('records a created event when an employee is created', function () {
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $log = AuditLog::where('auditable_type', Employee::class)
        ->where('auditable_id', $employee->id)
        ->where('event', 'created')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->new_values)->not->toBeEmpty()
        ->and($log->old_values)->toBeEmpty()
        ->and($log->user_id)->toBe($this->user->id)
        ->and($log->tenant_id)->toBe($this->tenant->id);
});

it('records an updated event with only changed fields', function () {
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'Hans',
    ]);

    $employee->update(['first_name' => 'Peter']);

    $log = AuditLog::where('auditable_type', Employee::class)
        ->where('auditable_id', $employee->id)
        ->where('event', 'updated')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->old_values)->toMatchArray(['first_name' => 'Hans'])
        ->and($log->new_values)->toMatchArray(['first_name' => 'Peter'])
        ->and($log->changed_fields)->toContain('first_name');
});

it('records a deleted event when an employee is soft-deleted', function () {
    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $employeeId = $employee->id;
    $employee->delete();

    $log = AuditLog::where('auditable_type', Employee::class)
        ->where('auditable_id', $employeeId)
        ->where('event', 'deleted')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->old_values)->not->toBeEmpty()
        ->and($log->new_values)->toBeEmpty();
});

it('audit log is immutable — save on existing record returns false', function () {
    $log = AuditLog::factory()->create(['tenant_id' => $this->tenant->id]);

    $log->event = 'tampered';
    $result = $log->save();

    expect($result)->toBeFalse();

    $fresh = AuditLog::find($log->id);
    expect($fresh->event)->not->toBe('tampered');
});

it('audit log is immutable — delete returns false', function () {
    $log = AuditLog::factory()->create(['tenant_id' => $this->tenant->id]);

    $result = $log->delete();

    expect($result)->toBeFalse();
    expect(AuditLog::find($log->id))->not->toBeNull();
});

it('excludes password from audit log new_values', function () {
    // User has 'password' in $hidden which getAuditableAttributes() excludes
    $user = User::factory()->create(['tenant_id' => $this->tenant->id]);

    $log = AuditLog::where('auditable_type', User::class)
        ->where('auditable_id', $user->id)
        ->where('event', 'created')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->new_values)->not->toHaveKey('password')
        ->and($log->new_values)->not->toHaveKey('remember_token');
});

it('stores null user_id when no user is authenticated', function () {
    app('auth')->forgetGuards();

    $employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
    ]);

    $log = AuditLog::where('auditable_type', Employee::class)
        ->where('auditable_id', $employee->id)
        ->where('event', 'created')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBeNull();
});
