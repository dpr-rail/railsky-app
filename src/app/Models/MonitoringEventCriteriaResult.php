<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MonitoringEventCriteriaResult extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'employee_monitoring_event_execution_id',
        'criteria_name',
        'criteria_code',
        'criteria_type',
        'score',
        'max_score',
        'text_value',
        'timestamp_value',
        'boolean_value',
        'note_value',
        'additional_data',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'max_score' => 'decimal:2',
        'timestamp_value' => 'datetime',
        'boolean_value' => 'boolean',
        'additional_data' => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function eventExecution(): BelongsTo
    {
        return $this->belongsTo(EmployeeMonitoringEventExecution::class, 'employee_monitoring_event_execution_id');
    }

    public function getPercentageScore(): float
    {
        if ($this->max_score > 0) {
            return ($this->score / $this->max_score) * 100;
        }

        return 0.0;
    }
}
