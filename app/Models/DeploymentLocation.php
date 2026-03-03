<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeploymentLocation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'operational_division_id',
        'name',
        'code',
        'description',
        'address',
        'postal_code',
        'city',
        'country',
        'latitude',
        'longitude',
        'supervisor_id',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    public function operationalDivision(): BelongsTo
    {
        return $this->belongsTo(OperationalDivision::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Get the route/location requirements for this deployment location
     */
    public function routeRequirements(): HasMany
    {
        return $this->hasMany(DeploymentLocationRouteRequirement::class);
    }

    /**
     * Get the learning unit requirements for this deployment location
     */
    public function learningRequirements(): HasMany
    {
        return $this->hasMany(RouteLocationLearningRequirement::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForDivision($query, $divisionId)
    {
        return $query->where('operational_division_id', $divisionId);
    }

    public function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address,
            $this->postal_code ? $this->postal_code.' '.$this->city : $this->city,
            $this->country !== 'DE' ? $this->country : null,
        ]);

        return implode(', ', $parts);
    }

    public function assignSupervisorToEmployees(): void
    {
        if ($this->supervisor_id) {
            $this->employees()->update(['supervisor_id' => $this->supervisor_id]);
        }
    }

    protected static function boot()
    {
        parent::boot();

        // When supervisor changes, update all employees at this location
        static::updated(function ($deploymentLocation) {
            if ($deploymentLocation->isDirty('supervisor_id')) {
                $deploymentLocation->assignSupervisorToEmployees();
            }
        });
    }
}
