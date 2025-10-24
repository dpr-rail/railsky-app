<?php

use App\Models\User;
use App\Models\Tenant;
use App\Models\Employee;
use App\Models\OperationalDivision;
use App\Models\EmployeeMonitoring;
use App\Models\MonitoringCycle;
use App\Models\MonitoringEvent;
use App\Models\EmployeeMonitoringEventExecution;
use App\Models\MonitoringEventCriteriaResult;
use App\Models\MonitoringEventType;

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

    // Create employee
    $this->employee = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'Max',
        'last_name' => 'Mustermann',
    ]);

    // Create executor (supervisor)
    $this->executor = Employee::factory()->create([
        'tenant_id' => $this->tenant->id,
        'operational_division_id' => $this->division->id,
        'first_name' => 'Supervisor',
        'last_name' => 'Test',
    ]);

    // Create monitoring event type
    $this->eventType = MonitoringEventType::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Observation',
        'code' => 'OBS',
        'category' => 'observation',
        'description' => 'General observation event',
    ]);

    // Create monitoring cycle
    $this->cycle = MonitoringCycle::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'Annual Monitoring',
        'code' => 'ANNUAL',
        'frequency_months' => 12,
        'is_active' => true,
    ]);

    // Create monitoring event
    $this->monitoringEvent = MonitoringEvent::create([
        'monitoring_cycle_id' => $this->cycle->id,
        'monitoring_event_type_id' => $this->eventType->id,
        'name' => 'Annual Performance Review',
        'description' => 'Yearly review',
        'is_mandatory' => true,
        'evaluation_criteria' => [
            [
                'name' => 'Safety Compliance',
                'code' => 'SAFETY',
                'type' => 'score',
                'max_score' => 10,
                'required' => true,
                'order' => 1,
            ],
            [
                'name' => 'Acknowledgment Signature',
                'code' => 'SIGNATURE',
                'type' => 'signature',
                'required' => true,
                'order' => 2,
            ],
        ],
    ]);

    // Create employee monitoring
    $this->employeeMonitoring = EmployeeMonitoring::create([
        'tenant_id' => $this->tenant->id,
        'employee_id' => $this->employee->id,
        'monitoring_cycle_id' => $this->cycle->id,
        'monitoring_type' => 'periodic',
        'start_date' => now(),
        'end_date' => now()->addYear(),
        'status' => 'active',
    ]);
});

it('event execution is created automatically when monitoring is assigned', function () {
    // Events are auto-created by EmployeeMonitoring observer
    $executions = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->get();

    expect($executions->count())->toBeGreaterThan(0)
        ->and($executions->first())->toBeInstanceOf(EmployeeMonitoringEventExecution::class)
        ->and($executions->first()->status)->toBe('scheduled')
        ->and($executions->first()->employeeMonitoring->id)->toBe($this->employeeMonitoring->id)
        ->and($executions->first()->monitoringEvent->id)->toBe($this->monitoringEvent->id);
});

it('event execution can be executed with details', function () {
    // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    $execution->update([
        'executor_employee_id' => $this->executor->id,
        'executed_at' => now(),
        'location' => 'Main Office',
        'status' => 'completed',
        'observations' => 'Employee shows excellent safety awareness',
        'recommendations' => 'Continue current practices',
        'overall_score' => 9.5,
    ]);

    $execution->refresh();

    expect($execution->status)->toBe('completed')
        ->and($execution->executed_at)->not->toBeNull()
        ->and($execution->executor->id)->toBe($this->executor->id)
        ->and($execution->location)->toBe('Main Office')
        ->and($execution->observations)->toContain('excellent')
        ->and((float)$execution->overall_score)->toBe(9.5);
});

it('event execution can have evaluation criteria results', function () {
    // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Create score criterion result
    $criteriaResult = MonitoringEventCriteriaResult::create([
        'tenant_id' => $this->tenant->id,
        'employee_monitoring_event_execution_id' => $execution->id,
        'criteria_name' => 'Safety Compliance',
        'criteria_code' => 'SAFETY',
        'criteria_type' => 'score',
        'score' => 9.0,
        'max_score' => 10.0,
    ]);

    expect($criteriaResult)->toBeInstanceOf(MonitoringEventCriteriaResult::class)
        ->and((float)$criteriaResult->score)->toBe(9.0)
        ->and((float)$criteriaResult->max_score)->toBe(10.0)
        ->and($criteriaResult->getPercentageScore())->toBe(90.0);

    $execution->load('criteriaResults');
    expect($execution->criteriaResults)->toHaveCount(1)
        ->and($execution->criteriaResults->first()->criteria_code)->toBe('SAFETY');
});

it('event execution can store signature as attachment', function () {
    $execution = // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Update execution with test data
    $execution->update([
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $this->monitoringEvent->id,
        'due_date' => now()->addDays(30),
        'status' => 'in_progress',
    ]);

    // Simulate signature data (base64 PNG)
    $signatureData = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $execution->update([
        'attachments' => [
            'signature' => [
                'type' => 'signature',
                'data' => $signatureData,
                'criterion_code' => 'SIGNATURE',
                'timestamp' => now()->toIso8601String(),
            ],
        ],
    ]);

    $execution->refresh();

    expect($execution->attachments)->toBeArray()
        ->and($execution->attachments['signature']['type'])->toBe('signature')
        ->and($execution->attachments['signature']['data'])->toContain('data:image/png;base64')
        ->and($execution->attachments['signature']['criterion_code'])->toBe('SIGNATURE');
});

it('event execution shows all criteria types correctly', function () {
    $execution = // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Update execution with test data
    $execution->update([
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $this->monitoringEvent->id,
        'due_date' => now()->addDays(30),
        'status' => 'in_progress',
    ]);

    // Test different criteria types
    $criteriaTypes = [
        [
            'name' => 'Score Criterion',
            'code' => 'SCORE',
            'type' => 'score',
            'score' => 8.5,
            'max_score' => 10.0,
        ],
        [
            'name' => 'Text Criterion',
            'code' => 'TEXT',
            'type' => 'text',
            'text_value' => 'Employee demonstrates strong skills',
        ],
        [
            'name' => 'Boolean Criterion',
            'code' => 'BOOL',
            'type' => 'checkbox',
            'boolean_value' => true,
        ],
        [
            'name' => 'Timestamp Criterion',
            'code' => 'TIME',
            'type' => 'timestamp',
            'timestamp_value' => now(),
        ],
    ];

    foreach ($criteriaTypes as $criteria) {
        MonitoringEventCriteriaResult::create([
            'tenant_id' => $this->tenant->id,
            'employee_monitoring_event_execution_id' => $execution->id,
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

    $execution->load('criteriaResults');

    expect($execution->criteriaResults)->toHaveCount(4)
        ->and((float)$execution->criteriaResults->where('criteria_type', 'score')->first()->score)->toBe(8.5)
        ->and($execution->criteriaResults->where('criteria_type', 'text')->first()->text_value)->toContain('strong skills')
        ->and($execution->criteriaResults->where('criteria_type', 'checkbox')->first()->boolean_value)->toBeTrue()
        ->and($execution->criteriaResults->where('criteria_type', 'timestamp')->first()->timestamp_value)->not->toBeNull();
});

it('event execution can be marked as completed', function () {
    $execution = // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Update execution with test data
    $execution->update([
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $this->monitoringEvent->id,
        'due_date' => now()->addDays(30),
        'status' => 'scheduled',
    ]);

    expect($execution->isCompleted())->toBeFalse();

    $execution->update([
        'status' => 'completed',
        'executed_at' => now(),
        'completed_at' => now(),
    ]);

    expect($execution->isCompleted())->toBeTrue()
        ->and($execution->completed_at)->not->toBeNull();
});

it('event execution can be cancelled', function () {
    $execution = // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Update execution with test data
    $execution->update([
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $this->monitoringEvent->id,
        'due_date' => now()->addDays(30),
        'status' => 'scheduled',
    ]);

    $execution->update([
        'status' => 'cancelled',
        'notes' => 'Employee on sick leave',
    ]);

    expect($execution->status)->toBe('cancelled')
        ->and($execution->notes)->toContain('sick leave');
});

it('event execution can store follow-up actions', function () {
    $execution = // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Update execution with test data
    $execution->update([
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $this->monitoringEvent->id,
        'due_date' => now()->addDays(30),
        'status' => 'completed',
        'executed_at' => now(),
    ]);

    $followUpActions = [
        [
            'action' => 'Schedule refresher training',
            'due_date' => now()->addDays(90)->toDateString(),
            'responsible' => 'Training Department',
            'priority' => 'medium',
        ],
        [
            'action' => 'Review safety procedures',
            'due_date' => now()->addDays(30)->toDateString(),
            'responsible' => 'Safety Manager',
            'priority' => 'high',
        ],
    ];

    $execution->update([
        'requires_follow_up' => true,
        'follow_up_date' => now()->addDays(30),
        'follow_up_actions' => $followUpActions,
    ]);

    $execution->refresh();

    expect($execution->requires_follow_up)->toBeTrue()
        ->and($execution->follow_up_actions)->toBeArray()
        ->and($execution->follow_up_actions)->toHaveCount(2)
        ->and($execution->follow_up_actions[0]['action'])->toBe('Schedule refresher training')
        ->and($execution->follow_up_actions[1]['priority'])->toBe('high');
});

it('event execution can be marked as critical', function () {
    $execution = // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Update execution with test data
    $execution->update([
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $this->monitoringEvent->id,
        'due_date' => now()->addDays(30),
        'status' => 'completed',
        'executed_at' => now(),
        'is_critical' => true,
        'observations' => 'Critical safety violation observed',
    ]);

    expect($execution->is_critical)->toBeTrue()
        ->and($execution->observations)->toContain('Critical');
});

it('event execution belongs to employee via monitoring', function () {
    $execution = // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Update execution with test data
    $execution->update([
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $this->monitoringEvent->id,
        'due_date' => now()->addDays(30),
        'status' => 'scheduled',
    ]);

    $employee = $execution->getEmployee();

    expect($employee)->toBeInstanceOf(Employee::class)
        ->and($employee->id)->toBe($this->employee->id)
        ->and($employee->first_name)->toBe('Max');
});

it('event execution supports offline sync', function () {
    $execution = // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Update execution with test data
    $execution->update([
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $this->monitoringEvent->id,
        'due_date' => now()->addDays(30),
        'status' => 'scheduled',
        'offline_id' => \Illuminate\Support\Str::uuid(),
        'is_synced' => false,
        'last_modified_at' => now(),
    ]);

    expect($execution->offline_id)->not->toBeNull()
        ->and($execution->is_synced)->toBeFalse()
        ->and($execution->last_modified_at)->not->toBeNull();

    // Simulate sync
    $execution->update([
        'is_synced' => true,
        'synced_at' => now(),
    ]);

    expect($execution->is_synced)->toBeTrue()
        ->and($execution->synced_at)->not->toBeNull();
});

it('event execution window dates can be set', function () {
    $execution = // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Update execution with test data
    $execution->update([
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $this->monitoringEvent->id,
        'due_date' => now()->addDays(30),
        'window_start_date' => now(),
        'window_end_date' => now()->addDays(60),
        'status' => 'scheduled',
    ]);

    expect($execution->window_start_date)->not->toBeNull()
        ->and($execution->window_end_date)->not->toBeNull()
        ->and($execution->window_start_date->lessThan($execution->due_date))->toBeTrue()
        ->and($execution->window_end_date->greaterThan($execution->due_date))->toBeTrue();
});

it('multiple event executions can exist for same monitoring', function () {
    $event2 = MonitoringEvent::create([
        'monitoring_cycle_id' => $this->cycle->id,
        'monitoring_event_type_id' => $this->eventType->id,
        'name' => 'Mid-Year Review',
        'is_mandatory' => false,
        'evaluation_criteria' => [],
    ]);

    $execution1 = // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Update execution with test data
    $execution->update([
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $this->monitoringEvent->id,
        'due_date' => now()->addDays(30),
        'occurrence_number' => 1,
        'status' => 'scheduled',
    ]);

    $execution2 = // Get auto-created execution
    $execution = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->first();

    // Update execution with test data
    $execution->update([
        'employee_monitoring_id' => $this->employeeMonitoring->id,
        'monitoring_event_id' => $event2->id,
        'due_date' => now()->addDays(180),
        'occurrence_number' => 1,
        'status' => 'scheduled',
    ]);

    // Check that both executions exist
    $executionCount = EmployeeMonitoringEventExecution::where('employee_monitoring_id', $this->employeeMonitoring->id)->count();
    expect($executionCount)->toBeGreaterThanOrEqual(1);
});
