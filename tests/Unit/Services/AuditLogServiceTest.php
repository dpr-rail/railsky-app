<?php

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\OperationalDivision;
use App\Services\AuditLogService;

beforeEach(function () {
    $this->service = app(AuditLogService::class);
    $this->tenant = createTenant();
    $this->user = createUser(['tenant_id' => $this->tenant->id]);
});

it('log() writes a record to the audit_logs table', function () {
    $this->actingAs($this->user);

    $division = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Div',
        'code' => 'SVC-TEST',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);
    $employee = Employee::factory()->make([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $division->id,
    ]);
    // Save without triggering Auditable (we test the service directly)
    $employee->saveQuietly();

    $before = AuditLog::count();

    $this->service->log('created', $employee, [], ['first_name' => 'Hans']);

    expect(AuditLog::count())->toBe($before + 1);

    $log = AuditLog::latest('id')->first();
    expect($log->event)->toBe('created')
        ->and($log->auditable_type)->toBe(Employee::class)
        ->and($log->auditable_id)->toBe($employee->id)
        ->and($log->user_id)->toBe($this->user->id)
        ->and($log->user_email)->toBe($this->user->email);
});

it('log() redacts password in new_values', function () {
    $this->actingAs($this->user);

    $division = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Div',
        'code' => 'REDACT-TEST',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);
    $employee = Employee::factory()->make([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $division->id,
    ]);
    $employee->saveQuietly();

    $this->service->log('updated', $employee, [], [
        'password' => 'supersecret',
        'first_name' => 'Hans',
    ]);

    $log = AuditLog::latest('id')->first();
    expect($log->new_values['password'])->toBe('[REDACTED]')
        ->and($log->new_values['first_name'])->toBe('Hans');
});

it('log() redacts token and api_key in old_values', function () {
    $this->actingAs($this->user);

    $division = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Div',
        'code' => 'TOKEN-TEST',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);
    $employee = Employee::factory()->make([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $division->id,
    ]);
    $employee->saveQuietly();

    $this->service->log('updated', $employee, [
        'token' => 'old-token',
        'api_key' => 'old-key',
        'first_name' => 'Old',
    ], []);

    $log = AuditLog::latest('id')->first();
    expect($log->old_values['token'])->toBe('[REDACTED]')
        ->and($log->old_values['api_key'])->toBe('[REDACTED]')
        ->and($log->old_values['first_name'])->toBe('Old');
});

it('log() stores null user_id when no user is authenticated', function () {
    app('auth')->forgetGuards();

    $division = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Div',
        'code' => 'NULL-USER',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);
    $employee = Employee::factory()->make([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $division->id,
    ]);
    $employee->saveQuietly();

    $this->service->log('created', $employee, [], ['first_name' => 'System']);

    $log = AuditLog::latest('id')->first();
    expect($log->user_id)->toBeNull()
        ->and($log->user_email)->toBeNull();
});

it('log() computes changed_fields from old and new values', function () {
    $this->actingAs($this->user);

    $division = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Div',
        'code' => 'CHANGED-FIELDS',
        'type' => 'evu',
        'status' => 'active',
        'is_primary' => true,
    ]);
    $employee = Employee::factory()->make([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $division->id,
    ]);
    $employee->saveQuietly();

    $this->service->log('updated', $employee,
        ['first_name' => 'Hans', 'last_name' => 'Müller'],
        ['first_name' => 'Peter', 'last_name' => 'Müller']
    );

    $log = AuditLog::latest('id')->first();
    // Only first_name changed; last_name stayed the same
    expect($log->changed_fields)->toContain('first_name')
        ->and($log->changed_fields)->not->toContain('last_name');
});

it('logAuth() creates a record with auth event and user identifiers', function () {
    $before = AuditLog::count();

    $this->service->logAuth('login', $this->user->id, $this->user->email);

    expect(AuditLog::count())->toBe($before + 1);

    $log = AuditLog::latest('id')->first();
    expect($log->event)->toBe('login')
        ->and($log->user_id)->toBe($this->user->id)
        ->and($log->user_email)->toBe($this->user->email)
        ->and($log->tags)->toBe('auth');
});

it('log() does not throw when audit write fails', function () {
    $this->actingAs($this->user);

    // Pass a model with no persisted ID — AuditLog create may fail but must not propagate
    $model = new Employee;
    // $model->id is null; AuditLog::create will store auditable_id = null which is allowed

    expect(fn () => $this->service->log('created', $model, [], []))->not->toThrow(\Throwable::class);
});
