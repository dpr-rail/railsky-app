<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MonitoringCycle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'description',
        'frequency_months',
        'is_active',
        'template_file',
        'notification_days_before',
        'requires_external_assessor',
        'min_score_threshold',
        'max_score_threshold',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'requires_external_assessor' => 'boolean',
        'frequency_months' => 'integer',
        'notification_days_before' => 'integer',
        'min_score_threshold' => 'decimal:2',
        'max_score_threshold' => 'decimal:2',
    ];

    // Cycle Types wurden entfernt - Event Types sind jetzt in MonitoringEventType definiert

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function employeeMonitorings(): HasMany
    {
        return $this->hasMany(EmployeeMonitoring::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(MonitoringEvent::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getNextDueDateForEmployee(Employee $employee): ?\Carbon\Carbon
    {
        $lastMonitoring = $this->employeeMonitorings()
            ->where('employee_id', $employee->id)
            ->where('status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->first();

        if ($lastMonitoring) {
            return $lastMonitoring->completed_at->addMonths($this->frequency_months);
        }

        // If no previous monitoring, base on employee start date
        return $employee->entry_date ?
            $employee->entry_date->addMonths($this->frequency_months) :
            now()->addMonths($this->frequency_months);
    }
}