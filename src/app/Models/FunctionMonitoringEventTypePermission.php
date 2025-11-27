<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FunctionMonitoringEventTypePermission extends Model
{
    protected $fillable = [
        'employee_function_id',
        'monitoring_event_type_id',
        'can_view',
        'can_execute',
        'can_plan',
        'can_plan_for_others',
    ];

    protected $casts = [
        'can_view' => 'boolean',
        'can_execute' => 'boolean',
        'can_plan' => 'boolean',
        'can_plan_for_others' => 'boolean',
    ];

    public function employeeFunction(): BelongsTo
    {
        return $this->belongsTo(EmployeeFunction::class);
    }

    public function monitoringEventType(): BelongsTo
    {
        return $this->belongsTo(MonitoringEventType::class);
    }

    /**
     * Check if a function has permission to view events of a specific type
     */
    public static function canView(int $functionId, int $eventTypeId): bool
    {
        return static::where('employee_function_id', $functionId)
            ->where('monitoring_event_type_id', $eventTypeId)
            ->where('can_view', true)
            ->exists();
    }

    /**
     * Check if a function has permission to execute events of a specific type
     */
    public static function canExecute(int $functionId, int $eventTypeId): bool
    {
        return static::where('employee_function_id', $functionId)
            ->where('monitoring_event_type_id', $eventTypeId)
            ->where('can_execute', true)
            ->exists();
    }

    /**
     * Check if a function has permission to plan events of a specific type
     */
    public static function canPlan(int $functionId, int $eventTypeId): bool
    {
        return static::where('employee_function_id', $functionId)
            ->where('monitoring_event_type_id', $eventTypeId)
            ->where('can_plan', true)
            ->exists();
    }
}
