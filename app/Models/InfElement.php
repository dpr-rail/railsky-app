<?php

namespace App\Models;

use App\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Infrastructure Element Model
 *
 * Represents an actual infrastructure element on a line (e.g., a switch, signal, bridge).
 * Elements belong to a line and have a type. They can form hierarchical structures
 * (e.g., a signal belonging to a track belonging to an operational point).
 */
class InfElement extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'inf_elements';

    protected $fillable = [
        'line_id',
        'element_type_id',
        'parent_id',
        'code',
        'name',
        'km_from',
        'km_to',
        'latitude',
        'longitude',
        'state',
        'valid_from',
        'valid_to',
        'notes',
        'is_external_reference',
        'external_owner_name',
        'allows_crossing',
        'allows_overtaking',
        'reservail_location_id',
        'is_service_facility',
        'service_kind',
        'reservail_service_id',
        'external_ref',
        'current_occupancy_state',
        'current_occupied_length_m',
        'current_occupied_percent',
        'occupancy_updated_at',
    ];

    protected $casts = [
        'km_from' => 'decimal:3',
        'km_to' => 'decimal:3',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'valid_from' => 'date',
        'valid_to' => 'date',
        'is_external_reference' => 'boolean',
        'allows_crossing' => 'boolean',
        'allows_overtaking' => 'boolean',
        'is_service_facility' => 'boolean',
        'current_occupied_length_m' => 'decimal:2',
        'current_occupied_percent' => 'decimal:2',
        'occupancy_updated_at' => 'datetime',
    ];

    /**
     * Service facility kinds (Serviceeinrichtungen).
     */
    public const SERVICE_KINDS = ['stabling', 'power', 'water', 'disposal', 'fuel', 'cleaning', 'other'];

    /**
     * Element states
     */
    const STATE_OPERATIONAL = 'operational';

    const STATE_PLANNED = 'planned';

    const STATE_CLOSED = 'closed';

    const STATE_DISMANTLED = 'dismantled';

    // ========================================
    // Service facilities
    // ========================================

    /**
     * Whether this element is an orderable service facility: the element's own flag wins,
     * otherwise the element type's default applies.
     */
    public function isServiceFacility(): bool
    {
        return $this->is_service_facility ?? (bool) $this->elementType?->is_service_facility;
    }

    /**
     * Service kind (stabling, power, water, ...): element override first, then the type's.
     */
    public function resolvedServiceKind(): ?string
    {
        return $this->service_kind ?: $this->elementType?->service_kind;
    }

    /**
     * Elements that are service facilities (element override, else type default).
     */
    public function scopeServiceFacilities($query)
    {
        return $query->where(function ($q) {
            $q->where('is_service_facility', true)
                ->orWhere(function ($q) {
                    $q->whereNull('is_service_facility')
                        ->whereHas('elementType', fn ($t) => $t->where('is_service_facility', true));
                });
        });
    }

    /**
     * Capacity in vehicles (attribute `capacity_vehicles`), default 1.
     */
    public function serviceCapacity(): int
    {
        $attr = InfElementTypeAttribute::where('element_type_id', $this->element_type_id)
            ->where('attribute_code', 'capacity_vehicles')->first();
        $value = $attr ? $this->attributeValues()->where('attribute_id', $attr->id)->value('value_integer') : null;

        return max(1, (int) ($value ?: 1));
    }

    public function occupancies(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InfElementOccupancy::class, 'element_id')->orderByDesc('measured_at');
    }

    public function serviceOrders(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InfServiceOrder::class, 'element_id');
    }

    // ========================================
    // Relationships
    // ========================================

    /**
     * Get the line this element belongs to.
     */
    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    /**
     * Get the element type.
     */
    public function elementType(): BelongsTo
    {
        return $this->belongsTo(InfElementType::class, 'element_type_id');
    }

    /**
     * Get the parent element.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(InfElement::class, 'parent_id');
    }

    /**
     * Get child elements.
     */
    public function children(): HasMany
    {
        return $this->hasMany(InfElement::class, 'parent_id');
    }

    /**
     * Get all descendants (recursive).
     */
    public function descendants(): HasMany
    {
        return $this->children()->with('descendants');
    }

    /**
     * Get all attribute values for this element.
     */
    public function attributeValues(): HasMany
    {
        return $this->hasMany(InfElementAttributeValue::class, 'element_id');
    }

    /**
     * Get speed restrictions referencing this element.
     */
    public function speedRestrictions(): HasMany
    {
        return $this->hasMany(InfSpeedRestriction::class, 'element_id');
    }

    /**
     * Get inspection executions for this element.
     */
    public function inspectionExecutions(): HasMany
    {
        return $this->hasMany(InfInspectionExecution::class, 'element_id');
    }

    /**
     * Get defects for this element.
     */
    public function defects(): HasMany
    {
        return $this->hasMany(InfDefect::class, 'element_id');
    }

    /**
     * Get elements that reference this element via attributes.
     */
    public function referencedByElements()
    {
        return InfElementAttributeValue::where('value_reference', $this->id)->get();
    }

    // Timetable relations

    public function trainPathStops(): HasMany
    {
        return $this->hasMany(InfTrainPathStop::class, 'element_id');
    }

    public function lineSectionsFrom(): HasMany
    {
        return $this->hasMany(InfLineSection::class, 'from_element_id');
    }

    public function lineSectionsTo(): HasMany
    {
        return $this->hasMany(InfLineSection::class, 'to_element_id');
    }

    public function locationMessages(): HasMany
    {
        return $this->hasMany(InfTimetableLocationMessage::class, 'element_id');
    }

    // ========================================
    // Scopes
    // ========================================

    /**
     * Scope to only operational elements.
     */
    public function scopeOperational($query)
    {
        return $query->where('state', self::STATE_OPERATIONAL);
    }

    /**
     * Scope to elements on a specific line.
     */
    public function scopeOnLine($query, $lineId)
    {
        return $query->where('line_id', $lineId);
    }

    /**
     * Scope to elements of a specific type.
     */
    public function scopeOfType($query, $typeId)
    {
        return $query->where('element_type_id', $typeId);
    }

    /**
     * Scope to elements within a km range.
     */
    public function scopeInKmRange($query, $kmFrom, $kmTo)
    {
        return $query->where(function ($q) use ($kmFrom, $kmTo) {
            // Point elements
            $q->where(function ($q2) use ($kmFrom, $kmTo) {
                $q2->whereNotNull('km_from')
                    ->whereNull('km_to')
                    ->whereBetween('km_from', [$kmFrom, $kmTo]);
            })
            // Linear elements (overlap)
                ->orWhere(function ($q2) use ($kmFrom, $kmTo) {
                    $q2->whereNotNull('km_from')
                        ->whereNotNull('km_to')
                        ->where('km_from', '<=', $kmTo)
                        ->where('km_to', '>=', $kmFrom);
                });
        });
    }

    /**
     * Scope to elements valid at a specific date.
     */
    public function scopeValidAt($query, $date = null)
    {
        $date = $date ?? now();

        return $query->where(function ($q) use ($date) {
            $q->where(function ($q2) use ($date) {
                $q2->whereNull('valid_from')
                    ->orWhere('valid_from', '<=', $date);
            })->where(function ($q2) use ($date) {
                $q2->whereNull('valid_to')
                    ->orWhere('valid_to', '>=', $date);
            });
        });
    }

    /**
     * Scope to root elements (no parent).
     */
    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Scope to elements with coordinates.
     */
    public function scopeWithCoordinates($query)
    {
        return $query->whereNotNull('latitude')->whereNotNull('longitude');
    }

    /**
     * Scope to own elements (exclude external references).
     * Use this for VzG, La, and other documents that should only show own infrastructure.
     */
    public function scopeOwnElements($query)
    {
        return $query->where('is_external_reference', false);
    }

    /**
     * Scope to external reference elements only.
     */
    public function scopeExternalOnly($query)
    {
        return $query->where('is_external_reference', true);
    }

    // ========================================
    // Accessors & Mutators
    // ========================================

    /**
     * Get the display name with code.
     */
    public function getDisplayNameAttribute(): string
    {
        return "{$this->code} - {$this->name}";
    }

    /**
     * Get the km position as a formatted string.
     */
    public function getKmPositionAttribute(): string
    {
        if ($this->km_to !== null && $this->km_to != $this->km_from) {
            return sprintf('km %.3f - %.3f', $this->km_from, $this->km_to);
        }

        return $this->km_from !== null ? sprintf('km %.3f', $this->km_from) : '';
    }

    /**
     * Check if this is a point element.
     */
    public function getIsPointElementAttribute(): bool
    {
        return $this->km_to === null || $this->km_to == $this->km_from;
    }

    /**
     * Get the length in km (for linear elements).
     */
    public function getLengthKmAttribute(): ?float
    {
        if ($this->km_from !== null && $this->km_to !== null) {
            return abs($this->km_to - $this->km_from);
        }

        return null;
    }

    /**
     * Check if element has coordinates.
     */
    public function getHasCoordinatesAttribute(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * Get coordinates as array [lat, lng].
     */
    public function getCoordinatesAttribute(): ?array
    {
        if (! $this->has_coordinates) {
            return null;
        }

        return [
            'lat' => (float) $this->latitude,
            'lng' => (float) $this->longitude,
        ];
    }

    /**
     * Get the full path in the element hierarchy.
     */
    public function getFullPathAttribute(): string
    {
        $path = [$this->name];
        $parent = $this->parent;

        while ($parent) {
            array_unshift($path, $parent->name);
            $parent = $parent->parent;
        }

        return implode(' > ', $path);
    }

    /**
     * Get the depth level in the hierarchy (0 = root).
     */
    public function getDepthAttribute(): int
    {
        $depth = 0;
        $parent = $this->parent;

        while ($parent) {
            $depth++;
            $parent = $parent->parent;
        }

        return $depth;
    }

    /**
     * Check if this element is currently valid.
     */
    public function getIsValidAttribute(): bool
    {
        $now = now();

        if ($this->valid_from && $this->valid_from > $now) {
            return false;
        }

        if ($this->valid_to && $this->valid_to < $now) {
            return false;
        }

        return true;
    }

    /**
     * Get the owner display (own or external EIU name).
     */
    public function getOwnerDisplayAttribute(): string
    {
        if ($this->is_external_reference && $this->external_owner_name) {
            return $this->external_owner_name;
        }

        return __('railsky.infrastructure.labels.own_infrastructure');
    }

    // ========================================
    // Methods
    // ========================================

    /**
     * Get a specific element attribute value (EAV).
     */
    public function getElementAttribute(string $attributeCode)
    {
        $attrValue = $this->attributeValues()
            ->whereHas('attribute', function ($q) use ($attributeCode) {
                $q->where('attribute_code', $attributeCode);
            })
            ->first();

        if (! $attrValue) {
            return null;
        }

        return $attrValue->getValue();
    }

    /**
     * Set a specific element attribute value (EAV).
     */
    public function setElementAttribute(string $attributeCode, $value): void
    {
        $attribute = InfElementTypeAttribute::where('element_type_id', $this->element_type_id)
            ->where('attribute_code', $attributeCode)
            ->first();

        if (! $attribute) {
            throw new \InvalidArgumentException("Attribute '{$attributeCode}' not found for element type.");
        }

        $attrValue = $this->attributeValues()->updateOrCreate(
            ['attribute_id' => $attribute->id],
            $attribute->prepareValueForStorage($value)
        );
    }

    /**
     * Get all attribute values as an associative array.
     */
    public function getAttributesArray(): array
    {
        $result = [];

        foreach ($this->attributeValues as $attrValue) {
            $result[$attrValue->attribute->attribute_code] = $attrValue->getValue();
        }

        return $result;
    }

    /**
     * Get all ancestor element IDs.
     */
    public function getAncestorIds(): array
    {
        $ids = [];
        $parent = $this->parent;

        while ($parent) {
            $ids[] = $parent->id;
            $parent = $parent->parent;
        }

        return $ids;
    }

    /**
     * Get all descendant element IDs.
     */
    public function getDescendantIds(): array
    {
        $ids = [];

        foreach ($this->children as $child) {
            $ids[] = $child->id;
            $ids = array_merge($ids, $child->getDescendantIds());
        }

        return $ids;
    }
}
