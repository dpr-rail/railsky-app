<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteLocationLearningRequirement extends Model
{
    use HasFactory;

    protected $fillable = [
        'deployment_location_route_requirement_id',
        'learning_unit_type_id',
        'required_repetitions',
        'applies_to_return_trip',
        'notes',
    ];

    protected $casts = [
        'required_repetitions' => 'integer',
        'applies_to_return_trip' => 'boolean',
    ];

    /**
     * Get the route/location requirement this learning requirement belongs to
     */
    public function routeRequirement(): BelongsTo
    {
        return $this->belongsTo(DeploymentLocationRouteRequirement::class, 'deployment_location_route_requirement_id');
    }

    /**
     * Get the learning unit type
     */
    public function learningUnitType(): BelongsTo
    {
        return $this->belongsTo(LearningUnitType::class);
    }
}
