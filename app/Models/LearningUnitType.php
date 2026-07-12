<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LearningUnitType extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'name_de',
        'code',
        'description',
        'description_de',
        'category',
        'requires_trainer_confirmation',
        'is_active',
    ];

    protected $casts = [
        'requires_trainer_confirmation' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'de' && $this->name_de
            ? $this->name_de
            : $this->name;
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'de' && $this->description_de
            ? $this->description_de
            : $this->description;
    }

    /**
     * Get the route/location learning requirements for this type
     */
    public function routeLocationLearningRequirements(): HasMany
    {
        return $this->hasMany(RouteLocationLearningRequirement::class);
    }

    /**
     * Get the assignment route/location items for this type
     */
    public function assignmentRouteLocationItems(): HasMany
    {
        return $this->hasMany(TrainingAssignmentRouteLocationItem::class);
    }

    /**
     * Scope to only active types
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope by category
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }
}
