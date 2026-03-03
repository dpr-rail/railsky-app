<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingAssignmentRouteLocationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_assignment_id',
        'deployment_location_id',
        'training_route_id',
        'training_route_section_id',
        'training_location_id',
        'learning_unit_type_id',
        'required_repetitions',
        'completed_repetitions',
        'applies_to_return_trip',
        'modification_reason',
    ];

    protected $casts = [
        'required_repetitions' => 'integer',
        'completed_repetitions' => 'integer',
        'applies_to_return_trip' => 'boolean',
    ];

    /**
     * Get the training assignment
     */
    public function trainingAssignment(): BelongsTo
    {
        return $this->belongsTo(TrainingAssignment::class);
    }

    /**
     * Get the deployment location
     */
    public function deploymentLocation(): BelongsTo
    {
        return $this->belongsTo(DeploymentLocation::class);
    }

    /**
     * Get the training route
     */
    public function trainingRoute(): BelongsTo
    {
        return $this->belongsTo(TrainingRoute::class);
    }

    /**
     * Get the training route section
     */
    public function trainingRouteSection(): BelongsTo
    {
        return $this->belongsTo(TrainingRouteSection::class);
    }

    /**
     * Get the training location
     */
    public function trainingLocation(): BelongsTo
    {
        return $this->belongsTo(TrainingLocation::class);
    }

    /**
     * Get the learning unit type
     */
    public function learningUnitType(): BelongsTo
    {
        return $this->belongsTo(LearningUnitType::class);
    }

    /**
     * Get the learning records for this item
     */
    public function learningRecords(): HasMany
    {
        return $this->hasMany(TrainingRouteLocationLearningRecord::class);
    }

    /**
     * Check if item is completed
     */
    public function isCompleted(): bool
    {
        return $this->completed_repetitions >= $this->required_repetitions;
    }

    /**
     * Get completion percentage
     */
    public function completionPercentage(): int
    {
        if ($this->required_repetitions == 0) {
            return 100;
        }

        return min(100, (int) (($this->completed_repetitions / $this->required_repetitions) * 100));
    }
}
