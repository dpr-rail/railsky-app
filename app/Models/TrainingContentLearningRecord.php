<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingContentLearningRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'training_assignment_id',
        'training_assignment_content_item_id',
        'trainee_employee_id',
        'trainer_employee_id',
        'external_trainer_name',
        'external_trainer_company',
        'external_trainer_signature',
        'completed_date',
        'start_time',
        'end_time',
        'shift_name',
        'duration_value',
        'duration_unit',
        'used_alternative_ratio',
        'credited_duration',
        'status',
        'trainee_notes',
        'trainer_notes',
        'confirmed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'completed_date' => 'date',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'duration_value' => 'decimal:2',
        'used_alternative_ratio' => 'boolean',
        'credited_duration' => 'decimal:2',
        'confirmed_at' => 'datetime',
    ];

    /**
     * Get the training assignment
     */
    public function trainingAssignment(): BelongsTo
    {
        return $this->belongsTo(TrainingAssignment::class);
    }

    /**
     * Get the training assignment content item
     */
    public function trainingAssignmentContentItem(): BelongsTo
    {
        return $this->belongsTo(TrainingAssignmentContentItem::class);
    }

    /**
     * Alias for trainingAssignmentContentItem() for backwards compatibility
     */
    public function assignmentContentItem(): BelongsTo
    {
        return $this->trainingAssignmentContentItem();
    }

    /**
     * Get the trainee
     */
    public function trainee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'trainee_employee_id');
    }

    /**
     * Get the trainer (internal)
     */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'trainer_employee_id');
    }

    /**
     * Get the feedback responses
     */
    public function feedbackResponses(): HasMany
    {
        return $this->hasMany(TrainingFeedbackResponse::class);
    }

    /**
     * Check if trainer is external
     */
    public function hasExternalTrainer(): bool
    {
        return ! empty($this->external_trainer_name);
    }

    /**
     * Check if trainer is internal
     */
    public function hasInternalTrainer(): bool
    {
        return ! empty($this->trainer_employee_id);
    }

    /**
     * Get trainer name (internal or external)
     */
    public function getTrainerNameAttribute(): string
    {
        if ($this->hasInternalTrainer()) {
            return $this->trainer->full_name ?? '';
        }

        return $this->external_trainer_name ?? '';
    }

    /**
     * Scope to pending confirmation
     */
    public function scopePendingConfirmation($query)
    {
        return $query->where('status', 'pending_confirmation');
    }

    /**
     * Scope to confirmed
     */
    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    /**
     * Scope by trainee
     */
    public function scopeByTrainee($query, int $employeeId)
    {
        return $query->where('trainee_employee_id', $employeeId);
    }

    /**
     * Scope by trainer
     */
    public function scopeByTrainer($query, int $employeeId)
    {
        return $query->where('trainer_employee_id', $employeeId);
    }
}
