<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingRouteLocationDefaultLearningRequirement extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_route_id',
        'training_location_id',
        'learning_unit_type_id',
        'professional_experience_type_id',
        'default_repetitions',
        'default_return_trip',
    ];

    protected $casts = [
        'default_repetitions' => 'integer',
        'default_return_trip' => 'boolean',
    ];

    public function trainingRoute(): BelongsTo
    {
        return $this->belongsTo(TrainingRoute::class);
    }

    public function trainingLocation(): BelongsTo
    {
        return $this->belongsTo(TrainingLocation::class);
    }

    public function learningUnitType(): BelongsTo
    {
        return $this->belongsTo(LearningUnitType::class);
    }

    public function professionalExperienceType(): BelongsTo
    {
        return $this->belongsTo(ProfessionalExperienceType::class);
    }
}
