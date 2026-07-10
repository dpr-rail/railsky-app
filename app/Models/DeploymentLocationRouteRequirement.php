<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeploymentLocationRouteRequirement extends Model
{
    use HasFactory;

    protected $fillable = [
        'deployment_location_id',
        'training_route_id',
        'training_location_id',
        'professional_experience_type_id',
        'notes',
    ];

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
     * Get the training location
     */
    public function trainingLocation(): BelongsTo
    {
        return $this->belongsTo(TrainingLocation::class);
    }

    /**
     * Get the professional experience type
     */
    public function professionalExperienceType(): BelongsTo
    {
        return $this->belongsTo(ProfessionalExperienceType::class);
    }

    /**
     * Get the per-learning-unit-type breakdown for this route/location requirement
     */
    public function learningRequirements(): HasMany
    {
        return $this->hasMany(RouteLocationLearningRequirement::class, 'deployment_location_route_requirement_id');
    }
}
