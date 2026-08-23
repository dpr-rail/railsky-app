<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeActionPlan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'employee_function_assignment_id',
        'employee_suspension_id',
        'title',
        'description',
        'deadline',
        'status',
        'total_tasks',
        'completed_tasks',
        'created_by_employee_id',
        'notes',
        'metadata',
    ];

    protected $casts = [
        'deadline' => 'date',
        'metadata' => 'array',
        'total_tasks' => 'integer',
        'completed_tasks' => 'integer',
    ];

    // Status Constants
    const STATUS_PENDING = 'pending';

    const STATUS_IN_PROGRESS = 'in_progress';

    const STATUS_COMPLETED = 'completed';

    const STATUS_FAILED = 'failed';

    const STATUS_CANCELLED = 'cancelled';

    // Relationships
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function functionAssignment(): BelongsTo
    {
        return $this->belongsTo(EmployeeFunctionAssignment::class, 'employee_function_assignment_id');
    }

    public function suspension(): BelongsTo
    {
        return $this->belongsTo(EmployeeSuspension::class, 'employee_suspension_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(EmployeeActionPlanTask::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    // Helper Methods
    public function isFromSuspension(): bool
    {
        return ! is_null($this->employee_suspension_id);
    }

    public function hasDeadline(): bool
    {
        return ! is_null($this->deadline);
    }

    public function isOverdue(): bool
    {
        return $this->deadline &&
               $this->deadline->isPast() &&
               ! in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
    }

    public function getProgressPercentage(): int
    {
        if ($this->total_tasks === 0) {
            return 0;
        }

        return (int) round(($this->completed_tasks / $this->total_tasks) * 100);
    }

    public function updateTaskCounts(): void
    {
        $this->total_tasks = $this->tasks()->count();
        $this->completed_tasks = $this->tasks()->where('status', 'completed')->count();
        $this->save();
    }

    public function updateStatus(): void
    {
        $totalTasks = $this->total_tasks;

        if ($totalTasks === 0) {
            return;
        }

        if ($this->completed_tasks === $totalTasks) {
            $this->status = self::STATUS_COMPLETED;
        } elseif ($this->completed_tasks > 0) {
            $this->status = self::STATUS_IN_PROGRESS;
        } elseif ($this->isOverdue()) {
            $this->status = self::STATUS_FAILED;
        }

        $this->save();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_IN_PROGRESS]);
    }

    public function scopeOverdue($query)
    {
        return $query->where('deadline', '<', now())
            ->whereNotIn('status', [self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
    }

    public function scopeFromSuspension($query)
    {
        return $query->whereNotNull('employee_suspension_id');
    }

    public function scopeStandalone($query)
    {
        return $query->whereNull('employee_suspension_id');
    }
}
