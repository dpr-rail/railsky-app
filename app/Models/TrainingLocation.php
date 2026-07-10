<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingLocation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'description',
        'address',
        'latitude',
        'longitude',
        'metadata',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'metadata' => 'array',
        'is_active' => 'boolean',
    ];

    public function deploymentLocationRouteRequirements(): HasMany
    {
        return $this->hasMany(DeploymentLocationRouteRequirement::class);
    }

    public function assignmentRouteLocationItems(): HasMany
    {
        return $this->hasMany(TrainingAssignmentRouteLocationItem::class);
    }

    public function defaultLearningRequirements(): HasMany
    {
        return $this->hasMany(TrainingRouteLocationDefaultLearningRequirement::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
