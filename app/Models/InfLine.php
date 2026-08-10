<?php

namespace App\Models;

use App\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Infrastructure Line (Strecke) Model
 *
 * Represents a railway line/route that serves as an operating unit
 * for the infrastructure module. Each line can have multiple elements,
 * speed restrictions, and assigned users.
 */
class InfLine extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'inf_lines';

    /**
     * Travel times between operational points are looked up from the fixed
     * InfTravelTime templates (Einstellungen → Fahrplan & Trassen).
     */
    const CALC_METHOD_FIXED_TEMPLATE = 'fixed_template';

    /**
     * Travel times are computed on the fly via the physics simulation
     * (InfFahrzeitberechnungService), using each train path's vehicle type.
     */
    const CALC_METHOD_PHYSICS = 'physics_calculation';

    protected $fillable = [
        'code',
        'name',
        'description',
        'infrastructure_manager',
        'line_category',
        'line_type',
        'length_km',
        'begins_in_op_id',
        'ends_in_op_id',
        'is_active',
        'reservail_route_id',
        'travel_time_calculation_method',
        'default_allowance_percent',
        'default_engineering_allowance_s',
    ];

    protected $casts = [
        'length_km' => 'decimal:3',
        'is_active' => 'boolean',
        'default_allowance_percent' => 'decimal:2',
        'default_engineering_allowance_s' => 'integer',
    ];

    // ========================================
    // Relationships
    // ========================================

    /**
     * Get all elements on this line.
     */
    public function elements(): HasMany
    {
        return $this->hasMany(InfElement::class, 'line_id');
    }

    /**
     * Get the operational point where this line begins.
     */
    public function beginsInOperationalPoint(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'begins_in_op_id');
    }

    /**
     * Get the operational point where this line ends.
     */
    public function endsInOperationalPoint(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'ends_in_op_id');
    }

    /**
     * Get all speed restrictions on this line.
     */
    public function speedRestrictions(): HasMany
    {
        return $this->hasMany(InfSpeedRestriction::class, 'line_id');
    }

    /**
     * Get all speed chart versions for this line.
     */
    public function speedChartVersions(): HasMany
    {
        return $this->hasMany(InfSpeedChartVersion::class, 'line_id');
    }

    /**
     * Get all user assignments for this line.
     */
    public function userAssignments(): HasMany
    {
        return $this->hasMany(InfUserLineAssignment::class, 'line_id');
    }

    /**
     * Get defects on this line.
     */
    public function defects(): HasMany
    {
        return $this->hasMany(InfDefect::class, 'line_id');
    }

    /**
     * Get inspection cycles for this line (line-specific ones).
     */
    public function inspectionCycles(): HasMany
    {
        return $this->hasMany(InfInspectionCycle::class, 'line_id');
    }

    /**
     * Get all users assigned to this line.
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'inf_user_line_assignments', 'line_id', 'user_id')
            ->withPivot('role', 'assigned_at', 'assigned_by_id')
            ->withTimestamps();
    }

    // ========================================
    // Scopes
    // ========================================

    /**
     * Scope to only active lines.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to lines accessible by a specific user.
     */
    public function scopeAccessibleBy($query, User $user)
    {
        return $query->whereHas('userAssignments', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        });
    }

    // ========================================
    // Accessors & Mutators
    // ========================================

    /**
     * Get the full display name (code - name).
     */
    public function getDisplayNameAttribute(): string
    {
        return "{$this->code} - {$this->name}";
    }

    /**
     * Get the count of elements on this line.
     */
    public function getElementsCountAttribute(): int
    {
        return $this->elements()->count();
    }

    /**
     * Get active speed restrictions.
     */
    public function getActiveSpeedRestrictionsAttribute()
    {
        return $this->speedRestrictions()
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('valid_to')
                    ->orWhere('valid_to', '>=', now());
            })
            ->get();
    }

    /**
     * Get the calculated length from elements (own elements only).
     */
    public function getCalculatedLengthKmAttribute(): ?float
    {
        $ownElements = $this->elements()->ownElements();

        $minKm = $ownElements->min('km_from');
        $maxKm = $ownElements->max(\DB::raw('COALESCE(km_to, km_from)'));

        if ($minKm === null || $maxKm === null) {
            return null;
        }

        return round(abs($maxKm - $minKm), 3);
    }

    /**
     * Get the effective length (manual override or calculated).
     */
    public function getEffectiveLengthKmAttribute(): ?float
    {
        // If manual length is set, use it
        if ($this->length_km !== null && $this->length_km > 0) {
            return (float) $this->length_km;
        }

        // Otherwise calculate from elements
        return $this->calculated_length_km;
    }

    /**
     * Get the first operational point (lowest km).
     */
    public function getFirstOperationalPointAttribute(): ?InfElement
    {
        return $this->elements()
            ->ownElements()
            ->whereHas('elementType', function ($q) {
                $q->where('code', 'operational_point');
            })
            ->orderBy('km_from')
            ->first();
    }

    /**
     * Get the last operational point (highest km).
     */
    public function getLastOperationalPointAttribute(): ?InfElement
    {
        return $this->elements()
            ->ownElements()
            ->whereHas('elementType', function ($q) {
                $q->where('code', 'operational_point');
            })
            ->orderByDesc('km_from')
            ->first();
    }

    /**
     * Whether this line uses the physics-based travel time simulation
     * (InfFahrzeitberechnungService) instead of the fixed InfTravelTime templates.
     */
    public function usesPhysicsCalculation(): bool
    {
        return $this->travel_time_calculation_method === self::CALC_METHOD_PHYSICS;
    }
}
