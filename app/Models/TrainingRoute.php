<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingRoute extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'description',
        'length_km',
        'metadata',
        'is_active',
    ];

    protected $casts = [
        'length_km' => 'decimal:2',
        'metadata' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get the sections for this route
     */
    public function sections(): HasMany
    {
        return $this->hasMany(TrainingRouteSection::class)->orderBy('sequence');
    }

    /**
     * Get the deployment location route requirements for this route
     */
    public function deploymentLocationRouteRequirements(): HasMany
    {
        return $this->hasMany(DeploymentLocationRouteRequirement::class);
    }

    /**
     * Get the assignment route/location items for this route
     */
    public function assignmentRouteLocationItems(): HasMany
    {
        return $this->hasMany(TrainingAssignmentRouteLocationItem::class);
    }

    /**
     * Get the default learning requirement template for this route
     */
    public function defaultLearningRequirements(): HasMany
    {
        return $this->hasMany(TrainingRouteLocationDefaultLearningRequirement::class);
    }

    /**
     * Scope to only active routes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
