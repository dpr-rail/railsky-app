<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeMonitoringEventExecution extends Model
{
    use HasFactory, SoftDeletes;

    // Status constants
    const STATUS_ALLOCATED = 'allocated';

    const STATUS_SCHEDULED = 'scheduled';

    const STATUS_IN_PROGRESS = 'in_progress';

    const STATUS_COMPLETED = 'completed';

    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'tenant_id',
        'employee_monitoring_id',
        'monitoring_event_id',
        'due_date',
        'window_start_date',
        'window_end_date',
        'occurrence_number',
        'executed_at',
        'planned_date',
        'executor_employee_id',
        'location',
        'status',
        'event_type',
        'name',
        'score',
        'overall_score',
        'observations',
        'recommendations',
        'follow_up_actions',
        'attachments',
        'is_critical',
        'requires_follow_up',
        'follow_up_date',
        'notes',
        'completed_at',
        'offline_id',
        'synced_at',
        'last_modified_at',
        'is_synced',
    ];

    protected $casts = [
        'due_date' => 'date',
        'window_start_date' => 'date',
        'window_end_date' => 'date',
        'executed_at' => 'datetime',
        'planned_date' => 'datetime',
        'completed_at' => 'datetime',
        'follow_up_date' => 'date',
        'overall_score' => 'decimal:2',
        'score' => 'decimal:1',
        'is_critical' => 'boolean',
        'requires_follow_up' => 'boolean',
        'follow_up_actions' => 'array',
        'attachments' => 'array',
        'synced_at' => 'datetime',
        'last_modified_at' => 'datetime',
        'is_synced' => 'boolean',
    ];

    /**
     * Attributes to append to model's array/JSON form
     */
    protected $appends = ['employee_id', 'employee_name'];

    public function employeeMonitoring(): BelongsTo
    {
        return $this->belongsTo(EmployeeMonitoring::class);
    }

    public function monitoringEvent(): BelongsTo
    {
        return $this->belongsTo(MonitoringEvent::class);
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'executor_employee_id');
    }

    /**
     * Alias for executor relationship (used in API responses)
     */
    public function executorEmployee(): BelongsTo
    {
        return $this->executor();
    }

    /**
     * Get the employee through employeeMonitoring relationship
     * This is a convenience relationship for eager loading
     */
    public function employee(): HasOneThrough
    {
        return $this->hasOneThrough(
            Employee::class,
            EmployeeMonitoring::class,
            'id', // Foreign key on employee_monitorings table
            'id', // Foreign key on employees table
            'employee_monitoring_id', // Local key on employee_monitoring_event_executions table
            'employee_id' // Local key on employee_monitorings table
        );
    }

    public function criteriaResults(): HasMany
    {
        return $this->hasMany(MonitoringEventCriteriaResult::class);
    }

    // Helper methods
    public function isAllocated(): bool
    {
        return $this->status === self::STATUS_ALLOCATED;
    }

    public function isScheduled(): bool
    {
        return $this->status === self::STATUS_SCHEDULED;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isOverdue(): bool
    {
        return $this->status !== self::STATUS_COMPLETED &&
               $this->executed_at &&
               $this->executed_at->isPast();
    }

    public function getEmployee()
    {
        return $this->employeeMonitoring->employee;
    }

    /**
     * Get employee_id attribute for API serialization
     */
    public function getEmployeeIdAttribute(): ?int
    {
        return $this->employeeMonitoring?->employee_id;
    }

    /**
     * Get employee_name attribute for API serialization
     */
    public function getEmployeeNameAttribute(): ?string
    {
        $employee = $this->employeeMonitoring?->employee;
        if ($employee) {
            return trim("{$employee->last_name}, {$employee->first_name}");
        }

        return null;
    }

    /**
     * Transition from allocated to scheduled when planned_date is set
     */
    public function scheduleFor(\DateTime $date): void
    {
        if ($this->isAllocated()) {
            $this->planned_date = $date;
            $this->status = self::STATUS_SCHEDULED;
            $this->save();
        }
    }
}
