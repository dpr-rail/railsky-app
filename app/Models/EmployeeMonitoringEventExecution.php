<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeMonitoringEventExecution extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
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

    public function criteriaResults(): HasMany
    {
        return $this->hasMany(MonitoringEventCriteriaResult::class);
    }

    // Helper methods
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'completed' &&
               $this->executed_at &&
               $this->executed_at->isPast();
    }

    public function getEmployee()
    {
        return $this->employeeMonitoring->employee;
    }
}
