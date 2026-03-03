<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingAssignment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'target_function_id',
        'training_manager_id',
        'professional_experience_type_id',
        'start_date',
        'expected_completion_date',
        'actual_completion_date',
        'status',
        'notes',
        'justification_for_reduction',
    ];

    protected $casts = [
        'start_date' => 'date',
        'expected_completion_date' => 'date',
        'actual_completion_date' => 'date',
    ];

    /**
     * Get the trainee (employee being trained)
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Get the target function being trained for
     */
    public function targetFunction(): BelongsTo
    {
        return $this->belongsTo(EmployeeFunction::class, 'target_function_id');
    }

    /**
     * Get the training manager
     */
    public function trainingManager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'training_manager_id');
    }

    /**
     * Get the professional experience type
     */
    public function professionalExperienceType(): BelongsTo
    {
        return $this->belongsTo(ProfessionalExperienceType::class);
    }

    /**
     * Get the training content items
     */
    public function contentItems(): HasMany
    {
        return $this->hasMany(TrainingAssignmentContentItem::class);
    }

    /**
     * Get the route/location knowledge items
     */
    public function routeLocationItems(): HasMany
    {
        return $this->hasMany(TrainingAssignmentRouteLocationItem::class);
    }

    /**
     * Get the content learning records
     */
    public function contentLearningRecords(): HasMany
    {
        return $this->hasMany(TrainingContentLearningRecord::class);
    }

    /**
     * Get the route/location learning records
     */
    public function routeLocationLearningRecords(): HasMany
    {
        return $this->hasMany(TrainingRouteLocationLearningRecord::class);
    }

    /**
     * Scope to active assignments
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope to completed assignments
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope by trainee
     */
    public function scopeByTrainee($query, int $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Scope by training manager
     */
    public function scopeByTrainingManager($query, int $employeeId)
    {
        return $query->where('training_manager_id', $employeeId);
    }
}
