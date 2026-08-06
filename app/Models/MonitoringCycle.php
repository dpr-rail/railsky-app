<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MonitoringCycle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        // TODO(Phase 4): tenant_id is a legacy NOT NULL column from the multi-tenant
        // schema, not yet consolidated away (see tests/Pest.php createTenant()).
        'tenant_id',
        'name',
        'name_de',
        'code',
        'description',
        'description_de',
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

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'de' && $this->name_de
            ? $this->name_de
            : $this->name;
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'de' && $this->description_de
            ? $this->description_de
            : $this->description;
    }

    // Cycle Types wurden entfernt - Event Types sind jetzt in MonitoringEventType definiert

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
