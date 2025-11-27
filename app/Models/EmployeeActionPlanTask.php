<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeActionPlanTask extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_action_plan_id',
        'title',
        'description',
        'action_plan_task_type_id',
        'task_type',
        'priority',
        'status',
        'assigned_to_employee_id',
        'responsible_department_id',
        'supervisor_employee_id',
        'due_date',
        'start_date',
        'completed_date',
        'estimated_hours',
        'actual_hours',
        'requires_approval',
        'approval_status',
        'approved_by_employee_id',
        'approved_at',
        'approval_notes',
        'progress_percentage',
        'completion_notes',
        'attachments',
        'verification_criteria',
        'is_verified',
        'verified_by_employee_id',
        'verified_at',
        'sort_order', // Managed by mutator to convert UUIDs to integers
        'dependencies',
    ];

    protected $casts = [
        'due_date' => 'date',
        'start_date' => 'date',
        'completed_date' => 'date',
        'approved_at' => 'datetime',
        'verified_at' => 'datetime',
        'requires_approval' => 'boolean',
        'is_verified' => 'boolean',
        'attachments' => 'array',
        'verification_criteria' => 'array',
        'dependencies' => 'array',
        'progress_percentage' => 'integer',
        'estimated_hours' => 'integer',
        'actual_hours' => 'integer',
        'sort_order' => 'integer',
    ];

    // Task Type Constants
    const TASK_TYPE_TRAINING = 'training';

    const TASK_TYPE_MEDICAL_CHECKUP = 'medical_checkup';

    const TASK_TYPE_COMPETENCY_VERIFICATION = 'competency_verification';

    const TASK_TYPE_DOCUMENTATION = 'documentation';

    const TASK_TYPE_CUSTOM = 'custom';

    // Priority Level Constants
    const PRIORITY_LOW = 'low';

    const PRIORITY_MEDIUM = 'medium';

    const PRIORITY_HIGH = 'high';

    const PRIORITY_CRITICAL = 'critical';

    // Status Constants
    const STATUS_PENDING = 'pending';

    const STATUS_IN_PROGRESS = 'in_progress';

    const STATUS_COMPLETED = 'completed';

    const STATUS_CANCELLED = 'cancelled';

    const STATUS_OVERDUE = 'overdue';

    // Approval Status Constants
    const APPROVAL_NOT_REQUIRED = 'not_required';

    const APPROVAL_PENDING = 'pending';

    const APPROVAL_APPROVED = 'approved';

    const APPROVAL_REJECTED = 'rejected';

    // Array constants for Filament forms
    const PRIORITIES = [
        'low' => 'Niedrig',
        'medium' => 'Mittel',
        'high' => 'Hoch',
        'critical' => 'Kritisch',
    ];

    const STATUSES = [
        'pending' => 'Ausstehend',
        'in_progress' => 'In Bearbeitung',
        'completed' => 'Abgeschlossen',
        'cancelled' => 'Abgebrochen',
        'overdue' => 'Überfällig',
    ];

    const APPROVAL_STATUSES = [
        'not_required' => 'Nicht erforderlich',
        'pending' => 'Ausstehend',
        'approved' => 'Genehmigt',
        'rejected' => 'Abgelehnt',
    ];

    // Relationships
    public function actionPlan(): BelongsTo
    {
        return $this->belongsTo(EmployeeActionPlan::class, 'employee_action_plan_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_to_employee_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_employee_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by_employee_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'verified_by_employee_id');
    }

    public function taskType(): BelongsTo
    {
        return $this->belongsTo(ActionPlanTaskType::class, 'action_plan_task_type_id');
    }

    // Helper Methods
    public function isOverdue(): bool
    {
        return $this->due_date &&
               $this->due_date->isPast() &&
               ! in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
    }

    public function canBeStarted(): bool
    {
        if (empty($this->dependencies)) {
            return true;
        }

        foreach ($this->dependencies as $dependencyId) {
            $dependency = self::find($dependencyId);
            if (! $dependency || $dependency->status !== self::STATUS_COMPLETED) {
                return false;
            }
        }

        return true;
    }

    public function requiresApproval(): bool
    {
        return $this->requires_approval && $this->approval_status === self::APPROVAL_PENDING;
    }

    // Static Methods for Options
    public static function getTaskTypeOptions(): array
    {
        return [
            self::TASK_TYPE_TRAINING => Translation::getTranslation('railsky.action_plan.task_types.training', 'Training'),
            self::TASK_TYPE_MEDICAL_CHECKUP => Translation::getTranslation('railsky.action_plan.task_types.medical_checkup', 'Medical Checkup'),
            self::TASK_TYPE_COMPETENCY_VERIFICATION => Translation::getTranslation('railsky.action_plan.task_types.competency_verification', 'Competency Verification'),
            self::TASK_TYPE_DOCUMENTATION => Translation::getTranslation('railsky.action_plan.task_types.documentation', 'Documentation'),
            self::TASK_TYPE_CUSTOM => Translation::getTranslation('railsky.action_plan.task_types.custom', 'Custom'),
        ];
    }

    public static function getPriorityOptions(): array
    {
        return [
            self::PRIORITY_LOW => Translation::getTranslation('railsky.action_plan.priorities.low', 'Low'),
            self::PRIORITY_MEDIUM => Translation::getTranslation('railsky.action_plan.priorities.medium', 'Medium'),
            self::PRIORITY_HIGH => Translation::getTranslation('railsky.action_plan.priorities.high', 'High'),
            self::PRIORITY_CRITICAL => Translation::getTranslation('railsky.action_plan.priorities.critical', 'Critical'),
        ];
    }

    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_PENDING => Translation::getTranslation('railsky.action_plan.statuses.pending', 'Pending'),
            self::STATUS_IN_PROGRESS => Translation::getTranslation('railsky.action_plan.statuses.in_progress', 'In Progress'),
            self::STATUS_COMPLETED => Translation::getTranslation('railsky.action_plan.statuses.completed', 'Completed'),
            self::STATUS_CANCELLED => Translation::getTranslation('railsky.action_plan.statuses.cancelled', 'Cancelled'),
            self::STATUS_OVERDUE => Translation::getTranslation('railsky.action_plan.statuses.overdue', 'Overdue'),
        ];
    }

    public static function getApprovalStatusOptions(): array
    {
        return [
            self::APPROVAL_NOT_REQUIRED => Translation::getTranslation('railsky.action_plan.approval_statuses.not_required', 'Not Required'),
            self::APPROVAL_PENDING => Translation::getTranslation('railsky.action_plan.approval_statuses.pending', 'Pending'),
            self::APPROVAL_APPROVED => Translation::getTranslation('railsky.action_plan.approval_statuses.approved', 'Approved'),
            self::APPROVAL_REJECTED => Translation::getTranslation('railsky.action_plan.approval_statuses.rejected', 'Rejected'),
        ];
    }

    // Mutators to handle Filament v4 Repeater UUID issue
    public function setSortOrderAttribute($value)
    {
        // If the value is a UUID (contains hyphens), convert to integer
        if (is_string($value) && str_contains($value, '-')) {
            // Get the max sort_order for this action plan
            $maxSortOrder = static::where('employee_action_plan_id', $this->employee_action_plan_id)
                ->max('sort_order');

            $this->attributes['sort_order'] = $maxSortOrder !== null ? $maxSortOrder + 1 : 0;
        } else {
            $this->attributes['sort_order'] = (int) $value;
        }
    }

    // Scopes
    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now())
            ->whereNotIn('status', [self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }
}
