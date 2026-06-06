<?php

use App\Models\Employee;
use App\Models\EmployeeMonitoring;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\MonitoringCycle;
use App\Models\MonitoringEvent;
use App\Models\MonitoringEventCriteriaResult;
use App\Models\MonitoringEventType;
use App\Models\OperationalDivision;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->tenant = createTenant();
    $this->user = createUser(['tenant_id' => $this->tenant->id]);

    $this->division = OperationalDivision::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Headquarters',
        'code' => 'HQ',
        'type' => 'eiu',
        'status' => 'active',
        'is_primary' => true,
    ]);

    $this->employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'Max',
        'last_name' => 'Mustermann',
    ]);

    $this->executor = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'Supervisor',
        'last_name' => 'Test',
    ]);

    $this->eventType = MonitoringEventType::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Observation',
        'code' => 'OBS',
        'category' => 'observation',
        'description' => 'General observation event',
    ]);

    // SQLite has 'interval_days' (not 'frequency_months') and no cycle_type/evaluation_criteria
    $cycleId = DB::table('monitoring_cycles')->insertGetId([
        'tenant_id' => $this->tenant->id,
        'name' => 'Annual Monitoring',
        'code' => 'ANNUAL',
        'interval_days' => 365,
        'is_active' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $this->cycle = MonitoringCycle::find($cycleId);

    // SQLite employee_monitorings has 'reason' and 'created_by' as NOT NULL (old schema)
    // and does NOT have 'monitoring_cycle_id' (added by a skipped migration)
    $monitoringId = DB::table('employee_monitorings')->insertGetId([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $this->employee->id,
        'monitoring_type' => 'periodic',
        'reason' => 'Annual performance monitoring',
        'created_by' => $this->user->id,
        'start_date' => now()->format('Y-m-d'),
        'end_date' => now()->addYear()->format('Y-m-d'),
        'status' => 'active',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $this->employeeMonitoring = EmployeeMonitoring::find($monitoringId);

    // SQLite monitoring_events has old columns: tenant_id, employee_monitoring_id, event_type,
    // event_date, observer_employee_id. Does NOT have monitoring_cycle_id/monitoring_event_type_id/name.
    $eventId = DB::table('monitoring_events')->insertGetId([
        'tenant_id' => $this->tenant->id,
        'employee_monitoring_id' => $monitoringId,
        'event_type' => 'observation',
        'event_date' => now()->addDays(30),
        'observer_employee_id' => $this->executor->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $this->monitoringEvent = MonitoringEvent::find($eventId);

    // Create execution manually (auto-generation via monitoring_cycle_id not available in SQLite)
    $this->execution = EmployeeMonitoringEventExecution::create([
        'tenant_id' => $this->tenant->id,
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $this->monitoringEvent->id,
        'status' => 'scheduled',
        'planned_date' => now()->addDays(30),
    ]);
});

it('event execution is created and linked to monitoring', function () {
    // Verify execution was created with correct relations (manual creation test)
    $executions = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->get();

    expect($executions->count())->toBeGreaterThan(0)
        ->and($executions->first())->toBeInstanceOf(EmployeeMonitoringEventExecution::class)
        ->and($executions->first()->status)->toBe('scheduled')
        ->and($executions->first()->employeeMonitoring->id)->toBe($this->employeeMonitoring->id);
});

it('event execution can be executed with details', function () {
    $this->execution->update([
        'executor_employee_id' => $this->executor->id,
        'executed_at' => now(),
        'location' => 'Main Office',
        'status' => 'completed',
        'observations' => 'Employee shows excellent safety awareness',
        'recommendations' => 'Continue current practices',
        'overall_score' => 9.5,
    ]);

    $this->execution->refresh();

    expect($this->execution->status)->toBe('completed')
        ->and($this->execution->executed_at)->not->toBeNull()
        ->and($this->execution->executor->id)->toBe($this->executor->id)
        ->and($this->execution->location)->toBe('Main Office')
        ->and($this->execution->observations)->toContain('excellent')
        ->and((float) $this->execution->overall_score)->toBe(9.5);
});

it('event execution can have evaluation criteria results', function () {
    $criteriaResult = MonitoringEventCriteriaResult::create([
        'tenant_id' => $this->tenant->id,
        'employee_monitoring_event_execution_id' => $this->execution->id,
        'criteria_name' => 'Safety Compliance',
        'criteria_code' => 'SAFETY',
        'criteria_type' => 'score',
        'score' => 9.0,
        'max_score' => 10.0,
    ]);

    expect($criteriaResult)->toBeInstanceOf(MonitoringEventCriteriaResult::class)
        ->and((float) $criteriaResult->score)->toBe(9.0)
        ->and((float) $criteriaResult->max_score)->toBe(10.0)
        ->and($criteriaResult->getPercentageScore())->toBe(90.0);

    $this->execution->load('criteriaResults');
    expect($this->execution->criteriaResults)->toHaveCount(1)
        ->and($this->execution->criteriaResults->first()->criteria_code)->toBe('SAFETY');
});

it('event execution can store signature as attachment', function () {
    $signatureData = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $this->execution->update([
        'attachments' => [
            'signature' => [
                'type' => 'signature',
                'data' => $signatureData,
                'criterion_code' => 'SIGNATURE',
                'timestamp' => now()->toIso8601String(),
            ],
        ],
    ]);

    $this->execution->refresh();

    expect($this->execution->attachments)->toBeArray()
        ->and($this->execution->attachments['signature']['type'])->toBe('signature')
        ->and($this->execution->attachments['signature']['data'])->toContain('data:image/png;base64')
        ->and($this->execution->attachments['signature']['criterion_code'])->toBe('SIGNATURE');
});

it('event execution shows all criteria types correctly', function () {
    $criteriaTypes = [
        ['name' => 'Score Criterion', 'code' => 'SCORE', 'type' => 'score', 'score' => 8.5, 'max_score' => 10.0],
        ['name' => 'Text Criterion', 'code' => 'TEXT', 'type' => 'text', 'text_value' => 'Employee demonstrates strong skills'],
        ['name' => 'Boolean Criterion', 'code' => 'BOOL', 'type' => 'checkbox', 'boolean_value' => true],
        ['name' => 'Timestamp Criterion', 'code' => 'TIME', 'type' => 'timestamp', 'timestamp_value' => now()],
    ];

    foreach ($criteriaTypes as $criteria) {
        MonitoringEventCriteriaResult::create([
            'tenant_id' => $this->tenant->id,
            'employee_monitoring_event_execution_id' => $this->execution->id,
            'criteria_name' => $criteria['name'],
            'criteria_code' => $criteria['code'],
            'criteria_type' => $criteria['type'],
            'score' => $criteria['score'] ?? null,
            'max_score' => $criteria['max_score'] ?? null,
            'text_value' => $criteria['text_value'] ?? null,
            'boolean_value' => $criteria['boolean_value'] ?? null,
            'timestamp_value' => $criteria['timestamp_value'] ?? null,
        ]);
    }

    $this->execution->load('criteriaResults');

    expect($this->execution->criteriaResults)->toHaveCount(4)
        ->and((float) $this->execution->criteriaResults->where('criteria_type', 'score')->first()->score)->toBe(8.5)
        ->and($this->execution->criteriaResults->where('criteria_type', 'text')->first()->text_value)->toContain('strong skills')
        ->and($this->execution->criteriaResults->where('criteria_type', 'checkbox')->first()->boolean_value)->toBeTrue()
        ->and($this->execution->criteriaResults->where('criteria_type', 'timestamp')->first()->timestamp_value)->not->toBeNull();
});

it('event execution can be marked as completed', function () {
    expect($this->execution->isCompleted())->toBeFalse();

    $this->execution->update([
        'status' => 'completed',
        'executed_at' => now(),
        'completed_at' => now(),
    ]);

    expect($this->execution->isCompleted())->toBeTrue()
        ->and($this->execution->completed_at)->not->toBeNull();
});

it('event execution can be cancelled', function () {
    $this->execution->update([
        'status' => 'cancelled',
        'notes' => 'Employee on sick leave',
    ]);

    expect($this->execution->status)->toBe('cancelled')
        ->and($this->execution->notes)->toContain('sick leave');
});

it('event execution can store follow-up actions', function () {
    $followUpActions = [
        ['action' => 'Schedule refresher training', 'due_date' => now()->addDays(90)->toDateString(), 'responsible' => 'Training Department', 'priority' => 'medium'],
        ['action' => 'Review safety procedures', 'due_date' => now()->addDays(30)->toDateString(), 'responsible' => 'Safety Manager', 'priority' => 'high'],
    ];

    $this->execution->update([
        'status' => 'completed',
        'executed_at' => now(),
        'requires_follow_up' => true,
        'follow_up_date' => now()->addDays(30),
        'follow_up_actions' => $followUpActions,
    ]);

    $this->execution->refresh();

    expect($this->execution->requires_follow_up)->toBeTrue()
        ->and($this->execution->follow_up_actions)->toBeArray()
        ->and($this->execution->follow_up_actions)->toHaveCount(2)
        ->and($this->execution->follow_up_actions[0]['action'])->toBe('Schedule refresher training')
        ->and($this->execution->follow_up_actions[1]['priority'])->toBe('high');
});

it('event execution can be marked as critical', function () {
    $this->execution->update([
        'status' => 'completed',
        'executed_at' => now(),
        'is_critical' => true,
        'observations' => 'Critical safety violation observed',
    ]);

    expect($this->execution->is_critical)->toBeTrue()
        ->and($this->execution->observations)->toContain('Critical');
});

it('event execution belongs to employee via monitoring', function () {
    $employee = $this->execution->getEmployee();

    expect($employee)->toBeInstanceOf(Employee::class)
        ->and($employee->id)->toBe($this->employee->id)
        ->and($employee->first_name)->toBe('Max');
});

it('event execution supports offline sync', function () {
    $this->execution->update([
        'offline_id' => \Illuminate\Support\Str::uuid(),
        'is_synced' => false,
        'last_modified_at' => now(),
    ]);

    expect($this->execution->offline_id)->not->toBeNull()
        ->and($this->execution->is_synced)->toBeFalse()
        ->and($this->execution->last_modified_at)->not->toBeNull();

    $this->execution->update([
        'is_synced' => true,
        'synced_at' => now(),
    ]);

    expect($this->execution->is_synced)->toBeTrue()
        ->and($this->execution->synced_at)->not->toBeNull();
});

it('event execution window dates can be set', function () {
    $this->execution->update([
        'due_date' => now()->addDays(30),
        'window_start_date' => now(),
        'window_end_date' => now()->addDays(60),
    ]);

    $this->execution->refresh();

    expect($this->execution->window_start_date)->not->toBeNull()
        ->and($this->execution->window_end_date)->not->toBeNull()
        ->and($this->execution->window_start_date->lessThan($this->execution->due_date))->toBeTrue()
        ->and($this->execution->window_end_date->greaterThan($this->execution->due_date))->toBeTrue();
});

it('multiple event executions can exist for same monitoring', function () {
    // Create a second monitoring event via DB (SQLite has old schema)
    $event2Id = DB::table('monitoring_events')->insertGetId([
        'tenant_id' => $this->tenant->id,
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'event_type' => 'assessment',
        'event_date' => now()->addDays(180),
        'observer_employee_id' => $this->executor->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    EmployeeMonitoringEventExecution::create([
        'tenant_id' => $this->tenant->id,
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $event2Id,
        'status' => 'scheduled',
        'planned_date' => now()->addDays(180),
        'occurrence_number' => 1,
    ]);

    $executionCount = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->count();
    expect($executionCount)->toBeGreaterThanOrEqual(2);
});
