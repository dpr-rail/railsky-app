<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SuspensionActionPlanTask extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_suspension_id',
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
        'sort_order',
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

    // Task Types
    const TASK_TYPES = [
        'training' => 'Schulung',
        'medical_checkup' => 'Medizinische Untersuchung',
        'competency_verification' => 'Kompetenznachweis',
        'documentation' => 'Dokumentation',
        'custom' => 'Benutzerdefiniert',
    ];

    // Priority Levels
    const PRIORITIES = [
        'low' => 'Niedrig',
        'medium' => 'Mittel',
        'high' => 'Hoch',
        'critical' => 'Kritisch',
    ];

    // Status Options
    const STATUSES = [
        'pending' => 'Ausstehend',
        'in_progress' => 'In Bearbeitung',
        'completed' => 'Abgeschlossen',
        'cancelled' => 'Abgebrochen',
        'overdue' => 'Überfällig',
    ];

    // Approval Status Options
    const APPROVAL_STATUSES = [
        'not_required' => 'Nicht erforderlich',
        'pending' => 'Ausstehend',
        'approved' => 'Genehmigt',
        'rejected' => 'Abgelehnt',
    ];

    public function employeeSuspension(): BelongsTo
    {
        return $this->belongsTo(EmployeeSuspension::class);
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

    public function isOverdue(): bool
    {
        return $this->due_date &&
               $this->due_date->isPast() &&
               !in_array($this->status, ['completed', 'cancelled']);
    }

    public function canBeStarted(): bool
    {
        if (empty($this->dependencies)) {
            return true;
        }

        foreach ($this->dependencies as $dependencyId) {
            $dependency = self::find($dependencyId);
            if (!$dependency || $dependency->status !== 'completed') {
                return false;
            }
        }

        return true;
    }

    public function requiresApproval(): bool
    {
        return $this->requires_approval && $this->approval_status === 'pending';
    }
}