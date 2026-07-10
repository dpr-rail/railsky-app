<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingRouteLocationLearningRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'training_assignment_id',
        'training_assignment_route_location_item_id',
        'training_route_section_id',
        'trainee_employee_id',
        'trainer_employee_id',
        'external_trainer_name',
        'external_trainer_company',
        'external_trainer_signature',
        'completed_date',
        'is_return_trip',
        'train_number',
        'status',
        'trainee_notes',
        'trainer_notes',
        'confirmed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'completed_date' => 'date',
        'is_return_trip' => 'boolean',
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
     * Get the training assignment route/location item
     */
    public function trainingAssignmentRouteLocationItem(): BelongsTo
    {
        return $this->belongsTo(TrainingAssignmentRouteLocationItem::class);
    }

    /**
     * Alias for trainingAssignmentRouteLocationItem() for backwards compatibility
     */
    public function assignmentRouteLocationItem(): BelongsTo
    {
        return $this->trainingAssignmentRouteLocationItem();
    }

    /**
     * Get the training route section
     */
    public function trainingRouteSection(): BelongsTo
    {
        return $this->belongsTo(TrainingRouteSection::class);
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
